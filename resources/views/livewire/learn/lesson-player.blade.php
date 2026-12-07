<div class="ig-page ig-lesson-shell" wire:key="lesson-player-{{ $lesson->id }}" x-data="{ drawer: false, focus: false }">
    <style>
        [x-cloak] { display: none !important; }
        .ig-video-legacy iframe { width: 100% !important; height: 100% !important; border: 0; }
    </style>

    @php
        $flatLessons = $modules->pluck('lessons')->flatten()->values();
        $position = $flatLessons->search(fn ($l) => $l->id === $lesson->id);
        $position = $position === false ? 0 : $position + 1;
        $hasCells = $lesson->cells->isNotEmpty();
        $isDone = in_array($lesson->id, $completedLessonIds);
        $headings = $hasCells ? $lesson->cells->where('type', 'heading')->values() : collect();
    @endphp

    {{-- Mobile lesson bar --}}
    {{-- Keep this below the app sidebar (z-20) so opening the main navigation
         never leaves the lesson title bar floating above it. --}}
    <div class="lg:hidden sticky top-0 z-10 border-b" style="background: var(--ig-surface); border-color: var(--ig-line);">
        <div class="flex items-center gap-2 px-3 py-2.5">
            <button type="button" @click="drawer = true" aria-label="Open course content"
                class="ig-btn ig-btn-ghost shrink-0" style="min-height: 42px; padding: 8px 12px;">
                ☰ <span class="text-[13px]">Content</span>
            </button>
            <div class="min-w-0 flex-1">
                <p class="text-[13px] font-bold truncate" style="color: var(--ig-ink);">{{ $lesson->title }}</p>
            </div>
            <span class="ig-chip {{ $isDone ? 'is-green' : 'is-blue' }} shrink-0">{{ $isDone ? '✓ Done' : $courseProgressPercent . '%' }}</span>
        </div>
        <x-learn.progress-bar :value="$courseProgressPercent" />
    </div>

    <div class="ig-lesson-inner px-3 py-5 sm:px-6 sm:py-7">
            {{-- Minimal context row + focus toggle --}}
            <div class="flex items-center justify-between gap-3 mb-3">
                <a href="{{ route('my-course', $course->slug) }}" class="ig-meta font-semibold hover:underline truncate text-[12.5px]">
                    ← {{ \Illuminate\Support\Str::limit($course->name, 40) }}
                </a>
                <button type="button" @click="focus = !focus" aria-pressed="false"
                    x-bind:aria-pressed="focus.toString()"
                    class="ig-btn ig-btn-ghost show-on-desktop-only shrink-0" style="min-height: 36px; padding: 5px 13px; font-size: 12.5px;"
                    x-text="focus ? 'Exit focus' : '◉ Focus'"></button>
            </div>

            <div class="grid gap-5 items-start lg:grid-cols-[220px_minmax(0,1fr)] xl:grid-cols-[220px_minmax(0,1fr)_160px]"
                x-bind:class="focus && 'ig-focus-mode'">
                {{-- Left: collapsed course content (revealed on demand) --}}
                <aside class="hidden lg:block lg:sticky lg:top-4 min-w-0" aria-label="Course content"
                    x-show="!focus" x-transition.opacity>
                    <details class="ig-rail ig-toc-panel p-1.5">
                        <summary class="flex items-center justify-between gap-2 px-2 py-1.5 cursor-pointer list-none">
                            <span class="ig-rail-title">Course content</span>
                            <span class="ig-meta text-[12px] font-extrabold tabular-nums">{{ $courseProgressPercent }}%</span>
                        </summary>
                        <div class="max-h-[calc(100vh-220px)] overflow-y-auto pr-0.5 pb-1">
                            @include('users.lessons.toc-list', ['collapsible' => true])
                        </div>
                    </details>
                </aside>

                {{-- Center: learning content (primary) --}}
                <article class="min-w-0">
                    <header class="mb-5">
                        <p class="text-[13px] font-bold" style="color: var(--ig-learn);">{{ $lesson->module->title ?? $course->name }}</p>
                        <h1 class="ig-display text-[22px] sm:text-2xl lg:text-[28px] mt-0.5">{{ $lesson->title }}</h1>
                        <p class="ig-meta mt-1 text-[12.5px]">Lesson {{ $position }} of {{ $flatLessons->count() }}</p>
                    </header>

                    {{-- Legacy cinematic video (pre-cell lessons only) --}}
                    @if ($lesson->cells->isEmpty() && $lesson->content_type === 'video')
                        <div class="mb-6" style="max-width: 860px;">
                            <div id="video-loader" class="ig-shimmer"
                                style="position: relative; padding-top: 56.25%; background: #000; border-radius: 16px; overflow: hidden;">
                            </div>
                            <div id="video-content" style="display: none; position: relative; padding-top: 56.25%; background: #000; border-radius: 16px; overflow: hidden;">
                                @if ($lesson->video_type === 'youtube' || $lesson->video_type === 'vimeo')
                                    @php $safeEmbed = \App\Support\VideoUrl::parse($lesson->video_source)['embed_url']; @endphp
                                    @if ($safeEmbed)
                                        <div class="ig-video-legacy" style="position: absolute; inset: 0;"><iframe src="{{ $safeEmbed }}" style="position:absolute;inset:0;width:100%;height:100%;border:0;" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe></div>
                                    @endif
                                @elseif($lesson->video_type === 'file')
                                    <video playsinline controls preload="metadata" style="position: absolute; inset: 0; width: 100%; height: 100%; object-fit: contain;">
                                        <source src="{{ $lesson->video_source }}" type="video/mp4">
                                    </video>
                                @endif
                            </div>
                        </div>
                    @endif

                    <div class="ig-lesson-flow">
                        @if ($hasCells)
                            <div class="ig-read ig-no-overflow" style="display: flex; flex-direction: column; gap: 26px;">
                                @foreach ($lesson->cells as $cell)
                                    @if ($cell->type === 'quiz')
                                        @if ($quiz && empty($quizInlineRendered))
                                            <div id="lesson-quiz">
                                                @include('users.lessons.cells.quiz-form')
                                            </div>
                                            @php $quizInlineRendered = true; @endphp
                                        @endif
                                    @else
                                        @if ($cell->type !== 'text' || trim(strip_tags($cell->content['html'] ?? '')) !== '')
                                            @includeIf('users.lessons.cells.' . $cell->type, ['cell' => $cell])
                                        @endif
                                    @endif
                                @endforeach
                            </div>
                        @endif

                        {{-- Keep legacy lesson material visible while educators
                             gradually move content into ordered cells. --}}
                        @if (is_array($lesson->content) && count($lesson->content))
                            <div class="ig-read {{ $hasCells ? 'mt-7' : '' }}" style="display: flex; flex-direction: column; gap: 28px;">
                                @foreach ($lesson->content as $block)
                                    @includeIf('users.lessons.blocks.' . $block['type'], ['data' => $block['data']])
                                @endforeach
                            </div>
                        @endif
                        @if ($lesson->attachments)
                            <div id="attachments-wrapper" class="mt-8">
                                <div id="attachments-loader">
                                    <x-preloader.skeleton :lines="2" :title="false" />
                                </div>
                                <div id="attachments-content" style="display: none;">
                                    @include('users.lessons.blocks.file', ['data' => $lesson->attachments])
                                </div>
                            </div>
                        @endif

                        {{-- Quiz fallback (lessons without a quiz cell) --}}
                        @if ($quiz && empty($quizInlineRendered))
                            <div id="lesson-quiz" class="mt-8">
                                @include('users.lessons.cells.quiz-form')
                            </div>
                        @endif
                    </div>

                    {{-- Lesson footer --}}
                    <div class="mt-6 flex flex-col sm:flex-row sm:items-center gap-3">
                        @if (!$isDone)
                            <button type="button" wire:click="markCompleted" wire:loading.attr="disabled"
                                class="ig-btn ig-btn-ghost">
                                <span wire:loading.remove wire:target="markCompleted">✓ Mark complete</span>
                                <span wire:loading wire:target="markCompleted">Saving…</span>
                            </button>
                        @endif
                        <div class="flex gap-3 sm:ml-auto">
                            @if ($previousLesson)
                                <a href="{{ route('learn.lesson', [$course->slug, $previousLesson->slug]) }}" class="ig-btn ig-btn-ghost flex-1 sm:flex-none">← Previous</a>
                            @endif
                            @if ($nextLesson)
                                <a href="{{ route('learn.lesson', [$course->slug, $nextLesson->slug]) }}" class="ig-btn ig-btn-primary flex-1 sm:flex-none">Next lesson →</a>
                            @else
                                <button type="button" wire:click="markCompleted" class="ig-btn ig-btn-primary flex-1 sm:flex-none">✨ Finish course</button>
                            @endif
                        </div>
                    </div>

                    <button type="button" @click="drawer = true"
                        class="ig-btn ig-btn-ghost ig-btn-block mt-4 hide-on-desktop lg:hidden">
                        ☰ Open course content
                    </button>
                </article>

                {{-- Right rail (xl only): progress, nothing else --}}
                <aside class="hidden xl:block xl:sticky xl:top-4 min-w-0" aria-label="Progress"
                    x-show="!focus" x-transition.opacity>
                    <div class="ig-rail p-3">
                        <p class="text-lg font-extrabold tabular-nums leading-none" style="color: var(--ig-ink);">{{ $courseProgressPercent }}<span class="text-[11px] font-bold">%</span></p>
                        <div class="mt-2"><x-learn.progress-bar :value="$courseProgressPercent" label="Course progress" /></div>
                        @if ($headings->isNotEmpty())
                            <details class="mt-2">
                                <summary class="ig-meta font-bold text-[12px] cursor-pointer py-1 list-none hover:underline">On this page</summary>
                                <ul class="space-y-1 mt-1">
                                    @foreach ($headings as $h)
                                        <li>
                                            <a href="#lesson-cell-{{ $h->id }}" class="ig-meta hover:underline line-clamp-2 text-[12px]">
                                                {{ $h->content['text'] ?? 'Section' }}
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif
                    </div>
                </aside>

                {{-- Focus-mode exit --}}
                <button type="button" @click="focus = false" x-show="focus" x-cloak
                    class="ig-btn ig-btn-primary show-on-desktop-only"
                    style="position: fixed; bottom: 22px; right: 22px; z-index: 50; box-shadow: var(--ig-shadow-md);">
                    Exit focus
                </button>
            </div>
    </div>

    {{-- Mobile drawer --}}
    <div x-show="drawer" x-cloak class="ig-drawer-backdrop lg:hidden" @click="drawer = false" aria-hidden="true"></div>
    <aside x-show="drawer" x-cloak
        x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
        class="ig-drawer lg:hidden" aria-label="Course content" role="dialog" aria-modal="true">
        <div class="flex items-center justify-between p-4 border-b" style="border-color: var(--ig-line);">
            <div class="min-w-0">
                <p class="text-[11px] font-extrabold uppercase tracking-[0.12em]" style="color: var(--ig-muted);">Course content</p>
                <p class="font-bold text-[14px] truncate" style="color: var(--ig-ink);">{{ $course->name }}</p>
            </div>
            <button type="button" @click="drawer = false" aria-label="Close course content"
                class="ig-btn ig-btn-ghost shrink-0" style="min-height: 42px; padding: 8px 14px;">✕</button>
        </div>
        <div class="p-3">
            @include('users.lessons.toc-list')
        </div>
    </aside>

    {{-- JS for code highlighting --}}
    <script>
        document.addEventListener('livewire:navigated', () => {
            if (window.hljs) {
                document.querySelectorAll('pre code').forEach((el) => { hljs.highlightElement(el); });
            }
        });
    </script>

    <script>
        window.addEventListener("load", function() {
            requestAnimationFrame(() => {
                const attachmentsLoader = document.getElementById("attachments-loader");
                const attachmentsContent = document.getElementById("attachments-content");
                if (!attachmentsLoader || !attachmentsContent) return;
                attachmentsLoader.style.display = "none";
                attachmentsContent.style.display = "block";
            });
        });
    </script>

    {{-- LAZY LOAD SCRIPT --}}
    <script>
        window.addEventListener("load", function() {
            const loader = document.getElementById("video-loader");
            const video = document.getElementById("video-content");
            if (!loader || !video) return;
            setTimeout(() => {
                loader.style.display = "none";
                video.style.display = "block";
            }, 300);
        });
    </script>
</div>
