<div class="space-y-6">
    <div>
        <h1 class="ig-display text-[24px]">Educator KYC &amp; Payout Accounts</h1>
        <p class="ig-meta mt-1 text-[13px]">Primary admin finance console. View Bachs identity verification statuses, country reconciliation flags, and payout destinations.</p>
    </div>

    @if (session('status'))
        <div class="ig-card p-3 text-[13px] font-semibold" style="color: #15803d;">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="ig-card p-3 text-[13px] font-semibold" style="color: #b91c1c;">{{ session('error') }}</div>
    @endif

    {{-- Country reconciliation / action needed alerts --}}
    @if ($reconciliationCreators->isNotEmpty())
        <section class="ig-card p-5" style="border-color: #fecaca; background: #fef2f2;">
            <h2 class="ig-h2 text-[16px]" style="color: #991b1b;">Country reconciliation required ({{ $reconciliationCreators->count() }})</h2>
            <div class="mt-3 space-y-2">
                @foreach ($reconciliationCreators as $rc)
                    <div class="rounded-xl border p-3 bg-white flex flex-wrap items-center justify-between gap-2" style="border-color: #fecaca;">
                        <div class="text-[13px]">
                            <p class="font-bold">{{ $rc->name }} <span class="ig-meta font-normal">({{ $rc->email }})</span></p>
                            <p class="ig-meta text-[12px]">
                                Crescias country: <strong>{{ $rc->selectedCountryCode() ?? 'Unset' }}</strong>
                                · Bachs country: <strong>{{ $rc->bachsAccount?->country ?? 'None' }}</strong>
                                @if ($rc->country_change_requested_to)
                                    · Requested change to: <strong>{{ $rc->country_change_requested_to }}</strong> ({{ $rc->country_change_reason }})
                                @endif
                            </p>
                        </div>
                        @if ($rc->bachsAccount)
                            <button type="button" wire:click="syncBachsAccount({{ $rc->id }})" class="ig-btn ig-btn-ghost" style="min-height: 34px; font-size: 12px;">Sync from Bachs</button>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Bachs Connected Accounts --}}
    <section class="ig-card p-5">
        <h2 class="ig-h2 text-[16px]">Bachs Identity Verification</h2>
        <div class="mt-4 space-y-3">
            @forelse ($bachsAccounts as $acct)
                @php
                    $c = $acct->creator;
                    $mismatch = $c && $c->hasCountryMismatch();
                @endphp
                <div class="rounded-xl border p-4 flex flex-wrap items-center justify-between gap-3" style="border-color: var(--ig-line);">
                    <div class="space-y-1">
                        <p class="font-bold text-[14.5px]">
                            {{ $c?->name ?? 'Creator #'.$acct->creator_id }}
                            <span class="ig-meta font-normal">({{ $c?->email }})</span>
                        </p>
                        <p class="ig-meta text-[12px]">
                            Bachs ID: <span class="font-mono">{{ $acct->account_id }}</span>
                            · Country: <strong>{{ $acct->country ?? '—' }}</strong>
                            · Collector: <strong>{{ $acct->requirements_collector ?? '—' }}</strong>
                            @if ($mismatch) · <span style="color:#b91c1c; font-weight:700;">COUNTRY MISMATCH</span> @endif
                        </p>
                        @if (! empty($acct->requirements_currently_due) || ! empty($acct->requirements_past_due))
                            <p class="text-[12px]" style="color: #b45309;">
                                Action needed: {{ implode(', ', array_unique(array_merge($acct->requirements_past_due ?? [], $acct->requirements_currently_due ?? []))) }}
                            </p>
                        @endif
                        @if ($acct->requirements_disabled_reason)
                            <p class="text-[12px]" style="color: #b91c1c;">Reason: {{ $acct->requirements_disabled_reason }}</p>
                        @endif
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="ig-chip {{ $acct->isApproved() ? 'is-green' : 'is-blue' }}">{{ strtoupper($acct->statusLabel()) }}</span>
                        <button type="button" wire:click="syncBachsAccount({{ $acct->creator_id }})" class="ig-btn ig-btn-ghost" style="min-height: 34px; font-size: 12px;">Sync</button>
                    </div>
                </div>
            @empty
                <p class="ig-meta text-[13px]">No Bachs connected accounts created yet.</p>
            @endforelse
        </div>
    </section>

    {{-- Payout Destinations --}}
    <section class="ig-card p-5">
        <h2 class="ig-h2 text-[16px]">Payout destinations</h2>
        <div class="mt-4 space-y-2">
            @forelse ($payoutProfiles as $pp)
                <div class="rounded-xl border p-3 flex flex-wrap items-center justify-between gap-2" style="border-color: var(--ig-line);">
                    <div>
                        <p class="font-bold text-[14px]">
                            {{ $pp->creator?->name ?? 'Creator #'.$pp->creator_id }} · {{ $pp->currency }}
                            @if ($pp->country) ({{ $pp->country }}) @endif
                            · <span class="font-mono text-[12.5px]">{{ $pp->gateway_destination_id }}</span>
                        </p>
                        <p class="ig-meta text-[12px]">
                            {{ $pp->destination_type }}
                            @if ($pp->bachs_account_id) · Account: {{ $pp->bachs_account_id }} @endif
                            · Status: {{ strtoupper($pp->status) }} · Usable: {{ $pp->is_usable ? 'Yes' : 'No' }}
                            @if ($pp->status_reason) · <span style="color:#b91c1c;">{{ $pp->status_reason }}</span> @endif
                        </p>
                    </div>
                    <div class="flex gap-2">
                        @if (! $pp->is_usable)
                            <button type="button" wire:click="approvePayoutProfile({{ $pp->id }})" class="ig-btn ig-btn-primary" style="min-height: 36px; font-size: 12.5px;">Approve</button>
                        @else
                            <button type="button" wire:click="disablePayoutProfile({{ $pp->id }})" class="ig-btn ig-btn-ghost" style="min-height: 36px; font-size: 12.5px; color:#b91c1c;">Disable</button>
                        @endif
                    </div>
                </div>
            @empty
                <p class="ig-meta text-[13px]">No payout destinations submitted yet.</p>
            @endforelse
        </div>
    </section>

    {{-- KYC Submissions History (Bachs mirrored + legacy manual) --}}
    <section class="ig-card p-5">
        <h2 class="ig-h2 text-[16px]">KYC records</h2>
        <div class="mt-4 space-y-3">
            @forelse ($submissions as $s)
                @php
                    $profileCountry = $s->creator?->countryCode();
                    $countryMatch = $profileCountry === strtoupper($s->country);
                @endphp
                <div class="rounded-xl border p-4 space-y-2" style="border-color: var(--ig-line);">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="font-bold text-[14.5px]">{{ $s->legal_name }} <span class="ig-meta font-normal">({{ $s->creator?->email }})</span></p>
                            <p class="ig-meta text-[12px]">
                                Provider: <strong>{{ strtoupper($s->provider ?? 'manual') }}</strong>
                                · Country: <strong>{{ strtoupper($s->country) }}</strong>
                                · Profile country: <strong>{{ $profileCountry }}</strong>
                                @if (! $countryMatch)<span style="color:#b91c1c; font-weight:700;"> (MISMATCH)</span>@endif
                            </p>
                        </div>
                        <span class="ig-chip {{ $s->status === 'approved' ? 'is-green' : ($s->status === 'rejected' ? '' : 'is-blue') }}">{{ strtoupper($s->status) }}</span>
                    </div>

                    @if (($s->provider ?? 'manual') !== 'bachs' && $s->id_document_path && ! str_starts_with($s->id_document_path, 'bachs:'))
                        <div class="flex flex-wrap gap-3 text-[12.5px]">
                            <a href="{{ route('admin.kyc.document', [$s->id, 'id']) }}" target="_blank" class="underline font-semibold" style="color: var(--ig-learn);">View ID document</a>
                            @if ($s->supporting_document_path)
                                <a href="{{ route('admin.kyc.document', [$s->id, 'supporting']) }}" target="_blank" class="underline font-semibold" style="color: var(--ig-learn);">View supporting document</a>
                            @endif
                        </div>

                        @if ($s->status === 'pending')
                            <div class="flex flex-wrap items-center gap-2 pt-2">
                                <button type="button" wire:click="approveKyc({{ $s->id }})" class="ig-btn ig-btn-primary" style="min-height: 38px; font-size: 13px;">Approve</button>
                                <input type="text" wire:model="rejectionReasons.{{ $s->id }}" placeholder="Rejection reason"
                                    class="rounded-lg border px-3 py-1.5 text-[13px]" style="border-color: var(--ig-line);">
                                <button type="button" wire:click="rejectKyc({{ $s->id }})" class="ig-btn ig-btn-ghost" style="min-height: 38px; font-size: 13px; color:#b91c1c;">Reject</button>
                            </div>
                            @error("rejectionReasons.{$s->id}") <p class="text-[12px]" style="color:#dc2626;">{{ $message }}</p> @enderror
                        @endif
                    @endif
                </div>
            @empty
                <p class="ig-meta text-[13px]">No KYC records yet.</p>
            @endforelse
        </div>
    </section>
</div>
