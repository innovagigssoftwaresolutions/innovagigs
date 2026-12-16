<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\BachsService;
use App\Services\PaymentFinalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentStatusController extends Controller
{
    public function success(Request $request, string $payment, BachsService $bachs, PaymentFinalizer $finalizer)
    {
        $record = Payment::where('internal_reference', $payment)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        if (! $record->gateway_checkout_id) {
            return redirect()->route('checkout', $record->course->slug)
                ->with('status', 'Payment confirmation is pending.');
        }

        try {
            $checkout = $bachs->retrieveCheckout($record->gateway_checkout_id);
            $charge = $checkout['charge'] ?? null;
            $chargeStatus = strtolower((string) ($charge['status'] ?? ''));

            if (in_array($chargeStatus, ['succeeded', 'accepted', 'overpaid'], true)) {
                $finalizer->finalizeSuccessful($record, $checkout);

                return redirect()->route('my-course', $record->course->slug)
                    ->with('status', 'Payment confirmed.');
            }
        } catch (\Throwable $exception) {
            Log::warning('Bachs checkout reconciliation failed after customer return.', [
                'payment_reference' => $record->internal_reference,
                'user_id' => $record->user_id,
                'exception_class' => $exception::class,
                'message' => $exception->getMessage(),
            ]);
            $record->update(['status' => Payment::REQUIRES_VERIFICATION]);
        }

        return redirect()->route('checkout', $record->course->slug)
            ->with('status', 'Payment confirmation is pending. We will verify it automatically.');
    }

    public function cancel(Request $request, string $payment, PaymentFinalizer $finalizer)
    {
        $record = Payment::where('internal_reference', $payment)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $finalizer->markFailed($record, ['cancelled' => true], 'cancelled', 'Cancelled by the customer.');

        return redirect()->route('checkout', $record->course->slug)
            ->with('status', 'Payment cancelled. No course access was granted.');
    }
}
