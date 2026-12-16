<div class="ig-page ig-no-overflow sm:rounded-3xl sm:px-5 sm:py-6">
    <div class="max-w-6xl mx-auto space-y-6 sm:space-y-8">
        <a href="{{ route('my-courses') }}" class="ig-meta font-bold hover:underline">← My courses</a>

        {{-- Course hero: composed split, photography stays clean --}}
        <section aria-label="Course overview" class="ig-hero">
            <div class="grid md:grid-cols-[1fr_300px]">
                <div class="p-5 sm:p-8 md:p-10 min-w-0 order-last md:order-first">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="ig-chip is-blue">{{ $course->meta['level'] ?? 'Course' }}</span>
                        <span class="ig-chip">v{{ $course->version }}</span>
                    </div>
                    <h1 class="ig-display text-2xl sm:text-3xl mt-3">{{ $course->name }}</h1>
                    <p class="ig-meta mt-2.5 text-[15px] leading-relaxed max-w-xl">{{ $course->description }}</p>

                    <div class="mt-5 max-w-md">
                        <div class="flex items-baseline justify-between mb-1.5">
                            <span class="ig-meta font-bold uppercase text-[11px] tracking-wide">
                                {{ $completedLessons }} of {{ $totalLessons }} lessons
                            </span>
                            <span class="text-lg font-extrabold tabular-nums" style="color: var(--ig-ink);">{{ $progressPercent }}%</span>
                        </div>
                        <x-learn.progress-bar :value="$progressPercent" label="Course progress" />
                    </div>

                    <div class="mt-5 flex flex-wrap gap-3">
                        @if ($resumeLessonSlug)
                            <a href="{{ route('learn.lesson', [$course->slug, $resumeLessonSlug]) }}"
                                class="ig-btn ig-btn-primary w-full sm:w-auto">
                                {{ $completedLessons > 0 ? 'Continue learning' : 'Start learning' }} <span aria-hidden="true">→</span>
                            </a>
                        @endif
                    </div>
                    @if ($resumeLessonTitle && $completedLessons > 0)
                        <p class="ig-meta mt-3 text-[13px]">Up next: <strong>{{ $resumeLessonTitle }}</strong></p>
                    @endif
                </div>

                <div class="relative order-first md:order-last overflow-hidden {{ $course->thumbnail ? 'h-44 sm:h-48 md:h-auto md:min-h-full' : 'hidden md:block md:min-h-full' }}">
                    @if ($course->thumbnail)
                        <img src="{{ $course->thumbnail }}" alt="{{ $course->name }} course image" class="ig-hero-img md:absolute md:inset-0">
                    @else
                        <div class="ig-thumb-fallback absolute inset-0" role="img" aria-label="{{ $course->name }} artwork"></div>
                    @endif
                </div>
            </div>
        </section>

        <div class="grid lg:grid-cols-[1fr_300px] gap-6 items-start">
            {{-- Curriculum --}}
            <section aria-label="Course content" class="space-y-4 min-w-0">
                <h2 class="ig-h2 text-lg">Course content</h2>

                @foreach ($course->modules as $mi => $module)
                    @php
                        $stat = $moduleStats[$module->id] ?? ['total' => 0, 'done' => 0, 'percent' => 0];
                        $open = $module->lessons->contains(fn ($l) => $l->slug === $resumeLessonSlug);
                    @endphp
                    <details class="ig-module{{ ($stat['percent'] ?? 0) === 100 ? ' is-complete' : '' }}" @if ($open) open @endif>
                        <summary class="p-4 sm:p-5 flex items-center gap-4" aria-label="Module {{ $mi + 1 }}: {{ $module->title }}">
                            <span class="text-[11px] font-extrabold tabular-nums px-2.5 py-1.5 rounded-lg shrink-0"
                                style="background: rgba(37,99,235,.1); color: var(--ig-learn); border: 1px solid rgba(37,99,235,.3);">
                                {{ str_pad($mi + 1, 2, '0', STR_PAD_LEFT) }}
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-bold truncate text-[15px]" style="color: var(--ig-ink);">{{ $module->title }}</span>
                                <span class="ig-meta block mt-0.5">{{ $stat['done'] }}/{{ $stat['total'] }} lessons · {{ $stat['percent'] }}%</span>
                            </span>
                            @if (($stat['percent'] ?? 0) === 100)
                                <span class="ig-chip is-green shrink-0">✓ Done</span>
                            @endif
                            <span class="w-20 hidden sm:block shrink-0"><x-learn.progress-bar :value="$stat['percent']" /></span>
                        </summary>

                        <div class="px-3 sm:px-4 pb-4 space-y-1">
                            @foreach ($module->lessons as $lesson)
                                @php
                                    $done = in_array($lesson->id, $completedLessonIds);
                                    $current = $lesson->slug === $resumeLessonSlug && !$done;
                                    $mins = $lesson->duration_seconds ? (int) ceil($lesson->duration_seconds / 60) : null;
                                @endphp
                                <a href="{{ route('learn.lesson', [$course->slug, $lesson->slug]) }}"
                                    class="ig-toc-item{{ $current ? ' is-current' : '' }}"
                                    @if ($current) aria-current="true" @endif>
                                    <span class="ig-state{{ $done ? ' is-done' : ($current ? ' is-current' : '') }}" aria-hidden="true">
                                        @if ($done) ✓ @elseif($current) → @else ○ @endif
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block font-semibold text-[14.5px] leading-snug" style="color: var(--ig-ink);">
                                            {{ $lesson->title }}
                                        </span>
                                        <span class="ig-meta block mt-0.5 text-[12.5px]">
                                            @if ($mins) Reading · {{ $mins }} min @else Lesson @endif
                                             @if ($lesson->quizzes->isNotEmpty()) · ? Quiz @endif
                                        </span>
                                    </span>
                                    @if ($current)
                                        <span class="ig-chip is-blue shrink-0">Now</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </details>
                @endforeach
            </section>

            {{-- Sidebar --}}
            <aside class="space-y-4 lg:sticky lg:top-4 min-w-0" aria-label="Course details">
                <div class="ig-card p-5">
                    <h3 class="font-extrabold text-[15px]" style="color: var(--ig-ink);">Your progress</h3>
                    <p class="mt-2 text-3xl font-extrabold tabular-nums" style="color: var(--ig-ink);">{{ $progressPercent }}<span class="text-base font-bold">%</span></p>
                    <div class="mt-2"><x-learn.progress-bar :value="$progressPercent" label="Course progress" /></div>
                    <p class="ig-meta mt-2">{{ $completedLessons }} of {{ $totalLessons }} lessons complete</p>
                    @if ($resumeLessonSlug)
                        <a href="{{ route('learn.lesson', [$course->slug, $resumeLessonSlug]) }}" class="ig-btn ig-btn-primary ig-btn-block mt-4">
                            {{ $completedLessons > 0 ? 'Continue' : 'Start' }} <span aria-hidden="true">→</span>
                        </a>
                    @endif
                </div>

                <div class="ig-card p-5">
                    <h3 class="font-extrabold text-[15px]" style="color: var(--ig-ink);">Instructor</h3>
                    <div class="flex items-center gap-3 mt-3">
                        @if ($course->creator->avatar ?? null)
                            <img src="{{ $course->creator->avatar }}" alt="" class="w-11 h-11 rounded-2xl object-cover">
                        @else
                            <span class="w-11 h-11 rounded-2xl flex items-center justify-center text-white text-sm font-extrabold"
                                style="background: linear-gradient(135deg, #2563eb, #1d4ed8);" aria-hidden="true">
                                {{ strtoupper(substr($course->creator->name ?? 'I', 0, 2)) }}
                            </span>
                        @endif
                        <div class="min-w-0">
                            <p class="font-bold text-[14.5px] truncate" style="color: var(--ig-ink);">{{ $course->creator->name ?? 'Instructor' }}</p>
                            <p class="ig-meta">Course instructor</p>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </div>
</div>
