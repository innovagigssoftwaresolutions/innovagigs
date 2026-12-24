<?php

namespace App\Livewire\Creator;

use App\Models\EducatorKycSubmission;
use App\Models\EducatorPayoutProfile;
use App\Models\Wallet;
use App\Models\Withdrawal;
use App\Services\WithdrawalService;
use Livewire\Component;
use RuntimeException;

class Withdrawals extends Component
{
    use ResolvesCreator;

    public string $currency = 'NGN';
    public ?int $payoutProfileId = null;
    public string $amount = '';
    public bool $confirmingWithdrawal = false;

    /** @var array<int, string> */
    public array $otpCodes = [];

    public function mount(): void
    {
        $creator = $this->creatorProfile();
        $this->currency = $creator->isNigerian() ? 'NGN' : 'USD';
        $this->syncDefaultPayoutProfile($creator->id);
    }

    public function updatedCurrency(): void
    {
        $creator = $this->creatorProfile();
        if (! $creator->isNigerian()) {
            $this->currency = 'USD';
        }
        $this->syncDefaultPayoutProfile($creator->id);
    }

    public function useMaxAmount(): void
    {
        $creator = $this->creatorProfile();
        $wallet = Wallet::where('creator_id', $creator->id)
            ->where('currency', $this->currency)
            ->first();
        $available = (string) ($wallet?->available_amount ?? '0.00');
        $max = WithdrawalService::maxWithdrawableAmount($this->currency, $available);

        if (bccomp($max, '0.00', 2) > 0) {
            $this->amount = $max;
            $this->confirmingWithdrawal = false;
        }
    }

    public function prepareConfirmation(): void
    {
        $creator = $this->creatorProfile();
        $allowedCurrencies = $creator->isNigerian() ? ['NGN', 'USD'] : ['USD'];
        $min = (float) \App\Support\FinancialSettings::minWithdrawal($this->currency);
        $max = \App\Support\FinancialSettings::maxWithdrawal($this->currency);
        $amountRules = ['required', 'numeric', 'min:'.$min];
        if ($max !== null) {
            $amountRules[] = 'max:'.(float) $max;
        }

        $this->validate([
            'currency' => ['required', 'in:'.implode(',', $allowedCurrencies)],
            'payoutProfileId' => ['required', 'integer'],
            'amount' => $amountRules,
        ]);

        $wallet = Wallet::where('creator_id', $creator->id)
            ->where('currency', $this->currency)
            ->first();
        $available = (string) ($wallet?->available_amount ?? '0.00');
        $fee = WithdrawalService::calculateFee($this->currency, (string) $this->amount);
        $total = bcadd(bcadd((string) $this->amount, '0', 2), $fee, 2);

        if (bccomp($available, $total, 2) < 0) {
            $maxAfterFee = WithdrawalService::maxWithdrawableAmount($this->currency, $available);
            $sym = $this->currency === 'USD' ? '$' : '₦';
            $this->addError('amount', "Insufficient funds to cover this amount plus the {$sym}{$fee} fee. Maximum you can withdraw after fees is {$sym}{$maxAfterFee}.");
            return;
        }

        $this->confirmingWithdrawal = true;
    }

    public function cancelConfirmation(): void
    {
        $this->confirmingWithdrawal = false;
    }

    public function requestWithdrawal(WithdrawalService $service): void
    {
        $creator = $this->creatorProfile();
        $allowedCurrencies = $creator->isNigerian() ? ['NGN', 'USD'] : ['USD'];
        $min = (float) \App\Support\FinancialSettings::minWithdrawal($this->currency);
        $max = \App\Support\FinancialSettings::maxWithdrawal($this->currency);
        $amountRules = ['required', 'numeric', 'min:'.$min];
        if ($max !== null) {
            $amountRules[] = 'max:'.(float) $max;
        }

        $this->validate([
            'currency' => ['required', 'in:'.implode(',', $allowedCurrencies)],
            'payoutProfileId' => ['required', 'integer'],
            'amount' => $amountRules,
        ]);

        try {
            $withdrawal = $service->request(
                $creator->id,
                (int) $this->payoutProfileId,
                $this->currency,
                (string) $this->amount,
            );
            $this->amount = '';
            $this->confirmingWithdrawal = false;
            session()->flash('withdrawal_status', "Withdrawal {$withdrawal->internal_reference} created. Enter the 6-digit OTP sent to your email to confirm and reserve funds.");
        } catch (RuntimeException $e) {
            $this->confirmingWithdrawal = false;
            $this->addError('request', $e->getMessage());
        }
    }

    public function verifyOtp(int $withdrawalId, WithdrawalService $service): void
    {
        $creator = $this->creatorProfile();
        $code = trim((string) ($this->otpCodes[$withdrawalId] ?? ''));

        if (! preg_match('/^\d{6}$/', $code)) {
            $this->addError("otpCodes.{$withdrawalId}", 'Enter the 6-digit verification code.');
            return;
        }

        $withdrawal = Withdrawal::where('id', $withdrawalId)
            ->where('creator_id', $creator->id)
            ->firstOrFail();

        try {
            $service->verifyOtp($withdrawal, $code, $creator->id);
            unset($this->otpCodes[$withdrawalId]);
            session()->flash('withdrawal_status', "Withdrawal {$withdrawal->internal_reference} confirmed and sent for primary admin review.");
        } catch (RuntimeException $e) {
            $this->addError("otpCodes.{$withdrawalId}", $e->getMessage());
        }
    }

