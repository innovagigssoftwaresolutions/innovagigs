<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-7xl mx-auto space-y-5 min-w-0">
        <header>
            <h1 class="ig-display text-[22px] sm:text-[26px]">Settings</h1>
            <p class="ig-meta mt-1 text-[13px]">Platform financial controls (primary admin) and read-only system overview.</p>
        </header>

        {{-- Primary Admin Financial & Payout Controls --}}
        <section aria-label="Financial and payout controls" class="ig-card p-5 sm:p-6 min-w-0 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="ig-h2 text-[17px]">Revenue Split, Withdrawal Limits &amp; Payout Safety</h2>
                    <p class="ig-meta text-[12.5px] mt-0.5">
                        Controls how course revenue is split between Crescias and educators, withdrawal limits per currency, and anti-fraud payout holds.
                    </p>
                </div>
                @if (! $isPrimaryAdmin)
                    <span class="ig-chip">Primary admin only</span>
                @endif
            </div>

            @if (session('financial_settings_status'))
                <div class="rounded-xl border px-4 py-3 text-[13px] font-semibold" role="status" style="border-color: #bbf7d0; background: #f0fdf4; color: #15803d;">
                    {{ session('financial_settings_status') }}
                </div>
            @endif

            <form wire:submit="saveFinancialSettings" class="space-y-5">
                {{-- Revenue Split --}}
                <div class="rounded-xl border p-4 space-y-3" style="border-color: var(--ig-line); background: #f8fafc;">
                    <p class="font-bold text-[14px]" style="color: var(--ig-ink);">Revenue Split (applies to new course purchases)</p>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label for="fs-crescias-pct" class="block text-[13px] font-bold mb-1">Crescias share (%)</label>
                            <input id="fs-crescias-pct" type="number" step="0.01" min="0" max="100"
                                wire:model.live="cresciasPercentage" @disabled(! $isPrimaryAdmin)
                                class="w-full rounded-xl border px-3.5 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                            @error('cresciasPercentage') <p class="text-[12px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="fs-educator-pct" class="block text-[13px] font-bold mb-1">Educator share (%)</label>
                            <input id="fs-educator-pct" type="number" step="0.01" min="0" max="100"
                                wire:model.live="educatorPercentage" @disabled(! $isPrimaryAdmin)
                                class="w-full rounded-xl border px-3.5 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                            @error('educatorPercentage') <p class="text-[12px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <p class="ig-meta text-[12px]">
                        Current split: <strong>{{ $educatorPercentage }}%</strong> to educator · <strong>{{ $cresciasPercentage }}%</strong> to Crescias.
                    </p>
                </div>

                {{-- Min / Max Withdrawal Limits --}}
                <div class="rounded-xl border p-4 space-y-3" style="border-color: var(--ig-line); background: #f8fafc;">
                    <p class="font-bold text-[14px]" style="color: var(--ig-ink);">Withdrawal Limits (leave maximum blank or 0 for no limit)</p>
                    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div>
                            <label for="fs-min-ngn" class="block text-[13px] font-bold mb-1">Min withdrawal (NGN)</label>
                            <input id="fs-min-ngn" type="number" step="0.01" min="1"
                                wire:model="minWithdrawalNgn" @disabled(! $isPrimaryAdmin)
                                class="w-full rounded-xl border px-3.5 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                            @error('minWithdrawalNgn') <p class="text-[12px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="fs-max-ngn" class="block text-[13px] font-bold mb-1">Max withdrawal (NGN)</label>
                            <input id="fs-max-ngn" type="number" step="0.01" min="0" placeholder="No limit"
                                wire:model="maxWithdrawalNgn" @disabled(! $isPrimaryAdmin)
                                class="w-full rounded-xl border px-3.5 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                            @error('maxWithdrawalNgn') <p class="text-[12px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="fs-min-usd" class="block text-[13px] font-bold mb-1">Min withdrawal (USD)</label>
                            <input id="fs-min-usd" type="number" step="0.01" min="1"
                                wire:model="minWithdrawalUsd" @disabled(! $isPrimaryAdmin)
                                class="w-full rounded-xl border px-3.5 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                            @error('minWithdrawalUsd') <p class="text-[12px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="fs-max-usd" class="block text-[13px] font-bold mb-1">Max withdrawal (USD)</label>
                            <input id="fs-max-usd" type="number" step="0.01" min="0" placeholder="No limit"
                                wire:model="maxWithdrawalUsd" @disabled(! $isPrimaryAdmin)
                                class="w-full rounded-xl border px-3.5 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                            @error('maxWithdrawalUsd') <p class="text-[12px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                {{-- Payout Safety Controls --}}
                <div class="rounded-xl border p-4 space-y-3" style="border-color: var(--ig-line); background: #f8fafc;">
                    <p class="font-bold text-[14px]" style="color: var(--ig-ink);">Payout Anti-Fraud Safety Controls</p>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label for="fs-hold-days" class="block text-[13px] font-bold mb-1">New educator settlement hold (days)</label>
                            <input id="fs-hold-days" type="number" min="0" max="90"
                                wire:model="newEducatorHoldDays" @disabled(! $isPrimaryAdmin)
                                class="w-full rounded-xl border px-3.5 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                            <p class="ig-meta text-[11.5px] mt-1">Holds new educator earnings (fewer than 3 successful payouts) to protect against chargebacks. Recommended: 7–14 days.</p>
                            @error('newEducatorHoldDays') <p class="text-[12px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="fs-cooling-hours" class="block text-[13px] font-bold mb-1">New bank destination cooling hold (hours)</label>
                            <input id="fs-cooling-hours" type="number" min="0" max="168"
                                wire:model="destinationCoolingHours" @disabled(! $isPrimaryAdmin)
                                class="w-full rounded-xl border px-3.5 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                            <p class="ig-meta text-[11.5px] mt-1">Waits before a newly added bank account can receive withdrawals. Recommended: 24–48 hours.</p>
                            @error('destinationCoolingHours') <p class="text-[12px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <label class="flex items-start gap-2.5 text-[13px] cursor-pointer pt-1">
                        <input type="checkbox" wire:model="strictBankNameMatch" @disabled(! $isPrimaryAdmin) class="mt-0.5 accent-blue-600">
                        <span>
                            <strong>Require bank account holder name to match registered educator name</strong>
                            <span class="ig-meta block text-[12px]">Blocks third-party / mule bank accounts during payout destination registration.</span>
                        </span>
                    </label>
                </div>

                @if ($isPrimaryAdmin)
                    <div>
                        <button type="submit" wire:loading.attr="disabled" class="ig-btn ig-btn-primary" style="min-height: 42px; font-size: 13.5px;">
                            <span wire:loading.remove wire:target="saveFinancialSettings">Save financial settings</span>
                            <span wire:loading wire:target="saveFinancialSettings">Saving…</span>
                        </button>
                    </div>
                @endif
            </form>
        </section>

        <section aria-label="Platform data" class="ig-card p-5 min-w-0">
            <h2 class="ig-h2 text-[16px] mb-3">Platform data</h2>
            <dl class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-x-6 gap-y-3 text-[13.5px]">
                <div><dt class="ig-meta text-[12px]">Users</dt><dd class="font-extrabold text-[17px]" title="{{ \App\Support\NumberFormat::full($stats['users']) }}">{{ formatNumber($stats['users']) }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Admins</dt><dd class="font-extrabold text-[17px]" title="{{ \App\Support\NumberFormat::full($stats['admins']) }}">{{ formatNumber($stats['admins']) }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Creators</dt><dd class="font-extrabold text-[17px]" title="{{ \App\Support\NumberFormat::full($stats['creators']) }}">{{ formatNumber($stats['creators']) }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Courses</dt><dd class="font-extrabold text-[17px]" title="{{ \App\Support\NumberFormat::full($stats['courses']) }}">{{ formatNumber($stats['courses']) }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Enrollments</dt><dd class="font-extrabold text-[17px]" title="{{ \App\Support\NumberFormat::full($stats['enrollments']) }}">{{ formatNumber($stats['enrollments']) }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Reviews</dt><dd class="font-extrabold text-[17px]" title="{{ \App\Support\NumberFormat::full($stats['reviews']) }}">{{ formatNumber($stats['reviews']) }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Pending applications</dt><dd class="font-extrabold text-[17px]" title="{{ \App\Support\NumberFormat::full($stats['pending_applications']) }}">{{ formatNumber($stats['pending_applications']) }}</dd></div>
            </dl>
        </section>

        <section aria-label="Mail configuration" class="ig-card p-5 min-w-0">
            <h2 class="ig-h2 text-[16px] mb-1">Mail configuration</h2>
            <p class="ig-meta text-[12.5px] mb-3">Uses the existing configured mail system (.env). Credentials are never shown here.</p>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-[13.5px]">
                <div class="min-w-0"><dt class="ig-meta text-[12px]">Mailer</dt><dd class="font-bold break-words">{{ $mail['mailer'] ?? '—' }}</dd></div>
                <div class="min-w-0"><dt class="ig-meta text-[12px]">Host</dt><dd class="font-bold break-words">{{ $mail['host'] ?? '—' }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Port</dt><dd class="font-bold">{{ $mail['port'] ?? '—' }}</dd></div>
                <div class="min-w-0"><dt class="ig-meta text-[12px]">From address</dt><dd class="font-bold ig-break-id">{{ $mail['from'] ?? '—' }}</dd></div>
            </dl>
        </section>

        <section aria-label="Environment" class="ig-card p-5 min-w-0">
            <h2 class="ig-h2 text-[16px] mb-3">Environment</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-[13.5px]">
                <div class="min-w-0"><dt class="ig-meta text-[12px]">App URL</dt><dd class="font-bold ig-break-id">{{ config('app.url') }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Environment</dt><dd class="font-bold">{{ config('app.env') }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Admin login</dt><dd class="font-bold ig-break-id">{{ route('admin.login') }}</dd></div>
            </dl>
        </section>
    </div>
</div>
