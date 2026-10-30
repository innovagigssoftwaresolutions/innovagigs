<?php

namespace App\Livewire\Marketplace;

use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Review-your-order page. This is where the purchase flow STOPS:
 * no payment gateway exists yet, so nothing is enrolled or charged here.
 */
class Checkout extends Component
{
    public Course $course;
    public int $totalLessons = 0;

    public function mount(Course $course)
    {
        // Policy: visible (published, non-suspended) courses only.
        // Price is ALWAYS read server-side via Entitlement::priceFor() —
        // no amount from the request/JS is ever trusted (payment-ready).
        \Illuminate\Support\Facades\Gate::authorize('purchase', $course);

        abort_unless($course->isVisible(), 404);

        $this->course = $course->load(['creator', 'modules.lessons']);
        $this->totalLessons = $this->course->modules->pluck('lessons')->flatten()->count();

        // Already own it → skip checkout entirely.
        if (Enrollment::where('user_id', Auth::id())->where('course_id', $course->id)->exists()) {
            $this->redirect(route('my-course', $course->slug), navigate: true);
        }
    }

    public function render()
    {
        return view('livewire.marketplace.checkout')
            ->layout('components.layouts.public', ['title' => 'Checkout']);
    }
}
