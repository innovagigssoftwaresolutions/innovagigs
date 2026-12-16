<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-7xl mx-auto space-y-5 min-w-0">
        <a href="{{ route('admin.users.index') }}" class="ig-meta font-bold hover:underline text-[13px]" wire:navigate>← All customers</a>

        <header class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h1 class="ig-display text-[22px] sm:text-[26px] break-words">{{ $customer->name }}</h1>
                <p class="ig-meta mt-1 text-[13px] ig-break-id">{{ $customer->email }}</p>
            </div>
            <span class="inline-block px-3 py-1.5 rounded-full text-[12.5px] font-bold shrink-0"
                style="{{ $customer->suspended_at ? 'background:#fee2e2; color:#b91c1c;' : 'background:#dcfce7; color:#15803d;' }}">
                {{ $customer->suspended_at ? 'Suspended' : 'Active' }}
            </span>
        </header>

        @if (session('status'))
            <div class="rounded-lg border px-4 py-3 text-[13.5px] font-semibold break-words" style="border-color: #bbf7d0; background: #f0fdf4; color: #15803d;">{{ session('status') }}</div>
        @endif

        {{-- Profile --}}
        <section aria-label="Customer profile" class="ig-card p-5 min-w-0">
            <h2 class="ig-h2 text-[16px] mb-3">Customer profile</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-3 text-[13.5px]">
                <div class="min-w-0"><dt class="ig-meta text-[12px]">Name</dt><dd class="font-bold break-words">{{ $customer->name }}</dd></div>
                <div class="min-w-0"><dt class="ig-meta text-[12px]">Email</dt><dd class="font-bold ig-break-id">{{ $customer->email }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Role</dt><dd class="font-bold">{{ ucfirst($customer->role ?? 'user') }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Account status</dt><dd class="font-bold">{{ $customer->suspended_at ? 'Suspended' : 'Active' }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Joined</dt><dd class="font-bold">{{ $customer->created_at->format('M d, Y') }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Email verified</dt><dd class="font-bold">{{ $customer->email_verified_at ? $customer->email_verified_at->format('M d, Y') : 'Not verified' }}</dd></div>
                @if ($customer->suspended_at)
                    <div><dt class="ig-meta text-[12px]">Suspended at</dt><dd class="font-bold">{{ $customer->suspended_at->format('M d, Y H:i') }}</dd></div>
                    <div class="min-w-0"><dt class="ig-meta text-[12px]">Suspension reason</dt><dd class="font-bold break-words">{{ $customer->suspension_reason ?: '—' }}</dd></div>
                @endif
            </dl>
        </section>

        {{-- Learning summary --}}
        <section aria-label="Learning summary" class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <div class="ig-card ig-stat"><div class="ig-stat-ic" aria-hidden="true">📚</div><div class="min-w-0"><p class="ig-stat-num" title="{{ \App\Support\NumberFormat::full($enrollments->total()) }}">{{ formatNumber($enrollments->total()) }}</p><p class="ig-stat-label">Enrollments</p></div></div>
            <div class="ig-card ig-stat"><div class="ig-stat-ic" aria-hidden="true">✓</div><div class="min-w-0"><p class="ig-stat-num" title="{{ \App\Support\NumberFormat::full($completedCount) }}">{{ formatNumber($completedCount) }}</p><p class="ig-stat-label">Lessons done</p></div></div>
            <div class="ig-card ig-stat"><div class="ig-stat-ic" aria-hidden="true">💰</div><div class="min-w-0"><p class="ig-stat-label">Total spent</p>@forelse($spentByCurrency as $currency => $amount) @php $symbol = $currency === 'USD' ? '$' : ($currency === 'NGN' ? '₦' : $currency . ' '); @endphp <p class="font-extrabold text-[14px] break-words">{{ $symbol }}{{ number_format((float) $amount, 2) }}</p>@empty<p class="ig-meta text-[13px]">—</p>@endforelse</div></div>
            <div class="ig-card ig-stat"><div class="ig-stat-ic" aria-hidden="true">⭐</div><div class="min-w-0"><p class="ig-stat-num" title="{{ \App\Support\NumberFormat::full($reviewsCount) }}">{{ formatNumber($reviewsCount) }}</p><p class="ig-stat-label">Reviews</p></div></div>
        </section>

        {{-- Learning history + purchases (enrollments are the purchase records) --}}
        <section aria-label="Learning history" class="ig-card overflow-hidden min-w-0">
            <h2 class="ig-h2 text-[16px] px-4 pt-4 pb-1">Learning history & purchases</h2>
            <p class="ig-meta text-[12.5px] px-4 pb-2">What they are learning, when they purchased/enrolled, progress and payment status. Only data that exists is shown.</p>
            @if ($enrollments->isEmpty())
                <p class="ig-meta px-4 pb-5 text-[13px]">No enrollments yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-[13.5px] min-w-[720px]">
                        <thead>
                            <tr class="text-left border-b" style="border-color: var(--ig-line); color: var(--ig-muted);">
                                <th class="px-4 py-3 font-bold">Course</th>
                                <th class="px-4 py-3 font-bold">Purchased</th>
                                <th class="px-4 py-3 font-bold">Progress</th>
                                <th class="px-4 py-3 font-bold text-right">Paid</th>
                                <th class="px-4 py-3 font-bold text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($enrollments as $e)
                                <tr class="border-b last:border-0" style="border-color: var(--ig-line);">
                                    <td class="px-4 py-3 min-w-0"><p class="font-bold break-words max-w-[280px]">{{ $e->course->name ?? '—' }}</p><p class="ig-meta text-[12px] break-words">by {{ $e->course->creator->name ?? '—' }}</p></td>
                                    <td class="px-4 py-3 whitespace-nowrap" style="color: var(--ig-muted);">{{ $e->purchased_at?->format('M d, Y') ?? $e->created_at->format('M d, Y') }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">{{ (int) ($e->progress_percent ?? 0) }}%</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap font-bold">{{ $e->paidAmountLabel() }}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <span class="inline-block px-2.5 py-1 rounded-full text-[12px] font-bold" style="{{ $e->active ? 'background:#dcfce7; color:#15803d;' : 'background:#f1f5f9; color: var(--ig-muted);' }}">{{ $e->active ? 'Active' : 'Inactive' }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="px-4 py-3">{{ $enrollments->links() }}</div>
            @endif
        </section>

        @if ($completedLessons->isNotEmpty())
            <section aria-label="Completed lessons" class="ig-card p-5 min-w-0">
                <h2 class="ig-h2 text-[16px] mb-3">Recently completed lessons</h2>
                <ul class="space-y-2 text-[13.5px]">
                    @foreach ($completedLessons as $lp)
                        <li class="flex flex-wrap justify-between gap-2">
                            <span class="font-bold break-words min-w-0">{{ $lp->lesson->title ?? 'Lesson #'.$lp->lesson_id }}</span>
                            <span class="ig-meta text-[12.5px] shrink-0">{{ $lp->completed_at?->format('M d, Y') ?? '' }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Suspension controls --}}
        <section aria-label="Account controls" class="ig-card p-5 min-w-0">
            <h2 class="ig-h2 text-[16px] mb-1">Account controls</h2>
            <p class="ig-meta text-[12.5px] mb-4">Suspension blocks all protected customer actions server-side. Nothing is deleted.</p>
            @if ($customer->suspended_at)
                <button wire:click="unsuspend" wire:confirm="Restore normal access for this customer?"
                    class="ig-btn ig-btn-primary" style="min-height: 40px; font-size: 13.5px; background: #15803d;">Unsuspend customer</button>
            @else
                @if ($confirmingSuspension)
                    <div class="space-y-3 max-w-xl">
                        <label class="block text-[13px] font-bold" style="color: var(--ig-ink);">Suspension reason (optional)
                            <textarea wire:model="suspendReason" rows="2" maxlength="500" placeholder="e.g. Chargeback abuse…"
                                class="mt-1.5 w-full rounded-lg border px-3.5 py-2.5 text-[14px] font-normal" style="border-color: var(--ig-line); background: #fff;"></textarea>
                        </label>
                        @error('suspendReason') <p class="text-[12.5px] break-words" style="color: #dc2626;">{{ $message }}</p> @enderror
                        <div class="flex flex-wrap gap-2">
                            <button wire:click="suspend" class="ig-btn" style="min-height: 40px; font-size: 13.5px; background: #b91c1c; color: #fff;">Confirm suspension</button>
                            <button wire:click="cancelSuspend" class="ig-btn ig-btn-ghost" style="min-height: 40px; font-size: 13.5px;">Cancel</button>
                        </div>
                    </div>
                @else
                    <button wire:click="startSuspend" class="ig-btn" style="min-height: 40px; font-size: 13.5px; background: #b91c1c; color: #fff;">Suspend customer</button>
                @endif
            @endif
        </section>
    </div>
</div>
