<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-7xl mx-auto space-y-5">
        <header>
            <h1 class="ig-display text-[22px] sm:text-[26px]">Course Reviews</h1>
            <p class="ig-meta mt-1 text-[13px]">What learners think of your courses. Real review data only.</p>
        </header>

        {{-- Summary --}}
        <section aria-label="Review summary" class="grid grid-cols-2 gap-4 max-w-xl">
            <div class="ig-card p-4 min-w-0">
                <p class="text-[12px] font-bold" style="color: var(--ig-muted);">Average rating</p>
                @if ($overallCount > 0)
                    <p class="font-extrabold text-[19px] mt-0.5" style="color: var(--ig-ink);">★ {{ number_format((float) $overallAvg, 1) }}</p>
                @else
                    <p class="font-extrabold text-[15px] mt-0.5" style="color: var(--ig-ink);">No ratings yet</p>
                @endif
            </div>
            <div class="ig-card p-4 min-w-0">
                <p class="text-[12px] font-bold" style="color: var(--ig-muted);">Reviews</p>
                <p class="font-extrabold text-[19px] mt-0.5" style="color: var(--ig-ink);" title="{{ \App\Support\NumberFormat::full($overallCount) }}">{{ formatNumber($overallCount) }}</p>
            </div>
        </section>

        {{-- Per-course summary --}}
        <section aria-label="Reviews by course">
            <h2 class="ig-h2 text-[17px] mb-3">Your courses</h2>
            @if ($courses->isEmpty())
                <div class="ig-card p-8 text-center">
                    <p class="font-bold text-[15px]">No courses yet</p>
                    <p class="text-[13.5px] mt-1" style="color: var(--ig-muted);">Create a course to start collecting reviews.</p>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($courses as $course)
                        <div class="ig-card p-4 min-w-0">
                            <p class="font-bold text-[14px] truncate" title="{{ $course->name }}">{{ $course->name }}</p>
                            @if (($course->reviews_count ?? 0) > 0)
                                <p class="mt-1.5 text-[14px] font-extrabold" style="color: var(--ig-ink);">
                                    @for ($i = 1; $i <= 5; $i++)
                                        @if ($i <= round((float) $course->reviews_avg_rating))★@else☆@endif
                                    @endfor
                                    <span class="ml-1">{{ number_format((float) $course->reviews_avg_rating, 1) }}</span>
                                </p>
                                <p class="ig-meta text-[12px] mt-0.5">{{ formatNumber($course->reviews_count) }} {{ \Illuminate\Support\Str::plural('review', $course->reviews_count) }}</p>
                            @else
                                <p class="ig-meta text-[12.5px] mt-1.5">No learner reviews yet.</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Filters --}}
        <section aria-label="Recent reviews">
            <h2 class="ig-h2 text-[17px] mb-3">Recent reviews</h2>
            <div class="flex flex-wrap gap-2.5 mb-4">
                <label class="text-[12.5px] font-bold flex items-center gap-2" style="color: var(--ig-muted);">
                    Course
                    <select wire:model.live="courseFilter" class="rounded-lg border px-3 py-2 text-[13px] bg-white" style="border-color: var(--ig-line);">
                        <option value="all">All courses</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}">{{ $course->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-[12.5px] font-bold flex items-center gap-2" style="color: var(--ig-muted);">
                    Rating
                    <select wire:model.live="ratingFilter" class="rounded-lg border px-3 py-2 text-[13px] bg-white" style="border-color: var(--ig-line);">
                        <option value="all">All ratings</option>
                        <option value="5">5 stars</option>
                        <option value="4">4 stars</option>
                        <option value="3">3 stars</option>
                        <option value="2">2 stars</option>
                        <option value="1">1 star</option>
                    </select>
                </label>
            </div>

            @if ($reviews->isEmpty())
                <div class="ig-card p-8 text-center">
                    <p class="font-bold text-[15px]">No learner reviews yet.</p>
                    <p class="text-[13.5px] mt-1" style="color: var(--ig-muted);">When enrolled learners review your courses, their feedback will appear here.</p>
                </div>
            @else
                <ul class="space-y-3">
                    @foreach ($reviews as $r)
                        <li class="ig-card p-4 min-w-0">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-bold text-[13.5px] break-words min-w-0">{{ $r->course->name ?? '—' }}</p>
                                <p class="text-[13.5px] font-extrabold shrink-0" aria-label="{{ $r->rating }} out of 5 stars">
                                    @for ($i = 1; $i <= 5; $i++)
                                        @if ($i <= (int) $r->rating)★@else☆@endif
                                    @endfor
                                </p>
                            </div>
                            @if ($r->review)
                                <p class="mt-1.5 text-[13.5px] leading-relaxed break-words" style="color: var(--ig-ink);">“{{ $r->review }}”</p>
                            @endif
                            <p class="ig-meta mt-2 text-[12px] break-words">{{ $r->user->name ?? 'Learner' }} · {{ $r->created_at->diffForHumans() }}</p>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-4">{{ $reviews->links() }}</div>
            @endif
        </section>
    </div>
</div>
