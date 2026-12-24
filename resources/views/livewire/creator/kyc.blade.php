<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-3xl mx-auto space-y-5">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="ig-display text-[22px] sm:text-[26px]">Payout Setup &amp; Verification</h1>
                <p class="ig-meta mt-1 text-[13px]">
                    Complete these 3 quick steps to withdraw your earnings. You can create and publish courses anytime without finishing this first.
                </p>
            </div>
            <a href="{{ route('creator.withdrawals') }}" class="ig-btn ig-btn-ghost" style="min-height: 40px; font-size: 13px;">Withdrawals →</a>
        </header>

        {{-- 3-step progress bar --}}
        @php
            $step1Done = $selectedCode !== null;
            $step2Done = $emailConfirmed;
            $step3Done = $kycApproved && $payoutProfiles->contains(fn ($p) => $p->is_usable);
        @endphp
        <nav aria-label="Verification steps" class="grid grid-cols-3 gap-2.5">
            @foreach ([
                [1, 'Country', $step1Done],
                [2, 'Email', $step2Done],
                [3, 'Bank account', $step3Done],
            ] as [$num, $label, $done])
                <div class="ig-card px-3.5 py-3 flex items-center gap-2.5" style="{{ $done ? 'border-color: #86efac; background: #f0fdf4;' : '' }}">
                    <span class="w-6 h-6 rounded-full flex items-center justify-center text-[11.5px] font-extrabold shrink-0"
                        style="{{ $done ? 'background:#15803d; color:#fff;' : 'background:#eff6ff; color:#1d4ed8;' }}">
                        {{ $done ? '✓' : $num }}
                    </span>
                    <span class="text-[12.5px] font-bold truncate" style="color: var(--ig-ink);">{{ $label }}</span>
                </div>
            @endforeach
        </nav>

        {{-- Country mismatch / review warning --}}
        @if ($hasCountryMismatch)
            <div class="rounded-xl border px-5 py-4 text-[13px]" role="alert" style="border-color: #fecaca; background: #fef2f2; color: #991b1b;">
                <p class="font-bold">Country review in progress</p>
                <p class="mt-1">
                    @if ($creator->country_change_requested_to)
                        Your request to change your country to <strong>{{ \App\Support\Countries::name($creator->country_change_requested_to) }}</strong> is being reviewed by our team. Withdrawals are paused until this is completed.
                    @else
                        Your selected country ({{ $selectedCode ?? 'Unset' }}) does not match the country registered with our payment partner ({{ $bachsAccount?->country ?? 'Unknown' }}). Withdrawals are paused until our team resolves this.
                    @endif
                </p>
            </div>
        @endif

        {{-- STEP 1: SELECT COUNTRY --}}
        <section class="ig-card p-5 sm:p-6 space-y-4" aria-label="Step 1: Select country"
            style="{{ $step1Done ? 'border-color: #86efac;' : '' }}">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="ig-h2 text-[17px]">1. Select country</h2>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($step1Done)
                        <span class="ig-chip is-green" data-testid="step1-passed-badge">✓ PASSED · {{ \App\Support\Countries::name($selectedCode) }} ({{ $selectedCode }})</span>
                        @if (! $kycApproved)
                            <span class="ig-chip is-blue">Editable</span>
                        @endif
                    @else
                        <span class="ig-chip">Required</span>
                    @endif
                </div>
            </div>

            @if (session('country_status'))
                <p class="text-[13px] font-semibold" style="color: #15803d;" role="status">{{ session('country_status') }}</p>
            @endif

            @if (! $kycApproved)
                @if ($step1Done && ! $editingCountry)
                    <div class="rounded-xl border px-5 py-4 flex flex-wrap items-center justify-between gap-3" style="border-color: #bbf7d0; background: #f0fdf4;">
                        <div class="text-[13px]">
                            <p class="font-bold" style="color: #166534;">{{ \App\Support\Countries::name($selectedCode) }} ({{ $selectedCode }})</p>
                            <p class="text-[12.5px] mt-0.5" style="color: #15803d;">{{ $selectedCountryInfo['payout_note'] ?? '' }}</p>
                        </div>
                        <button type="button" wire:click="$set('editingCountry', true)" class="ig-btn ig-btn-ghost shrink-0" style="min-height: 36px; font-size: 12.5px; background: #fff;">
                            Edit
                        </button>
                    </div>
                @else
                    <form wire:submit="saveCountry" class="space-y-3">
                        <div class="max-w-md">
                            <label for="kyc-country-select" class="block text-[13px] font-bold mb-1.5">Select country</label>
                            <select id="kyc-country-select" wire:model.live="selectedCountry"
                                class="w-full rounded-xl border px-3.5 py-2.5 text-[14px] bg-white" style="border-color: var(--ig-line);">
                                <option value="">Select country</option>
                                @foreach ($allCountries as $code => $info)
                                    <option value="{{ $code }}">{{ $info['name'] }} ({{ $code }}){{ $info['bachs_supported'] ? '' : ' — Payouts unavailable' }}</option>
                                @endforeach
                            </select>
                        </div>

                        @if ($selectedCountry && ($previewInfo = \App\Support\Countries::find($selectedCountry)))
                            <p class="text-[12.5px]" style="color: {{ $previewInfo['bachs_supported'] ? '#1e40af' : '#92400e' }};">
                                {{ $previewInfo['payout_note'] }}
                            </p>
                        @endif

                        @error('selectedCountry') <p class="text-[12.5px]" style="color: #dc2626;">{{ $message }}</p> @enderror

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="submit" wire:loading.attr="disabled" class="ig-btn ig-btn-primary" style="min-height: 40px; font-size: 13px;">
                                <span wire:loading.remove wire:target="saveCountry">Save &amp; continue</span>
                                <span wire:loading wire:target="saveCountry">Saving…</span>
                            </button>
                            @if ($step1Done)
                                <button type="button" wire:click="$set('editingCountry', false)" class="ig-btn ig-btn-ghost" style="min-height: 40px; font-size: 13px;">Cancel</button>
                            @endif
                        </div>
                    </form>
                @endif
            @else
                <div class="rounded-xl border px-5 py-4 text-[13px] flex flex-wrap items-center justify-between gap-3" style="border-color: #bbf7d0; background: #f0fdf4;">
                    <p style="color: #166534;">
                        <strong>{{ \App\Support\Countries::name($selectedCode) }} ({{ $selectedCode }})</strong> · Confirmed
                    </p>
                    <button type="button" wire:click="$toggle('showCountryChangeForm')" class="ig-btn ig-btn-ghost" style="min-height: 34px; font-size: 12px; background: #fff;">
                        {{ $showCountryChangeForm ? 'Cancel' : 'Request change' }}
                    </button>
                </div>

                @if ($showCountryChangeForm)
                    <form wire:submit="submitCountryChangeRequest" class="space-y-3 pt-2">
                        <div>
                            <label for="req-country" class="block text-[13px] font-bold mb-1">New country</label>
                            <select id="req-country" wire:model="requestedCountry" class="w-full sm:w-80 rounded-xl border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                                <option value="">Select new country…</option>
                                @foreach ($allCountries as $code => $info)
                                    <option value="{{ $code }}">{{ $info['name'] }} ({{ $code }})</option>
                                @endforeach
                            </select>
                            @error('requestedCountry') <p class="text-[12px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="req-reason" class="block text-[13px] font-bold mb-1">Reason for change</label>
                            <textarea id="req-reason" wire:model="countryChangeReason" rows="2" placeholder="Why do you need to change your country?"
                                class="w-full rounded-xl border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);"></textarea>
                            @error('countryChangeReason') <p class="text-[12px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit" class="ig-btn ig-btn-primary" style="min-height: 38px; font-size: 13px;">Submit request</button>
                    </form>
                @endif
            @endif
        </section>

        {{-- STEP 2: CONFIRM PERSONAL EMAIL --}}
        <section class="ig-card p-5 sm:p-6 space-y-4" aria-label="Step 2: Confirm personal email"
            style="{{ $step2Done ? 'border-color: #86efac;' : '' }}">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="ig-h2 text-[17px]">2. Confirm your email</h2>
                @if ($emailConfirmed)
                    <span class="ig-chip is-green" data-testid="email-verified-badge">✓ PASSED · EMAIL CONFIRMED</span>
                @else
                    <span class="ig-chip">Required</span>
                @endif
            </div>

            @if (session('email_otp_status'))
                <p class="text-[13px] font-semibold" style="color: #15803d;" role="status">{{ session('email_otp_status') }}</p>
            @endif
            @error('emailOtp')
                <p class="text-[13px]" style="color: #dc2626;" role="alert">{{ $message }}</p>
            @enderror

            <div class="rounded-xl border px-5 py-4 space-y-1" style="border-color: {{ $emailConfirmed ? '#bbf7d0' : 'var(--ig-line)' }}; background: {{ $emailConfirmed ? '#f0fdf4' : '#f8fafc' }};">
                <span class="ig-meta block text-[12px] font-semibold">Registered personal email</span>
                <p class="text-[14.5px] font-bold break-all" style="color: var(--ig-ink);">{{ $personalEmail }}</p>
            </div>

            @if (! $selectedCode)
                <p class="ig-meta text-[13px]">Complete Step 1 first.</p>
            @elseif (! $emailConfirmed)
                <div class="space-y-3">
                    <button type="button" wire:click="sendEmailOtp" wire:loading.attr="disabled" class="ig-btn ig-btn-ghost" style="min-height: 40px; font-size: 13px;">
                        <span wire:loading.remove wire:target="sendEmailOtp">
                            {{ $emailOtpSent ? 'Resend code' : 'Send verification code' }}
                        </span>
                        <span wire:loading wire:target="sendEmailOtp">Sending…</span>
                    </button>

                    <form wire:submit="verifyEmailOtp" class="flex flex-wrap items-end gap-3">
                        <div>
                            <label for="kyc-email-otp" class="block text-[13px] font-bold mb-1">6-digit code</label>
                            <input id="kyc-email-otp" type="text" maxlength="6" inputmode="numeric" autocomplete="one-time-code"
                                wire:model="emailOtpCode" placeholder="123456"
                                class="w-40 rounded-xl border px-3.5 py-2 text-[14px] tracking-widest font-mono" style="border-color: var(--ig-line);">
                        </div>
                        <button type="submit" wire:loading.attr="disabled" class="ig-btn ig-btn-primary" style="min-height: 40px; font-size: 13px;">
                            <span wire:loading.remove wire:target="verifyEmailOtp">Verify email</span>
                            <span wire:loading wire:target="verifyEmailOtp">Verifying…</span>
                        </button>
                    </form>
                    @error('emailOtpCode') <p class="text-[12.5px]" style="color: #dc2626;">{{ $message }}</p> @enderror
                </div>
            @endif
        </section>

        {{-- STEP 3: ADD YOUR PAYOUT BANK ACCOUNT (ONE-CLICK VIA OUR PAYMENT PARTNER) --}}
        @php
            $statusLabel = match ($verificationStatus) {
                \App\Models\CreatorBachsAccount::STATUS_ACTION_REQUIRED => 'Action needed',
                \App\Models\CreatorBachsAccount::STATUS_WAITING_FOR_YOU => 'Waiting for you',
                \App\Models\CreatorBachsAccount::STATUS_IN_REVIEW => 'In review',
                \App\Models\CreatorBachsAccount::STATUS_APPROVED => 'Approved',
                \App\Models\CreatorBachsAccount::STATUS_DECLINED => 'Declined',
                \App\Models\CreatorBachsAccount::STATUS_EXPIRED => 'Expired',
                default => 'Not started',
            };
            $chipClass = match ($verificationStatus) {
                \App\Models\CreatorBachsAccount::STATUS_APPROVED => 'is-green',
                \App\Models\CreatorBachsAccount::STATUS_IN_REVIEW, \App\Models\CreatorBachsAccount::STATUS_WAITING_FOR_YOU => 'is-blue',
                default => '',
            };
            $chipStyle = match ($verificationStatus) {
                \App\Models\CreatorBachsAccount::STATUS_DECLINED => 'background:#fef2f2; color:#b91c1c;',
                \App\Models\CreatorBachsAccount::STATUS_ACTION_REQUIRED, \App\Models\CreatorBachsAccount::STATUS_EXPIRED => 'background:#fffbeb; color:#b45309;',
                default => '',
            };
        @endphp

        <section class="ig-card p-5 sm:p-6 space-y-4" aria-label="Step 3: Payout bank account"
            style="{{ $step3Done ? 'border-color: #86efac;' : '' }}">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="ig-h2 text-[17px]">3. Add your payout bank account</h2>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($step3Done)
                        <span class="ig-chip is-green">✓ PASSED</span>
                        <span class="ig-chip is-blue">Editable</span>
                    @elseif ($bachsAccount)
                        <span class="ig-chip {{ $chipClass }}" style="{{ $chipStyle }}" data-testid="kyc-status-badge">{{ strtoupper($statusLabel) }}</span>
                    @else
                        <span class="ig-chip" data-testid="kyc-status-badge">NOT STARTED</span>
                    @endif
                </div>
            </div>

            @if (session('kyc_status'))
                <p class="text-[13px] font-semibold" style="color: #15803d;" role="status">{{ session('kyc_status') }}</p>
            @endif
            @if (session('payout_status'))
                <p class="text-[13px] font-semibold" style="color: #15803d;" role="status">{{ session('payout_status') }}</p>
            @endif
            @error('bachs')
                <div class="rounded-xl border px-4 py-3 text-[13px]" role="alert" style="border-color: #fecaca; background: #fef2f2; color: #b91c1c;">
                    {{ $message }}
                </div>
            @enderror

            @if (! $selectedCode)
                <p class="ig-meta text-[13px]">Complete Step 1 first.</p>
            @elseif (! $isSupported)
                <div class="rounded-xl border px-5 py-4 text-[13px]" style="border-color: #fde68a; background: #fffbeb; color: #92400e;">
                    <strong>Payouts are not yet available in this country.</strong>
                    <p class="mt-1">Our payment partner does not currently support payouts in {{ \App\Support\Countries::name($selectedCode) }}. You can still create and sell courses, or contact support.</p>
                </div>
            @elseif (! $emailConfirmed)
                <div class="rounded-xl border px-5 py-4 text-[13px] ig-meta" style="border-color: var(--ig-line); background: #f8fafc;">
                    🔒 Confirm your email in Step 2 to unlock your payout bank setup.
                </div>
            @else
                <p class="ig-meta text-[13px]">
                    Click below to open our payment partner's secure page and add a bank account in your name (<strong>{{ $creator->name }}</strong>). You will be brought back here once you finish.
                    @if ($coolingHours > 0) For your security, newly added bank accounts become active for withdrawals after {{ $coolingHours }} hours. @endif
                </p>

                {{-- Synced Bank Accounts --}}
                @if ($payoutProfiles->isNotEmpty())
                    <ul class="space-y-2.5">
                        @foreach ($payoutProfiles as $pp)
                            @php
                                $inCooling = $pp->is_usable && $pp->available_for_withdrawal_at && $pp->available_for_withdrawal_at->isFuture();
                                $destBadge = match (true) {
                                    $inCooling => 'SECURITY HOLD',
                                    $pp->is_usable => '✓ READY',
                                    $pp->status === 'name_mismatch_review' => 'NAME CHECK NEEDED',
                                    $pp->status === 'pending' => 'PENDING APPROVAL',
                                    $pp->status === 'rejected' => 'NOT APPROVED',
                                    default => strtoupper(str_replace('_', ' ', $pp->status)),
                                };
                            @endphp
                            <li class="rounded-xl border px-4 py-3.5 flex flex-wrap items-center justify-between gap-2" style="border-color: var(--ig-line);">
                                <div>
                                    <p class="font-bold text-[14px]">
                                        {{ $pp->currency }} · {{ $pp->destination_metadata['bank_name'] ?? $pp->destination_metadata['label'] ?? 'Bank account' }}
                                        @if (! empty($pp->destination_metadata['last4'])) ·•••{{ $pp->destination_metadata['last4'] }} @endif
                                    </p>
                                    @if ($pp->account_holder_name)
                                        <p class="ig-meta text-[12px]">Name on bank account: {{ $pp->account_holder_name }}</p>
                                    @endif
                                    @if ($inCooling)
                                        <p class="text-[12px] font-semibold mt-1" style="color: #b45309;">
                                            ⏳ Ready for withdrawals {{ $pp->available_for_withdrawal_at->diffForHumans() }} ({{ $pp->available_for_withdrawal_at->format('M j, H:i') }} UTC)
                                        </p>
                                    @endif
                                    @if ($pp->status_reason)
                                        <p class="text-[12px] mt-1" style="color: #b91c1c;">{{ $pp->status_reason }}</p>
                                    @endif
                                </div>
                                <span class="ig-chip {{ $pp->is_usable && ! $inCooling ? 'is-green' : ($inCooling ? 'is-blue' : '') }}"
                                    style="{{ in_array($pp->status, ['rejected', 'name_mismatch_review'], true) ? 'background:#fef2f2;color:#b91c1c;' : '' }}">
                                    {{ $destBadge }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif

                {{-- Single One-Click Action Row --}}
                <div class="flex flex-wrap items-center gap-3 pt-1">
                    @if ($kycApproved)
                        <button type="button" wire:click="openHostedPayoutSetup" wire:loading.attr="disabled" class="ig-btn ig-btn-primary" style="min-height: 44px; font-size: 13.5px;">
                            <span wire:loading.remove wire:target="openHostedPayoutSetup">
                                {{ $payoutProfiles->isNotEmpty() ? 'Manage or add bank account →' : 'Add bank account →' }}
                            </span>
                            <span wire:loading wire:target="openHostedPayoutSetup">Opening secure payment page…</span>
                        </button>
                    @else
                        <button type="button" wire:click="startVerification" wire:loading.attr="disabled" class="ig-btn ig-btn-primary" style="min-height: 44px; font-size: 13.5px;">
                            <span wire:loading.remove wire:target="startVerification">Set up payout account →</span>
                            <span wire:loading wire:target="startVerification">Opening secure payment page…</span>
                        </button>
                    @endif

                    @if ($bachsAccount)
                        <button type="button" wire:click="refreshStatus" wire:loading.attr="disabled" class="ig-btn ig-btn-ghost" style="min-height: 42px; font-size: 13px;">
                            <span wire:loading.remove wire:target="refreshStatus">Refresh status</span>
                            <span wire:loading wire:target="refreshStatus">Checking…</span>
                        </button>
                    @endif
                </div>
            @endif
        </section>
    </div>
</div>
