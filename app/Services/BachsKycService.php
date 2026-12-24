<?php

namespace App\Services;

use App\Mail\PayoutDestinationAddedMail;
use App\Models\CreatorBachsAccount;
use App\Models\Creators;
use App\Models\EducatorKycSubmission;
use App\Models\EducatorPayoutProfile;
use App\Support\Countries;
use App\Support\FinancialSettings;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Authoritative Bachs Connect KYC, country, and payout-destination orchestration.
 *
 * Rules:
 * - Bachs determines identity requirements per connected account and country.
 * - Never invent a universal document list or require BVN/NIN for non-Nigerian accounts.
 * - Never silently recreate a connected account or mutate immutable Bachs settings.
 * - Never mark an educator approved based on a frontend redirect alone.
 * - Never log sensitive identity data, BVN/NIN, full bank numbers, or API secrets.
 */
class BachsKycService
{
    public function __construct(
        private readonly BachsService $bachs,
    ) {}

    /**
     * Save or update the educator's authoritative country before KYC approval.
     */
    public function selectCountry(Creators $creator, string $countryCode, ?int $actorId = null): Creators
    {
        $code = strtoupper(trim($countryCode));
        if (! Countries::isValid($code)) {
            throw new RuntimeException('Please select a valid country from the list.');
        }

        if ($creator->isKycApproved()) {
            throw new RuntimeException('Your country is locked after identity verification approval. Submit a country-change request to re-verify.');
        }

        $existingAccount = $creator->bachsAccount;
        if ($existingAccount && $existingAccount->country && strtoupper($existingAccount->country) !== $code) {
            $bachsCountry = strtoupper($existingAccount->country);
            $creator->update(['country_reconciliation_required' => true]);
            $this->audit(
                $actorId,
                'creator.country_conflict',
                Creators::class,
                $creator->id,
                ['country' => $creator->selectedCountryCode(), 'bachs_country' => $bachsCountry],
                ['attempted_country' => $code, 'country_reconciliation_required' => true],
                'Attempted country change conflicts with existing Bachs connected account country.'
            );

            throw new RuntimeException(
                "Your Bachs connected account is already registered in {$bachsCountry} and its country cannot be changed automatically. Please submit a country-change request for administrator reconciliation."
            );
        }

        $previousCountry = $creator->selectedCountryCode();
        $meta = is_array($creator->meta) ? $creator->meta : [];
        $meta['country'] = $code;

        $creator->update([
            'country' => $code,
            'meta' => $meta,
            'country_reconciliation_required' => false,
        ]);

        $this->audit(
            $actorId,
            'creator.country_selected',
            Creators::class,
            $creator->id,
            ['country' => $previousCountry],
            ['country' => $code, 'bachs_supported' => Countries::isBachsSupported($code)],
            'Educator selected authoritative KYC country'
        );

        return $creator->fresh();
    }

    /**
     * Controlled post-KYC country change request (never alters country or bypasses restrictions directly).
     */
    public function requestCountryChange(Creators $creator, string $newCountryCode, string $reason, int $actorId): Creators
    {
        $code = strtoupper(trim($newCountryCode));
        $reason = trim($reason);

        if (! Countries::isValid($code)) {
            throw new RuntimeException('Please select a valid target country.');
        }
        if ($reason === '') {
            throw new RuntimeException('Please provide a reason for your country change request.');
        }
        if ($code === $creator->selectedCountryCode()) {
            throw new RuntimeException('Your account is already set to this country.');
        }

        $before = [
            'country' => $creator->selectedCountryCode(),
            'country_change_requested_to' => $creator->country_change_requested_to,
        ];

        $creator->update([
            'country_change_requested_to' => $code,
            'country_change_reason' => $reason,
            'country_change_requested_at' => now(),
            'country_reconciliation_required' => true,
        ]);

        $this->audit(
            $actorId,
            'creator.country_change_requested',
            Creators::class,
            $creator->id,
            $before,
            ['country_change_requested_to' => $code, 'country_reconciliation_required' => true],
            $reason
        );

        return $creator->fresh();
    }

