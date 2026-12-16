<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-7xl mx-auto space-y-5 min-w-0">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h1 class="ig-display text-[22px] sm:text-[26px]">Purchases</h1>
                <p class="ig-meta mt-1 text-[13px]">Real enrollment records — the platform's purchase history.</p>
            </div>
            <div class="ig-card px-4 py-2.5 min-w-0">
                <p class="ig-meta text-[11.5px]">Sales after gateway fees</p>
                @forelse($settledSales as $sale)
                    @php
                        $currency = $sale->settlement_currency;
                        $symbol = $currency === 'USD' ? '$' : ($currency === 'NGN' ? '₦' : $currency . ' ');
                        $environment = $sale->gateway_environment ? ucfirst($sale->gateway_environment) : 'Unknown environment';
                    @endphp
                    <p class="font-extrabold text-[15px] break-words" style="color: #15803d;">
                        {{ $symbol }}{{ number_format((float) $sale->total, 2) }}
                        <span class="ig-meta text-[11px] font-semibold">{{ $environment }} · {{ $currency }}</span>
                    </p>
                @empty
                    <p class="ig-meta text-[13px]">—</p>
                @endforelse
            </div>
        </header>

        <div class="flex flex-wrap gap-2.5">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search customer or course…"
                class="rounded-lg border px-3.5 py-2 text-[13.5px] bg-white min-w-0 flex-1 sm:max-w-xs" style="border-color: var(--ig-line);">
            <select wire:model.live="status" class="rounded-lg border px-3 py-2 text-[13px] bg-white" style="border-color: var(--ig-line);">
                <option value="all">All statuses</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
            <select wire:model.live="course" class="rounded-lg border px-3 py-2 text-[13px] bg-white max-w-[220px]" style="border-color: var(--ig-line);">
                <option value="all">All courses</option>
                @foreach ($courses as $c)
                    <option value="{{ $c->id }}">{{ \Illuminate\Support\Str::limit($c->name, 40) }}</option>
                @endforeach
            </select>
        </div>

        {{-- Mobile cards --}}
        <div class="grid gap-3 sm:hidden">
            @forelse ($purchases as $p)
                <div class="ig-card p-4 min-w-0">
                    <p class="font-bold text-[14px] break-words">{{ $p->course->name ?? '—' }}</p>
                    <p class="text-[13px] mt-0.5 break-words">{{ $p->user->name ?? '—' }}</p>
                    <p class="ig-meta text-[12px] ig-break-id">{{ $p->user->email ?? '' }}</p>
                    <div class="flex items-center justify-between mt-2 gap-2">
                        <span class="ig-meta text-[12.5px] shrink-0">{{ $p->purchased_at?->format('M d, Y') ?? $p->created_at->format('M d, Y') }}</span>
                        <span class="font-extrabold text-[14px] break-words">{{ $p->paidAmountLabel() }}</span>
                    </div>
                    <p class="ig-meta text-[12px] mt-1 break-words">Creator: {{ $p->course->creator->name ?? '—' }} · {{ $p->payment?->gateway_environment ? ucfirst($p->payment->gateway_environment) : 'Unknown environment' }} · Ref #{{ $p->id }} · {{ $p->active ? 'Active' : 'Inactive' }}</p>
                </div>
            @empty
                <div class="ig-card p-8 text-center"><p class="ig-meta text-[13.5px]">No purchases found.</p></div>
            @endforelse
        </div>

        {{-- Desktop table --}}
        <div class="ig-card overflow-hidden hidden sm:block">
            <div class="overflow-x-auto">
                <table class="w-full text-[13.5px] min-w-[900px]">
                    <thead>
                        <tr class="text-left border-b" style="border-color: var(--ig-line); color: var(--ig-muted);">
                            <th class="px-4 py-3 font-bold">Customer</th>
                            <th class="px-4 py-3 font-bold">Course</th>
                            <th class="px-4 py-3 font-bold">Creator</th>
                            <th class="px-4 py-3 font-bold text-right">Amount</th>
                            <th class="px-4 py-3 font-bold">Date</th>
                            <th class="px-4 py-3 font-bold">Environment</th>
                            <th class="px-4 py-3 font-bold">Ref</th>
                            <th class="px-4 py-3 font-bold text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($purchases as $p)
                            <tr class="border-b last:border-0" style="border-color: var(--ig-line);">
                                <td class="px-4 py-3 min-w-0"><p class="font-bold break-words">{{ $p->user->name ?? '—' }}</p><p class="ig-meta text-[12px] ig-break-id">{{ $p->user->email ?? '' }}</p></td>
                                <td class="px-4 py-3 break-words min-w-0 max-w-[240px]">{{ $p->course->name ?? '—' }}</td>
                                <td class="px-4 py-3 break-words min-w-0 max-w-[160px]">{{ $p->course->creator->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap font-bold">{{ $p->paidAmountLabel() }}</td>
                                <td class="px-4 py-3 whitespace-nowrap" style="color: var(--ig-muted);">{{ $p->purchased_at?->format('M d, Y') ?? $p->created_at->format('M d, Y') }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $p->payment?->gateway_environment ? ucfirst($p->payment->gateway_environment) : 'Unknown' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap ig-break-id" style="color: var(--ig-muted);">#{{ $p->id }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <span class="inline-block px-2.5 py-1 rounded-full text-[12px] font-bold" style="{{ $p->active ? 'background:#dcfce7; color:#15803d;' : 'background:#f1f5f9; color: var(--ig-muted);' }}">{{ $p->active ? 'Active' : 'Inactive' }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-4 py-10 text-center" style="color: var(--ig-muted);">No purchases found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div>{{ $purchases->links() }}</div>
    </div>
</div>
