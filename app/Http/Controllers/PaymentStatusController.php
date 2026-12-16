<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\Payment;
use App\Services\BachsService;
use App\Services\PaymentFinalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class PaymentStatusController extends Controller
{
    public function success(Request $request, string $payment, BachsService $bachs, PaymentFinalizer $finalizer): View
    {
        $record = Payment::where('internal_reference', $payment)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $this->refreshProviderStatus($record, $bachs, $finalizer);
        $record->refresh();

        return $this->confirmationView($record, 'success');
    }

    public function cancel(Request $request, string $payment, BachsService $bachs, PaymentFinalizer $finalizer): View
    {
        $record = Payment::where('internal_reference', $payment)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $this->refreshProviderStatus($record, $bachs, $finalizer);
        $record->refresh();

        return $this->confirmationView($record, 'cancel');
    }

    public function status(Request $request, string $payment, BachsService $bachs, PaymentFinalizer $finalizer)
    {
        $record = Payment::where('internal_reference', $payment)
            ->where('user_id', $request->user()->id)
            ->with('course')
            ->firstOrFail();

        $this->refreshProviderStatus($record, $bachs, $finalizer);
        $record->refresh();

        return response()->json([
            'state' => $this->stateFor($record),
        ]);
    }

    private function refreshProviderStatus(Payment $record, BachsService $bachs, PaymentFinalizer $finalizer): void
    {
        if (! $record->isUncertain() || ! $record->gateway_checkout_id) {
            return;
        }

        if ($record->last_reconciliation_at?->gt(now()->subSeconds(20))) {
            return;
        }

        try {
            $checkout = $bachs->retrieveCheckout($record->gateway_checkout_id);
            $charge = is_array($checkout['charge'] ?? null) ? $checkout['charge'] : [];
            $checkoutStatus = strtolower((string) ($checkout['status'] ?? ''));
            $paymentStatus = strtolower((string) ($checkout['payment_status'] ?? ''));
            $chargeStatus = strtolower((string) ($charge['status'] ?? ''));

            if (in_array($chargeStatus, [
                'failed', 'incomplete', 'declined', 'insufficient_funds', 'authentication_failed',
                'expired_card', 'invalid_details', 'provider_error', 'timed_out',
            ], true)) {
                $finalizer->markFailed($record, $checkout, $chargeStatus, (string) ($charge['failure_message'] ?? ''));

                return;
            }

            if (in_array($checkoutStatus, ['cancelled', 'canceled', 'expired'], true)
                || in_array($paymentStatus, ['failed', 'cancelled', 'canceled', 'expired'], true)
                || in_array($chargeStatus, ['cancelled', 'canceled', 'expired'], true)) {
                $status = in_array('expired', [$checkoutStatus, $paymentStatus, $chargeStatus], true)
                    ? 'expired'
                    : 'cancelled';
                $finalizer->markFailed($record, $checkout, $status, 'Checkout was not completed.');

                return;
            }

            $providerReportsSuccess = in_array($paymentStatus, ['succeeded', 'success', 'paid'], true)
                || in_array($chargeStatus, ['succeeded', 'accepted', 'overpaid'], true);

            $record->update([
                'status' => $providerReportsSuccess ? Payment::REQUIRES_VERIFICATION : $record->status,
                'last_reconciliation_at' => now(),
            ]);
        } catch (\Throwable $exception) {
            Log::warning('Bachs checkout status check failed after customer return.', [
                'payment_reference' => $record->internal_reference,
                'user_id' => $record->user_id,
                'exception_class' => $exception::class,
                'message' => $exception->getMessage(),
            ]);
            $record->update([
                'status' => Payment::REQUIRES_VERIFICATION,
                'last_reconciliation_at' => now(),
            ]);
        }
    }

    private function confirmationView(Payment $record, string $returnType): View
    {
        $record->load('course');
        $enrollment = Enrollment::where('user_id', $record->user_id)
            ->where('course_id', $record->course_id)
            ->where('active', true)
            ->first();
        $state = $this->stateFor($record, $enrollment !== null);

        return view('payments.status', [
            'payment' => $record,
            'course' => $record->course,
            'enrollment' => $enrollment,
            'state' => $state,
            'returnType' => $returnType,
        ]);
    }

    private function stateFor(Payment $record, ?bool $hasEnrollment = null): string
    {
        $hasEnrollment ??= Enrollment::where('user_id', $record->user_id)
            ->where('course_id', $record->course_id)
            ->where('active', true)
            ->exists();

        if ($record->isSuccessful() && $hasEnrollment) {
            return 'success';
        }

        if ($record->status === Payment::CANCELLED) {
            return 'cancelled';
        }

        if (in_array($record->status, [Payment::FAILED, Payment::EXPIRED], true)) {
            return 'failed';
        }

        return 'pending';
    }
}
