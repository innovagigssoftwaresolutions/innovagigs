<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-7xl mx-auto space-y-5 min-w-0">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <a href="{{ route('admin.courses.show', $course) }}" class="ig-meta font-bold hover:underline text-[13px]" wire:navigate>← Back to course review</a>
            <span class="inline-block px-3 py-1 rounded-full text-[12px] font-bold" style="background:#fef3c7; color:#92400e;">
                Administrator preview · bypasses enrolment and publication
            </span>
        </div>

        <header class="min-w-0">
            <p class="ig-eyebrow text-[11px]">{{ $course->statusLabel() }}</p>
            <h1 class="ig-display text-[22px] sm:text-[27px] break-words">{{ $course->name }}</h1>
            <p class="ig-meta mt-1 text-[13px] break-words">
                by {{ $course->creator->name ?? '—' }} · {{ $modules->count() }} modules
            </p>
        </header>

        <div class="grid gap-5 lg:grid-cols-[260px_minmax(0,1fr)] items-start">
            {{-- Curriculum outline --}}
            <aside class="ig-card p-3 min-w-0 lg:sticky lg:top-4" aria-label="Course outline">
                <p class="ig-rail-title px-2 py-1">Curriculum</p>
                <div class="space-y-2 mt-1 max-h-[calc(100vh-220px)] overflow-y-auto pr-1">
                    @forelse ($modules as $module)
                        <div>
                            <p class="px-2 pt-2 pb-1 text-[12px] font-extrabold uppercase tracking-[0.08em]" style="color: var(--ig-muted);">
                                {{ $module->title }}
                                @unless($module->published)<span class="ml-1 normal-case" style="color:#b45309;">(draft module)</span>@endunless
                            </p>
                            <ul class="space-y-1">
                                @forelse ($module->lessons as $outlineLesson)
                                    <li>
                                        <a href="{{ route('admin.courses.preview', [$course, $outlineLesson->slug]) }}"
                                            class="block rounded-lg px-2.5 py-2 text-[13px] font-semibold break-words"
                                            style="{{ $lesson && $lesson->id === $outlineLesson->id ? 'background:#dcfce7; color:#15803d;' : 'color: var(--ig-ink);' }}"
                                            wire:navigate>
                                            {{ $outlineLesson->title }}
                                            @unless($outlineLesson->published)<span class="font-normal" style="color:#b45309;"> (draft)</span>@endunless
                                        </a>
                                    </li>
                                @empty
                                    <li class="px-2.5 py-1 text-[12.5px]" style="color: var(--ig-muted);">No lessons.</li>
                                @endforelse
                            </ul>
                        </div>
                    @empty
                        <p class="px-2 py-1 text-[13px]" style="color: var(--ig-muted);">No modules yet.</p>
                    @endforelse
                </div>
            </aside>

            <div class="min-w-0 space-y-5">
                {{-- Course overview --}}
                <section class="ig-card p-5 min-w-0" aria-label="Course overview">
                    <h2 class="ig-h2 text-[16px] mb-2">Course overview</h2>
                    <p class="text-[14px] leading-relaxed break-words" style="color: var(--ig-muted);">
                        {{ $course->description ?: 'No description provided.' }}
                    </p>

                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-2 mt-4 text-[13px]">
                        <div><dt class="ig-meta text-[12px]">Instructor</dt><dd class="font-bold break-words">{{ $course->creator->name ?? '—' }}</dd></div>
                        <div>
                            <dt class="ig-meta text-[12px]">Prices</dt>
                            <dd class="font-bold">
                                @if($course->price_ngn !== null || $course->creator?->isNigerian())
                                    <span class="block">₦{{ number_format((float) ($course->price_ngn ?? $course->price), 2) }}</span>
                                @endif
                                @if($course->price_usd !== null)
                                    <span class="block">${{ number_format((float) $course->price_usd, 2) }}</span>
                                @endif
                            </dd>
                        </div>
                        @if ($course->meta['level'] ?? null)
                            <div><dt class="ig-meta text-[12px]">Level</dt><dd class="font-bold">{{ $course->meta['level'] }}</dd></div>
                        @endif
                        @if ($course->meta['short_description'] ?? null)
                            <div class="sm:col-span-2"><dt class="ig-meta text-[12px]">Short description</dt><dd class="font-bold break-words">{{ $course->meta['short_description'] }}</dd></div>
                        @endif
                        @if ($course->meta['requirements'] ?? null)
                            <div class="sm:col-span-2"><dt class="ig-meta text-[12px]">Requirements</dt><dd class="break-words whitespace-pre-line">{{ is_array($course->meta['requirements']) ? implode(', ', $course->meta['requirements']) : $course->meta['requirements'] }}</dd></div>
                        @endif
                        @if ($course->meta['what_you_learn'] ?? null)
                            <div class="sm:col-span-2"><dt class="ig-meta text-[12px]">Learning outcomes</dt><dd class="break-words whitespace-pre-line">{{ is_array($course->meta['what_you_learn']) ? implode(', ', $course->meta['what_you_learn']) : $course->meta['what_you_learn'] }}</dd></div>
                        @endif
                    </dl>
                </section>

                {{-- Lesson preview --}}
                @if ($lesson)
                    <section class="ig-card p-5 sm:p-6 min-w-0" aria-label="Lesson preview">
                        <header class="mb-5">
                            <p class="text-[12.5px] font-bold" style="color: var(--ig-learn);">{{ $lesson->module->title ?? $course->name }}</p>
                            <h2 class="ig-display text-[21px] sm:text-[25px] mt-0.5 break-words">{{ $lesson->title }}</h2>
                            <p class="ig-meta mt-1 text-[12.5px]">
                                {{ $lesson->cells->count() }} content {{ \Illuminate\Support\Str::plural('cell', $lesson->cells->count()) }}
                                · Lesson {{ $lesson->published ? 'published' : 'draft' }}
                                · Module {{ $lesson->module?->published ? 'published' : 'draft' }}
                            </p>
                        </header>

                        <div class="ig-read ig-no-overflow" style="display: flex; flex-direction: column; gap: 26px;">
                            @forelse ($lesson->cells as $cell)
                                @if ($cell->type === 'quiz')
                                    @if ($quiz)
                                        @include('users.lessons.cells.quiz-preview', ['quiz' => $quiz])
                                    @else
                                        <div class="rounded-xl border px-4 py-3 text-[13px]" style="border-color: var(--ig-line); color: var(--ig-muted);">
                                            Quiz cell has no attached quiz yet.
                                        </div>
                                    @endif
                                @elseif ($cell->type !== 'text' || trim(strip_tags($cell->content['html'] ?? '')) !== '')
                                    @includeIf('users.lessons.cells.' . $cell->type, ['cell' => $cell])
                                @endif
                            @empty
                                <p class="ig-meta text-[13.5px]">This lesson has no content cells yet.</p>
                            @endforelse

                            {{-- Legacy lesson content blocks --}}
                            @if (is_array($lesson->content) && count($lesson->content))
                                @foreach ($lesson->content as $block)
                                    @includeIf('users.lessons.blocks.' . ($block['type'] ?? ''), ['data' => $block['data'] ?? []])
                                @endforeach
                            @endif

                            @if ($lesson->attachments)
                                @include('users.lessons.blocks.file', ['data' => $lesson->attachments])
                            @endif
                        </div>

                        <nav class="flex flex-wrap gap-2 mt-6" aria-label="Lesson navigation">
                            @if ($previousLesson)
                                <a href="{{ route('admin.courses.preview', [$course, $previousLesson->slug]) }}" class="ig-btn ig-btn-ghost" wire:navigate>← {{ \Illuminate\Support\Str::limit($previousLesson->title, 28) }}</a>
                            @endif
                            @if ($nextLesson)
                                <a href="{{ route('admin.courses.preview', [$course, $nextLesson->slug]) }}" class="ig-btn ig-btn-primary" wire:navigate>{{ \Illuminate\Support\Str::limit($nextLesson->title, 28) }} →</a>
                            @endif
                        </nav>
                    </section>
                @else
                    <section class="ig-card p-8 text-center" aria-label="Lesson preview">
                        <p class="ig-h2 text-[17px]">No lessons yet</p>
                        <p class="ig-meta mt-1.5 text-[13.5px]">This course has no lessons to preview.</p>
                    </section>
                @endif
            </div>
        </div>
    </div>
</div>
