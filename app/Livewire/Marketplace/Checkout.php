<?php

namespace App\Livewire\Marketplace;

use App\Exceptions\PaymentAttemptInProgressException;
use App\Models\Course;
use App\Models\Enrollment;
use App\Services\PaymentService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Livewire\Component;

class Checkout extends Component
{
    public Course $course;

    public int $totalLessons = 0;

    public string $currency = 'NGN';

    public string $checkoutError = '';

    public function mount(Course $course)
    {
        // Policy: visible (published, non-suspended) courses only.
        // PaymentService reloads course prices server-side; client amounts are never trusted.
        Gate::authorize('purchase', $course);

        abort_unless($course->isVisible(), 404);

        $this->course = $course->load(['creator', 'modules.lessons']);
        $this->totalLessons = $this->course->modules->pluck('lessons')->flatten()->count();
        $requestedCurrency = strtoupper(trim((string) request()->query('currency', '')));
        if (
            in_array($requestedCurrency, ['NGN', 'USD'], true)
            && $this->course->priceForCurrency($requestedCurrency) !== null
        ) {
            $this->currency = $requestedCurrency;
        } else {
            $this->currency = $this->course->creator->isNigerian()
                && $this->course->priceForCurrency('NGN') !== null
                    ? 'NGN'
                    : 'USD';
        }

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

    public function pay(PaymentService $payments)
    {
        $this->checkoutError = '';
        $course = Course::with('creator.user')->findOrFail($this->course->id);
        Gate::authorize('purchase', $course);
        abort_unless($course->isVisible(), 404);
        $this->course = $course;

        try {
            $payment = $payments->createFor($course, (int) Auth::id(), $this->currency);
            $checkout = $payments->reusableCheckoutUrl($payment);

            return redirect()->away($checkout);
        } catch (\Throwable $e) {
            Log::error('Checkout payment initiation failed.', [
                'exception_class' => $e::class,
                'message' => $e->getMessage(),
                'user_id' => Auth::id(),
                'course_id' => $course->id,
            ]);

            $this->checkoutError = $e instanceof PaymentAttemptInProgressException
                ? 'A payment for this course is still being verified. Complete or resolve it before changing currency.'
                : 'We could not confirm the payment page. Please try again. Any existing payment attempt will be reused safely.';
        }
    }
}
