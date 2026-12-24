<?php

namespace App\Livewire\Creator;

use App\Models\CreatorBachsAccount;
use App\Models\EducatorPayoutProfile;
use App\Services\BachsKycService;
use App\Services\KycEmailVerificationService;
use App\Support\Countries;
use Illuminate\Validation\Rule;
use Livewire\Component;
use RuntimeException;

class Kyc extends Component
{
    use ResolvesCreator;

    // Step 1: Authoritative country selection (clean dropdown, never preselected)
    public string $selectedCountry = '';
    public bool $editingCountry = false;

    // Step 2: Personal email OTP confirmation
    public string $emailOtpCode = '';
    public bool $emailOtpSent = false;

    // Controlled post-KYC country change request
    public bool $showCountryChangeForm = false;
    public string $requestedCountry = '';
    public string $countryChangeReason = '';

    // Step 3: Hosted verification link state
    public ?string $activeVerificationUrl = null;
    public ?string $activePayoutLinkUrl = null;

    // Step 5: Payout destination form (only active after Bachs KYC approval)
    public string $payoutCurrency = 'USD';
    public string $destinationType = 'bank_account';
    public string $accountName = '';
    public string $bankName = '';
    public string $bankCode = '';
    public string $routingNumber = '';
    public string $swiftCode = '';
    public string $accountNumber = '';
    public string $accountLabel = '';

    public function mount(BachsKycService $kycService): void
    {
        $creator = $this->creatorProfile();
        $this->selectedCountry = $creator->selectedCountryCode() ?? '';
        $this->accountName = $creator->name;
        $this->payoutCurrency = $this->selectedCountry === 'NG' ? 'NGN' : 'USD';

        // When returning from Bachs, automatically sync BOTH account status and payout destinations.
        if (request()->boolean('returned') && $creator->bachsAccount) {
            try {
                $kycService->syncAccountStatus($creator, null, auth()->id());
                $kycService->syncPayoutDestinations($creator);
                $this->forgetResolvedCreator();
                session()->flash('kyc_status', 'Your payout setup status has been refreshed.');
            } catch (RuntimeException $e) {
                $this->addError('bachs', 'Could not check your payout status right now. Please try again in a moment.');
            }
        }
    }

    public function saveCountry(BachsKycService $kycService): void
    {
        $creator = $this->creatorProfile();

        $this->validate([
            'selectedCountry' => ['required', 'string', 'size:2'],
        ], [
            'selectedCountry.required' => 'Please select your country before continuing.',
        ]);

        try {
            $creator = $kycService->selectCountry($creator, $this->selectedCountry, auth()->id());
            $this->forgetResolvedCreator();
            $this->selectedCountry = $creator->selectedCountryCode() ?? '';
            $this->editingCountry = false;
            $this->payoutCurrency = $this->selectedCountry === 'NG' ? 'NGN' : 'USD';
            session()->flash('country_status', 'Country saved: '.Countries::name($this->selectedCountry).' ('.$this->selectedCountry.').');
        } catch (RuntimeException $e) {
            $this->addError('selectedCountry', $e->getMessage());
        }
    }

    public function sendEmailOtp(KycEmailVerificationService $emailVerification): void
    {
        $creator = $this->creatorProfile();

        if (! $creator->selectedCountryCode()) {
            $this->addError('emailOtp', 'Please select and save your country in Step 1 first.');
            return;
        }

        try {
            $emailVerification->sendOtp($creator);
            $this->emailOtpSent = true;
            session()->flash('email_otp_status', 'A 6-digit verification code has been sent to your registered email address. It expires in '.KycEmailVerificationService::OTP_TTL_MINUTES.' minutes.');
        } catch (RuntimeException $e) {
            $this->addError('emailOtp', $e->getMessage());
        }
    }