    /**
     * Ensure the educator has a Bachs connected account without recreating existing ones.
     */
    public function ensureConnectedAccount(Creators $creator, ?int $actorId = null): CreatorBachsAccount
    {
        $country = $creator->selectedCountryCode();
        if (! $country) {
            throw new RuntimeException('Please select your country in Step 1 before starting identity verification.');
        }

        if (! Countries::isBachsSupported($country)) {
            $name = Countries::name($country);
            throw new RuntimeException("Bachs identity verification and payouts are not currently available for {$name}.");
        }

        if (! $creator->isKycApproved() && ! $creator->hasConfirmedKycEmail()) {
            throw new RuntimeException('Please confirm your personal email address with the verification code before continuing to Bachs identity verification.');
        }

        $existing = CreatorBachsAccount::where('creator_id', $creator->id)->first();
        if ($existing) {
            if ($existing->country && strtoupper($existing->country) !== $country) {
                $creator->update(['country_reconciliation_required' => true]);
                throw new RuntimeException('Your Crescias country does not match your Bachs connected account country. Withdrawals are paused until reconciled.');
            }

            return $existing;
        }

        $email = trim((string) ($creator->user?->email ?: $creator->email));
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('A valid personal email address is required to create your Bachs verification account.');
        }

        $dashboard = (string) config('bachs.connect.dashboard', 'none');
        $lossesCollector = (string) config('bachs.connect.losses_collector', 'platform');
        $feesCollector = (string) config('bachs.connect.fees_collector', 'platform');
        // Bachs enforces: platform losses require platform fees.
        if ($lossesCollector === 'platform' && $feesCollector === 'bachs') {
            $feesCollector = 'platform';
        }

        // Option A (Bachs Marketplace): payout-only recipient connected account.
        // Capabilities must be an object/dict: { "<name>": { "requested": true } }.
        $payoutsOption = ['requested' => true];
        if ($country !== 'NG' && (bool) config('bachs.connect.international_payouts', true)) {
            $payoutsOption['international'] = true;
        }

        $capabilities = [
            'payouts' => $payoutsOption,
            'platform_transfers' => ['requested' => true],
        ];

        $nameParts = preg_split('/\s+/', trim((string) $creator->name), 2) ?: [];
        $firstName = trim((string) ($nameParts[0] ?? ''));
        $lastName = trim((string) ($nameParts[1] ?? ''));

        $payload = array_filter([
            'contact_email' => $email,
            'display_name' => trim((string) $creator->name) ?: null,
            'first_name' => $firstName !== '' ? $firstName : null,
            'last_name' => $lastName !== '' ? $lastName : null,
            'country' => $country,
            'entity_type' => 'individual',
            'dashboard' => $dashboard,
            'responsibilities' => [
                'losses' => ['collector' => $lossesCollector],
                'fees' => ['collector' => $feesCollector],
            ],
            'capabilities' => $capabilities,
        ], fn ($v) => $v !== null);

        $remote = $this->bachs->createConnectedAccount(
            $payload,
            'creator-bachs-acct-v3-'.$creator->id.'-'.$country
        );

        $accountId = (string) ($remote['account_id'] ?? $remote['id'] ?? '');
        if ($accountId === '') {
            throw new RuntimeException('Bachs did not return a connected account ID.');
        }

        $account = CreatorBachsAccount::create([
            'creator_id' => $creator->id,
            'account_id' => $accountId,
            'country' => strtoupper((string) ($remote['country'] ?? $country)),
            'environment' => (string) config('bachs.env', 'sandbox'),
            'status' => strtolower((string) ($remote['status'] ?? 'pending')),
            'requirements_collector' => $this->extractRequirementsCollector($remote) ?? $lossesCollector,
            'verification_status' => CreatorBachsAccount::STATUS_NOT_STARTED,
        ]);

        $this->audit(
            $actorId,
            'bachs_account.created',
            CreatorBachsAccount::class,
            $account->id,
            null,
            [
                'account_id' => $account->account_id,
                'country' => $account->country,
                'requirements_collector' => $account->requirements_collector,
            ],
            'Created Bachs connected account for educator KYC'
        );

