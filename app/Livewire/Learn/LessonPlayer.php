<?php

namespace App\Livewire\Learn;

use App\Models\Quiz;
use App\Models\User;
use App\Models\Answer;
use App\Models\Course;
use App\Models\Lesson;
use Livewire\Component;
use App\Models\Enrollment;
use App\Models\UserAnswer;
use App\Models\UserProgress;
use App\Models\LessonProgress;
use App\Models\UserQuizAttempt;
use Illuminate\Support\Facades\Auth;


class LessonPlayer extends Component
{
    public Course $course;
    public Lesson $lesson;

    public $previousLesson;
    public $nextLesson;

    public int $attemptNumber = 1;
    public bool $quizAlreadyPassed = false;
    public array $answerResults = []; // [question_id => true|false]
    public bool $showCorrectAnswers = false;



    public $modules;
    public array $completedLessonIds = [];

    // 🔹 Quiz-related
    public ?Quiz $quiz = null;
    public array $responses = [];
    public bool $quizSubmitted = false;
    public bool $quizPassed = false;
    public int $quizScore = 0;

    public function mount(Course $course, Lesson $lesson)
    {
        $this->course = $course;
        $this->lesson = $lesson;

        if (is_string($this->lesson->content)) {
            $this->lesson->content = json_decode($this->lesson->content, true);
        }

        $this->authorizeAccess();
        $this->loadStructure();
        $this->resolvePrevNext();
        $this->trackOpen();
        $this->loadQuiz();
    }


    protected function authorizeAccess()
    {
        abort_unless(
            User::find(Auth::id())
                ->enrollments()
                ->where('course_id', $this->course->id)
                ->exists(),
            403
        );
    }

    protected function loadStructure()
    {
        $this->modules = $this->course->modules()
            ->with(['lessons' => fn($q) => $q->orderBy('order')])
            ->orderBy('order')
            ->get();

        $this->completedLessonIds = LessonProgress::where('user_id', Auth::id())
            ->whereIn(
                'lesson_id',
                $this->modules->pluck('lessons')->flatten()->pluck('id')
            )
            ->where('completed', true)
            ->pluck('lesson_id')
            ->toArray();
    }

    protected function resolvePrevNext()
    {
        $lessons = Lesson::whereHas(
            'module',
            fn($q) => $q->where('course_id', $this->course->id)
        )
            ->orderBy('module_id')
            ->orderBy('order')
            ->get()
            ->values();

        $index = $lessons->search(fn($l) => $l->id === $this->lesson->id);

        $this->previousLesson = $lessons[$index - 1] ?? null;
        $this->nextLesson     = $lessons[$index + 1] ?? null;
    }

    protected function trackOpen()
    {
        LessonProgress::updateOrCreate(
            [
                'user_id'   => Auth::id(),
                'lesson_id' => $this->lesson->id,
            ],
            [
                'last_opened_at' => now(),
            ]
        );
    }

    protected function loadQuiz()
    {
        $this->quiz = $this->lesson->quiz()
            ->with('questions.answers')
            ->first();

        if (!$this->quiz) return;

        $attempts = UserQuizAttempt::where('user_id', Auth::id())
            ->where('quiz_id', $this->quiz->id)
            ->orderByDesc('attempt_number')
            ->get();

        $lastAttempt = $attempts->first();

        $this->attemptNumber = $attempts->count() + 1;

        // ✅ After 3 failed attempts → reveal answers
        $failedAttempts = $attempts->where('passed', false)->count();
        $this->showCorrectAnswers = $failedAttempts >= 3;

        if ($lastAttempt && $lastAttempt->passed) {
            $this->quizPassed = true;
            $this->quizScore = $lastAttempt->score;
            $this->quizSubmitted = true;
            $this->quizAlreadyPassed = true;
        }
    }

    public function submitQuiz()
    {
        abort_unless($this->quiz, 403);

        $totalPoints = 0;
        $earnedPoints = 0;

        foreach ($this->quiz->questions as $question) {
            $totalPoints += $question->points;

            $answerId = $this->responses[$question->id] ?? null;
            if (!$answerId) continue;

            $answer = $question->answers->firstWhere('id', (int) $answerId);
            if ($answer?->is_correct) {
                $earnedPoints += $question->points;
            }
        }

        $this->quizScore = (int) round(($earnedPoints / max($totalPoints, 1)) * 100);
        $this->quizPassed = $this->quizScore >= $this->quiz->passing_score;
        $this->quizSubmitted = true;

        $attempt = UserQuizAttempt::create([
            'user_id'        => Auth::id(),
            'quiz_id'        => $this->quiz->id,
            'attempt_number' => $this->attemptNumber,
            'score'          => $this->quizScore,
            'passed'         => $this->quizPassed,
            'completed_at'   => now(),
        ]);

        // ✅ CRITICAL FIX
        if ($this->quizPassed) {
            $this->quizAlreadyPassed = true;
            $this->showCorrectAnswers = false;
            $this->markCompleted();
        } else {
            $failedAttempts = UserQuizAttempt::where('user_id', Auth::id())
                ->where('quiz_id', $this->quiz->id)
                ->where('passed', false)
                ->count();

            $this->showCorrectAnswers = $failedAttempts >= 3;
        }
    }


    public function markCompleted()
    {
        $userId   = Auth::id();
        $courseId = $this->course->id;
        $lessonId = $this->lesson->id;

        // Mark lesson as completed (idempotent)
        LessonProgress::updateOrCreate(
            [
                'user_id'   => $userId,
                'lesson_id' => $lessonId,
            ],
            [
                'completed'       => true,
                'completed_at'    => now(),
                'last_opened_at'  => now(),
            ]
        );

        // 2️⃣ Update UserProgress (lesson-level)
        UserProgress::updateOrCreate(
            [
                'user_id'   => $userId,
                'course_id' => $courseId,
                'lesson_id' => $lessonId,
                'type'      => 'lesson',
            ],
            [
                'status'          => 'completed',
                'percent'         => 100,
                'last_opened_at'  => now(),
            ]
        );

        //  Calculate course progress accurately
        $totalLessons = $this->course
            ->lessons()
            ->where('lessons.published', true)
            ->where('modules.published', true)
            ->count();


        $completedLessons = UserProgress::where('user_id', $userId)
            ->where('course_id', $courseId)
            ->where('type', 'lesson')
            ->where('status', 'completed')
            ->distinct('lesson_id')
            ->count('lesson_id');

        $progressPercent = $totalLessons > 0
            ? (int) round(($completedLessons / $totalLessons) * 100)
            : 0;

        //  Update enrollment cached progress
        Enrollment::where('user_id', $userId)
            ->where('course_id', $courseId)
            ->update([
                'progress_percent' => $progressPercent,
            ]);

        // Redirect to next lesson
        // return redirect()->route(
        //     'learn.lesson',
        //     [
        //         $this->course->slug,
        //         $this->nextLesson?->slug ?? $this->lesson->slug,
        //     ]
        // );
    }

    public function resetQuiz()
    {
        $this->responses = [];
        $this->quizSubmitted = false;
        $this->quizPassed = false;
        $this->quizScore = 0;
        $this->attemptNumber++;

        // Re-load the quiz data
        $this->loadQuiz();
    }

    public function render()
    {
        return view('livewire.learn.lesson-player', [
            'title' => $this->lesson->title,
        ]);
    }
}
