<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-7xl mx-auto space-y-6">
        @php
            $hour = (int) now()->format('G');
            $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
            $firstName = explode(' ', trim(auth()->user()->name))[0] ?? auth()->user()->name;
        @endphp

        {{-- Welcome header --}}
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="ig-display text-[22px] sm:text-[26px]">{{ $greeting }}, {{ $firstName }}.</h1>
                <p class="ig-meta mt-1 text-[13px]">Manage your courses, content and creator activity.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" x-on:click="$dispatch('start-creator-tour')"
                    class="ig-btn ig-btn-ghost" style="min-height: 42px; font-size: 13.5px;">
                    Take the tour
                </button>
                <a href="{{ route('creator.courses.create') }}" class="ig-btn ig-btn-primary" style="min-height: 42px; font-size: 13.5px;">+ Create Course</a>
            </div>
        </header>

        {{-- Stats (compact SaaS scale — values abbreviated, exact in title) --}}
        <section aria-label="Creator statistics" class="grid grid-cols-2 lg:grid-cols-5 gap-3.5">
            <div class="ig-card ig-stat">
                <div class="ig-stat-ic" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg></div>
                <div class="min-w-0">
                    <p class="ig-stat-num" title="{{ \App\Support\NumberFormat::full($total) }}">{{ formatNumber($total) }}</p>
                    <p class="ig-stat-label">Courses</p>
                </div>
            </div>
            <div class="ig-card ig-stat">
                <div class="ig-stat-ic" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg></div>
                <div class="min-w-0">
                    <p class="ig-stat-num" title="{{ \App\Support\NumberFormat::full($published) }}">{{ formatNumber($published) }}</p>
                    <p class="ig-stat-label">Published</p>
                </div>
            </div>
            <div class="ig-card ig-stat">
                <div class="ig-stat-ic" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg></div>
                <div class="min-w-0">
                    <p class="ig-stat-num" title="{{ \App\Support\NumberFormat::full($drafts) }}">{{ formatNumber($drafts) }}</p>
                    <p class="ig-stat-label">Drafts</p>
                </div>
            </div>
            <div class="ig-card ig-stat">
                <div class="ig-stat-ic" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>
                <div class="min-w-0">
                    <p class="ig-stat-num" title="{{ \App\Support\NumberFormat::full($learners) }}">{{ formatNumber($learners) }}</p>
                    <p class="ig-stat-label">Learners</p>
                </div>
            </div>
            <div class="ig-card ig-stat col-span-2 lg:col-span-1">
                <div class="ig-stat-ic" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></div>
                <div class="min-w-0">
                    @if (count($earningsByCurrency) > 0)
                        @foreach($earningsByCurrency as $currency => $amount)
                            @php $symbol = $currency === 'USD' ? '$' : ($currency === 'NGN' ? '₦' : $currency . ' '); @endphp
                            <p class="font-extrabold text-[14px] break-words">{{ $symbol }}{{ number_format((float) $amount, 2) }}</p>
                        @endforeach
                        <p class="ig-stat-label">Net earnings</p>
                    @else
                        <p class="ig-stat-num text-[15px]">No earnings yet</p>
                        <p class="ig-stat-label">Net earnings</p>
                    @endif
                </div>
            </div>
        </section>

        {{-- Courses --}}
        <section aria-label="Your courses">
            <div class="flex items-end justify-between mb-3">
                <h2 class="ig-h2 text-[17px]">Your Courses</h2>
                <a href="{{ route('creator.courses.index') }}" class="ig-meta font-bold hover:underline text-[13px]">View all →</a>
            </div>

            @if ($courses->isEmpty())
                <div class="ig-card p-8 sm:p-10 text-center">
                    <p class="ig-h2 text-[17px]">You haven't created a course yet</p>
                    <p class="ig-meta mt-1.5 text-[13.5px]">Set up the basics in a minute, then add modules and lessons step by step.</p>
                    <a href="{{ route('creator.courses.create') }}" class="ig-btn ig-btn-primary mt-5" style="min-height: 42px; font-size: 13.5px;">Create your first course</a>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($courses as $course)
                        <x-creator.course-card :course="$course" />
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Course reviews summary --}}
        <section aria-label="Course reviews">
            <div class="flex items-end justify-between mb-3">
                <h2 class="ig-h2 text-[17px]">Course Reviews</h2>
                <a href="{{ route('creator.reviews') }}" class="ig-meta font-bold hover:underline text-[13px]">View all →</a>
            </div>
            <div class="ig-card p-5 min-w-0">
                @if ($reviewsCount > 0)
                    <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
                        <div class="min-w-0">
                            <p class="ig-meta text-[12px]">Average rating</p>
                            <p class="font-extrabold text-[19px]" style="color: var(--ig-ink);">{{ number_format((float) $averageRating, 1) }} ★</p>
                        </div>
                        <div class="min-w-0">
                            <p class="ig-meta text-[12px]">Reviews</p>
                            <p class="font-extrabold text-[19px]" style="color: var(--ig-ink);" title="{{ \App\Support\NumberFormat::full($reviewsCount) }}">{{ formatNumber($reviewsCount) }}</p>
                        </div>
                    </div>
                    @if ($recentReviews->isNotEmpty())
                        <ul class="mt-4 space-y-2.5">
                            @foreach ($recentReviews as $r)
                                <li class="text-[13px] leading-relaxed min-w-0">
                                    <span class="font-bold" aria-label="{{ $r->rating }} out of 5 stars">
                                        @for ($i = 1; $i <= 5; $i++)
                                            @if ($i <= (int) $r->rating)★@else☆@endif
                                        @endfor
                                    </span>
                                    <span class="break-words" style="color: var(--ig-muted);"> {{ $r->course->name ?? '' }} — {{ $r->user->name ?? 'Learner' }}</span>
                                    @if ($r->review)
                                        <span class="block mt-0.5 break-words" style="color: var(--ig-ink);">“{{ \Illuminate\Support\Str::limit($r->review, 110) }}”</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @else
                    <p class="ig-meta text-[13.5px]">No learner reviews yet.</p>
                @endif
            </div>
        </section>

        {{-- Quick actions --}}
        <section aria-label="Quick actions">
            <h2 class="ig-h2 text-[17px] mb-3">Quick Actions</h2>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <a href="{{ route('creator.courses.create') }}" class="ig-card ig-card-hover p-4 block">
                    <p class="font-bold text-[14px]">＋ Create Course</p>
                    <p class="ig-meta mt-1 text-[12.5px]">Start a new draft in a minute.</p>
                </a>
                <a href="{{ route('creator.courses.index') }}" class="ig-card ig-card-hover p-4 block">
                    <p class="font-bold text-[14px]">Manage Courses</p>
                    <p class="ig-meta mt-1 text-[12.5px]">Edit modules, lessons and content.</p>
                </a>
                <a href="{{ route('creator.income') }}" class="ig-card ig-card-hover p-4 block">
                    <p class="font-bold text-[14px]">View Income</p>
                    <p class="ig-meta mt-1 text-[12.5px]">See what your courses earned.</p>
                </a>
                <a href="{{ route('creator.purchases') }}" class="ig-card ig-card-hover p-4 block">
                    <p class="font-bold text-[14px]">View Course Sales</p>
                    <p class="ig-meta mt-1 text-[12.5px]">See verified purchases and sale breakdowns.</p>
                </a>
                <a href="{{ route('creator.guide') }}" class="ig-card ig-card-hover p-4 block">
                    <p class="font-bold text-[14px]">Creator Guide</p>
                    <p class="ig-meta mt-1 text-[12.5px]">How to build a great course.</p>
                </a>
                <button type="button" x-on:click="$dispatch('start-creator-tour')"
                    class="ig-card ig-card-hover p-4 block text-left">
                    <p class="font-bold text-[14px]">Replay the tour</p>
                    <p class="ig-meta mt-1 text-[12.5px]">Walk through the course-building steps again.</p>
                </button>
            </div>
        </section>
    </div>
</div>
