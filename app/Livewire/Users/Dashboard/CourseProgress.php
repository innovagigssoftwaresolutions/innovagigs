<?php

namespace App\Livewire\Users\Dashboard;

use App\Models\User;
use Livewire\Component;
use App\Models\Enrollment;
use Illuminate\Support\Facades\Auth;

class CourseProgress extends Component
{
    public $coursesProgress = [];
    public $stats = [];

    protected $listeners = ['refreshProgress' => '$refresh'];

    public function mount()
    {
        $this->loadProgress();
        $this->loadStats();
    }

    public function loadStats()
    {
        $userId = Auth::id();

        $enrollments = Enrollment::where('user_id', $userId)->get();

        $completedLessons = \App\Models\LessonProgress::where('user_id', $userId)
            ->where('completed', true)
            ->count();

        $minutes = (int) floor(
            ((int) \App\Models\LessonProgress::where('user_id', $userId)->sum('time_spent_seconds')) / 60
        );

        // Learning streak: consecutive active days ending today (real activity data).
        $days = \App\Models\LessonProgress::where('user_id', $userId)
            ->whereNotNull('last_opened_at')
            ->orderByDesc('last_opened_at')
            ->pluck('last_opened_at')
            ->map(fn ($d) => \Carbon\Carbon::parse($d)->toDateString())
            ->unique()
            ->values();

        $streak = 0;
        $cursor = \Carbon\Carbon::today();
        if ($days->isNotEmpty() && $days->first() !== $cursor->toDateString()) {
            $cursor = $cursor->subDay();
        }
        foreach ($days as $day) {
            if ($day === $cursor->toDateString()) {
                $streak++;
                $cursor = $cursor->subDay();
            } else {
                break;
            }
        }

        $this->stats = [
            'in_progress' => $enrollments->where('progress_percent', '<', 100)->count(),
            'completed' => $enrollments->where('progress_percent', 100)->count(),
            'lessons' => $completedLessons,
            'minutes' => $minutes,
            'streak' => $streak,
        ];
    }

    public function loadProgress()
    {
        $user = User::find(Auth::id());

        $this->coursesProgress = Enrollment::with('course')
            ->where('user_id', $user->id)
            ->latest()
            ->take(10) // last 10 courses
            ->get()
            ->map(function ($enrollment) {
                return [
                    'course' => $enrollment->course->name,
                    'progress' => $enrollment->progress_percent,
                ];
            })
            ->toArray();
    }

    public function render()
    {
        return view('livewire.users.dashboard.course-progress');
    }
}
