<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-4xl mx-auto space-y-6">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="ig-eyebrow text-[11px]">Educator Verification · Powered by Bachs</p>
                <h1 class="ig-display text-[22px] sm:text-[26px] mt-1">Identity Verification &amp; Payouts</h1>
                <p class="ig-meta mt-1 text-[13px]">
                    KYC is a withdrawal requirement, not a teaching requirement — you can create, edit, submit, and publish courses at any time.
                </p>
            </div>
            <a href="{{ route('creator.withdrawals') }}" class="ig-btn ig-btn-ghost" style="min-height: 40px; font-size: 13px;">Go to Withdrawals →</a>
        </header>

        {{-- 5-step progress indicator --}}
        @php
            $step1Done = $selectedCode !== null;
            $step2Done = $emailConfirmed;
            $step3Done = $bachsAccount !== null && $verificationStatus !== \App\Models\CreatorBachsAccount::STATUS_NOT_STARTED;
            $step4Done = $kycApproved;
            $step5Done = $kycApproved && $payoutProfiles->contains(fn ($p) => $p->is_usable);
        @endphp
        <nav aria-label="Verification steps" class="grid grid-cols-2 sm:grid-cols-5 gap-2">
            @foreach ([
                [1, 'Select country', $step1Done],
                [2, 'Confirm email', $step2Done],
                [3, 'Bachs verification', $step3Done],
                [4, 'Status', $step4Done],
                [5, 'Payout setup', $step5Done],
            ] as [$num, $label, $done])
                <div class="ig-card p-3 flex items-center gap-2" style="{{ $done ? 'border-color: #86efac; background: #f0fdf4;' : '' }}">
                    <span class="w-6 h-6 rounded-full flex items-center justify-center text-[11.5px] font-extrabold shrink-0"
                        style="{{ $done ? 'background:#15803d; color:#fff;' : 'background:#eff6ff; color:#1d4ed8;' }}">
                        {{ $done ? '✓' : $num }}
                    </span>
                    <span class="text-[12px] font-bold truncate" style="color: var(--ig-ink);">{{ $label }}</span>
                </div>
            @endforeach
        </nav>

        {{-- Country mismatch / reconciliation warning --}}
        @if ($hasCountryMismatch)
            <div class="rounded-xl border p-4 text-[13.5px]" role="alert" style="border-color: #fecaca; background: #fef2f2; color: #991b1b;">
                <p class="font-bold">Account reconciliation required</p>
                <p class="mt-1">
                    @if ($creator->country_change_requested_to)
                        You requested a country change to <strong>{{ \App\Support\Countries::name($creator->country_change_requested_to) }} ({{ $creator->country_change_requested_to }})</strong>.
                        Because Bachs connected-account countries cannot be changed casually after verification, an administrator must review and guide your re-verification. Withdrawals are paused until resolved.
                    @else
                        Your Crescias country (<strong>{{ $selectedCode ?? 'Unset' }}</strong>) differs from your Bachs connected account country (<strong>{{ $bachsAccount?->country ?? 'Unknown' }}</strong>).
                        Withdrawals are blocked until an administrator reconciles this mismatch.
                    @endif
                </p>
            </div>
        @endif

        {{-- STEP 1: SELECT COUNTRY --}}
        <section class="ig-card p-5 sm:p-6 space-y-4" aria-label="Step 1: Select country"
            style="{{ $step1Done ? 'border-color: #86efac;' : '' }}">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="ig-eyebrow text-[11px]">Step 1</p>
                    <h2 class="ig-h2 text-[17px]">Select country</h2>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($step1Done)
                        <span class="ig-chip is-green" data-testid="step1-passed-badge">✓ PASSED · {{ \App\Support\Countries::name($selectedCode) }} ({{ $selectedCode }})</span>
                        @if (! $kycApproved)
                            <span class="ig-chip is-blue">Editable</span>
                        @endif
                    @else
                        <span class="ig-chip">Not selected</span>
                    @endif
                </div>
            </div>

            <p class="ig-meta text-[13px]">
                Your country determines your available wallets, course pricing currencies, Bachs requirements, and payout options.
                Nigerian educators receive <strong>NGN and USD</strong> wallets; United States and other supported countries receive <strong>USD</strong> wallets only.
            </p>

            @if (session('country_status'))
                <p class="text-[13px] font-semibold" style="color: #15803d;" role="status">{{ session('country_status') }}</p>
            @endif

            @if (! $kycApproved)
                @if ($step1Done && ! $editingCountry)
                    <div class="rounded-xl border px-5 py-4 flex flex-wrap items-center justify-between gap-3" style="border-color: #bbf7d0; background: #f0fdf4;">
                        <div class="text-[13px]">
                            <p class="font-bold" style="color: #166534;">✓ Country saved: {{ \App\Support\Countries::name($selectedCode) }} ({{ $selectedCode }})</p>
                            <p class="text-[12.5px] mt-0.5" style="color: #15803d;">{{ $selectedCountryInfo['payout_note'] ?? '' }}</p>
                        </div>
                        <button type="button" wire:click="$set('editingCountry', true)" class="ig-btn ig-btn-ghost shrink-0" style="min-height: 36px; font-size: 12.5px; background: #fff;">
                            Edit country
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
                            <div class="rounded-xl border px-4 py-3 text-[12.5px]" style="border-color: {{ $previewInfo['bachs_supported'] ? '#bfdbfe' : '#fde68a' }}; background: {{ $previewInfo['bachs_supported'] ? '#eff6ff' : '#fffbeb' }}; color: {{ $previewInfo['bachs_supported'] ? '#1e40af' : '#92400e' }};">
                                <strong>{{ $previewInfo['name'] }}:</strong> {{ $previewInfo['payout_note'] }}
                            </div>
                        @endif

                        @error('selectedCountry') <p class="text-[12.5px]" style="color: #dc2626;">{{ $message }}</p> @enderror

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="submit" wire:loading.attr="disabled" class="ig-btn ig-btn-primary" style="min-height: 40px; font-size: 13px;">
                                <span wire:loading.remove wire:target="saveCountry">Save country</span>
                                <span wire:loading wire:target="saveCountry">Saving…</span>
                            </button>
                            @if ($step1Done)
                                <button type="button" wire:click="$set('editingCountry', false)" class="ig-btn ig-btn-ghost" style="min-height: 40px; font-size: 13px;">Cancel</button>
                            @endif
                        </div>
                    </form>
                @endif
            @else
                <div class="rounded-xl border px-5 py-4 text-[13px]" style="border-color: #bbf7d0; background: #f0fdf4;">
                    <p style="color: #166534;">
                        <strong>✓ Locked after verification:</strong> {{ \App\Support\Countries::name($selectedCode) }} ({{ $selectedCode }}) matches your verified Bachs account.
                    </p>
                    <p class="ig-meta text-[12.5px] mt-1">
                        {{ $selectedCountryInfo['payout_note'] ?? '' }}
                    </p>
                    <button type="button" wire:click="$toggle('showCountryChangeForm')" class="ig-btn ig-btn-ghost mt-3" style="min-height: 36px; font-size: 12.5px; background: #fff;">
                        {{ $showCountryChangeForm ? 'Cancel request' : 'Request country change & re-verification' }}
                    </button>

                    @if ($showCountryChangeForm)
                        <form wire:submit="submitCountryChangeRequest" class="mt-4 space-y-3 pt-3 border-t" style="border-color: var(--ig-line);">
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
                                <textarea id="req-reason" wire:model="countryChangeReason" rows="2" placeholder="Explain why you need to update your country and re-verify your Bachs account."
                                    class="w-full rounded-xl border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);"></textarea>
                                @error('countryChangeReason') <p class="text-[12px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                            </div>
                            <button type="submit" class="ig-btn ig-btn-primary" style="min-height: 38px; font-size: 13px;">Submit re-verification request</button>
                        </form>
                    @endif
                </div>
            @endif
        </section>

        {{-- STEP 2: CONFIRM PERSONAL EMAIL VIA OTP --}}
        <section class="ig-card p-5 sm:p-6 space-y-4" aria-label="Step 2: Confirm personal email"
            style="{{ $step2Done ? 'border-color: #86efac;' : '' }}">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="ig-eyebrow text-[11px]">Step 2</p>
                    <h2 class="ig-h2 text-[17px]">Confirm your personal email</h2>
                </div>
                @if ($emailConfirmed)
                    <span class="ig-chip is-green" data-testid="email-verified-badge">✓ PASSED · EMAIL CONFIRMED</span>
                @else
                    <span class="ig-chip">Required before Bachs verification</span>
                @endif
            </div>

            <p class="ig-meta text-[13px]">
                Confirm ownership of your registered personal email address with a 6-digit verification code before continuing to Bachs.
                Email confirmation is separate from Bachs account approval and does not unlock withdrawals by itself.
            </p>

            @if (session('email_otp_status'))
                <p class="text-[13px] font-semibold" style="color: #15803d;" role="status">{{ session('email_otp_status') }}</p>
            @endif
            @error('emailOtp')
                <p class="text-[13px]" style="color: #dc2626;" role="alert">{{ $message }}</p>
            @enderror

            {{-- Proper padding on Registered personal email box --}}
            <div class="rounded-xl border px-5 py-4 space-y-1" style="border-color: {{ $emailConfirmed ? '#bbf7d0' : 'var(--ig-line)' }}; background: {{ $emailConfirmed ? '#f0fdf4' : '#f8fafc' }};">
                <span class="ig-meta block text-[12px] font-semibold">Registered personal email</span>
                <p class="text-[14.5px] font-bold break-all" style="color: var(--ig-ink);">{{ $personalEmail }}</p>
                @if ($emailConfirmed)
                    <p class="text-[12.5px] font-semibold pt-1" style="color: #166534;">
                        ✓ Confirmed{{ $creator->kyc_email_verified_at ? ' on '.$creator->kyc_email_verified_at->format('M j, Y H:i') : '' }}
                    </p>
                @endif
            </div>

            @if (! $selectedCode)
                <p class="ig-meta text-[13px]">Select and save your country in Step 1 before confirming your email.</p>
            @elseif (! $emailConfirmed)
                <div class="space-y-3 pt-1">
                    <div>
                        <button type="button" wire:click="sendEmailOtp" wire:loading.attr="disabled" class="ig-btn ig-btn-ghost" style="min-height: 40px; font-size: 13px;">
                            <span wire:loading.remove wire:target="sendEmailOtp">
                                {{ $emailOtpSent ? 'Resend verification code' : 'Send verification code' }}
                            </span>
                            <span wire:loading wire:target="sendEmailOtp">Sending code…</span>
                        </button>
                    </div>

                    <form wire:submit="verifyEmailOtp" class="flex flex-wrap items-end gap-3 pt-1">
                        <div>
                            <label for="kyc-email-otp" class="block text-[13px] font-bold mb-1">6-digit verification code</label>
                            <input id="kyc-email-otp" type="text" maxlength="6" inputmode="numeric" autocomplete="one-time-code"
                                wire:model="emailOtpCode" placeholder="123456"
                                class="w-44 rounded-xl border px-3.5 py-2 text-[14px] tracking-widest font-mono" style="border-color: var(--ig-line);">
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

        {{-- STEP 3: BACHS ACCOUNT & IDENTITY VERIFICATION --}}
        <section class="ig-card p-5 sm:p-6 space-y-4" aria-label="Step 3: Bachs identity verification"
            style="{{ $step3Done ? 'border-color: #86efac;' : '' }}">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="ig-eyebrow text-[11px]">Step 3</p>
                    <h2 class="ig-h2 text-[17px]">Bachs account &amp; verification</h2>
                </div>
                @if ($kycApproved)
                    <span class="ig-chip is-green">✓ PASSED</span>
                @elseif ($step3Done)
                    <span class="ig-chip is-blue">In progress</span>
                @endif
            </div>

            <p class="ig-meta text-[13px]">
                Payouts and bank verification are handled securely by <strong>Bachs</strong>. Crescias does not collect or store your BVN, NIN, or full bank account numbers directly.
            </p>

            @error('bachs')
                <div class="rounded-xl border px-4 py-3 text-[13px]" role="alert" style="border-color: #fecaca; background: #fef2f2; color: #b91c1c;">
                    {{ $message }}
                </div>
            @enderror

            @if (! $selectedCode)
                <p class="ig-meta text-[13px]">Select and save your country in Step 1 to begin.</p>
            @elseif (! $isSupported)
                <div class="rounded-xl border px-5 py-4 text-[13px]" style="border-color: #fde68a; background: #fffbeb; color: #92400e;">
                    <strong>Country not currently supported for Bachs payouts.</strong>
                    <p class="mt-1">Bachs connected-account onboarding and payouts are not yet enabled for {{ \App\Support\Countries::name($selectedCode) }}. You can continue teaching and publishing courses, or contact support for payout options.</p>
                </div>
            @elseif (! $emailConfirmed)
                <div class="rounded-xl border px-5 py-4 text-[13px] ig-meta" style="border-color: var(--ig-line); background: #f8fafc;">
                    🔒 Confirm your personal email in Step 2 to unlock Bachs setup.
                </div>
            @elseif ($kycApproved)
                <div class="rounded-xl border px-5 py-4 text-[13px]" style="border-color: #bbf7d0; background: #f0fdf4; color: #166534;">
                    <strong>✓ Connected and approved on Bachs.</strong> Manage your payout bank account in Step 5 below.
                </div>
            @else
                <div class="flex flex-wrap items-center gap-3">
                    <button type="button" wire:click="startVerification" wire:loading.attr="disabled" class="ig-btn ig-btn-primary" style="min-height: 42px; font-size: 13.5px;">
                        <span wire:loading.remove wire:target="startVerification">
                            {{ $bachsAccount ? 'Generate Bachs Setup Link' : 'Connect & Start on Bachs' }}
                        </span>
                        <span wire:loading wire:target="startVerification">Connecting to Bachs…</span>
                    </button>

                    @if ($activeVerificationUrl)
                        <a href="{{ $activeVerificationUrl }}" target="_blank" rel="noopener noreferrer" class="ig-btn ig-btn-ghost" style="min-height: 42px; font-size: 13.5px; border-color: #15803d; color: #15803d;">
                            Continue on Bachs →
                        </a>
                    @elseif ($bachsAccount?->hasValidOnboardingLink())
                        <a href="{{ $bachsAccount->onboarding_url }}" target="_blank" rel="noopener noreferrer" class="ig-btn ig-btn-ghost" style="min-height: 42px; font-size: 13.5px;">
                            Resume existing Bachs link →
                        </a>
                    @endif
                </div>

                @if ($bachsAccount && (! empty($bachsAccount->requirements_currently_due) || ! empty($bachsAccount->requirements_past_due)))
                    <div class="rounded-xl border px-5 py-4 text-[12.5px]" style="border-color: #fde68a; background: #fffbeb; color: #92400e;">
                        <p class="font-bold">Items Bachs currently requires:</p>
                        <ul class="mt-1 list-disc list-inside space-y-0.5">
                            @foreach (array_unique(array_merge($bachsAccount->requirements_past_due ?? [], $bachsAccount->requirements_currently_due ?? [])) as $req)
                                <li>{{ str_replace(['_', '.'], ' ', ucfirst($req)) }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            @endif
        </section>

        {{-- STEP 4: VERIFICATION STATUS --}}
        <section class="ig-card p-5 sm:p-6 space-y-4" aria-label="Step 4: Verification status"
            style="{{ $step4Done ? 'border-color: #86efac;' : '' }}">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="ig-eyebrow text-[11px]">Step 4</p>
                    <h2 class="ig-h2 text-[17px]">Verification status</h2>
                </div>
                @php
                    $statusLabel = match ($verificationStatus) {
                        \App\Models\CreatorBachsAccount::STATUS_ACTION_REQUIRED => 'Action required',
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
                <span class="ig-chip {{ $chipClass }}" style="{{ $chipStyle }}" data-testid="kyc-status-badge">{{ $kycApproved ? '✓ PASSED · ' : '' }}{{ strtoupper($statusLabel) }}</span>
            </div>

            @if (session('kyc_status'))
                <p class="text-[13px] font-semibold" style="color: #15803d;" role="status">{{ session('kyc_status') }}</p>
            @endif

            <p class="ig-meta text-[13px]">
                @if ($verificationStatus === \App\Models\CreatorBachsAccount::STATUS_APPROVED)
                    Approved by Bachs{{ $bachsAccount?->verified_at ? ' on '.$bachsAccount->verified_at->format('M j, Y') : '' }}. Proceed to Step 5 to add or review your payout bank account on Bachs.
                @elseif ($verificationStatus === \App\Models\CreatorBachsAccount::STATUS_IN_REVIEW)
                    Bachs has received your details and is reviewing them. Returning from Bachs does not immediately approve your account — check back or click Refresh Status below.
                @elseif ($verificationStatus === \App\Models\CreatorBachsAccount::STATUS_WAITING_FOR_YOU)
                    Your Bachs link has been created. Complete the steps on Bachs, then refresh your status here.
                @elseif ($verificationStatus === \App\Models\CreatorBachsAccount::STATUS_ACTION_REQUIRED)
                    Bachs needs additional information before approving your account. Click "Generate Bachs Setup Link" in Step 3 to finish.
                @elseif ($verificationStatus === \App\Models\CreatorBachsAccount::STATUS_DECLINED)
                    Verification was declined by Bachs{{ $bachsAccount?->requirements_disabled_reason ? ': '.$bachsAccount->requirements_disabled_reason : '.' }} Generate a new link in Step 3 or contact support.
                @elseif ($verificationStatus === \App\Models\CreatorBachsAccount::STATUS_EXPIRED)
                    Your previous Bachs link expired. Generate a fresh link in Step 3 to continue where you left off.
                @else
                    Not started yet. Complete Steps 1–3 to begin.
                @endif
            </p>

            @if ($bachsAccount)
                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                    <span class="ig-meta text-[12px]">
                        Bachs account: <strong class="font-mono">{{ $bachsAccount->account_id }}</strong>
                        @if ($bachsAccount->last_synced_at) · Last synced {{ $bachsAccount->last_synced_at->diffForHumans() }} @endif
                    </span>
                    <button type="button" wire:click="refreshStatus" wire:loading.attr="disabled" class="ig-btn ig-btn-ghost" style="min-height: 36px; font-size: 12.5px;">
                        <span wire:loading.remove wire:target="refreshStatus">Refresh status from Bachs</span>
                        <span wire:loading wire:target="refreshStatus">Checking…</span>
                    </button>
                </div>
            @endif
        </section>

        {{-- STEP 5: PAYOUT DESTINATION (HANDLED BY BACHS HOSTED PAGE — NO DUPLICATE FORM) --}}
        <section class="ig-card p-5 sm:p-6 space-y-4" aria-label="Step 5: Payout destination"
            style="{{ $step5Done ? 'border-color: #86efac;' : '' }}">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="ig-eyebrow text-[11px]">Step 5</p>
                    <h2 class="ig-h2 text-[17px]">Payout destination</h2>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($step5Done)
                        <span class="ig-chip is-green">✓ PASSED</span>
                        <span class="ig-chip is-blue">Editable on Bachs</span>
                    @endif
                    @if ($kycApproved && $bachsAccount)
                        <button type="button" wire:click="refreshPayoutDestinations" class="ig-btn ig-btn-ghost" style="min-height: 34px; font-size: 12px;">
                            Sync from Bachs
                        </button>
                    @endif
                </div>
            </div>

            @if (! $kycApproved)
                <div class="rounded-xl border px-5 py-4 text-[13px] ig-meta" style="border-color: var(--ig-line); background: #f8fafc;">
                    🔒 Payout destination setup unlocks automatically once Bachs approves your account.
                </div>
            @else
                <p class="ig-meta text-[13px]">
                    {{ $selectedCode === 'NG'
                        ? 'Nigerian educators can configure NGN and USD bank accounts directly on Bachs.'
                        : 'Your verified country supports USD payout destinations only.' }}
                    Bachs securely collects and verifies your bank details. Your bank account holder name must match your registered educator name ({{ $creator->name }})@if ($coolingHours > 0), and newly verified bank accounts become active for withdrawals after a <strong>{{ $coolingHours }}-hour security hold</strong>@endif.
                </p>

                @if (session('payout_status'))
                    <p class="text-[13px] font-semibold" style="color: #15803d;" role="status">{{ session('payout_status') }}</p>
                @endif
                @error('payout')
                    <p class="text-[13px]" style="color: #dc2626;" role="alert">{{ $message }}</p>
                @enderror

                @if ($payoutProfiles->isNotEmpty())
                    <ul class="space-y-2.5">
                        @foreach ($payoutProfiles as $pp)
                            @php
                                $inCooling = $pp->is_usable && $pp->available_for_withdrawal_at && $pp->available_for_withdrawal_at->isFuture();
                            @endphp
                            <li class="rounded-xl border px-4 py-3.5 flex flex-wrap items-center justify-between gap-2" style="border-color: var(--ig-line);">
                                <div>
                                    <p class="font-bold text-[14px]">
                                        {{ $pp->currency }} · {{ $pp->destination_metadata['label'] ?? $pp->destination_metadata['bank_name'] ?? $pp->gateway_destination_id }}
                                        @if (! empty($pp->destination_metadata['last4'])) ·•••{{ $pp->destination_metadata['last4'] }} @endif
                                    </p>
                                    <p class="ig-meta text-[12px]">
                                        {{ str_replace('_', ' ', ucfirst($pp->destination_type)) }}
                                        @if ($pp->account_holder_name) · Holder: {{ $pp->account_holder_name }} @endif
                                        @if ($pp->country) · {{ $pp->country }} @endif
                                    </p>
                                    @if ($inCooling)
                                        <p class="text-[12px] font-semibold mt-1" style="color: #b45309;">
                                            ⏳ Name matched — active for withdrawals on {{ $pp->available_for_withdrawal_at->format('M j, Y H:i') }} UTC ({{ $pp->available_for_withdrawal_at->diffForHumans() }}).
                                        </p>
                                    @endif
                                    @if ($pp->status_reason)
                                        <p class="text-[12px] mt-1" style="color: #b91c1c;">{{ $pp->status_reason }}</p>
                                    @endif
                                </div>
                                <span class="ig-chip {{ $pp->is_usable && ! $inCooling ? 'is-green' : ($inCooling ? 'is-blue' : '') }}"
                                    style="{{ in_array($pp->status, ['rejected', 'name_mismatch_review'], true) ? 'background:#fef2f2;color:#b91c1c;' : '' }}">
                                    @if ($inCooling)
                                        COOLING HOLD
                                    @elseif ($pp->is_usable)
                                        ✓ READY FOR WITHDRAWALS
                                    @else
                                        {{ strtoupper(str_replace('_', ' ', $pp->status)) }}
                                    @endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="rounded-xl border px-5 py-4 text-[13px] ig-meta" style="border-color: var(--ig-line); background: #f8fafc;">
                        No payout bank account synced from Bachs yet. Click below to add your bank account directly on Bachs.
                    </div>
                @endif

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <button type="button" wire:click="openHostedPayoutSetup" wire:loading.attr="disabled" class="ig-btn ig-btn-primary" style="min-height: 42px; font-size: 13.5px;">
                        <span wire:loading.remove wire:target="openHostedPayoutSetup">
                            {{ $payoutProfiles->isNotEmpty() ? 'Manage / Add Payout Account on Bachs' : 'Add Payout Account on Bachs' }}
                        </span>
                        <span wire:loading wire:target="openHostedPayoutSetup">Generating secure Bachs link…</span>
                    </button>
                    @if ($activePayoutLinkUrl)
                        <a href="{{ $activePayoutLinkUrl }}" target="_blank" rel="noopener noreferrer" class="ig-btn ig-btn-ghost" style="min-height: 42px; font-size: 13.5px; border-color: #15803d; color: #15803d;">
                            Open Bachs Payout Setup →
                        </a>
                    @endif
                </div>
            @endif
        </section>
    </div>
</div>
