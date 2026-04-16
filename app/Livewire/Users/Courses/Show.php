<?php

namespace App\Livewire\Users\Courses;

use Livewire\Component;
use App\Models\Enrollment;
use Illuminate\Support\Facades\Auth;

class Show extends Component
{
    public $courses = [];

    public function mount()
    {
        $this->loadCourses();
    }

    public function loadCourses()
    {
        $user = Auth::user();

        // Fetch last 10 enrolled courses with progress and creator details
        $this->courses = Enrollment::with('course.creator') // Eager load the nested relationship
            ->where('user_id', $user->id)
            ->latest()
            ->take(10)
            ->get()
            ->map(function ($enrollment) {
                $course = $enrollment->course;
                $creator = $course->creator; // Access the creator model through the course

                return [
                    'id' => $course->id,
                    'name' => $course->name,
                    'slug' => $course->slug,
                    'price' => $enrollment->price_paid,
                    'description' => $course->description,
                    'thumbnail' => $course->thumbnail,
                    'version' => $course->version ?? '1.0',
                    'progress' => $enrollment->progress_percent ?? 0,

                    // NEW: Creator Details
                    'creator_name' => $creator->name ?? 'Guest Instructor',
                    'creator_avatar' => $creator->avatar ?? null,
                ];
            })
            ->toArray();
    }

    public function render()
    {
        return view('livewire.users.courses.show');
    }
}
