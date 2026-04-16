<?php

namespace App\Livewire\Users\Dashboard;

use App\Models\User;
use Livewire\Component;
use App\Models\Enrollment;
use Illuminate\Support\Facades\Auth;

class CourseProgress extends Component
{
    public $coursesProgress = [];

    protected $listeners = ['refreshProgress' => '$refresh'];

    public function mount()
    {
        $this->loadProgress();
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
