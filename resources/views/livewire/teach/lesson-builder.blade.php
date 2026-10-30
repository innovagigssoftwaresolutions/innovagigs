<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8" wire:key="lesson-builder-{{ $lesson->id }}">
    <div class="max-w-5xl mx-auto space-y-5">

    {{-- HEADER --}}
    <header>
        <a href="{{ route('creator.courses.edit', $course) }}" class="ig-meta font-bold hover:underline text-[12.5px]">← Back to course builder</a>
        <p class="ig-eyebrow text-[11px] mt-2">Lesson builder · {{ $course->name }}</p>
        <div class="flex flex-wrap items-start justify-between gap-3 mt-1">
            <h1 class="ig-display text-[22px] sm:text-[26px] leading-snug min-w-0 flex-1">{{ $lesson->title }}</h1>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button type="button" wire:click="togglePreview" wire:loading.attr="disabled" class="ig-btn ig-btn-ghost" style="font-size: 12.5px; min-height: 38px;">
                    {{ $previewMode ? 'Hide preview' : 'Preview lesson' }}
                </button>
                @if ($course->published)
                    <a href="{{ route('learn.lesson', [$course->slug, $lesson->slug]) }}" class="ig-btn ig-btn-primary" style="font-size: 12.5px; min-height: 38px;">View as student →</a>
                @endif
            </div>
        </div>
        @if (! $course->published)
            <p class="ig-meta mt-1.5 text-[12.5px]">This course is still a draft. Use Preview lesson below to check your work — the student view unlocks after publishing.</p>
        @endif
    </header>

    {{-- LESSON SETTINGS --}}
    <section class="ig-card p-5 sm:p-6" aria-label="Lesson settings">
        <h2 class="ig-h2 text-[17px]">Lesson settings</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end mt-3">
            <div class="md:col-span-2 min-w-0">
                <label class="block text-[13px] font-bold mb-1" style="color: var(--ig-ink);">Title</label>
                <input type="text" wire:model="lessonTitle"
                    class="w-full rounded-lg border px-3 py-2 text-[14px]" style="border-color: var(--ig-line);">
                @error('lessonTitle') <p class="text-[12.5px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <label class="flex items-center gap-2 text-[13.5px] font-semibold cursor-pointer" style="color: var(--ig-ink);">
                    <input type="checkbox" wire:model="lessonPublished" class="w-4 h-4 accent-blue-600">
                    Published
                </label>
                <button type="button" wire:click="saveLessonSettings" wire:loading.attr="disabled" wire:target="saveLessonSettings"
                    class="ig-btn ig-btn-ghost" style="font-size: 13px; min-height: 38px;">
                    <span wire:loading.remove wire:target="saveLessonSettings">Save</span><span wire:loading wire:target="saveLessonSettings">Saving…</span>
                </button>
            </div>
        </div>
    </section>

    {{-- ADD CONTENT --}}
    <section class="ig-card p-5 sm:p-6" aria-label="Add content">
        <h2 class="ig-h2 text-[17px]">+ Add content</h2>
        <p class="ig-meta text-[12.5px] mt-0.5 mb-3">Build the lesson from ordered blocks. Students see them top to bottom.</p>
        <div class="flex flex-wrap gap-2">
            @foreach (\App\Models\LessonCell::TYPES as $type)
                <button type="button" wire:click="startAdd('{{ $type }}')"
                    class="px-3 py-2 rounded-xl text-[12.5px] font-bold border transition"
                    style="{{ $formType === $type && $editingId === null ? 'border-color: #2563eb; background: #eff6ff; color: #1d4ed8;' : 'border-color: var(--ig-line); color: var(--ig-ink); background: #fff;' }}">
                    {{ ucfirst($type) }}
                </button>
            @endforeach
        </div>

        @if (!$quiz)
            <p class="ig-meta text-[12px] mt-3">Note: this lesson has no quiz yet, so the Quiz block cannot be saved.</p>
        @endif

        {{-- TYPE FORM --}}
        @if (!empty($formType) && (filled($form) || $formType === 'separator'))
            <form wire:submit="save" class="mt-4 rounded-xl p-4 space-y-4" style="background: #f8fafc; border: 1px solid var(--ig-line);">
                <h3 class="font-extrabold text-[12px] uppercase tracking-widest" style="color: var(--ig-muted);">
                    {{ $editingId ? 'Edit' : 'New' }} · {{ ucfirst($formType) }}
                </h3>

                @if ($formType === 'heading')
                    <div>
                        <label class="block text-[13px] font-bold mb-1">Heading</label>
                        <input type="text" wire:model="form.text"
                            class="w-full rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                        @error('form.text') <p class="text-[12.5px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-[13px] font-bold mb-1">Level</label>
                        <select wire:model="form.level"
                            class="rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                            <option value="1">H1 — section title</option>
                            <option value="2">H2 — sub-section</option>
                            <option value="3">H3 — minor heading</option>
                        </select>
                    </div>
                @endif

                @if ($formType === 'text')
                    <div class="min-w-0">
                        <label class="block text-[13px] font-bold mb-1">Text (basic HTML allowed: paragraphs, lists, bold, italic, links)</label>
                        <textarea wire:model="form.html" rows="6"
                            class="w-full rounded-lg border px-3 py-2 text-[13.5px] font-mono bg-white" style="border-color: var(--ig-line);"></textarea>
                        @error('form.html') <p class="text-[12.5px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                    </div>
                @endif

                @if ($formType === 'video')
                    <div class="min-w-0">
                        <label class="block text-[13px] font-bold mb-1">Video URL (YouTube, Vimeo or direct .mp4/.webm link)</label>
                        <input type="url" wire:model="form.url" placeholder="https://www.youtube.com/watch?v=…"
                            class="w-full rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                        @error('form.url') <p class="text-[12.5px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-[13px] font-bold mb-1">Caption (optional)</label>
                        <input type="text" wire:model="form.caption"
                            class="w-full rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                    </div>
                @endif

                @if ($formType === 'image')
                    <div class="min-w-0">
                        <label class="block text-[13px] font-bold mb-1">Image {{ $editingId ? '(leave empty to keep current)' : '' }}</label>
                        <input type="file" wire:model="imageUpload" accept="image/*"
                            class="w-full text-[13px] file:mr-3 file:px-4 file:py-2 file:rounded-xl file:border-0 file:bg-blue-600 file:text-white file:text-[13px] file:font-bold">
                        <div wire:loading wire:target="imageUpload" class="ig-meta text-[12.5px] mt-1">Uploading…</div>
                        @error('imageUpload') <p class="text-[12.5px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[13px] font-bold mb-1">Caption (optional)</label>
                            <input type="text" wire:model="form.caption"
                                class="w-full rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                        </div>
                        <div>
                            <label class="block text-[13px] font-bold mb-1">Alt text (optional)</label>
                            <input type="text" wire:model="form.alt"
                                class="w-full rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                        </div>
                    </div>
                @endif

                @if ($formType === 'code')
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[13px] font-bold mb-1">Language</label>
                            <select wire:model="form.language"
                                class="w-full rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                                @foreach (\App\Livewire\Teach\LessonBuilder::CODE_LANGUAGES as $lang)
                                    <option value="{{ $lang }}">{{ $lang }}</option>
                                @endforeach
                            </select>
                            @error('form.language') <p class="text-[12.5px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[13px] font-bold mb-1">Title (optional)</label>
                            <input type="text" wire:model="form.title"
                                class="w-full rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                        </div>
                    </div>
                    <div class="min-w-0 max-w-full">
                        <label class="block text-[13px] font-bold mb-1">Code</label>
                        <div class="overflow-x-auto rounded-lg" style="max-width: 100%;">
                            <textarea wire:model="form.code" rows="8" spellcheck="false"
                                class="w-full rounded-lg border px-3 py-2 text-[13px] font-mono bg-white" style="border-color: var(--ig-line); white-space: pre; min-width: 320px;"></textarea>
                        </div>
                        @error('form.code') <p class="text-[12.5px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                    </div>
                @endif

                @if ($formType === 'file')
                    <div class="min-w-0">
                        <label class="block text-[13px] font-bold mb-1">File {{ $editingId ? '(leave empty to keep current)' : '' }} — PDF, ZIP, docs, slides, text (max 20 MB)</label>
                        <input type="file" wire:model="fileUpload"
                            class="w-full text-[13px] file:mr-3 file:px-4 file:py-2 file:rounded-xl file:border-0 file:bg-blue-600 file:text-white file:text-[13px] file:font-bold">
                        <div wire:loading wire:target="fileUpload" class="ig-meta text-[12.5px] mt-1">Uploading…</div>
                        @error('fileUpload') <p class="text-[12.5px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-[13px] font-bold mb-1">Caption (optional)</label>
                        <input type="text" wire:model="form.caption"
                            class="w-full rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                    </div>
                @endif

                @if ($formType === 'quiz')
                    <div>
                        <label class="block text-[13px] font-bold mb-1">Quiz</label>
                        @if ($quiz)
                            <p class="text-[13.5px]">Places <strong>{{ $quiz->title }}</strong> at this position in the lesson.</p>
                            <input type="text" wire:model="form.title" placeholder="Custom label (optional)"
                                class="mt-2 w-full rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                        @else
                            <p class="text-[13.5px]" style="color:#dc2626;">This lesson has no quiz yet.</p>
                        @endif
                        @error('form.quiz_id') <p class="text-[12.5px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                    </div>
                @endif

                @if ($formType === 'callout')
                    <div>
                        <label class="block text-[13px] font-bold mb-1">Message</label>
                        <textarea wire:model="form.text" rows="3"
                            class="w-full rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);"></textarea>
                        @error('form.text') <p class="text-[12.5px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-[13px] font-bold mb-1">Tone</label>
                        <select wire:model="form.tone"
                            class="rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                            <option value="tip">💡 Tip</option>
                            <option value="info">ℹ️ Info</option>
                            <option value="warn">⚠️ Warning</option>
                        </select>
                    </div>
                @endif

                @if ($formType === 'separator')
                    <p class="ig-meta text-[13px]">Adds a simple divider line at this position. Nothing else to fill in.</p>
                @endif

                <div class="flex flex-wrap items-center gap-2">
                    <button type="submit" wire:loading.attr="disabled" wire:target="save,imageUpload,fileUpload"
                        class="ig-btn ig-btn-primary" style="font-size: 13px; min-height: 40px;">
                        <span wire:loading wire:target="save" class="ig-spinner"></span>
                        <span wire:loading.remove wire:target="save">{{ $editingId ? 'Save changes' : 'Add to lesson' }}</span><span wire:loading wire:target="save">Saving…</span>
                    </button>
                    <button type="button" wire:click="cancelForm"
                        class="ig-btn ig-btn-ghost" style="font-size: 13px; min-height: 40px;">
                        Cancel
                    </button>
                </div>
            </form>
        @endif
    </section>

    {{-- CURRENT CONTENT --}}
    <section class="ig-card p-5 sm:p-6" aria-label="Current content">
        <div class="flex flex-wrap items-center gap-2 mb-4">
            <h2 class="ig-h2 text-[17px]">Current content ({{ count($cells) }})</h2>
            <span wire:loading wire:target="moveUp,moveDown,delete,save" class="ig-meta text-[12px]">Saving…</span>
        </div>

        @if (empty($cells))
            <p class="ig-meta text-[13.5px]">No blocks yet. Add the first one above — the lesson still shows its legacy content to students until you do.</p>
        @else
            <ol class="space-y-2.5" wire:loading.class="opacity-50" wire:target="moveUp,moveDown,delete,save">
                @foreach ($cells as $cell)
                    <li wire:key="cell-row-{{ $cell['id'] }}"
                        class="rounded-xl px-3 py-2.5" style="background: #f8fafc; border: 1px solid var(--ig-line);">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="text-[12px] font-bold" style="color: var(--ig-muted);">#{{ $loop->iteration }}</span>
                                    <span class="text-[10.5px] font-extrabold uppercase tracking-widest px-2 py-0.5 rounded-full" style="background:#eff6ff; color:#1d4ed8;">
                                        {{ $cell['type'] }}
                                    </span>
                                </div>
                                <p class="text-[13px] mt-1 truncate" style="color: var(--ig-muted);">{{ $cell['summary'] ?: '—' }}</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-1 shrink-0">
                                <button type="button" wire:click="moveUp({{ $cell['id'] }})" title="Move up" wire:loading.attr="disabled"
                                    @disabled($loop->first)
                                    class="px-2 py-1 rounded-lg border text-[12px] bg-white disabled:opacity-30" style="border-color: var(--ig-line);">↑</button>
                                <button type="button" wire:click="moveDown({{ $cell['id'] }})" title="Move down" wire:loading.attr="disabled"
                                    @disabled($loop->last)
                                    class="px-2 py-1 rounded-lg border text-[12px] bg-white disabled:opacity-30" style="border-color: var(--ig-line);">↓</button>
                                <button type="button" wire:click="startEdit({{ $cell['id'] }})"
                                    class="px-2.5 py-1 rounded-lg border text-[12px] font-bold bg-white" style="border-color: var(--ig-line);">Edit</button>
                                @if ($confirmingDelete === $cell['id'])
                                    <button type="button" wire:click="delete({{ $cell['id'] }})" wire:loading.attr="disabled"
                                        class="px-2.5 py-1 rounded-lg text-[12px] font-bold text-white" style="background:#b91c1c;">Confirm</button>
                                    <button type="button" wire:click="cancelDelete"
                                        class="px-2.5 py-1 rounded-lg border text-[12px] bg-white" style="border-color: var(--ig-line);">Keep</button>
                                @else
                                    <button type="button" wire:click="askDelete({{ $cell['id'] }})"
                                        class="px-2.5 py-1 rounded-lg border text-[12px] font-bold bg-white" style="border-color: var(--ig-line); color:#b91c1c;">Delete</button>
                                @endif
                            </div>
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>

    {{-- PREVIEW (same partials students see) --}}
    @if ($previewMode)
        <section class="ig-card p-5 sm:p-6" aria-label="Lesson preview">
            <h2 class="ig-h2 text-[17px]">Preview</h2>
            <p class="ig-meta text-[12.5px] mt-0.5 mb-5">Exactly how students will read this lesson.</p>
            <h3 class="ig-h2 text-[19px] mb-5">{{ $lesson->title }}</h3>
            @if (empty($cells))
                <p class="ig-meta text-[13.5px]">Nothing to preview yet.</p>
            @else
                <div class="ig-no-overflow" style="display: flex; flex-direction: column; gap: 24px; max-width: 768px;">
                    @foreach ($cells as $cell)
                        @php $previewCell = (object) ['type' => $cell['type'], 'content' => $cell['content']]; @endphp
                        @if ($cell['type'] === 'quiz')
                            @include('users.lessons.cells.quiz-note', ['cell' => $previewCell])
                        @else
                            @includeIf('users.lessons.cells.' . $cell['type'], ['cell' => $previewCell])
                        @endif
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    </div>
</div>
