<?php

namespace App\Livewire\Users\Courses;

use App\Models\User;
use Livewire\Component;
use Illuminate\Support\Facades\Auth;

class GetCertificates extends Component
{
    public $completedCourses = [];

    public function mount()
    {
        $user = User::find(Auth::id());

        // Fetch completed courses for the authenticated user
        $this->completedCourses = $user->enrollments()
            ->where('progress_percent', 100)
            ->with(['course.creator', 'payment']) // Eager load course, creator, and payment currency.
            ->get()
            ->map(function ($enrollment) {
                $course = $enrollment->course;
                $creator = $course->creator; // Access the relationship

                return [
                    'id' => $course->id,
                    'title' => $course->name,
                    'price' => $enrollment->price_paid,
                    'price_currency' => $enrollment->payment?->currency ?? $course->publicPriceCurrency(),
                    'slug' => $course->slug,
                    'description' => $course->description,
                    'thumbnail' => $course->thumbnail,
                    'certificate_issued' => $enrollment->certificate_issued,
                    'version' => $course->version ?? '1.0',
                    'progress_percent' => $enrollment->progress_percent ?? 0,

                    // NEW: Creator Details
                    'creator_name' => $creator->name ?? 'Unknown Instructor',
                    'creator_avatar' => $creator->avatar ?? null,
                ];
            })
            ->toArray();
    }
    public function render()
    {
        return view('livewire.users.courses.get-certificates');
    }
}