    public function verifyEmailOtp(KycEmailVerificationService $emailVerification): void
    {
        $creator = $this->creatorProfile();

        $this->validate([
            'emailOtpCode' => ['required', 'regex:/^\d{6}$/'],
        ], [
            'emailOtpCode.required' => 'Enter the 6-digit verification code sent to your email.',
            'emailOtpCode.regex' => 'Enter a valid 6-digit verification code.',
        ]);

        try {
            $emailVerification->verifyOtp($creator, $this->emailOtpCode, auth()->id());
            $this->forgetResolvedCreator();
            $this->emailOtpCode = '';
            $this->emailOtpSent = false;
            session()->flash('email_otp_status', 'Your email is confirmed. You can now set up your payout bank account below.');
        } catch (RuntimeException $e) {
            $this->addError('emailOtpCode', $e->getMessage());
        }
    }

    public function submitCountryChangeRequest(BachsKycService $kycService): void
    {
        $creator = $this->creatorProfile();

        $this->validate([
            'requestedCountry' => ['required', 'string', 'size:2'],
            'countryChangeReason' => ['required', 'string', 'min:10', 'max:500'],
        ]);

        try {
            $kycService->requestCountryChange($creator, $this->requestedCountry, $this->countryChangeReason, auth()->id());
            $this->showCountryChangeForm = false;
            $this->requestedCountry = '';
            $this->countryChangeReason = '';
            session()->flash('country_status', 'Country-change and re-verification request submitted. Withdrawals are paused while an administrator reconciles your account.');
        } catch (RuntimeException $e) {
            $this->addError('requestedCountry', $e->getMessage());
        }
    }

    public function startVerification(BachsKycService $kycService)
    {
        $creator = $this->creatorProfile(fresh: true);

        try {
            $link = $kycService->createVerificationLink(
                $creator,
                route('creator.kyc', ['returned' => 1]),
                route('creator.kyc', ['refresh' => 1]),
                auth()->id()
            );

            $this->forgetResolvedCreator();
            $this->activeVerificationUrl = $link['url'];

            // One click takes the educator straight to Bachs (no second button press).
            return $this->redirect($link['url']);
        } catch (RuntimeException $e) {
            $this->addError('bachs', $e->getMessage());
            return null;
        }
    }

    public function refreshStatus(BachsKycService $kycService): void
    {
        $creator = $this->creatorProfile(fresh: true);

        try {
            $account = $kycService->syncAccountStatus($creator, null, auth()->id());
            $kycService->syncPayoutDestinations($creator);
            $this->forgetResolvedCreator();
            session()->flash('kyc_status', 'Status updated: '.$account->statusLabel().'.');
        } catch (RuntimeException $e) {
            $this->addError('bachs', $e->getMessage());
        }
    }

    public function openHostedPayoutSetup(BachsKycService $kycService)
    {
        $creator = $this->creatorProfile(fresh: true);

        try {
            $link = $kycService->createPayoutDestinationLink(
                $creator,
                route('creator.kyc', ['returned' => 1]),
                route('creator.kyc'),
                auth()->id()
            );

            $this->activePayoutLinkUrl = $link['url'];

            // One click takes the educator straight to Bachs.
            return $this->redirect($link['url']);
        } catch (RuntimeException $e) {
            $this->addError('bachs', $e->getMessage());
            $this->addError('payout', $e->getMessage());
            return null;
        }
    }

