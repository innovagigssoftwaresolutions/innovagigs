{{-- Public free-preview player. Read-only: no progress, no quizzes, no downloads.
     Uses the Crescias learning interface design language (ig-lesson-shell, mobile drawer,
     curriculum sidebar, ig-video-frame, ig-lesson-flow) without bypassing LessonPlayer entitlement.
     Expects: $course, $lesson, $cells, $legacyBlocks, $withheldDownloads, $withheldQuiz, $modules,
     $previewLessonIds, $previewPosition, $previewCount, $previousPreview, $nextPreview,
     $totalLessons, $enrolled (false), $resumeSlug (null). --}}
<x-layouts.public
    :title="$lesson->title . ' · Free preview · ' . $course->name"
    :description="'Free preview lesson from ' . $course->name . '.'"
    :canonical="\App\Support\Seo::courseUrl($course)"
    :ogImage="$course->thumbnail"
    robots="noindex, follow">

    @php
        $flatLessons = $modules->pluck('lessons')->flatten()->values();
        $lessonNumber = $flatLessons->search(fn ($l) => (int) $l->id === (int) $lesson->id);
        $lessonNumber = $lessonNumber === false ? $previewPosition : $lessonNumber + 1;
        $buyUrl = route('buy', ['slug' => $course->slug, 'currency' => $course->publicPriceCurrency()]);
    @endphp

    <div class="ig-page ig-lesson-shell" x-data="{ drawer: false }">
        <style>
            [x-cloak] { display: none !important; }
            .ig-video-legacy iframe { width: 100% !important; height: 100% !important; border: 0; }
        </style>

        {{-- Mobile sticky lesson bar (matches LessonPlayer) --}}
        <div class="lg:hidden sticky top-0 z-10 border-b" style="background: var(--ig-surface); border-color: var(--ig-line);">
            <div class="flex items-center gap-2 px-3 py-2.5">
                <button type="button" @click="drawer = true" aria-label="Open course content"
                    class="ig-btn ig-btn-ghost shrink-0" style="min-height: 40px; padding: 6px 11px;">
                    ☰ <span class="text-[13px]">Curriculum</span>
                </button>
                <div class="min-w-0 flex-1">
                    <p class="text-[13px] font-bold truncate" style="color: var(--ig-ink);">{{ $lesson->title }}</p>
                    <p class="ig-meta text-[11px] truncate">Preview {{ $previewPosition }} of {{ $previewCount }}</p>
                </div>
                <a href="{{ $buyUrl }}" class="ig-btn ig-btn-primary shrink-0" style="min-height: 36px; padding: 6px 12px; font-size: 12px;">Buy</a>
            </div>
        </div>

        <div class="ig-lesson-inner max-w-7xl mx-auto px-4 sm:px-6 py-6 sm:py-8">
            {{-- Top context bar --}}
            <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                <a href="{{ route('course.show', $course->slug) }}" class="ig-meta font-semibold hover:underline truncate text-[13px]">
                    ← {{ \Illuminate\Support\Str::limit($course->name, 56) }}
                </a>
                <div class="flex items-center gap-2">
                    <span class="ig-chip is-green" data-testid="free-preview-badge">FREE PREVIEW</span>
                    <span class="ig-meta text-[12.5px]">Preview {{ $previewPosition }} of {{ $previewCount }}</span>
                </div>
            </div>

            <div class="grid gap-6 items-start lg:grid-cols-[260px_minmax(0,1fr)] xl:grid-cols-[260px_minmax(0,1fr)_280px]">
                {{-- Left: Course curriculum rail (desktop) --}}
                <aside class="hidden lg:block lg:sticky lg:top-20 min-w-0" aria-label="Course curriculum">
                    <nav class="ig-rail ig-toc-panel p-3">
                        <div class="flex items-center justify-between gap-2 px-2 pb-2 border-b" style="border-color: var(--ig-line);">
                            <span class="ig-rail-title">Course content</span>
                            <span class="ig-meta text-[11.5px] font-bold">{{ $previewCount }}/{{ $totalLessons }} free</span>
                        </div>
                        <div class="max-h-[calc(100vh-220px)] overflow-y-auto pr-0.5 pt-2">
                            @foreach ($modules as $mi => $module)
                                <p class="px-2 pt-2.5 pb-1 text-[12px] font-bold" style="color: var(--ig-ink);">
                                    <span class="tabular-nums" style="color: var(--ig-learn);">{{ str_pad($mi + 1, 2, '0', STR_PAD_LEFT) }}</span>&nbsp;{{ $module->title }}
                                </p>
                                <ul class="space-y-0.5">
                                    @foreach ($module->lessons as $item)
                                        @php
                                            $isPreview = in_array((int) $item->id, $previewLessonIds, true);
                                            $isCurrent = (int) $item->id === (int) $lesson->id;
                                        @endphp
                                        <li>
                                            @if ($isPreview)
                                                <a href="{{ route('course.preview', [$course->slug, $item->slug]) }}"
                                                    class="ig-toc-item{{ $isCurrent ? ' is-current' : '' }}"
                                                    @if ($isCurrent) aria-current="page" @endif>
                                                    <span class="ig-state" aria-hidden="true">{{ $isCurrent ? '●' : '▶' }}</span>
                                                    <span class="min-w-0 flex-1 block text-[13px] font-semibold truncate" style="color: var(--ig-ink);">{{ $item->title }}</span>
                                                    <span class="ig-chip is-green shrink-0" style="font-size: 9.5px; padding: 1px 6px;">FREE</span>
                                                </a>
                                            @else
                                                <span class="ig-toc-item" style="cursor: default; opacity: 0.72;">
                                                    <span class="ig-state" aria-hidden="true">🔒</span>
                                                    <span class="min-w-0 flex-1 block text-[13px] truncate" style="color: var(--ig-muted);">{{ $item->title }}</span>
                                                    <span class="sr-only">(locked until purchase)</span>
                                                </span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endforeach
                        </div>
                    </nav>
                </aside>

                {{-- Center: Lesson content (matches LessonPlayer typography & spacing) --}}
                <article class="min-w-0" aria-label="Free preview lesson">
                    <header class="mb-5 pb-4 border-b" style="border-color: var(--ig-line);">
                        <p class="text-[13px] font-bold" style="color: var(--ig-learn);">{{ $lesson->module->title ?? $course->name }}</p>
                        <h1 class="ig-display text-[22px] sm:text-[26px] lg:text-[28px] mt-0.5">{{ $lesson->title }}</h1>
                        <p class="ig-meta mt-1.5 text-[12.5px]">
                            Lesson {{ $lessonNumber }} of {{ $totalLessons }} · Free preview ({{ $previewPosition }} of {{ $previewCount }} preview {{ \Illuminate\Support\Str::plural('lesson', $previewCount) }})
                        </p>
                    </header>

                    {{-- Legacy video (pre-cell lessons only) --}}
                    @if ($cells->isEmpty() && $lesson->content_type === 'video')
                        <div class="mb-6" style="max-width: 860px; position: relative; padding-top: 56.25%; background: #000; border-radius: 16px; overflow: hidden;">
                            @if ($lesson->video_type === 'youtube' || $lesson->video_type === 'vimeo')
                                @php $safeEmbed = \App\Support\VideoUrl::parse($lesson->video_source)['embed_url']; @endphp
                                @if ($safeEmbed)
                                    <div class="ig-video-legacy" style="position: absolute; inset: 0;">
                                        <iframe src="{{ $safeEmbed }}" style="position:absolute;inset:0;width:100%;height:100%;border:0;" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                                    </div>
                                @endif
                            @elseif ($lesson->video_type === 'file')
                                <video playsinline controls controlslist="nodownload" preload="metadata" style="position: absolute; inset: 0; width: 100%; height: 100%; object-fit: contain;">
                                    <source src="{{ $lesson->video_source }}" type="video/mp4">
                                </video>
                            @endif
                        </div>
                    @endif

                    <div class="ig-lesson-flow">
                        @if ($cells->isNotEmpty())
                            <div class="ig-read ig-no-overflow flex flex-col gap-5 sm:gap-[26px]">
                                @foreach ($cells as $cell)
                                    @includeIf('users.lessons.cells.' . $cell->type, ['cell' => $cell])
                                @endforeach
                            </div>
                        @endif

                        @if (count($legacyBlocks))
                            <div class="ig-read {{ $cells->isNotEmpty() ? 'mt-7' : '' }} flex flex-col gap-5 sm:gap-7">
                                @foreach ($legacyBlocks as $block)
                                    @includeIf('users.lessons.blocks.' . $block['type'], ['data' => $block['data']])
                                @endforeach
                            </div>
                        @endif

                        @if ($cells->isEmpty() && ! count($legacyBlocks) && $lesson->content_type !== 'video')
                            <p class="ig-meta text-[14px]">This preview lesson has no public content yet.</p>
                        @endif

                        @if ($withheldDownloads || $withheldQuiz)
                            <div class="ig-card p-5 mt-8" role="note" data-testid="preview-withheld" style="background: #f8fafc;">
                                <p class="font-bold text-[14.5px]" style="color: var(--ig-ink);">🔒 Included with the full course</p>
                                <p class="ig-meta text-[13px] mt-1">Purchase this course to access this resource.</p>
                                <ul class="ig-meta text-[13px] mt-2 space-y-1">
                                    @if ($withheldDownloads)<li>• Downloadable lesson resources and worksheets</li>@endif
                                    @if ($withheldQuiz)<li>• Interactive knowledge-check quiz</li>@endif
                                </ul>
                            </div>
                        @endif
                    </div>

                    {{-- Preview footer navigation + Purchase CTA --}}
                    <div class="mt-8 pt-5 border-t flex flex-col sm:flex-row sm:items-center gap-3" style="border-color: var(--ig-line);">
                        <a href="{{ $buyUrl }}" class="ig-btn ig-btn-primary w-full sm:w-auto">
                            Buy the course to unlock all {{ $totalLessons }} lessons →
                        </a>
                        <div class="flex gap-3 sm:ml-auto">
                            @if ($previousPreview)
                                <a href="{{ route('course.preview', [$course->slug, $previousPreview->slug]) }}" class="ig-btn ig-btn-ghost flex-1 sm:flex-none">← Previous preview</a>
                            @endif
                            @if ($nextPreview)
                                <a href="{{ route('course.preview', [$course->slug, $nextPreview->slug]) }}" class="ig-btn ig-btn-ghost flex-1 sm:flex-none">Next preview →</a>
                            @endif
                        </div>
                    </div>

                    {{-- Mobile purchase card --}}
                    <div class="xl:hidden ig-card p-5 mt-6">
                        @include('livewire.marketplace.partials.price-box')
                    </div>
                </article>

                {{-- Right rail (xl): Sticky purchase CTA --}}
                <aside class="hidden xl:block xl:sticky xl:top-20 min-w-0 space-y-4" aria-label="Purchase course">
                    <div class="ig-card p-5">
                        @include('livewire.marketplace.partials.price-box')
                    </div>
                    <div class="ig-card p-4 text-[12.5px] ig-meta">
                        <p class="font-bold" style="color: var(--ig-ink);">Preview mode</p>
                        <p class="mt-1">You are viewing a free preview. Progress tracking, quizzes, and downloadable files unlock immediately after purchase.</p>
                    </div>
                </aside>
            </div>
        </div>

        {{-- Mobile curriculum drawer --}}
        <div x-show="drawer" x-cloak class="ig-drawer-backdrop lg:hidden" @click="drawer = false" aria-hidden="true"></div>
        <aside x-show="drawer" x-cloak
            x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
            class="ig-drawer lg:hidden" aria-label="Course curriculum" role="dialog" aria-modal="true">
            <div class="flex items-center justify-between p-4 border-b" style="border-color: var(--ig-line);">
                <div class="min-w-0">
                    <p class="text-[11px] font-extrabold uppercase tracking-[0.12em]" style="color: var(--ig-muted);">Course content</p>
                    <p class="font-bold text-[14px] truncate" style="color: var(--ig-ink);">{{ $course->name }}</p>
                </div>
                <button type="button" @click="drawer = false" aria-label="Close course content"
                    class="ig-btn ig-btn-ghost shrink-0" style="min-height: 40px; padding: 6px 12px;">✕</button>
            </div>
            <div class="p-3 overflow-y-auto">
                @foreach ($modules as $mi => $module)
                    <p class="px-2 pt-3 pb-1 text-[12px] font-bold" style="color: var(--ig-ink);">
                        <span class="tabular-nums" style="color: var(--ig-learn);">{{ str_pad($mi + 1, 2, '0', STR_PAD_LEFT) }}</span>&nbsp;{{ $module->title }}
                    </p>
                    <ul class="space-y-0.5">
                        @foreach ($module->lessons as $item)
                            @php
                                $isPreview = in_array((int) $item->id, $previewLessonIds, true);
                                $isCurrent = (int) $item->id === (int) $lesson->id;
                            @endphp
                            <li>
                                @if ($isPreview)
                                    <a href="{{ route('course.preview', [$course->slug, $item->slug]) }}"
                                        class="ig-toc-item{{ $isCurrent ? ' is-current' : '' }}"
                                        @if ($isCurrent) aria-current="page" @endif>
                                        <span class="ig-state" aria-hidden="true">{{ $isCurrent ? '●' : '▶' }}</span>
                                        <span class="min-w-0 flex-1 block text-[13px] font-semibold truncate" style="color: var(--ig-ink);">{{ $item->title }}</span>
                                        <span class="ig-chip is-green shrink-0" style="font-size: 10px;">FREE</span>
                                    </a>
                                @else
                                    <span class="ig-toc-item" style="cursor: default; opacity: 0.72;">
                                        <span class="ig-state" aria-hidden="true">🔒</span>
                                        <span class="min-w-0 flex-1 block text-[13px] truncate" style="color: var(--ig-muted);">{{ $item->title }}</span>
                                    </span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </div>
        </aside>
    </div>
</x-layouts.public>
