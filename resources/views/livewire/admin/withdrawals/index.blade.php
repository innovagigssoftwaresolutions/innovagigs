<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="ig-display text-[24px]">Withdrawals Queue</h1>
            <p class="ig-meta mt-1 text-[13px]">Primary admin only. All actions are logged to financial_audit_logs.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" wire:click="reconcileNow" wire:loading.attr="disabled" class="ig-btn ig-btn-ghost" style="min-height: 38px; font-size: 12.5px;">
                <span wire:loading.remove wire:target="reconcileNow">Reconcile with Bachs</span>
                <span wire:loading wire:target="reconcileNow">Reconciling…</span>
            </button>
            <select wire:model.live="statusFilter" class="rounded-xl border px-3 py-2 text-[13px] bg-white" style="border-color: var(--ig-line);">
            <option value="all">All statuses</option>
            <option value="pending_review">Pending review</option>
            <option value="approved">Approved</option>
            <option value="submitting">Submitting</option>
            <option value="processing">Processing</option>
            <option value="successful">Successful</option>
            <option value="failed">Failed</option>
            <option value="rejected">Rejected</option>
            <option value="reversed">Reversed</option>
            <option value="awaiting_otp">Awaiting OTP</option>
        </select>
        </div>
    </div>

    @if (session('status'))
        <div class="ig-card p-3 text-[13px] font-semibold" style="color: #15803d;">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="ig-card p-3 text-[13px] font-semibold" style="color: #b91c1c;">{{ session('error') }}</div>
    @endif

    <div class="space-y-3">
        @forelse ($withdrawals as $w)
            @php $sym = $w->currency === 'USD' ? '$' : '₦'; @endphp
            <div class="ig-card p-4 space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="font-bold text-[14.5px]">
                            {{ $w->internal_reference }} · {{ $sym }}{{ number_format((float) $w->amount, 2) }}
                            <span class="ig-meta font-normal">(fee {{ $sym }}{{ number_format((float) $w->fee, 2) }}, total {{ $sym }}{{ number_format((float) $w->total_debited, 2) }})</span>
                        </p>
                        <p class="ig-meta text-[12px]">
                            {{ $w->creator?->name }} ({{ $w->creator?->email }}) · Dest: {{ $w->payoutProfile?->gateway_destination_id }} ({{ $w->currency }})
                            @if ($w->gateway_payout_id) · Bachs ID: <strong>{{ $w->gateway_payout_id }}</strong> @endif
                        </p>
                        @if ($w->failure_reason)
                            <p class="text-[12px]" style="color:#b91c1c;">{{ $w->failure_reason }}</p>
                        @endif
                    </div>
                    <span class="ig-chip {{ $w->status === 'successful' ? 'is-green' : (in_array($w->status, ['pending_review', 'approved', 'submitting', 'processing'], true) ? 'is-blue' : '') }}">
                        {{ strtoupper(str_replace('_', ' ', $w->status)) }}
                    </span>
                </div>

                @if ($w->status === \App\Models\Withdrawal::PENDING_REVIEW)
                    <div class="flex flex-wrap items-center gap-2 pt-2">
                        <button type="button" wire:click="approve({{ $w->id }})" class="ig-btn ig-btn-primary" style="min-height: 36px; font-size: 12.5px;">Approve</button>
                        <input type="text" wire:model="rejectionReasons.{{ $w->id }}" placeholder="Rejection reason"
                            class="rounded-lg border px-3 py-1.5 text-[13px]" style="border-color: var(--ig-line);">
                        <button type="button" wire:click="reject({{ $w->id }})" class="ig-btn ig-btn-ghost" style="min-height: 36px; font-size: 12.5px; color:#b91c1c;">Reject</button>
                    </div>
                    @error("rejectionReasons.{$w->id}") <p class="text-[12px]" style="color:#dc2626;">{{ $message }}</p> @enderror
                @elseif ($w->status === \App\Models\Withdrawal::APPROVED)
                    <div class="flex flex-wrap items-center gap-2 pt-2">
                        <button type="button" wire:click="processPayout({{ $w->id }})" class="ig-btn ig-btn-primary" style="min-height: 36px; font-size: 12.5px;">Process payout via Bachs</button>
                        <input type="text" wire:model="rejectionReasons.{{ $w->id }}" placeholder="Rejection reason"
                            class="rounded-lg border px-3 py-1.5 text-[13px]" style="border-color: var(--ig-line);">
                        <button type="button" wire:click="reject({{ $w->id }})" class="ig-btn ig-btn-ghost" style="min-height: 36px; font-size: 12.5px; color:#b91c1c;">Reject</button>
                    </div>
                    @error("rejectionReasons.{$w->id}") <p class="text-[12px]" style="color:#dc2626;">{{ $message }}</p> @enderror
                @elseif ($w->status === \App\Models\Withdrawal::SUBMITTING)
                    <p class="text-[12.5px] font-semibold" style="color: #b45309;">
                        Awaiting Bachs confirmation — cannot be rejected or refunded until reconciled.
                    </p>
                @elseif (in_array($w->status, [\App\Models\Withdrawal::FAILED, \App\Models\Withdrawal::REVERSED], true) && $w->gateway_transfer_id && ! $w->gateway_clawback_transfer_id)
                    <div class="flex flex-wrap items-center gap-2 pt-2">
                        <button type="button" wire:click="clawbackTransfer({{ $w->id }})" class="ig-btn ig-btn-ghost" style="min-height: 36px; font-size: 12.5px; color:#b45309;">
                            Claw back connected-account transfer ({{ $w->gateway_transfer_id }})
                        </button>
                    </div>
                @elseif ($w->gateway_clawback_transfer_id)
                    <p class="text-[12px]" style="color: #15803d;">
                        ✓ Transfer clawed back to platform balance ({{ $w->gateway_clawback_transfer_id }}).
                    </p>
                @endif
            </div>
        @empty
            <div class="ig-card p-4 text-[13px] ig-meta">No withdrawals found for this filter.</div>
        @endforelse
    </div>

    {{-- Financial Audit Logs --}}
    <section class="ig-card p-5" aria-label="Financial audit logs">
        <h2 class="ig-h2 text-[16px]">Recent financial audit logs</h2>
        <div class="mt-3 space-y-2">
            @forelse ($auditLogs as $log)
                <div class="rounded-xl border p-3 text-[12.5px]" style="border-color: var(--ig-line);">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-bold font-mono">{{ $log->action }}</span>
                        <span class="ig-meta">{{ $log->actor_name ?? 'System' }} · {{ \Carbon\Carbon::parse($log->created_at)->format('M j, Y H:i') }}</span>
                    </div>
                    @if ($log->reason)
                        <p class="ig-meta mt-1">{{ $log->reason }}</p>
                    @endif
                </div>
            @empty
                <p class="ig-meta text-[13px]">No audit log entries recorded yet.</p>
            @endforelse
        </div>
    </section>
</div>
