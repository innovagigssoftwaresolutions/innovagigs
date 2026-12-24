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

        {{-- Progress stepper --}}
        @php
            $step1Done = $selectedCode !== null;
            $step2Done = $bachsAccount !== null && $verificationStatus !== \App\Models\CreatorBachsAccount::STATUS_NOT_STARTED;
            $step3Done = $kycApproved;
            $step4Done = $kycApproved && $payoutProfiles->contains(fn ($p) => $p->is_usable);
        @endphp
        <nav aria-label="Verification steps" class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
            @foreach ([
                [1, 'Country', $step1Done],
                [2, 'Bachs Verification', $step2Done],
                [3, 'Verification Status', $step3Done],
                [4, 'Payout Destination', $step4Done],
            ] as [$num, $label, $done])
                <div class="ig-card p-3 flex items-center gap-2.5" style="{{ $done ? 'border-color: #86efac; background: #f0fdf4;' : '' }}">
                    <span class="w-6 h-6 rounded-full flex items-center justify-center text-[11.5px] font-extrabold shrink-0"
                        style="{{ $done ? 'background:#15803d; color:#fff;' : 'background:#eff6ff; color:#1d4ed8;' }}">
                        {{ $done ? '✓' : $num }}
                    </span>
                    <span class="text-[12.5px] font-bold truncate" style="color: var(--ig-ink);">{{ $label }}</span>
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

        {{-- STEP 1: COUNTRY --}}
        <section class="ig-card p-5 sm:p-6 space-y-4" aria-label="Step 1: Country">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="ig-eyebrow text-[11px]">Step 1</p>
                    <h2 class="ig-h2 text-[17px]">Select your country</h2>
                </div>
                @if ($selectedCode)
                    <span class="ig-chip {{ $kycApproved ? 'is-green' : 'is-blue' }}">
                        {{ \App\Support\Countries::name($selectedCode) }} ({{ $selectedCode }}) {{ $kycApproved ? '· Verified' : '' }}
                    </span>
                @else
                    <span class="ig-chip">Not selected</span>
                @endif
            </div>

            <p class="ig-meta text-[13px]">
                Your country is used across Crescias to determine your available wallets, course pricing currencies, Bachs identity requirements, and payout options.
                Nigerian educators receive <strong>NGN and USD</strong> wallets; United States and other supported countries receive <strong>USD</strong> wallets only.
            </p>

            @if (session('country_status'))
                <p class="text-[13px] font-semibold" style="color: #15803d;" role="status">{{ session('country_status') }}</p>
            @endif

            @if (! $kycApproved)
                <form wire:submit="saveCountry" class="space-y-3">
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label for="kyc-country-search" class="block text-[13px] font-bold mb-1">Search countries</label>
                            <input id="kyc-country-search" type="search" wire:model.live.debounce.200ms="countrySearch"
                                placeholder="Type Nigeria, United States, UK..."
                                class="w-full rounded-xl border px-3.5 py-2 text-[14px]" style="border-color: var(--ig-line);">
                        </div>
                        <div>
                            <label for="kyc-country-select" class="block text-[13px] font-bold mb-1">Country</label>
                            <select id="kyc-country-select" wire:model.live="selectedCountry"
                                class="w-full rounded-xl border px-3.5 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                                <option value="">Select your country…</option>
                                @foreach ($filteredCountries as $code => $info)
                                    <option value="{{ $code }}">{{ $info['name'] }} ({{ $code }}){{ $info['bachs_supported'] ? '' : ' — Payouts unavailable' }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    @if ($selectedCountry && ($previewInfo = \App\Support\Countries::find($selectedCountry)))
                        <div class="rounded-xl border p-3 text-[12.5px]" style="border-color: {{ $previewInfo['bachs_supported'] ? '#bfdbfe' : '#fde68a' }}; background: {{ $previewInfo['bachs_supported'] ? '#eff6ff' : '#fffbeb' }}; color: {{ $previewInfo['bachs_supported'] ? '#1e40af' : '#92400e' }};">
                            <strong>{{ $previewInfo['name'] }}:</strong> {{ $previewInfo['payout_note'] }}
                        </div>
                    @endif

                    @error('selectedCountry') <p class="text-[12.5px]" style="color: #dc2626;">{{ $message }}</p> @enderror

                    <button type="submit" wire:loading.attr="disabled" class="ig-btn ig-btn-primary" style="min-height: 40px; font-size: 13px;">
                        <span wire:loading.remove wire:target="saveCountry">Save country</span>
                        <span wire:loading wire:target="saveCountry">Saving…</span>
                    </button>
                </form>
            @else
                <div class="rounded-xl border p-3.5 text-[13px]" style="border-color: var(--ig-line); background: #f8fafc;">
                    <p style="color: var(--ig-ink);">
                        Your country is locked to <strong>{{ \App\Support\Countries::name($selectedCode) }} ({{ $selectedCode }})</strong> to match your verified Bachs account.
                    </p>
                    <p class="ig-meta text-[12.5px] mt-1">
                        {{ $selectedCountryInfo['payout_note'] ?? '' }}
                    </p>
                    <button type="button" wire:click="$toggle('showCountryChangeForm')" class="ig-btn ig-btn-ghost mt-3" style="min-height: 36px; font-size: 12.5px;">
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

        {{-- STEP 2: BACHS IDENTITY VERIFICATION --}}
        <section class="ig-card p-5 sm:p-6 space-y-4" aria-label="Step 2: Bachs identity verification">
            <div>
                <p class="ig-eyebrow text-[11px]">Step 2</p>
                <h2 class="ig-h2 text-[17px]">Bachs identity verification</h2>
                <p class="ig-meta text-[13px] mt-1">
                    Financial regulations require identity verification before payouts can be sent. Verification is handled securely by <strong>Bachs</strong> based on your country's requirements — Crescias does not ask for or store your BVN, NIN, or identity documents directly.
                </p>
            </div>

            @error('bachs')
                <div class="rounded-xl border p-3 text-[13px]" role="alert" style="border-color: #fecaca; background: #fef2f2; color: #b91c1c;">
                    {{ $message }}
                </div>
            @enderror

            @if (! $selectedCode)
                <p class="ig-meta text-[13px]">Select and save your country in Step 1 to begin verification.</p>
            @elseif (! $isSupported)
                <div class="rounded-xl border p-4 text-[13px]" style="border-color: #fde68a; background: #fffbeb; color: #92400e;">
                    <strong>Country not currently supported for Bachs payouts.</strong>
                    <p class="mt-1">Bachs connected-account onboarding and payouts are not yet enabled for {{ \App\Support\Countries::name($selectedCode) }}. You can continue teaching and publishing courses, or contact support for payout options.</p>
                </div>
            @elseif ($kycApproved)
                <div class="rounded-xl border p-4 text-[13px]" style="border-color: #bbf7d0; background: #f0fdf4; color: #166534;">
                    <strong>Identity verified with Bachs.</strong> Your verification is complete and your payout setup is unlocked below.
                </div>
            @else
                <div class="flex flex-wrap items-center gap-3">
                    <button type="button" wire:click="startVerification" wire:loading.attr="disabled" class="ig-btn ig-btn-primary" style="min-height: 42px; font-size: 13.5px;">
                        <span wire:loading.remove wire:target="startVerification">
                            {{ $bachsAccount ? 'Resume / Generate Bachs Verification Link' : 'Start Bachs Identity Verification' }}
                        </span>
                        <span wire:loading wire:target="startVerification">Connecting to Bachs…</span>
                    </button>

                    @if ($activeVerificationUrl)
                        <a href="{{ $activeVerificationUrl }}" target="_blank" rel="noopener noreferrer" class="ig-btn ig-btn-ghost" style="min-height: 42px; font-size: 13.5px; border-color: #15803d; color: #15803d;">
                            Continue to Bachs Verification →
                        </a>
                    @elseif ($bachsAccount?->hasValidOnboardingLink())
                        <a href="{{ $bachsAccount->onboarding_url }}" target="_blank" rel="noopener noreferrer" class="ig-btn ig-btn-ghost" style="min-height: 42px; font-size: 13.5px;">
                            Resume existing Bachs link →
                        </a>
                    @endif
                </div>

                @if ($bachsAccount && (! empty($bachsAccount->requirements_currently_due) || ! empty($bachsAccount->requirements_past_due)))
                    <div class="rounded-xl border p-3.5 text-[12.5px]" style="border-color: #fde68a; background: #fffbeb; color: #92400e;">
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

        {{-- STEP 3: VERIFICATION STATUS --}}
        <section class="ig-card p-5 sm:p-6 space-y-4" aria-label="Step 3: Verification status">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="ig-eyebrow text-[11px]">Step 3</p>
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
                <span class="ig-chip {{ $chipClass }}" style="{{ $chipStyle }}" data-testid="kyc-status-badge">{{ strtoupper($statusLabel) }}</span>
            </div>

            @if (session('kyc_status'))
                <p class="text-[13px] font-semibold" style="color: #15803d;" role="status">{{ session('kyc_status') }}</p>
            @endif

            <p class="ig-meta text-[13px]">
                @if ($verificationStatus === \App\Models\CreatorBachsAccount::STATUS_APPROVED)
                    Approved by Bachs{{ $bachsAccount?->verified_at ? ' on '.$bachsAccount->verified_at->format('M j, Y') : '' }}. Proceed to Step 4 to add or review your payout destination.
                @elseif ($verificationStatus === \App\Models\CreatorBachsAccount::STATUS_IN_REVIEW)
                    Bachs has received your details and is reviewing them. Returning from Bachs does not immediately approve your account — check back or click Refresh Status below.
                @elseif ($verificationStatus === \App\Models\CreatorBachsAccount::STATUS_WAITING_FOR_YOU)
                    Your Bachs verification link has been created. Complete the steps on Bachs, then refresh your status here.
                @elseif ($verificationStatus === \App\Models\CreatorBachsAccount::STATUS_ACTION_REQUIRED)
                    Bachs needs additional information before approving your account. Click "Resume / Generate Bachs Verification Link" in Step 2 to finish.
                @elseif ($verificationStatus === \App\Models\CreatorBachsAccount::STATUS_DECLINED)
                    Verification was declined by Bachs{{ $bachsAccount?->requirements_disabled_reason ? ': '.$bachsAccount->requirements_disabled_reason : '.' }} Generate a new verification link in Step 2 or contact support.
                @elseif ($verificationStatus === \App\Models\CreatorBachsAccount::STATUS_EXPIRED)
                    Your previous Bachs verification link expired. Generate a fresh link in Step 2 to continue where you left off.
                @else
                    Identity verification has not started yet. Complete Step 1 and Step 2 to begin.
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

        {{-- STEP 4: PAYOUT DESTINATION (ONLY AFTER KYC APPROVAL) --}}
        <section class="ig-card p-5 sm:p-6 space-y-4" aria-label="Step 4: Payout destination">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="ig-eyebrow text-[11px]">Step 4</p>
                    <h2 class="ig-h2 text-[17px]">Payout destination</h2>
                </div>
                @if ($kycApproved && $bachsAccount)
                    <button type="button" wire:click="refreshPayoutDestinations" class="ig-btn ig-btn-ghost" style="min-height: 34px; font-size: 12px;">
                        Sync from Bachs
                    </button>
                @endif
            </div>

            @if (! $kycApproved)
                <div class="rounded-xl border p-4 text-[13px] ig-meta" style="border-color: var(--ig-line); background: #f8fafc;">
                    🔒 Payout destination setup unlocks automatically once Bachs approves your identity verification.
                </div>
            @else
                <p class="ig-meta text-[13px]">
                    {{ $selectedCode === 'NG'
                        ? 'Nigerian educators can configure NGN and USD payout destinations on their connected Bachs account.'
                        : 'Your verified country supports USD payout destinations only.' }}
                    Every destination must be approved and marked usable by Bachs before withdrawals can be sent.
                </p>

                @if (session('payout_status'))
                    <p class="text-[13px] font-semibold" style="color: #15803d;" role="status">{{ session('payout_status') }}</p>
                @endif
                @error('payout')
                    <p class="text-[13px]" style="color: #dc2626;" role="alert">{{ $message }}</p>
                @enderror

                {{-- Existing destinations --}}
                @if ($payoutProfiles->isNotEmpty())
                    <ul class="space-y-2">
                        @foreach ($payoutProfiles as $pp)
                            <li class="rounded-xl border p-3.5 flex flex-wrap items-center justify-between gap-2" style="border-color: var(--ig-line);">
                                <div>
                                    <p class="font-bold text-[14px]">
                                        {{ $pp->currency }} · {{ $pp->destination_metadata['label'] ?? $pp->destination_metadata['bank_name'] ?? $pp->gateway_destination_id }}
                                        @if (! empty($pp->destination_metadata['last4'])) ·•••{{ $pp->destination_metadata['last4'] }} @endif
                                    </p>
                                    <p class="ig-meta text-[12px]">
                                        {{ str_replace('_', ' ', ucfirst($pp->destination_type)) }}
                                        @if ($pp->country) · {{ $pp->country }} @endif
                                        @if (! empty($pp->destination_metadata['bank_name'])) · {{ $pp->destination_metadata['bank_name'] }} @endif
                                    </p>
                                    @if ($pp->status_reason)
                                        <p class="text-[12px] mt-0.5" style="color: #b91c1c;">{{ $pp->status_reason }}</p>
                                    @endif
                                </div>
                                <span class="ig-chip {{ $pp->is_usable ? 'is-green' : '' }}" style="{{ $pp->status === 'rejected' ? 'background:#fef2f2;color:#b91c1c;' : '' }}">
                                    {{ $pp->is_usable ? 'APPROVED · USABLE' : strtoupper($pp->status) }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif

                {{-- Hosted Bachs destination link --}}
                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <button type="button" wire:click="openHostedPayoutSetup" wire:loading.attr="disabled" class="ig-btn ig-btn-ghost" style="min-height: 40px; font-size: 13px;">
                        <span wire:loading.remove wire:target="openHostedPayoutSetup">Add via Bachs Hosted Link</span>
                        <span wire:loading wire:target="openHostedPayoutSetup">Generating link…</span>
                    </button>
                    @if ($activePayoutLinkUrl)
                        <a href="{{ $activePayoutLinkUrl }}" target="_blank" rel="noopener noreferrer" class="ig-btn ig-btn-primary" style="min-height: 40px; font-size: 13px;">
                            Open Bachs Payout Setup →
                        </a>
                    @endif
                </div>

                {{-- Direct API payout destination registration --}}
                <form wire:submit="addPayoutDestination" class="pt-4 border-t grid gap-4 sm:grid-cols-2" style="border-color: var(--ig-line);">
                    <div>
                        <label for="pp-currency" class="block text-[13px] font-bold mb-1">Currency</label>
                        <select id="pp-currency" wire:model.live="payoutCurrency" class="w-full rounded-xl border px-3.5 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                            @foreach ($allowedCurrencies as $curr)
                                <option value="{{ $curr }}">{{ $curr }}</option>
                            @endforeach
                        </select>
                        @error('payoutCurrency') <p class="text-[12px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="pp-type" class="block text-[13px] font-bold mb-1">Destination type</label>
                        <select id="pp-type" wire:model="destinationType" class="w-full rounded-xl border px-3.5 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                            <option value="bank_account">Bank account</option>
                            @if ($payoutCurrency === 'USD')
                                <option value="wire">International / Wire transfer</option>
                            @endif
                        </select>
                        @error('destinationType') <p class="text-[12px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="pp-account-name" class="block text-[13px] font-bold mb-1">Account holder name</label>
                        <input id="pp-account-name" type="text" wire:model="accountName" class="w-full rounded-xl border px-3.5 py-2 text-[14px]" style="border-color: var(--ig-line);">
                        @error('accountName') <p class="text-[12px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="pp-bank" class="block text-[13px] font-bold mb-1">Bank name</label>
                        <input id="pp-bank" type="text" wire:model="bankName" placeholder="{{ $payoutCurrency === 'NGN' ? 'e.g. Access Bank, GTBank' : 'e.g. Chase, Mercury, Barclays' }}" class="w-full rounded-xl border px-3.5 py-2 text-[14px]" style="border-color: var(--ig-line);">
                        @error('bankName') <p class="text-[12px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="pp-account-number" class="block text-[13px] font-bold mb-1">Account number / IBAN</label>
                        <input id="pp-account-number" type="text" wire:model="accountNumber" autocomplete="off" class="w-full rounded-xl border px-3.5 py-2 text-[14px]" style="border-color: var(--ig-line);">
                        @error('accountNumber') <p class="text-[12px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                    </div>

                    @if ($payoutCurrency === 'NGN')
                        <div>
                            <label for="pp-bank-code" class="block text-[13px] font-bold mb-1">Nigerian bank code</label>
                            <input id="pp-bank-code" type="text" wire:model="bankCode" placeholder="e.g. 044, 058" class="w-full rounded-xl border px-3.5 py-2 text-[14px]" style="border-color: var(--ig-line);">
                            @error('bankCode') <p class="text-[12px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                        </div>
                    @else
                        <div>
                            <label for="pp-routing" class="block text-[13px] font-bold mb-1">Routing number (US) / SWIFT / BIC</label>
                            <input id="pp-routing" type="text" wire:model="routingNumber" placeholder="ABA routing or SWIFT/BIC" class="w-full rounded-xl border px-3.5 py-2 text-[14px]" style="border-color: var(--ig-line);">
                            @error('routingNumber') <p class="text-[12px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <div class="sm:col-span-2">
                        <label for="pp-label" class="block text-[13px] font-bold mb-1">Nickname / Label (optional)</label>
                        <input id="pp-label" type="text" wire:model="accountLabel" placeholder="Primary payout account" class="w-full rounded-xl border px-3.5 py-2 text-[14px]" style="border-color: var(--ig-line);">
                    </div>

                    <div class="sm:col-span-2">
                        <button type="submit" wire:loading.attr="disabled" class="ig-btn ig-btn-primary" style="min-height: 42px; font-size: 13.5px;">
                            <span wire:loading.remove wire:target="addPayoutDestination">Register payout destination with Bachs</span>
                            <span wire:loading wire:target="addPayoutDestination">Submitting to Bachs…</span>
                        </button>
                    </div>
                </form>
            @endif
        </section>
    </div>
</div>
