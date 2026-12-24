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

    public function createConnectedAccount(array $payload, string $idempotencyKey): array
    {
        $response = $this->client([
            'Content-Type' => 'application/json',
            'Idempotency-Key' => $idempotencyKey,
        ])->post(rtrim(config('bachs.base_url'), '/').'/v1/accounts', $payload);

        if (! $response->successful()) {
            $this->logFailure('connected_accounts.create', $response);
            $errorCode = $this->safeProviderToken($response->json('error_code'));
            if ($errorCode === 'email_not_persons_own') {
                throw new RuntimeException('Our payment partner requires a personal email address (not a Crescias company or team email). Please update your email in Profile settings to a personal email and try again.');
            }
            throw new RuntimeException('Bachs could not create the connected account.');
        }

        $result = $response->json();
        if (! is_array($result)) {
            throw new RuntimeException('Bachs returned an invalid connected-account response.');
        }

        return $result;
    }

    public function retrieveConnectedAccount(string $accountId): array
    {
        $response = $this->client()->get(
            rtrim(config('bachs.base_url'), '/').'/v1/accounts/'.rawurlencode($accountId)
        );

        if (! $response->successful()) {
            $this->logFailure('connected_accounts.retrieve', $response);
            throw new RuntimeException('Bachs could not retrieve the connected account.');
        }

        $result = $response->json();
        if (! is_array($result)) {
            throw new RuntimeException('Bachs returned an invalid connected-account response.');
        }

        return $result;
    }

    public function updateConnectedAccount(string $accountId, array $payload, string $idempotencyKey): array
    {
        $response = $this->client([
            'Content-Type' => 'application/json',
            'Idempotency-Key' => $idempotencyKey,
        ])->post(
            rtrim(config('bachs.base_url'), '/').'/v1/accounts/'.rawurlencode($accountId),
            $payload
        );

        if (! $response->successful()) {
            $this->logFailure('connected_accounts.update', $response);
            throw new RuntimeException('Bachs could not update the connected account.');
        }

        $result = $response->json();
        if (! is_array($result)) {
            throw new RuntimeException('Bachs returned an invalid connected-account response.');
        }

        return $result;
    }

    public function createAccountLink(string $accountId, array $payload, string $idempotencyKey): array
    {
        $response = $this->client([
            'Content-Type' => 'application/json',
            'Idempotency-Key' => $idempotencyKey,
        ])->post(
            rtrim(config('bachs.base_url'), '/').'/v1/accounts/'.rawurlencode($accountId).'/account-links',
            $payload
        );

        if (! $response->successful()) {
            $this->logFailure('account_links.create', $response);
            throw new RuntimeException('Bachs could not create a verification link.');
        }

        $result = $response->json();
        if (! is_array($result)) {
            throw new RuntimeException('Bachs returned an invalid account link response.');
        }

        return $result;
    }

    public function listAccountPersons(string $accountId): array
    {
        $response = $this->client()->get(
            rtrim(config('bachs.base_url'), '/').'/v1/accounts/'.rawurlencode($accountId).'/persons'
        );

        if (! $response->successful()) {
            $this->logFailure('account_persons.list', $response);
            throw new RuntimeException('Bachs could not retrieve account persons.');
        }

        $result = $response->json();
        if (! is_array($result)) {
            throw new RuntimeException('Bachs returned an invalid persons response.');
        }

        return $result;
    }

    public function createPersonIdentityLink(string $accountId, string $personId, array $payload, string $idempotencyKey): array
    {
        $response = $this->client([
            'Content-Type' => 'application/json',
            'Idempotency-Key' => $idempotencyKey,
        ])->post(
            rtrim(config('bachs.base_url'), '/').'/v1/accounts/'.rawurlencode($accountId).'/persons/'.rawurlencode($personId).'/identity_link',
            $payload
        );

        if (! $response->successful()) {
            $this->logFailure('identity_links.create', $response);
            throw new RuntimeException('Bachs could not create an identity verification link.');
        }

        $result = $response->json();
        if (! is_array($result)) {
            throw new RuntimeException('Bachs returned an invalid identity link response.');
        }

        return $result;
    }

    public function createPayoutDestination(array $payload, string $idempotencyKey, ?string $connectedAccountId = null): array
    {
        $headers = [
            'Content-Type' => 'application/json',
            'Idempotency-Key' => $idempotencyKey,
        ];
        if ($connectedAccountId !== null && $connectedAccountId !== '') {
            $headers['X-Account-Id'] = $connectedAccountId;
        }

        $response = $this->client($headers)->post(
            rtrim(config('bachs.base_url'), '/').'/v1/payouts/destinations',
            $payload
        );

        if (! $response->successful()) {
            $this->logFailure('payout_destinations.create', $response);
            throw new RuntimeException('Bachs could not create the payout destination.');
        }

        $result = $response->json();
        if (! is_array($result)) {
            throw new RuntimeException('Bachs returned an invalid payout destination response.');
        }

        return $result;
    }

    public function retrievePayoutDestination(string $destinationId, ?string $connectedAccountId = null): array
    {
        $headers = [];
        if ($connectedAccountId !== null && $connectedAccountId !== '') {
            $headers['X-Account-Id'] = $connectedAccountId;
        }

        $response = $this->client($headers)->get(
            rtrim(config('bachs.base_url'), '/').'/v1/payouts/destinations/'.rawurlencode($destinationId)
        );

        if (! $response->successful()) {
            $this->logFailure('payout_destinations.retrieve', $response);
            throw new RuntimeException('Bachs could not retrieve the payout destination.');
        }

        $result = $response->json();
        if (! is_array($result)) {
            throw new RuntimeException('Bachs returned an invalid payout destination response.');
        }

        return $result;
    }

    public function listPayoutDestinations(?string $connectedAccountId = null): array
    {
        $headers = [];
        if ($connectedAccountId !== null && $connectedAccountId !== '') {
            $headers['X-Account-Id'] = $connectedAccountId;
        }

        $response = $this->client($headers)->get(
            rtrim(config('bachs.base_url'), '/').'/v1/payouts/destinations'
        );

        if (! $response->successful()) {
            $this->logFailure('payout_destinations.list', $response);
            throw new RuntimeException('Bachs could not list payout destinations.');
        }

        $result = $response->json();
        if (! is_array($result)) {
            throw new RuntimeException('Bachs returned an invalid payout destinations response.');
        }

        return $result;
    }

    public function findPayoutByReference(string $reference, ?string $connectedAccountId = null): ?array
    {
        $headers = [];
        if ($connectedAccountId !== null && $connectedAccountId !== '') {
            $headers['X-Account-Id'] = $connectedAccountId;
        }

        $response = $this->client($headers)->get(
            rtrim(config('bachs.base_url'), '/').'/v1/payouts',
            ['reference' => $reference]
        );

        if (! $response->successful()) {
            $this->logFailure('payouts.find_by_reference', $response);
            throw new RuntimeException('Bachs could not look up the payout by reference.');
        }

        $result = $response->json();
        if (! is_array($result)) {
            return null;
        }

        $items = $result['data'] ?? $result['payouts'] ?? (isset($result['id']) || isset($result['payout_id']) ? [$result] : []);
        if (! is_array($items)) {
            return null;
        }

        foreach ($items as $item) {
            if (is_array($item) && (string) ($item['reference'] ?? '') === $reference) {
                return $item;
            }
        }

        return null;
    }

    public function resolveBankAccount(string $accountNumber, string $bankCode): array
    {
        $response = $this->client([
            'Content-Type' => 'application/json',
        ])->post(rtrim(config('bachs.base_url'), '/').'/v1/misc/bank-accounts/resolve', [
            'account_number' => $accountNumber,
            'bank_code' => $bankCode,
        ]);

        if (! $response->successful()) {
            $this->logFailure('bank_accounts.resolve', $response);
            throw new RuntimeException('Could not verify the bank account details with Bachs.');
        }

        $result = $response->json();
        if (! is_array($result)) {
            throw new RuntimeException('Bachs returned an invalid bank account resolution response.');
        }

        return $result;
    }

    public function createTransfer(array $payload, string $idempotencyKey, ?string $connectedAccountId = null): array
    {
        $headers = [
            'Content-Type' => 'application/json',
            'Idempotency-Key' => $idempotencyKey,
        ];
        if ($connectedAccountId !== null && $connectedAccountId !== '') {
            $headers['X-Account-Id'] = $connectedAccountId;
        }

        $response = $this->client($headers)->post(
            rtrim(config('bachs.base_url'), '/').'/v1/transfers',
            $payload
        );

        if (! $response->successful()) {
            $this->logFailure('transfers.create', $response);
            throw new RuntimeException('Bachs could not transfer funds to the educator connected account.');
        }

        $result = $response->json();
        if (! is_array($result)) {
            throw new RuntimeException('Bachs returned an invalid transfer response.');
        }

        return $result;
    }

    public function createPayout(array $payload, string $idempotencyKey, ?string $connectedAccountId = null)
    {
        $headers = [
            'Content-Type' => 'application/json',
            'Idempotency-Key' => $idempotencyKey,
        ];
        if ($connectedAccountId !== null && $connectedAccountId !== '') {
            $headers['X-Account-Id'] = $connectedAccountId;
        }

        $response = $this->client($headers)->post(
            rtrim(config('bachs.base_url'), '/').'/v1/payouts',
            $payload
        );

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

    public function retrievePayout(string $payoutId, ?string $connectedAccountId = null)
    {
        $headers = [];
        if ($connectedAccountId !== null && $connectedAccountId !== '') {
            $headers['X-Account-Id'] = $connectedAccountId;
        }

        $response = $this->client($headers)->get(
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