    public function resendOtp(int $withdrawalId, WithdrawalService $service): void
    {
        $creator = $this->creatorProfile();
        $withdrawal = Withdrawal::where('id', $withdrawalId)
            ->where('creator_id', $creator->id)
            ->firstOrFail();

        try {
            $service->sendOtp($withdrawal);
            session()->flash('withdrawal_status', 'A new verification code has been emailed to you.');
        } catch (RuntimeException $e) {
            $this->addError("otpCodes.{$withdrawalId}", $e->getMessage());
        }
    }

    public function cancelWithdrawal(int $withdrawalId, WithdrawalService $service): void
    {
        $creator = $this->creatorProfile();
        $withdrawal = Withdrawal::where('id', $withdrawalId)
            ->where('creator_id', $creator->id)
            ->firstOrFail();

        try {
            $service->cancel($withdrawal, $creator->id);
            unset($this->otpCodes[$withdrawalId]);
            session()->flash('withdrawal_status', "Withdrawal {$withdrawal->internal_reference} cancelled.");
        } catch (RuntimeException $e) {
            $this->addError('request', $e->getMessage());
        }
    }

    private function syncDefaultPayoutProfile(int $creatorId): void
    {
        $this->payoutProfileId = EducatorPayoutProfile::where('creator_id', $creatorId)
            ->where('currency', $this->currency)
            ->where('is_usable', true)
            ->value('id');
    }

    public function render()
    {
        $creator = $this->creatorProfile()->load('bachsAccount');
        $allowedCurrencies = $creator->isNigerian() ? ['NGN', 'USD'] : ['USD'];

        $wallets = Wallet::where('creator_id', $creator->id)
            ->whereIn('currency', $allowedCurrencies)
            ->orderBy('currency')
            ->get();

        $latestKyc = EducatorKycSubmission::where('creator_id', $creator->id)
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->first();

        $kycApproved = $creator->isKycApproved();
        $hasCountryMismatch = $creator->hasCountryMismatch();

        $allUsableProfiles = $kycApproved
            ? EducatorPayoutProfile::where('creator_id', $creator->id)
                ->whereIn('currency', $allowedCurrencies)
                ->where('is_usable', true)
                ->get()
            : collect();

        $usableProfiles = $allUsableProfiles->where('currency', $this->currency)->values();

        $withdrawals = Withdrawal::where('creator_id', $creator->id)
            ->latest('id')
            ->take(30)
            ->get();

        $minWithdrawal = \App\Support\FinancialSettings::minWithdrawal($this->currency);
        $maxWithdrawal = \App\Support\FinancialSettings::maxWithdrawal($this->currency);

        $selectedWallet = $wallets->firstWhere('currency', $this->currency);
        $selectedAvailable = (string) ($selectedWallet?->available_amount ?? '0.00');
        $maxWithdrawableAfterFee = WithdrawalService::maxWithdrawableAmount($this->currency, $selectedAvailable);
        $hasWithdrawableFunds = bccomp($maxWithdrawableAfterFee, $minWithdrawal, 2) >= 0;

        $previewFee = is_numeric($this->amount) && (float) $this->amount > 0
            ? WithdrawalService::calculateFee($this->currency, (string) $this->amount)
            : null;
        $previewNet = is_numeric($this->amount) && (float) $this->amount > 0
            ? bcadd((string) $this->amount, '0', 2)
            : null;
        $previewTotal = $previewFee !== null && $previewNet !== null
            ? bcadd($previewNet, $previewFee, 2)
            : null;
        $insufficientForInput = $previewTotal !== null && bccomp($selectedAvailable, $previewTotal, 2) < 0;

        return view('livewire.creator.withdrawals', [
            'creator' => $creator,
            'allowedCurrencies' => $allowedCurrencies,
            'wallets' => $wallets,
            'latestKyc' => $latestKyc,
            'kycApproved' => $kycApproved,
            'hasCountryMismatch' => $hasCountryMismatch,
            'hasAnyUsableDestination' => $allUsableProfiles->isNotEmpty(),
            'usableProfiles' => $usableProfiles,
            'withdrawals' => $withdrawals,
            'minWithdrawal' => $minWithdrawal,
            'maxWithdrawal' => $maxWithdrawal,
            'selectedAvailable' => $selectedAvailable,
            'maxWithdrawableAfterFee' => $maxWithdrawableAfterFee,
            'hasWithdrawableFunds' => $hasWithdrawableFunds,
            'insufficientForInput' => $insufficientForInput,
            'previewFee' => $previewFee,
            'previewNet' => $previewNet,
            'previewTotal' => $previewTotal,
        ])->layout('components.layouts.creator', ['title' => 'Withdrawals']);
    }
}
