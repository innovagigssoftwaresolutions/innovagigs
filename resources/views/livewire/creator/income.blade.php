<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-7xl mx-auto space-y-5">
    <header>
        <h1 class="ig-display text-[22px] sm:text-[26px]">Income</h1>
        <p class="ig-meta mt-1 text-[13px]">What your courses have earned. Real enrollment data only.</p>
    </header>

    <div class="grid grid-cols-2 gap-4 max-w-xl">
        <div class="ig-card p-4 min-w-0">
            <p class="text-[12px] font-bold" style="color: var(--ig-muted);">Total earnings</p>
            {{-- Money keeps full precision — never abbreviated. --}}
            <p class="font-extrabold text-[19px] mt-0.5 break-words" style="color: #15803d;">₦{{ number_format($total, 2) }}</p>
        </div>
        <div class="ig-card p-4 min-w-0">
            <p class="text-[12px] font-bold" style="color: var(--ig-muted);">Available balance</p>
            <p class="font-extrabold text-[19px] mt-0.5 break-words" style="color: var(--ig-ink);">₦{{ number_format($available, 2) }}</p>
        </div>
    </div>

    <h2 class="ig-h2 text-[17px] mt-2">Recent earnings</h2>
    @if($enrollments->isEmpty())
        <div class="ig-card p-8 text-center">
            <p class="font-bold text-[15px]">No earnings yet</p>
            <p class="text-[13.5px] mt-1" style="color: var(--ig-muted);">When learners enroll in your paid courses, the earnings will appear here.</p>
        </div>
    @else
        {{-- Mobile cards --}}
        <div class="grid gap-3 sm:hidden">
            @foreach($enrollments as $e)
                <div class="ig-card p-4 min-w-0">
                    <p class="font-bold text-[14px] break-words">{{ $e->course->name ?? '—' }}</p>
                    <div class="flex items-center justify-between mt-1.5 gap-2">
                        <span class="ig-meta text-[12.5px] shrink-0">{{ $e->purchased_at?->format('M d, Y') ?? $e->created_at->format('M d, Y') }}</span>
                        <span class="font-extrabold text-[14px] break-words text-right" style="color: #15803d;">₦{{ number_format((float) $e->price_paid, 2) }}</span>
                    </div>
                </div>
            @endforeach
        </div>
        {{-- Desktop table --}}
        <div class="ig-card overflow-hidden hidden sm:block">
            <div class="overflow-x-auto">
                <table class="w-full text-[13.5px] min-w-[520px]">
                    <thead>
                        <tr class="text-left border-b" style="border-color: var(--ig-line); color: var(--ig-muted);">
                            <th class="px-4 py-3 font-bold">Course</th>
                            <th class="px-4 py-3 font-bold">Date</th>
                            <th class="px-4 py-3 font-bold text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($enrollments as $e)
                            <tr class="border-b last:border-0" style="border-color: var(--ig-line);">
                                <td class="px-4 py-3 font-bold break-words min-w-0 max-w-[280px]">{{ $e->course->name ?? '—' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap" style="color: var(--ig-muted);">{{ $e->purchased_at?->format('M d, Y') ?? $e->created_at->format('M d, Y') }}</td>
                                <td class="px-4 py-3 text-right font-bold whitespace-nowrap" style="color: #15803d;">₦{{ number_format((float) $e->price_paid, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
    </div>
</div>
