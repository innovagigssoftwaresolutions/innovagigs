<div>
    @php
        $all = collect($courses);
        $active = $all->filter(fn ($c) => ($c['status'] ?? '') !== 'completed')
            ->sortByDesc(fn ($c) => ($c['progress'] ?? 0) > 0)
            ->values();
        $completed = $all->filter(fn ($c) => ($c['status'] ?? '') === 'completed')->values();
        $continue = $active->first();
        $continueUrl = $continue
            ? (($continue['resume_lesson_slug'] ?? null)
                ? route('learn.lesson', [$continue['slug'], $continue['resume_lesson_slug']])
                : route('my-course', $continue['slug']))
            : null;
    @endphp

    @if ($continue)
        <section aria-label="Continue learning">
            <div class="ig-card min-w-0 p-4 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0 flex-1">
                        <p class="ig-eyebrow text-[11px]">Continue learning</p>
                        <h2 class="ig-h2 text-[19px] sm:text-[22px] mt-1">{{ $continue['name'] }}</h2>
                        <p class="ig-meta mt-1 text-[13px]">
                            {{ $continue['creator_name'] ?? 'Educator' }}
                            @if (($continue['resume_module_title'] ?? null) !== null)
                                · {{ $continue['resume_module_title'] }}
                            @endif
                        </p>
                        <div class="mt-4 max-w-xl">
                            <div class="flex items-baseline justify-between mb-1.5">
                                <span class="ig-meta font-bold uppercase tracking-wide text-[11px]">
                                    {{ $continue['completed_lessons'] ?? 0 }}/{{ $continue['total_lessons'] ?? 0 }} lessons
                                </span>
                                <span class="text-sm font-extrabold tabular-nums" style="color: var(--ig-ink);">{{ $continue['progress'] ?? 0 }}%</span>
                            </div>
                            <x-learn.progress-bar :value="$continue['progress'] ?? 0" :label="$continue['name'] . ' progress'" />
                        </div>
                    </div>
                    <a href="{{ $continueUrl }}" class="ig-btn ig-btn-primary w-full sm:w-auto shrink-0" style="min-height: 44px; font-size: 13.5px;">
                        {{ ($continue['progress'] ?? 0) > 0 ? 'Continue learning' : 'Start learning' }} <span aria-hidden="true">→</span>
                    </a>
                </div>
            </div>
        </section>
    @endif

    @if ($all->isNotEmpty())
        <section aria-label="My courses" class="mt-6">
            <div class="flex items-end justify-between mb-3">
                <h2 class="ig-h2 text-[17px]">Your courses</h2>
                <a href="{{ route('my-courses') }}" class="ig-meta font-bold hover:underline text-[13px] inline-flex items-center py-1.5 -my-1.5">View all →</a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($active as $course)
                    <x-learn.course-card :course="$course" />
                @endforeach
            </div>
        </section>

        @if ($completed->isNotEmpty())
            <section aria-label="Completed courses" class="mt-7">
                <h2 class="ig-h2 text-[17px] mb-3">Completed</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($completed as $course)
                        <x-learn.course-card :course="$course" />
                    @endforeach
                </div>
            </section>
        @endif
    @else
        <x-learn.empty-state />
    @endif

    @if (!empty($recommended))
        <section aria-label="Recommended courses" class="mt-8">
            <div class="flex flex-wrap items-end justify-between gap-2 mb-3">
                <div class="min-w-0">
                    <h2 class="ig-h2 text-[17px]">Recommended for you</h2>
                    <p class="ig-meta mt-0.5 text-[12.5px]">Published courses you have not enrolled in yet.</p>
                </div>
                <a href="{{ route('courses') }}" class="ig-meta font-bold hover:underline text-[13px] shrink-0">Explore all →</a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($recommended as $course)
                    <x-learn.course-card :course="$course" :public="true" />
                @endforeach
            </div>
        </section>
    @endif
</div>