        return $this->syncAccountStatus($creator, $remote, $actorId);
    }

    /**
     * Generate a hosted Bachs onboarding or identity verification link for the educator.
     *
     * @return array{url: string, expires_at: ?string, link_type: string}
     */
    public function createVerificationLink(
        Creators $creator,
        string $returnUrl,
        string $refreshUrl,
        ?int $actorId = null
    ): array {
        $account = $this->ensureConnectedAccount($creator, $actorId);
        $collector = $account->requirements_collector ?: 'bachs';

        if ($collector === 'platform') {
            $personId = $account->person_id;
            if (! $personId) {
                $persons = $this->bachs->listAccountPersons($account->account_id);
                $items = $persons['data'] ?? $persons['persons'] ?? [];
                if (is_array($items) && isset($items[0]['id'])) {
                    $personId = (string) $items[0]['id'];
                    $account->update(['person_id' => $personId]);
                }
            }

            if ($personId) {
                $response = $this->bachs->createPersonIdentityLink(
                    $account->account_id,
                    $personId,
                    ['return_url' => $returnUrl],
                    'identity-link-'.$account->account_id.'-'.Str::uuid()
                );

                return $this->persistVerificationLink($account, $response, 'identity_link', $actorId);
            }
        }

        // Under Bachs Marketplace (Option A), payout-only accounts cannot open
        // `type: onboarding` (refused with 400 ONBOARDING_LINK_IS_FOR_SELLERS).
        // Use `payout_destination` for payout-only accounts, and `onboarding`/`update`
        // only when the account takes payments or has Bachs-collected requirements.
        $hasOutstanding = ! empty($account->requirements_currently_due) || ! empty($account->requirements_past_due);
        $caps = is_array($account->capabilities) ? $account->capabilities : [];
        $takesPayments = collect(array_keys($caps))->contains(fn ($cap) => str_ends_with((string) $cap, '_payments'));

        if (! $takesPayments && ! $hasOutstanding) {
            $linkType = 'payout_destination';
        } else {
            $linkType = $hasOutstanding && in_array($account->verification_status, [
                CreatorBachsAccount::STATUS_ACTION_REQUIRED,
                CreatorBachsAccount::STATUS_DECLINED,
            ], true) ? 'update' : 'onboarding';
        }

        $response = $this->bachs->createAccountLink(
            $account->account_id,
            [
                'type' => $linkType,
                'return_url' => $returnUrl,
                'refresh_url' => $refreshUrl,
            ],
            'account-link-'.$account->account_id.'-'.Str::uuid()
        );

        return $this->persistVerificationLink($account, $response, $linkType, $actorId);
    }

    /**
     * Sync actual verification status, capabilities, requirements, and country from Bachs.
     * Redirects alone never approve an educator — only verified Bachs state does.
     */
    public function syncAccountStatus(
        Creators $creator,
        ?array $remote = null,
        ?int $actorId = null
    ): CreatorBachsAccount {
        $account = CreatorBachsAccount::where('creator_id', $creator->id)->first();
        if (! $account) {
            throw new RuntimeException('No Bachs connected account exists for this educator yet.');
        }

        if ($remote === null) {
            $remote = $this->bachs->retrieveConnectedAccount($account->account_id);
        }

        $beforeStatus = $account->verification_status;
        $bachsCountry = strtoupper(trim((string) ($remote['country'] ?? $account->country ?? '')));
        $collector = $this->extractRequirementsCollector($remote) ?? $account->requirements_collector;
        $capabilities = is_array($remote['capabilities'] ?? null) ? $remote['capabilities'] : ($account->capabilities ?? []);
        $requirements = is_array($remote['requirements'] ?? null) ? $remote['requirements'] : [];

        $currentlyDue = array_values(array_filter((array) ($requirements['currently_due'] ?? []), 'is_string'));
        $pastDue = array_values(array_filter((array) ($requirements['past_due'] ?? []), 'is_string'));
        $pendingVerification = array_values(array_filter((array) ($requirements['pending_verification'] ?? []), 'is_string'));
        $disabledReason = is_string($requirements['disabled_reason'] ?? null) ? $requirements['disabled_reason'] : null;

        $personId = $account->person_id;
        if (isset($remote['representative']['id']) && is_string($remote['representative']['id'])) {
            $personId = $remote['representative']['id'];
        }

        $verificationStatus = $this->resolveVerificationStatus(
            $remote,
            $currentlyDue,
            $pastDue,
            $pendingVerification,
            $disabledReason,
            $account
        );

        $remoteStatus = strtolower((string) ($remote['status'] ?? $account->status ?? 'pending'));

        DB::transaction(function () use (
            $creator,
            $account,
            $bachsCountry,
            $collector,
            $capabilities,
            $currentlyDue,
            $pastDue,
            $pendingVerification,
            $disabledReason,
            $personId,
            $verificationStatus,
            $remoteStatus,
            $beforeStatus,
            $actorId
        ) {
            $account->update([
                'country' => $bachsCountry !== '' ? $bachsCountry : $account->country,
                'status' => $remoteStatus,
                'requirements_collector' => $collector,
                'verification_status' => $verificationStatus,
                'person_id' => $personId,
                'capabilities' => $capabilities,
                'requirements_currently_due' => $currentlyDue,
                'requirements_past_due' => $pastDue,
                'requirements_pending_verification' => $pendingVerification,
                'requirements_disabled_reason' => $disabledReason,
                'last_synced_at' => now(),
                'verified_at' => $verificationStatus === CreatorBachsAccount::STATUS_APPROVED
                    ? ($account->verified_at ?? now())
                    : $account->verified_at,
            ]);

            $creatorSelected = $creator->selectedCountryCode();
            $countryMismatch = $bachsCountry !== '' && $creatorSelected !== null && $bachsCountry !== $creatorSelected;

            if ($countryMismatch) {
                $creator->update(['country_reconciliation_required' => true]);
                $this->audit(
                    $actorId,
                    'kyc.country_mismatch',
                    Creators::class,
                    $creator->id,
                    ['crescias_country' => $creatorSelected],
                    ['bachs_country' => $bachsCountry, 'country_reconciliation_required' => true],
                    'Bachs connected account country differs from Crescias country; withdrawals blocked.'
                );
            } elseif ($verificationStatus === CreatorBachsAccount::STATUS_APPROVED) {
                $verifiedCountry = $bachsCountry !== '' ? $bachsCountry : $creator->countryCode();
                $meta = is_array($creator->meta) ? $creator->meta : [];
                $meta['country'] = $verifiedCountry;
                $creator->update([
                    'country' => $verifiedCountry,
                    'meta' => $meta,
                    'country_verified_at' => $creator->country_verified_at ?? now(),
                ]);
            }

            // Mirror Bachs KYC status into educator_kyc_submissions for unified status & auditability.
            $mirroredStatus = match ($verificationStatus) {
                CreatorBachsAccount::STATUS_APPROVED => 'approved',
                CreatorBachsAccount::STATUS_DECLINED => 'rejected',
                default => 'pending',
            };

            EducatorKycSubmission::updateOrCreate(
                [
                    'creator_id' => $creator->id,
                    'provider' => 'bachs',
                    'provider_account_id' => $account->account_id,
                ],
                [
                    'status' => $mirroredStatus,
                    'legal_name' => $creator->name,
                    'country' => $bachsCountry !== '' ? $bachsCountry : $creator->countryCode(),
                    'id_type' => 'bachs_hosted',
                    'id_document_path' => 'bachs:'.$account->account_id,
                    'rejection_reason' => $verificationStatus === CreatorBachsAccount::STATUS_DECLINED
                        ? ($disabledReason ?: 'Identity verification was declined by Bachs.')
                        : null,
                    'submitted_at' => now(),
                    'reviewed_at' => in_array($mirroredStatus, ['approved', 'rejected'], true) ? now() : null,
                ]
            );

            if ($beforeStatus !== $verificationStatus) {
                $this->audit(
                    $actorId,
                    'kyc.status_synced',
                    CreatorBachsAccount::class,
                    $account->id,
                    ['verification_status' => $beforeStatus],
                    ['verification_status' => $verificationStatus, 'country_mismatch' => $countryMismatch],
                    'Synced identity verification status from Bachs'
                );
            }
        });

        return $account->fresh();
    }

    /**
     * Generate a Bachs-hosted link for setting up a payout destination (only after KYC approval).
     *
     * @return array{url: string, expires_at: ?string}
     */
    public function createPayoutDestinationLink(
        Creators $creator,
        string $returnUrl,
        string $refreshUrl,
        ?int $actorId = null
    ): array {
        $account = $this->assertReadyForPayoutDestination($creator);

        $response = $this->bachs->createAccountLink(
            $account->account_id,
            [
                'type' => 'payout_destination',
                'return_url' => $returnUrl,
                'refresh_url' => $refreshUrl,
            ],
            'payout-dest-link-'.$account->account_id.'-'.Str::uuid()
        );

        $url = (string) ($response['url'] ?? '');
        if ($url === '' || ! filter_var($url, FILTER_VALIDATE_URL)) {
            throw new RuntimeException('Bachs did not return a valid payout destination link.');
        }

        $this->audit(
            $actorId,
            'payout_destination.link_created',
            CreatorBachsAccount::class,
            $account->id,
            null,
            ['account_id' => $account->account_id],
            'Generated Bachs-hosted payout destination setup link'
        );

        return [
            'url' => $url,
            'expires_at' => $response['expires_at'] ?? null,
        ];
    }

    /**
     * Register a payout destination on the educator's Bachs connected account via API.
     * Only allowed AFTER KYC approval and within the country's permitted currencies.
     */
    public function createPayoutDestination(
        Creators $creator,
        array $input,
        ?int $actorId = null
    ): EducatorPayoutProfile {
        $account = $this->assertReadyForPayoutDestination($creator);

        $currency = strtoupper(trim((string) ($input['currency'] ?? '')));
        $allowedCurrencies = Countries::allowedCurrencies($creator->countryCode());
        if (! in_array($currency, $allowedCurrencies, true)) {
            throw new RuntimeException("Currency {$currency} is not permitted for your verified country ({$creator->countryCode()}).");
        }

        $type = (string) ($input['destination_type'] ?? 'bank_account');
        if (! in_array($type, ['bank_account', 'mobile_money', 'wire'], true)) {
            throw new RuntimeException('Unsupported payout destination type.');
        }

        $accountName = trim((string) ($input['account_name'] ?? $creator->name));
        if (FinancialSettings::strictBankNameMatch() && ! FinancialSettings::bankHolderNameMatches($creator->name, $accountName)) {
            throw new RuntimeException('The bank account holder name must match your registered educator name to prevent unauthorized payouts.');
        }

        $accountNumber = preg_replace('/\s+/', '', (string) ($input['account_number'] ?? ''));
        $last4 = strlen($accountNumber) >= 4 ? substr($accountNumber, -4) : null;

        $payload = array_filter([
            'type' => $type,
            'currency' => $currency,
            'country' => $creator->countryCode(),
            'name' => trim((string) ($input['label'] ?? '')) ?: "{$currency} payout account",
            'account_name' => $accountName,
            'bank_name' => trim((string) ($input['bank_name'] ?? '')) ?: null,
            'bank_code' => trim((string) ($input['bank_code'] ?? '')) ?: null,
            'routing_number' => trim((string) ($input['routing_number'] ?? '')) ?: null,
            'swift_code' => trim((string) ($input['swift_code'] ?? '')) ?: null,
            'account_number' => $accountNumber !== '' ? $accountNumber : null,
        ], fn ($v) => $v !== null && $v !== '');

        $remote = $this->bachs->createPayoutDestination(
            $payload,
            'payout-dest-'.$creator->id.'-'.Str::uuid(),
            $account->account_id
        );

        $coolingHours = FinancialSettings::destinationCoolingHours();
        $profile = $this->upsertPayoutDestination($creator, $account->account_id, $remote, [
            'label' => trim((string) ($input['label'] ?? '')) ?: null,
            'bank_name' => trim((string) ($input['bank_name'] ?? '')) ?: null,
            'last4' => $last4,
        ], $accountName, $coolingHours);

        $recipientEmail = $creator->personalEmail();
        if ($recipientEmail !== '' && filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            Mail::to($recipientEmail)->send(new PayoutDestinationAddedMail($profile, $creator->name, $coolingHours));
        }

        // Never log full bank account numbers!
        $this->audit(
            $actorId,
            'payout_destination.created',
            EducatorPayoutProfile::class,
            $profile->id,
            null,
            [
                'currency' => $profile->currency,
                'country' => $profile->country,
                'status' => $profile->status,
                'is_usable' => $profile->is_usable,
                'last4' => $last4,
            ],
            'Created payout destination via Bachs'
        );

        return $profile;
    }

    /**
     * Refresh all payout destinations for an educator from Bachs.
     */
    public function syncPayoutDestinations(Creators $creator): int
    {
        $account = $creator->bachsAccount;
        if (! $account) {
            return 0;
        }

        $response = $this->bachs->listPayoutDestinations($account->account_id);
        $items = $response['data'] ?? $response['destinations'] ?? [];
        if (! is_array($items)) {
            return 0;
        }

        $count = 0;
        foreach ($items as $item) {
            if (is_array($item) && ! empty($item['id'] ?? $item['destination_id'] ?? null)) {
                $this->upsertPayoutDestination($creator, $account->account_id, $item);
                $count++;
            }
        }

        return $count;
    }

    /**
     * Sync a single payout destination from a Bachs webhook payload.
     */
    public function syncPayoutDestinationFromWebhook(array $data, ?string $accountId = null): ?EducatorPayoutProfile
    {
        $destinationId = (string) ($data['destination_id'] ?? $data['id'] ?? '');
        if ($destinationId === '') {
            return null;
        }

        $existing = EducatorPayoutProfile::where('gateway_destination_id', $destinationId)->first();
        $creator = $existing?->creator;

        if (! $creator && $accountId) {
            $bachsAccount = CreatorBachsAccount::where('account_id', $accountId)->first();
            $creator = $bachsAccount?->creator;
        }

        if (! $creator) {
            return null;
        }

        return $this->upsertPayoutDestination($creator, $accountId ?: $existing?->bachs_account_id, $data);
    }

    private function assertReadyForPayoutDestination(Creators $creator): CreatorBachsAccount
    {
        if ($creator->hasCountryMismatch()) {
            throw new RuntimeException('Your country requires reconciliation before adding a payout destination.');
        }

        $account = $creator->bachsAccount;
        if (! $account || ! $creator->isKycApproved()) {
            throw new RuntimeException('Complete and receive approval for identity verification before adding a payout destination.');
        }

        return $account;
    }

    private function upsertPayoutDestination(
        Creators $creator,
        ?string $bachsAccountId,
        array $remote,
        array $extraMeta = [],
        ?string $accountHolderName = null,
        ?int $coolingHours = null
    ): EducatorPayoutProfile {
        $destinationId = (string) ($remote['destination_id'] ?? $remote['id'] ?? '');
        if ($destinationId === '') {
            throw new RuntimeException('Bachs did not return a payout destination ID.');
        }

        $status = strtolower((string) ($remote['status'] ?? 'pending'));
        $remoteUsable = (bool) ($remote['is_usable'] ?? ($status === 'approved' || $status === 'active'));
        $currency = strtoupper((string) ($remote['currency'] ?? 'USD'));
        $country = strtoupper((string) ($remote['country'] ?? $creator->countryCode()));
        $type = (string) ($remote['type'] ?? 'bank_account');
        $statusReason = is_string($remote['status_reason'] ?? null)
            ? $remote['status_reason']
            : (is_string($remote['failure_reason'] ?? null) ? $remote['failure_reason'] : null);

        $existing = EducatorPayoutProfile::where('gateway_destination_id', $destinationId)->first();
        $resolvedHolderName = $accountHolderName
            ?: (is_string($remote['account_name'] ?? null) ? trim($remote['account_name']) : $existing?->account_holder_name);

        // Enforce bank account holder name matching against the educator's registered name
        // whenever Bachs returns an account_name (via hosted page, webhook, or sync).
        $nameMatched = true;
        if (FinancialSettings::strictBankNameMatch() && $resolvedHolderName !== null && $resolvedHolderName !== '') {
            $nameMatched = FinancialSettings::bankHolderNameMatches($creator->name, $resolvedHolderName);
            if (! $nameMatched) {
                $status = 'name_mismatch_review';
                $statusReason = 'The bank account holder name returned by Bachs does not match your registered educator name. Primary admin review is required before withdrawals can use this destination.';
            }
        }

        $isApprovedAndMatched = $nameMatched && $remoteUsable && in_array($status, ['approved', 'active', 'verified'], true);
        $effectiveCoolingHours = $coolingHours ?? FinancialSettings::destinationCoolingHours();

        // Start the 48-hour cooling clock once the destination is approved AND name-matched.
        $availableAt = $existing?->available_for_withdrawal_at;
        if ($isApprovedAndMatched && $availableAt === null && $effectiveCoolingHours > 0 && ! $existing?->is_usable) {
            $availableAt = now()->addHours($effectiveCoolingHours);
        }

        $metadata = array_filter(array_merge(
            is_array($existing?->destination_metadata) ? $existing->destination_metadata : [],
            [
                'bank_name' => $remote['bank_name'] ?? null,
                'label' => $remote['name'] ?? $remote['label'] ?? null,
                'last4' => $remote['last4'] ?? null,
            ],
            $extraMeta
        ), fn ($v) => $v !== null && $v !== '');

        $profile = EducatorPayoutProfile::updateOrCreate(
            ['gateway_destination_id' => $destinationId],
            [
                'creator_id' => $creator->id,
                'bachs_account_id' => $bachsAccountId,
                'currency' => $currency,
                'country' => $country,
                'destination_type' => $type,
                'account_holder_name' => $resolvedHolderName,
                'status' => $status,
                'status_reason' => $statusReason,
                'is_usable' => $isApprovedAndMatched,
                'destination_metadata' => $metadata,
                'approved_at' => $isApprovedAndMatched ? ($existing?->approved_at ?? now()) : null,
                'available_for_withdrawal_at' => $availableAt,
                'last_synced_at' => now(),
            ]
        );

        // Send security alert email when a brand-new destination arrives from Bachs hosted flow / webhook.
        if (! $existing && $accountHolderName === null) {
            $recipientEmail = $creator->personalEmail();
            if ($recipientEmail !== '' && filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
                Mail::to($recipientEmail)->send(new PayoutDestinationAddedMail($profile, $creator->name, $effectiveCoolingHours));
            }
        }

        return $profile;
    }

    /**
     * @return array{url: string, expires_at: ?string, link_type: string}
     */
    private function persistVerificationLink(
        CreatorBachsAccount $account,
        array $response,
        string $linkType,
        ?int $actorId
    ): array {
        $url = (string) ($response['url'] ?? '');
        if ($url === '' || ! filter_var($url, FILTER_VALIDATE_URL)) {
            throw new RuntimeException('Bachs did not return a valid verification URL.');
        }

        $expiresAt = null;
        if (! empty($response['expires_at'])) {
            $expiresAt = is_numeric($response['expires_at'])
                ? Carbon::createFromTimestamp((int) $response['expires_at'])
                : Carbon::parse((string) $response['expires_at']);
        }

        $nextStatus = in_array($account->verification_status, [
            CreatorBachsAccount::STATUS_NOT_STARTED,
            CreatorBachsAccount::STATUS_EXPIRED,
        ], true)
            ? CreatorBachsAccount::STATUS_WAITING_FOR_YOU
            : $account->verification_status;

        $account->update([
            'onboarding_url' => $url,
            'onboarding_url_expires_at' => $expiresAt,
            'verification_status' => $nextStatus,
        ]);

        $this->audit(
            $actorId,
            'kyc.verification_link_created',
            CreatorBachsAccount::class,
            $account->id,
            null,
            ['link_type' => $linkType, 'expires_at' => $expiresAt?->toIso8601String()],
            'Generated Bachs hosted verification link'
        );

        return [
            'url' => $url,
            'expires_at' => $expiresAt?->toIso8601String(),
            'link_type' => $linkType,
        ];
    }

    private function extractRequirementsCollector(array $remote): ?string
    {
        $collector = $remote['responsibilities']['requirements']['collector']
            ?? $remote['requirements_collector']
            ?? null;

        if (! is_string($collector)) {
            return null;
        }

        $collector = strtolower(trim($collector));

        return in_array($collector, ['bachs', 'platform'], true) ? $collector : null;
    }

    private function resolveVerificationStatus(
        array $remote,
        array $currentlyDue,
        array $pastDue,
        array $pendingVerification,
        ?string $disabledReason,
        CreatorBachsAccount $account
    ): string {
        $explicit = strtolower((string) (
            $remote['verification_status']
            ?? $remote['identity_check']['status']
            ?? $remote['identity_verification']['status']
            ?? $remote['verification']['status']
            ?? ''
        ));
        $accountStatus = strtolower((string) ($remote['status'] ?? ''));

        if (in_array($explicit, ['declined', 'rejected', 'failed'], true)
            || in_array($accountStatus, ['rejected', 'declined', 'disabled'], true)
            || ($disabledReason !== null && str_contains(strtolower($disabledReason), 'rejected'))) {
            return CreatorBachsAccount::STATUS_DECLINED;
        }

        if (in_array($explicit, ['expired', 'id_expired'], true) || $accountStatus === 'expired') {
            return CreatorBachsAccount::STATUS_EXPIRED;
        }

        $payoutCap = $remote['capabilities']['payouts'] ?? null;
        $enabledCaps = is_array($remote['enabled_capabilities'] ?? null) ? $remote['enabled_capabilities'] : [];
        $payoutActive = in_array('payouts', $enabledCaps, true)
            || (is_string($payoutCap) && in_array(strtolower($payoutCap), ['active', 'enabled'], true))
            || (is_array($payoutCap) && in_array(strtolower((string) ($payoutCap['status'] ?? '')), ['active', 'enabled'], true));

        $chargesOrPayoutsEnabled = (bool) ($remote['payouts_enabled'] ?? false) || $payoutActive;
        $noOpenRequirements = empty($currentlyDue) && empty($pastDue) && empty($pendingVerification);

        if (in_array($explicit, ['verified', 'approved'], true)
            || (in_array($accountStatus, ['active', 'verified', 'approved'], true) && $noOpenRequirements)
            || ($chargesOrPayoutsEnabled && $noOpenRequirements && $disabledReason === null)) {
            return CreatorBachsAccount::STATUS_APPROVED;
        }

        if (! empty($pendingVerification) || in_array($explicit, ['pending', 'in_review', 'under_review', 'submitted'], true)) {
            return CreatorBachsAccount::STATUS_IN_REVIEW;
        }

        if (! empty($pastDue) || ! empty($currentlyDue) || $disabledReason !== null || $explicit === 'not_finished') {
            return CreatorBachsAccount::STATUS_ACTION_REQUIRED;
        }

        if ($explicit === 'waiting_on_person') {
            return CreatorBachsAccount::STATUS_WAITING_FOR_YOU;
        }

        if ($account->onboarding_url && $account->onboarding_url_expires_at?->isPast()) {
            return CreatorBachsAccount::STATUS_EXPIRED;
        }

        if ($account->onboarding_url) {
            return CreatorBachsAccount::STATUS_WAITING_FOR_YOU;
        }

        return CreatorBachsAccount::STATUS_NOT_STARTED;
    }

    private function audit(
        ?int $actorId,
        string $action,
        string $subjectType,
        int $subjectId,
        ?array $before,
        array $after,
        string $reason
    ): void {
        DB::table('financial_audit_logs')->insert([
            'actor_id' => $actorId,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'before' => $before !== null ? json_encode($before) : null,
            'after' => json_encode($after),
            'reason' => $reason,
            'ip_address' => app()->runningInConsole() ? null : request()?->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
