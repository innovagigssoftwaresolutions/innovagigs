<?php

namespace App\Livewire\Learn;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Quiz;
use App\Models\UserProgress;
use App\Models\UserQuizAttempt;
use App\Support\Entitlement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;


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

    public int $courseProgressPercent = 0;
    public int $completedCount = 0;
    public int $totalLessons = 0;

    // 🔹 Quiz-related
    public ?Quiz $quiz = null;
    public array $responses = [];
    public bool $quizSubmitted = false;
    public bool $quizPassed = false;
    public int $quizScore = 0;

    /**
     * Per-request guard: public $course/$lesson hydrate from the client
     * payload, so entitlement is re-verified on every Livewire update
     * (quiz submit, mark complete), not just in mount().
     */
    public function hydrate(): void
    {
        \Illuminate\Support\Facades\Gate::authorize('learn-course', $this->course);

        abort_unless(
            $this->lesson->module
                && (int) $this->lesson->module->course_id === (int) $this->course->id,
            404
        );

        $this->authorizePublishedLesson();

        if ($this->quiz && ! $this->lesson->quizzes()->whereKey($this->quiz->id)->exists()) {
            abort(404);
        }
    }

    public function mount(Course $course, Lesson $lesson)
    {
        $this->course = $course;
        $this->lesson = $lesson;

        if (is_string($this->lesson->content)) {
            $this->lesson->content = json_decode($this->lesson->content, true);
        }

        $this->lesson->loadMissing(['cells', 'quizzes']);

        $this->authorizeAccess();
        $this->loadStructure();
        $this->resolvePrevNext();
        $this->trackOpen();
        $this->loadQuiz();
    }


    protected function authorizeAccess()
    {
        // Policy gate first (entitlement: active enrollment, owner, admin),
        // then the structural check that the lesson belongs to this course.
        \Illuminate\Support\Facades\Gate::authorize('learn-course', $this->course);

        abort_unless(
            $this->lesson->module
                && (int) $this->lesson->module->course_id === (int) $this->course->id,
            404
        );

        $this->authorizePublishedLesson();
    }

    protected function authorizePublishedLesson(): void
    {
        $user = Auth::user();
        $isOwnerOrAdmin = $user && (
            $user->isAdmin()
            || Entitlement::isCourseOwner($user, $this->course)
        );

        if (! $isOwnerOrAdmin && (
            ! $this->lesson->published
            || ! $this->lesson->module?->published
        )) {
            abort(404);
        }
    }

    protected function loadStructure()
    {
        // Column-limited: sidebar only needs identifiers/titles/order.
        $isOwnerOrAdmin = Auth::user() && (
            Auth::user()->isAdmin()
            || Entitlement::isCourseOwner(Auth::user(), $this->course)
        );

        $this->modules = $this->course->modules()
            ->when(! $isOwnerOrAdmin, fn ($q) => $q->where('published', true))
            ->with(['lessons' => function ($q) use ($isOwnerOrAdmin) {
                $q->select('id', 'module_id', 'title', 'slug', 'order', 'published')
                    ->when(! $isOwnerOrAdmin, fn ($query) => $query->where('published', true))
                    ->orderBy('order');
            }])
            ->select('id', 'course_id', 'title', 'slug', 'order', 'published')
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

        $this->totalLessons = $this->modules->pluck('lessons')->flatten()->count();
        $this->completedCount = count($this->completedLessonIds);
        $this->courseProgressPercent = $this->totalLessons > 0
            ? (int) round($this->completedCount / $this->totalLessons * 100)
            : 0;
    }

    protected function resolvePrevNext()
    {
        // Reuse the already-loaded sidebar structure instead of a second
        // full Lesson::whereHas query (was loading every lesson row again).
        $lessons = $this->modules->pluck('lessons')->flatten()->values();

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
        $cellQuizId = $this->lesson->cells
            ->firstWhere('type', 'quiz')?->content['quiz_id'] ?? null;

        $quizQuery = $this->lesson->quizzes()->with('questions.answers');
        if ($cellQuizId) {
            $quizQuery->where('quizzes.id', $cellQuizId);
        }

        $this->quiz = $quizQuery->first();

        if (!$this->quiz) return;
        if ($this->quiz->questions->isEmpty()) {
            $this->quiz = null;
            return;
        }

        $attemptsCount = UserQuizAttempt::where('user_id', Auth::id())
            ->where('quiz_id', $this->quiz->id)
            ->count();

        $lastAttempt = UserQuizAttempt::where('user_id', Auth::id())
            ->where('quiz_id', $this->quiz->id)
            ->orderByDesc('attempt_number')
            ->first();

        $this->attemptNumber = $attemptsCount + 1;

        // ✅ After 3 failed attempts → reveal answers
        $failedAttempts = UserQuizAttempt::where('user_id', Auth::id())
            ->where('quiz_id', $this->quiz->id)
            ->where('passed', false)
            ->count();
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
        \Illuminate\Support\Facades\Gate::authorize('learn-course', $this->course);
        abort_unless($this->quiz, 403);
        abort_if($this->quizAlreadyPassed, 403);
        abort_if($this->quiz->questions->isEmpty(), 422, 'This quiz does not have any questions yet.');

        $rules = [];
        foreach ($this->quiz->questions as $question) {
            $rules["responses.{$question->id}"] = [
                'required',
                'integer',
                Rule::in($question->answers->pluck('id')->all()),
            ];
        }
        $this->validate($rules);

        $totalPoints = 0;
        $earnedPoints = 0;
        $answerRows = [];

        foreach ($this->quiz->questions as $question) {
            $totalPoints += $question->points;

            $answerId = $this->responses[$question->id] ?? null;
            if (!$answerId) continue;

            $answer = $question->answers->firstWhere('id', (int) $answerId);
            if ($answer?->is_correct) {
                $earnedPoints += $question->points;
            }

            $answerRows[] = [
                'question_id' => $question->id,
                'answer_id' => $answer?->id,
                'text_answer' => null,
                'is_correct' => (bool) $answer?->is_correct,
                'points_earned' => $answer?->is_correct ? $question->points : 0,
            ];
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
        $attempt->answers()->createMany($answerRows);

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
        // Entitlement + per-user progress: user_id is always Auth::id()
        // server-side — a caller can never complete another user's lessons.
        \Illuminate\Support\Facades\Gate::authorize('learn-course', $this->course);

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
            ->distinct()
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

        // Keep the sidebar/rail progress in sync without a reload.
        if (! in_array($lessonId, $this->completedLessonIds)) {
            $this->completedLessonIds[] = $lessonId;
        }
        $this->completedCount = count($this->completedLessonIds);
        $this->courseProgressPercent = $progressPercent;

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
