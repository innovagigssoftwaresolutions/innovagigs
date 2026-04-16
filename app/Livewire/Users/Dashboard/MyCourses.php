<?php

namespace App\Livewire\Users\Dashboard;

use App\Models\User;
use Livewire\Component;
use Illuminate\Support\Facades\Auth;

class MyCourses extends Component
{
    public $courses = [];

    public function mount()
    {
        $user = User::find(Auth::id());

        $this->courses = $user->enrollments()
            // Eager load the course AND its creator
            ->with('course.creator')
            ->orderBy('purchased_at', 'desc')
            ->take(8)
            ->get()
            ->map(function ($enrollment) {
                $course = $enrollment->course;
                $creator = $course->creator; // Access the creator model

                return [
                    'name' => $course->name,
                    'description' => $course->description,
                    'progress' => $enrollment->progress_percent,
                    'certificate_issued' => $enrollment->certificate_issued,
                    'slug' => $course->slug,
                    'version' => $course->version,
                    'thumbnail' => $course->thumbnail_url,
                    // Add Creator details here
                    'creator_name' => $creator->name ?? 'Unknown Instructor',
                    'creator_avatar' => $creator->avatar ?? null,
                    'status' => $enrollment->progress_percent == 100 ? 'completed' : ($enrollment->progress_percent > 0 ? 'in_progress' : 'not_started'),
                ];
            });
    }

    public function render()
    {
        return view('livewire.users.dashboard.my-courses');
    }
}
