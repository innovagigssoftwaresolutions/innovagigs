<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;

class BachsService
{
    public function client(array $headers = []): PendingRequest
    {
        $key = (string) config('bachs.api_key');
        $env = (string) config('bachs.env');

        if ($key === '') {
            throw new RuntimeException('Bachs API credentials are not configured.');
        }

        if ($env === 'sandbox' && ! str_starts_with($key, 'sk_sandbox_')) {
            throw new RuntimeException('A live Bachs key cannot be used while BACHS_ENV=sandbox.');
        }

        if ($env === 'live' && ! str_starts_with($key, 'sk_live_')) {
            throw new RuntimeException('A sandbox Bachs key cannot be used while BACHS_ENV=live.');
        }

        if (! filter_var(config('bachs.base_url'), FILTER_VALIDATE_URL)) {
            throw new InvalidArgumentException('BACHS_BASE_URL must be a valid URL.');
        }

        return Http::acceptJson()
            ->withHeaders(array_merge([
                'Authorization' => 'Bearer '.$key,
                'Accept' => 'application/json',
            ], $headers))
            ->timeout(config('bachs.request_timeout'))
            ->connectTimeout(config('bachs.connect_timeout'));
    }

    public function createCheckout(array $payload, string $idempotencyKey)
    {
        $response = $this->client([
            'Content-Type' => 'application/json',
            'Idempotency-Key' => $idempotencyKey,
        ])->post(rtrim(config('bachs.base_url'), '/').'/v1/checkout-sessions', $payload);

        if (! $response->successful()) {
            $this->logFailure('checkout_sessions.create', $response);
            throw new RuntimeException('Bachs could not create a checkout session.');
        }

        $result = $response->json();
        if (! is_array($result)) {
            throw new RuntimeException('Bachs returned an invalid checkout response.');
        }

        return $result;
    }

    public function retrieveCheckout(string $checkoutId)
    {
        $response = $this->client()->get(
            rtrim(config('bachs.base_url'), '/').'/v1/checkout-sessions/'.rawurlencode($checkoutId)
        );

        if (! $response->successful()) {
            $this->logFailure('checkout_sessions.retrieve', $response);
            throw new RuntimeException('Bachs could not retrieve the checkout session.');
        }

        $result = $response->json();
        if (! is_array($result)) {
            throw new RuntimeException('Bachs returned an invalid checkout response.');
        }

        return $result;
    }

    public function retrieveBalances(): array
    {
        $response = $this->client()->get(rtrim(config('bachs.base_url'), '/').'/v1/balances');

        if (! $response->successful()) {
            $this->logFailure('balances.retrieve', $response);
            throw new RuntimeException('Bachs could not retrieve account balances.');
        }

        $result = $response->json();
        if (! is_array($result) || ! is_array($result['balances'] ?? null)) {
            throw new RuntimeException('Bachs returned an invalid balances response.');
        }

        return $result;
    }

    public function verifyWebhook(string $rawBody, ?string $timestamp, ?string $signatureV2, ?string $legacySignature): bool
    {
        $secret = (string) config('bachs.webhook_secret');
        if ($secret === '' || $timestamp === null || ! ctype_digit($timestamp)) {
            return false;
        }

        if (abs(time() - (int) $timestamp) > 300) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$rawBody, $secret);
        $validV2 = false;

        if ($signatureV2) {
            $v2Timestamp = null;
            foreach (explode(',', $signatureV2) as $part) {
                $part = trim($part);
                if (str_starts_with($part, 't=')) {
                    $v2Timestamp = substr($part, 2);
                } elseif (str_starts_with($part, 'v1=')) {
                    $signature = substr($part, 3);
                    if ($v2Timestamp === $timestamp && hash_equals($expected, $signature)) {
                        $validV2 = true;
                    }
                }
            }
        }

        $validLegacy = $legacySignature !== null
            && hash_equals($expected, $legacySignature);

        return $validV2 || $validLegacy;
    }

    public function createConnectedAccount(array $payload, string $idempotencyKey)
    {
        $response = $this->client([
            'Content-Type' => 'application/json',
            'Idempotency-Key' => $idempotencyKey,
        ])->post(rtrim(config('bachs.base_url'), '/').'/v1/accounts', $payload);

        if (! $response->successful()) {
            $this->logFailure('connected_accounts.create', $response);
            throw new RuntimeException('Bachs could not create the connected account.');
        }

        $result = $response->json();
        if (! is_array($result)) {
            throw new RuntimeException('Bachs returned an invalid connected-account response.');
        }

        return $result;
    }

    public function createPayout(array $payload, string $idempotencyKey)
    {
        $response = $this->client([
            'Content-Type' => 'application/json',
            'Idempotency-Key' => $idempotencyKey,
        ])->post(rtrim(config('bachs.base_url'), '/').'/v1/payouts', $payload);

        if (! $response->successful()) {
            $this->logFailure('payouts.create', $response);
            throw new RuntimeException('Bachs could not create the payout.');
        }

        $result = $response->json();
        if (! is_array($result)) {
            throw new RuntimeException('Bachs returned an invalid payout response.');
        }

        return $result;
    }

    public function retrievePayout(string $payoutId)
    {
        $response = $this->client()->get(
            rtrim(config('bachs.base_url'), '/').'/v1/payouts/'.rawurlencode($payoutId)
        );

        if (! $response->successful()) {
            $this->logFailure('payouts.retrieve', $response);
            throw new RuntimeException('Bachs could not retrieve the payout.');
        }

        $result = $response->json();
        if (! is_array($result)) {
            throw new RuntimeException('Bachs returned an invalid payout response.');
        }

        return $result;
    }

    private function logFailure(string $operation, Response $response): void
    {
        $context = [
            'operation' => $operation,
            'http_status' => $response->status(),
            'provider_error_code' => $this->safeProviderToken($response->json('error_code')),
        ];
        $errors = $response->json('errors');
        if (! is_array($errors)) {
            $errors = $response->json('details.errors');
        }

        if (is_array($errors)) {
            $context['validation_errors'] = collect($errors)
                ->filter(fn ($error) => is_array($error))
                ->map(function (array $error) {
                    return array_filter([
                        'field' => $this->safeProviderToken($error['field'] ?? null),
                        'type' => $this->safeProviderToken($error['type'] ?? null),
                        'code' => $this->safeProviderToken($error['code'] ?? null),
                    ], fn ($value) => $value !== null);
                })
                ->filter()
                ->take(10)
                ->values()
                ->all();
        }

        Log::warning('Bachs API request was rejected.', $context);
    }

    private function safeProviderToken(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = substr($value, 0, 80);

        return preg_match('/^[A-Za-z0-9_.\[\]-]+$/', $value) === 1 ? $value : null;
    }
}
