<?php

namespace App\Services;

use App\Exceptions\PaymentAttemptInProgressException;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class PaymentService
{
    public function __construct(private readonly BachsService $bachs) {}

    public function commissionPercentage(): string
    {
        $value = DB::table('financial_settings')->where('key', 'commission_percentage')->value('value');

        return is_numeric($value) ? number_format((float) $value, 4, '.', '') : '20.0000';
    }

    public function createFor(Course $course, int $userId, string $currency): Payment
    {
        $currency = strtoupper($currency);
        $environment = strtolower((string) config('bachs.env'));
        if (! in_array($environment, ['sandbox', 'live'], true)) {
            throw new RuntimeException('Bachs must be configured for sandbox or live payments.');
        }

        if (! in_array($currency, ['NGN', 'USD'], true)) {
            throw new RuntimeException('Unsupported payment currency.');
        }

        $course = $course->fresh(['creator']) ?? $course;

        if ($currency === 'NGN' && ! $course->creator->isNigerian()) {
            throw new RuntimeException('NGN checkout is not available for this educator.');
        }

        $gross = (string) ($course->priceForCurrency($currency) ?? '');

        if (! is_numeric($gross) || (float) $gross <= 0) {
            throw new RuntimeException('The course has no valid '.$currency.' price.');
        }

        if (! $course->isVisible()) {
            throw new RuntimeException('The course is not available for purchase.');
        }

        if (Enrollment::where('user_id', $userId)->where('course_id', $course->id)->exists()) {
            throw new RuntimeException('You already have access to this course.');
        }

        $payment = DB::transaction(function () use ($course, $userId, $currency, $gross, $environment) {
            User::query()->whereKey($userId)->lockForUpdate()->firstOrFail();

            if (Enrollment::where('user_id', $userId)->where('course_id', $course->id)->exists()) {
                throw new RuntimeException('You already have access to this course.');
            }

            $existing = Payment::where('user_id', $userId)
                ->where('course_id', $course->id)
                ->whereIn('status', [Payment::INITIATED, Payment::PENDING, Payment::PROCESSING, Payment::REQUIRES_VERIFICATION])
                ->whereNull('succeeded_at')
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if ($existing) {
                if ($existing->currency !== $currency) {
                    throw new PaymentAttemptInProgressException;
                }

                return $existing;
            }

            $commission = $this->commissionPercentage();
            $grossRounded = bcadd($gross, '0', 2);

            return Payment::create([
                'user_id' => $userId,
                'course_id' => $course->id,
                'creator_id' => $course->creator_id,
                'internal_reference' => 'CRS-'.Str::upper(Str::random(24)),
                'status' => Payment::INITIATED,
                'currency' => $currency,
                'gateway_environment' => $environment,
                'gross_amount' => $grossRounded,
                'processing_fee' => '0.00',
                'commission_percentage' => $commission,
                'commission_amount' => '0.00',
                'educator_net' => '0.00',
            ]);
        });

        if ($payment->gateway_environment !== $environment) {
            throw new PaymentAttemptInProgressException(
                'This payment attempt belongs to a different or unknown Bachs environment and must be reconciled before retrying.'
            );
        }

        $storedPayload = is_array($payment->gateway_payload) ? $payment->gateway_payload : [];
        $requestPayload = $storedPayload['checkout_request'] ?? null;

        if (is_array($requestPayload) && array_key_exists('transfer_data', $requestPayload)) {
            throw new PaymentAttemptInProgressException(
                'A checkout from the previous connected-account flow must be reconciled before it can be retried.'
            );
        }

        if (! is_array($requestPayload)) {
            $requestPayload = [
                'pricing' => [
                    'currency' => $payment->currency,
                    'amount' => (string) $payment->gross_amount,
                ],
                'reference' => $payment->internal_reference,
                'customer' => [
                    'email' => $payment->user->email,
                    'name' => $payment->user->name,
                ],
                'success_url' => route('payment.success', ['payment' => $payment->internal_reference]),
                'cancel_url' => route('payment.cancel', ['payment' => $payment->internal_reference]),
            ];

            $storedPayload['checkout_request'] = $requestPayload;
            $payment->update(['gateway_payload' => $storedPayload]);
        }

        if ($payment->gateway_checkout_id && $this->hasReusableCheckoutUrl($storedPayload)) {
            return $payment;
        }

        try {
            $checkout = $this->bachs->createCheckout(
                $requestPayload,
                'checkout-'.$payment->internal_reference
            );
        } catch (\Throwable $exception) {
            $payment->update([
                'status' => Payment::REQUIRES_VERIFICATION,
                'last_reconciliation_at' => now(),
            ]);
            throw $exception;
        }

        $checkoutId = (string) ($checkout['checkout_id'] ?? '');
        $checkoutUrl = (string) ($checkout['checkout_url'] ?? '');
        $storedPayload = array_merge($storedPayload, $checkout);
        $storedPayload['checkout_request'] = $requestPayload;
        $hasValidCheckout = $checkoutId !== '' && $this->isSecureCheckoutUrl($checkoutUrl);

        $payment->update([
            'gateway_checkout_id' => $checkoutId !== '' ? $checkoutId : $payment->gateway_checkout_id,
            'gateway_payload' => $storedPayload,
            'status' => $hasValidCheckout ? Payment::PENDING : Payment::REQUIRES_VERIFICATION,
            'expires_at' => isset($checkout['expires_at']) ? $checkout['expires_at'] : null,
        ]);

        if (! $hasValidCheckout) {
            throw new RuntimeException('Bachs returned an incomplete checkout response.');
        }

        return $payment->refresh();
    }

    public function reusableCheckoutUrl(Payment $payment): string
    {
        $payload = is_array($payment->gateway_payload) ? $payment->gateway_payload : [];
        $url = (string) ($payload['checkout_url'] ?? '');
        if (! $this->isSecureCheckoutUrl($url)) {
            throw new RuntimeException('No reusable Bachs checkout URL is available.');
        }

        return $url;
    }

    private function hasReusableCheckoutUrl(array $payload): bool
    {
        return $this->isSecureCheckoutUrl((string) ($payload['checkout_url'] ?? ''));
    }

    private function isSecureCheckoutUrl(string $url): bool
    {
        return filter_var($url, FILTER_VALIDATE_URL) !== false
            && strtolower((string) parse_url($url, PHP_URL_SCHEME)) === 'https';
    }
}
