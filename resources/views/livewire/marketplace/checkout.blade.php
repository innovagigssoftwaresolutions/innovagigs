<div>
    <div class="max-w-3xl mx-auto px-4 sm:px-6 py-8 sm:py-10">
        {{-- Steps --}}
        <ol class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[12px] sm:text-[12.5px] font-bold" aria-label="Checkout steps">
            <li class="flex items-center gap-1.5" style="color: var(--ig-green-ink);"><span aria-hidden="true">✓</span> Account</li>
            <li aria-hidden="true" class="opacity-40">→</li>
            <li style="color: var(--ig-learn);">Review order</li>
            <li aria-hidden="true" class="opacity-40">→</li>
            <li class="opacity-50">Payment</li>
        </ol>

        <h1 class="ig-display text-[24px] sm:text-[30px] mt-3">Checkout</h1>

        {{-- Order summary --}}
        <section aria-label="Order summary" class="ig-card p-4 sm:p-6 mt-6 flex flex-col sm:flex-row gap-4">
            @if ($course->thumbnail)
                <img src="{{ $course->thumbnail }}" alt="" class="w-full h-40 sm:w-28 sm:h-28 rounded-2xl object-cover shrink-0">
            @else
                <div class="ig-thumb-fallback w-full h-40 sm:w-28 sm:h-28 rounded-2xl shrink-0" role="img" aria-label="Course artwork"></div>
            @endif
            <div class="min-w-0">
                <p class="ig-eyebrow text-[11px]">Course</p>
                <p class="font-bold text-[16px] leading-snug mt-0.5" style="color: var(--ig-ink);">{{ $course->name }}</p>
                <p class="ig-meta mt-1 text-[13px]">
                    {{ $totalLessons }} lessons · by {{ $course->creator->name ?? 'Instructor' }}
                </p>
            </div>
        </section>

        {{-- Price + account --}}
        <section aria-label="Price and account" class="ig-card p-4 sm:p-6 mt-4">
            <div class="flex flex-wrap items-baseline justify-between gap-3">
                <span class="ig-meta font-semibold text-[13.5px]">Course price</span>
                <span class="text-xl font-extrabold tabular-nums" style="color: var(--ig-ink);">
                    {{ (float) ($course->price ?? 0) > 0 ? '₦' . number_format((float) $course->price, 0) : 'Free' }}
                </span>
            </div>
            <div class="flex flex-wrap items-baseline justify-between gap-3 mt-2 pt-3 border-t" style="border-color: var(--ig-line);">
                <span class="font-bold text-[14.5px]" style="color: var(--ig-ink);">Total due</span>
                <span class="text-xl font-extrabold tabular-nums" style="color: var(--ig-ink);">
                    {{ (float) ($course->price ?? 0) > 0 ? '₦' . number_format((float) $course->price, 0) : 'Free' }}
                </span>
            </div>
            <div class="mt-4 pt-4 border-t text-[13.5px]" style="border-color: var(--ig-line);">
                <p class="ig-rail-title mb-1.5">Your account</p>
                <p class="font-bold" style="color: var(--ig-ink);">{{ auth()->user()->name }}</p>
                <p class="ig-meta">{{ auth()->user()->email }}</p>
            </div>
        </section>

        {{-- Payment step (not yet integrated) --}}
        <section aria-label="Payment" class="rounded-2xl p-4 sm:p-6 mt-4"
            style="background: var(--ig-green-bg); border: 1px solid var(--ig-green-line);">
            <h2 class="font-extrabold text-[16px]" style="color: var(--ig-ink);">Payment</h2>
            <p class="ig-meta mt-1.5 text-[13.5px] leading-relaxed">
                Online payment is coming soon. Your course is reserved at this price, but
                <strong>nothing has been charged and the course has not been added to your library yet.</strong>
            </p>
            <button type="button" disabled aria-disabled="true" title="Payment integration coming soon"
                class="ig-btn ig-btn-block mt-4 opacity-60 cursor-not-allowed" style="background: var(--ig-muted); color: #fff;">
                Pay now — coming soon
            </button>
            <a href="{{ route('course.show', $course->slug) }}" class="ig-meta font-bold hover:underline text-[13px] block text-center mt-3">
                ← Back to course
            </a>
        </section>
    </div>
</div>
