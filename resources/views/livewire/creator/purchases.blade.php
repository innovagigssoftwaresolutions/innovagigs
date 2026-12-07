<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-7xl mx-auto space-y-5">
    <header>
        <h1 class="ig-display text-[22px] sm:text-[26px]">Purchases</h1>
        <p class="ig-meta mt-1 text-[13px]">Every enrollment in your courses. Real data only.</p>
    </header>

    @if($enrollments->isEmpty())
        <div class="ig-card p-8 text-center">
            <p class="font-bold text-[15px]">No purchases yet</p>
            <p class="text-[13.5px] mt-1" style="color: var(--ig-muted);">When learners enroll in your courses, they will be listed here.</p>
        </div>
    @else
        {{-- Mobile cards --}}
        <div class="grid gap-3 sm:hidden">
            @foreach($enrollments as $e)
                <div class="ig-card p-4 min-w-0">
                    <div class="flex items-start justify-between gap-2">
                        <p class="font-bold text-[14px] min-w-0 break-words">{{ $e->course->name ?? '—' }}</p>
                        <span class="inline-block px-2.5 py-1 rounded-full text-[11.5px] font-bold shrink-0"
                            style="{{ $e->active ? 'background:#dcfce7; color:#15803d;' : 'background:#f1f5f9; color: var(--ig-muted);' }}">
                            {{ $e->active ? 'Active' : 'Inactive' }}
                        </span>
                    </div>
                    <p class="text-[13px] mt-1 break-words">{{ $e->user->name ?? '—' }}</p>
                    <p class="ig-break-id text-[12px] mt-0.5" style="color: var(--ig-muted);">{{ $e->user->email ?? '' }}</p>
                    <div class="flex items-center justify-between mt-2 gap-2">
                        <span class="ig-meta text-[12.5px] shrink-0">{{ $e->purchased_at?->format('M d, Y') ?? $e->created_at->format('M d, Y') }}</span>
                        <span class="font-extrabold text-[14px] break-words text-right">₦{{ number_format((float) $e->price_paid, 2) }}</span>
                    </div>
                </div>
            @endforeach
        </div>
        {{-- Desktop table --}}
        <div class="ig-card overflow-hidden hidden sm:block">
            <div class="overflow-x-auto">
                <table class="w-full text-[13.5px] min-w-[680px]">
                    <thead>
                        <tr class="text-left border-b" style="border-color: var(--ig-line); color: var(--ig-muted);">
                            <th class="px-4 py-3 font-bold">Course</th>
                            <th class="px-4 py-3 font-bold">Learner</th>
                            <th class="px-4 py-3 font-bold">Date</th>
                            <th class="px-4 py-3 font-bold text-right">Amount</th>
                            <th class="px-4 py-3 font-bold text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($enrollments as $e)
                            <tr class="border-b last:border-0" style="border-color: var(--ig-line);">
                                <td class="px-4 py-3 font-bold break-words min-w-0 max-w-[260px]">{{ $e->course->name ?? '—' }}</td>
                                <td class="px-4 py-3 min-w-0"><span class="block break-words">{{ $e->user->name ?? '—' }}</span><span class="ig-break-id block text-[12px]" style="color: var(--ig-muted);">{{ $e->user->email ?? '' }}</span></td>
                                <td class="px-4 py-3 whitespace-nowrap" style="color: var(--ig-muted);">{{ $e->purchased_at?->format('M d, Y') ?? $e->created_at->format('M d, Y') }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">₦{{ number_format((float) $e->price_paid, 2) }}</td>
                                <td class="px-4 py-3 text-right">
                                    <span class="inline-block px-2.5 py-1 rounded-full text-[12px] font-bold"
                                        style="{{ $e->active ? 'background:#dcfce7; color:#15803d;' : 'background:#f1f5f9; color: var(--ig-muted);' }}">
                                        {{ $e->active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-4">{{ $enrollments->links() }}</div>
    @endif
    </div>
</div>
