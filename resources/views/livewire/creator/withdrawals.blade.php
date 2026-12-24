<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
<div class="space-y-6 max-w-5xl mx-auto">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="ig-display text-[24px]">Withdrawals</h1>
            <p class="ig-meta mt-1 text-[13px]">
                Request payouts from your verified wallet balances.
                Min: <strong>{{ $currency === 'USD' ? '$' : '₦' }}{{ number_format((float) $minWithdrawal, 2) }}</strong>
                @if ($maxWithdrawal) · Max: <strong>{{ $currency === 'USD' ? '$' : '₦' }}{{ number_format((float) $maxWithdrawal, 2) }}</strong> @endif
                · NGN fee ₦50 · USD fee 1% (min $1, max $15).
            </p>
        </div>
        <a href="{{ route('creator.kyc') }}" class="ig-btn ig-btn-ghost" style="min-height: 40px; font-size: 13px;">Identity Verification &amp; Payouts</a>
    </div>

    {{-- Separate Wallets --}}
    <div class="grid gap-4 sm:grid-cols-2">
        @forelse ($wallets as $wallet)
            @php $symbol = $wallet->currency === 'USD' ? '$' : '₦'; @endphp
            <section class="ig-card p-4" aria-label="{{ $wallet->currency }} wallet">
                <h2 class="ig-h2 text-[15px]">{{ $wallet->currency }} wallet</h2>
                <dl class="mt-2 space-y-1 text-[13px]">
                    <div class="flex justify-between"><dt class="ig-meta">Available</dt><dd class="font-bold">{{ $symbol }}{{ number_format((float) $wallet->available_amount, 2) }}</dd></div>
                    <div class="flex justify-between"><dt class="ig-meta">Pending settlement</dt><dd class="font-semibold">{{ $symbol }}{{ number_format((float) $wallet->pending_amount, 2) }}</dd></div>
                </dl>
            </section>
        @empty
            <div class="ig-card p-4 text-[13px] ig-meta sm:col-span-2">No verified wallet balances yet.</div>
        @endforelse
    </div>

    @if (session('withdrawal_status'))
        <div class="ig-card p-3 text-[13px] font-semibold" style="color: #15803d;" role="status">{{ session('withdrawal_status') }}</div>
    @endif

    @if ($hasCountryMismatch)
        <div class="rounded-xl border p-5 text-[13.5px]" role="alert" style="border-color: #fecaca; background: #fef2f2; color: #991b1b;">
            <p class="font-bold">Withdrawals paused for country review</p>
            <p class="mt-1">Your selected country needs to be reviewed by our team before you can withdraw. Visit <a href="{{ route('creator.kyc') }}" class="underline font-semibold">Payout Setup &amp; Verification</a> for details.</p>
        </div>
    @elseif (! $kycApproved)
        <div class="ig-card p-5 text-[13.5px] space-y-3">
            <p class="font-bold text-[15px]" style="color: var(--ig-ink);">Complete identity verification before requesting a withdrawal.</p>
            <p class="ig-meta">
                You can keep creating, editing, and publishing courses anytime. Once your payout setup is approved, you can add your bank account and withdraw earnings.
            </p>
            <a href="{{ route('creator.kyc') }}" class="ig-btn ig-btn-primary" style="min-height: 40px; font-size: 13px;">Start Payout Setup →</a>
        </div>
    @elseif (! $hasAnyUsableDestination)
        <div class="ig-card p-5 text-[13.5px] space-y-3">
            <p class="font-bold text-[15px]" style="color: var(--ig-ink);">Add a payout destination to withdraw</p>
            <p class="ig-meta">
                Your account is ready, but you do not have an approved bank account yet. Add your bank account through our payment partner's secure page to start withdrawing.
            </p>
            <a href="{{ route('creator.kyc') }}" class="ig-btn ig-btn-primary" style="min-height: 40px; font-size: 13px;">Add Bank Account →</a>
        </div>
    @else
        {{-- Request Form --}}
        <section class="ig-card p-5 sm:p-6 space-y-4" aria-label="Request withdrawal">
            @php $sym = $currency === 'USD' ? '$' : '₦'; @endphp
            <div>
                <h2 class="ig-h2 text-[17px]">Request a withdrawal</h2>
                <p class="ig-meta mt-1 text-[12.5px]">Funds are only reserved after you confirm the one-time verification code sent to your email.</p>
            </div>

            @error('request') <p class="text-[13px]" style="color: #dc2626;" role="alert">{{ $message }}</p> @enderror

            <form wire:submit="{{ $confirmingWithdrawal ? 'requestWithdrawal' : 'prepareConfirmation' }}" class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="pp-wd-currency" class="block text-[13px] font-bold mb-1.5">Currency</label>
                    <select id="pp-wd-currency" wire:model.live="currency" class="w-full rounded-xl border px-3.5 py-2.5 text-[14px] bg-white" style="border-color: var(--ig-line);">
                        @foreach ($allowedCurrencies as $curr)
                            <option value="{{ $curr }}">{{ $curr }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="wd-dest" class="block text-[13px] font-bold mb-1.5">Approved bank account</label>
                    <select id="wd-dest" wire:model="payoutProfileId" class="w-full rounded-xl border px-3.5 py-2.5 text-[14px] bg-white" style="border-color: var(--ig-line);">
                        <option value="">Select bank account…</option>
                        @foreach ($usableProfiles as $pp)
                            <option value="{{ $pp->id }}">
                                {{ $pp->destination_metadata['bank_name'] ?? $pp->destination_metadata['label'] ?? 'Bank account' }}
                                @if (! empty($pp->destination_metadata['last4'])) (••••{{ $pp->destination_metadata['last4'] }}) @endif
                                · {{ $pp->currency }}
                            </option>
                        @endforeach
                    </select>
                    @error('payoutProfileId') <p class="text-[12px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                </div>

                <div>
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <label for="wd-amount" class="block text-[13px] font-bold">Amount to receive ({{ $currency }})</label>
                        @if ($hasWithdrawableFunds)
                            <button type="button" wire:click="useMaxAmount" class="text-[11.5px] font-bold hover:underline" style="color: var(--ig-learn);">
                                Max: {{ $sym }}{{ number_format((float) $maxWithdrawableAfterFee, 2) }}
                            </button>
                        @endif
                    </div>
                    <input id="wd-amount" type="number" step="0.01" min="{{ (float) $minWithdrawal }}" @if($maxWithdrawal) max="{{ (float) $maxWithdrawal }}" @endif
                        wire:model.live="amount" placeholder="{{ $minWithdrawal }}" @disabled(! $hasWithdrawableFunds)
                        class="w-full rounded-xl border px-3.5 py-2.5 text-[14px]" style="border-color: var(--ig-line); background: {{ $hasWithdrawableFunds ? '#fff' : '#f8fafc' }};">
                    @error('amount') <p class="text-[12px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                </div>

                {{-- No available funds warning --}}
                @if (! $hasWithdrawableFunds)
                    <div class="sm:col-span-3 rounded-xl border px-5 py-4 text-[13px]" role="alert" style="border-color: #fde68a; background: #fffbeb; color: #92400e;">
                        <p class="font-bold">Insufficient available balance to withdraw</p>
                        <p class="mt-1">
                            Your {{ $currency }} available balance is <strong>{{ $sym }}{{ number_format((float) $selectedAvailable, 2) }}</strong>.
                            You need at least <strong>{{ $sym }}{{ number_format((float) $minWithdrawal, 2) }}</strong> plus the payout fee before you can request a withdrawal.
                        </p>
                    </div>
                @elseif ($previewFee !== null && $previewNet !== null)
                    {{-- Well-padded, styled summary breakdown --}}
                    <div class="sm:col-span-3 rounded-2xl border p-5 space-y-4" style="border-color: {{ $insufficientForInput ? '#fecaca' : '#dbeafe' }}; background: {{ $insufficientForInput ? '#fef2f2' : '#f8fafc' }};">
                        <div class="grid sm:grid-cols-3 gap-4">
                            <div class="rounded-xl border bg-white px-4 py-3.5" style="border-color: var(--ig-line);">
                                <span class="ig-meta block text-[12px] font-semibold">Net amount you will receive</span>
                                <p class="text-[20px] font-extrabold tabular-nums mt-1" style="color: #15803d;">{{ $sym }}{{ number_format((float) $previewNet, 2) }}</p>
                            </div>
                            <div class="rounded-xl border bg-white px-4 py-3.5" style="border-color: var(--ig-line);">
                                <span class="ig-meta block text-[12px] font-semibold">Applicable fee</span>
                                <p class="text-[20px] font-extrabold tabular-nums mt-1" style="color: var(--ig-ink);">{{ $sym }}{{ number_format((float) $previewFee, 2) }}</p>
                            </div>
                            <div class="rounded-xl border bg-white px-4 py-3.5" style="border-color: var(--ig-line);">
                                <span class="ig-meta block text-[12px] font-semibold">Total debited from wallet</span>
                                <p class="text-[20px] font-extrabold tabular-nums mt-1" style="color: {{ $insufficientForInput ? '#dc2626' : 'var(--ig-ink)' }};">{{ $sym }}{{ number_format((float) $previewTotal, 2) }}</p>
                            </div>
                        </div>

                        @if ($insufficientForInput)
                            <div class="flex flex-wrap items-center justify-between gap-3 pt-1 text-[13px]" role="alert" style="color: #991b1b;">
                                <p>
                                    <strong>Insufficient funds:</strong> Your available balance ({{ $sym }}{{ number_format((float) $selectedAvailable, 2) }}) cannot cover {{ $sym }}{{ number_format((float) $previewNet, 2) }} plus the {{ $sym }}{{ number_format((float) $previewFee, 2) }} fee.
                                    The maximum you can withdraw after fees is <strong>{{ $sym }}{{ number_format((float) $maxWithdrawableAfterFee, 2) }}</strong>.
                                </p>
                                <button type="button" wire:click="useMaxAmount" class="ig-btn ig-btn-ghost shrink-0" style="min-height: 36px; font-size: 12.5px; background: #fff; border-color: #fca5a5; color: #991b1b;">
                                    Use {{ $sym }}{{ number_format((float) $maxWithdrawableAfterFee, 2) }}
                                </button>
                            </div>
                        @endif
                    </div>
                @endif

                <div class="sm:col-span-3">
                    @if ($confirmingWithdrawal && $hasWithdrawableFunds && ! $insufficientForInput)
                        <div class="rounded-xl border px-5 py-4 space-y-3" style="border-color: #bfdbfe; background: #eff6ff;">
                            <p class="text-[13.5px] font-bold" style="color: #1e40af;">Confirm withdrawal details</p>
                            <p class="text-[12.5px]" style="color: #1e3a8a;">
                                Please verify the destination, net amount, and fee above. Clicking confirm will send a 6-digit OTP to your registered email address.
                            </p>
                            <div class="flex flex-wrap gap-2">
                                <button type="submit" wire:loading.attr="disabled" class="ig-btn ig-btn-primary">
                                    <span wire:loading.remove wire:target="requestWithdrawal">Confirm &amp; send OTP</span>
                                    <span wire:loading wire:target="requestWithdrawal">Sending…</span>
                                </button>
                                <button type="button" wire:click="cancelConfirmation" class="ig-btn ig-btn-ghost" style="background: #fff;">Go back</button>
                            </div>
                        </div>
                    @else
                        <button type="submit" wire:loading.attr="disabled"
                            @disabled(! $hasWithdrawableFunds || $insufficientForInput)
                            class="ig-btn ig-btn-primary"
                            style="{{ (! $hasWithdrawableFunds || $insufficientForInput) ? 'opacity: 0.5; cursor: not-allowed;' : '' }}">
                            Review &amp; request withdrawal
                        </button>
                    @endif
                </div>
            </form>
        </section>
    @endif

    {{-- Withdrawal History --}}
    <section class="ig-card p-5" aria-label="Withdrawal history">
        <h2 class="ig-h2 text-[16px]">Withdrawal history</h2>
        <div class="mt-4 space-y-3">
            @forelse ($withdrawals as $w)
                @php $sym = $w->currency === 'USD' ? '$' : '₦'; @endphp
                <div class="rounded-xl border p-4 space-y-2" style="border-color: var(--ig-line);">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="font-bold text-[14px]">{{ $w->internal_reference }} · {{ $sym }}{{ number_format((float) $w->amount, 2) }} <span class="ig-meta font-normal">(fee {{ $sym }}{{ number_format((float) $w->fee, 2) }}, total {{ $sym }}{{ number_format((float) $w->total_debited, 2) }})</span></p>
                            <p class="ig-meta text-[12px]">
                                {{ $w->currency }} · Requested {{ $w->requested_at?->format('M j, Y H:i') }}
                                @if ($w->failure_reason) · <span style="color:#b91c1c;">{{ $w->failure_reason }}</span> @endif
                            </p>
                        </div>
                        <span class="ig-chip {{ $w->status === 'successful' ? 'is-green' : ($w->status === 'awaiting_otp' || $w->status === 'pending_review' ? 'is-blue' : '') }}">
                            {{ strtoupper(str_replace('_', ' ', $w->status)) }}
                        </span>
                    </div>

                    @if ($w->status === \App\Models\Withdrawal::AWAITING_OTP)
                        <div class="flex flex-wrap items-center gap-2 pt-2">
                            <input type="text" maxlength="6" inputmode="numeric" wire:model="otpCodes.{{ $w->id }}" placeholder="6-digit OTP"
                                class="rounded-lg border px-3 py-1.5 text-[13px] w-36" style="border-color: var(--ig-line);">
                            <button type="button" wire:click="verifyOtp({{ $w->id }})" class="ig-btn ig-btn-primary" style="min-height: 36px; font-size: 12.5px;">Verify OTP</button>
                            <button type="button" wire:click="resendOtp({{ $w->id }})" class="ig-btn ig-btn-ghost" style="min-height: 36px; font-size: 12.5px;">Resend OTP</button>
                            <button type="button" wire:click="cancelWithdrawal({{ $w->id }})" class="ig-btn ig-btn-ghost" style="min-height: 36px; font-size: 12.5px; color:#b91c1c;">Cancel</button>
                        </div>
                        @error("otpCodes.{$w->id}") <p class="text-[12px]" style="color:#dc2626;">{{ $message }}</p> @enderror
                    @endif
                </div>
            @empty
                <p class="ig-meta text-[13px]">No withdrawal requests yet.</p>
            @endforelse
        </div>
    </section>
</div>
</div>