    public function addPayoutDestination(BachsKycService $kycService): void
    {
        $creator = $this->creatorProfile();

        if (! $creator->isKycApproved()) {
            $this->addError('payout', 'Complete and receive approval for identity verification before adding a payout destination.');
            return;
        }

        $allowedCurrencies = Countries::allowedCurrencies($creator->countryCode());
        if (empty($allowedCurrencies)) {
            $this->addError('payout', 'Payout destinations are not currently supported for your selected country.');
            return;
        }

        $validated = $this->validate([
            'payoutCurrency' => ['required', Rule::in($allowedCurrencies)],
            'destinationType' => ['required', Rule::in(['bank_account', 'mobile_money', 'wire'])],
            'accountName' => ['required', 'string', 'max:150'],
            'bankName' => ['required', 'string', 'max:120'],
            'accountNumber' => ['required', 'string', 'min:4', 'max:40'],
            'bankCode' => [$this->payoutCurrency === 'NGN' ? 'required' : 'nullable', 'string', 'max:30'],
            'routingNumber' => ['nullable', 'string', 'max:30'],
            'swiftCode' => ['nullable', 'string', 'max:30'],
            'accountLabel' => ['nullable', 'string', 'max:120'],
        ]);

        try {
            $profile = $kycService->createPayoutDestination($creator, [
                'currency' => $validated['payoutCurrency'],
                'destination_type' => $validated['destinationType'],
                'account_name' => $validated['accountName'],
                'bank_name' => $validated['bankName'],
                'account_number' => $validated['accountNumber'],
                'bank_code' => $validated['bankCode'],
                'routing_number' => $validated['routingNumber'],
                'swift_code' => $validated['swiftCode'],
                'label' => $validated['accountLabel'],
            ], auth()->id());

            $this->accountNumber = '';
            $this->bankCode = '';
            $this->routingNumber = '';
            $this->swiftCode = '';
            $this->accountLabel = '';

            $message = $profile->is_usable
                ? 'Payout destination verified and approved by Bachs. You can now use it for withdrawals.'
                : 'Payout destination submitted to Bachs (status: '.strtoupper($profile->status).'). Withdrawals will unlock once Bachs approves it.';

            session()->flash('payout_status', $message);
        } catch (RuntimeException $e) {
            $this->addError('payout', $e->getMessage());
        }
    }

    public function refreshPayoutDestinations(BachsKycService $kycService): void
    {
        $creator = $this->creatorProfile();

        try {
            $count = $kycService->syncPayoutDestinations($creator);
            session()->flash('payout_status', "Synced {$count} payout destination(s) from Bachs.");
        } catch (RuntimeException $e) {
            $this->addError('payout', $e->getMessage());
        }
    }

    public function render()
    {
        $creator = $this->creatorProfile(fresh: true)->load(['bachsAccount', 'user']);
        $bachsAccount = $creator->bachsAccount;
        $selectedCode = $creator->selectedCountryCode();
        $selectedCountryInfo = $selectedCode ? Countries::find($selectedCode) : null;
        $isSupported = $selectedCode ? Countries::isBachsSupported($selectedCode) : false;
        $kycApproved = $creator->isKycApproved();
        $emailConfirmed = $creator->hasConfirmedKycEmail() || $kycApproved;
        $hasCountryMismatch = $creator->hasCountryMismatch();

        $verificationStatus = $bachsAccount?->verification_status ?? CreatorBachsAccount::STATUS_NOT_STARTED;
        if ($bachsAccount && $bachsAccount->onboarding_url && $bachsAccount->onboarding_url_expires_at?->isPast()
            && $verificationStatus === CreatorBachsAccount::STATUS_WAITING_FOR_YOU) {
            $verificationStatus = CreatorBachsAccount::STATUS_EXPIRED;
        }

        $payoutProfiles = $kycApproved
            ? EducatorPayoutProfile::where('creator_id', $creator->id)->latest('id')->get()
            : collect();

        $allowedCurrencies = $selectedCode ? Countries::allowedCurrencies($selectedCode) : [];

        return view('livewire.creator.kyc', [
            'creator' => $creator,
            'personalEmail' => $creator->personalEmail(),
            'emailConfirmed' => $emailConfirmed,
            'bachsAccount' => $bachsAccount,
            'selectedCode' => $selectedCode,
            'selectedCountryInfo' => $selectedCountryInfo,
            'isSupported' => $isSupported,
            'kycApproved' => $kycApproved,
            'hasCountryMismatch' => $hasCountryMismatch,
            'verificationStatus' => $verificationStatus,
            'allCountries' => Countries::all(),
            'payoutProfiles' => $payoutProfiles,
            'allowedCurrencies' => $allowedCurrencies,
            'coolingHours' => \App\Support\FinancialSettings::destinationCoolingHours(),
        ])->layout('components.layouts.creator', ['title' => 'Identity Verification & Payouts']);
    }
}
