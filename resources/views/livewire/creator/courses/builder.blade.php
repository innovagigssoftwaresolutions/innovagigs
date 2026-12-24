<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-7xl mx-auto space-y-5">
    <header>
        <p class="ig-eyebrow text-[11px]">Step 2 of 2 · Course builder</p>
        <div class="flex flex-wrap items-start justify-between gap-3 mt-1">
            <div class="min-w-0">
                <h1 class="ig-display text-[22px] sm:text-[26px] leading-snug">{{ $course->name }}</h1>
                <p class="ig-meta mt-1 text-[12.5px] font-mono">/courses/{{ $course->slug }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="ig-chip {{ $course->statusTone() === 'success' ? 'is-green' : '' }}">
                    {{ $course->statusLabel() }}
                </span>
                @if($course->isVisible())
                    <a href="{{ route('course.show', $course->slug) }}" class="ig-btn ig-btn-ghost" style="font-size: 12.5px; min-height: 38px;">Preview Course</a>
                @else
                    <span class="ig-meta text-[12px]">Public preview unlocks after an administrator approves the course.</span>
                @endif
            </div>
        </div>
    </header>

    @if(session('status'))
        <div class="rounded-xl border px-4 py-3 text-[13.5px] font-semibold" style="border-color: #bbf7d0; background: #f0fdf4; color: #15803d;" role="status">
            {{ session('status') }}
        </div>
    @endif

    @error('course')
        <div class="rounded-xl border px-4 py-3 text-[13.5px] font-semibold" style="border-color: #fecaca; background: #fef2f2; color: #b91c1c;" role="alert">
            {{ $message }}
        </div>
    @enderror

    @if($course->moderation_status === \App\Models\Course::STATUS_PENDING_REVIEW)
        <div class="rounded-xl border px-4 py-3 text-[13.5px]" style="border-color: #fde68a; background: #fffbeb; color: #92400e;" role="status">
            <strong>Awaiting approval.</strong> An administrator is reviewing your course. It is not public yet. Editing the course now cancels this submission and returns it to draft, so no one reviews stale content.
        </div>
    @elseif($course->moderation_status === \App\Models\Course::STATUS_UNPUBLISHED_CHANGES)
        <div class="rounded-xl border px-4 py-3 text-[13.5px]" style="border-color: #fde68a; background: #fffbeb; color: #92400e;" role="status">
            <strong>Updates pending review.</strong> You changed an approved course, so it has been withdrawn from public discovery until the new version is approved. Existing learners keep access.
        </div>
    @elseif($course->moderation_status === \App\Models\Course::STATUS_REJECTED)
        @if($course->rejection_reason)
            <div class="rounded-xl border px-4 py-3 text-[13.5px]" style="border-color: #fecaca; background: #fef2f2; color: #991b1b;" role="alert">
                <strong>This course was not approved.</strong>
                <p class="mt-1 whitespace-pre-line break-words">{{ $course->rejection_reason }}</p>
                <p class="mt-2">Make the requested changes, then submit it for review again.</p>
            </div>
        @endif
    @elseif($course->moderation_status === \App\Models\Course::STATUS_CHANGES_REQUESTED)
        @if($course->moderation_note)
            <div class="rounded-xl border px-4 py-3 text-[13.5px]" style="border-color: #fde68a; background: #fffbeb; color: #92400e;" role="alert">
                <strong>Changes requested.</strong>
                <p class="mt-1 whitespace-pre-line break-words">{{ $course->moderation_note }}</p>
                <p class="mt-2">Update the course, then submit it for review again.</p>
            </div>
        @endif
    @endif

    {{-- Basics --}}
    <section class="ig-card p-5 sm:p-6" aria-label="Course details">
        <h2 class="ig-h2 text-[17px]">Course details</h2>
        <form wire:submit="saveBasics" class="mt-3 grid sm:grid-cols-[140px_1fr] gap-4">
            <div>
                @if($thumbnailPreview)
                    <img src="{{ $thumbnailPreview }}" alt="" class="w-[140px] h-[100px] rounded-lg object-cover">
                @elseif($course->thumbnail)
                    <img src="{{ $course->thumbnail }}" alt="" class="w-[140px] h-[100px] rounded-lg object-cover">
                @else
                    <div class="w-[140px] h-[100px] rounded-lg flex items-center justify-center text-[11px] font-bold" style="background:#f1f5f9; color: var(--ig-muted);">No image</div>
                @endif
                <label class="ig-btn ig-btn-ghost mt-2 cursor-pointer" style="font-size: 12px; min-height: 32px;">Change
                    <input type="file" wire:model="thumbnailUpload" accept="image/*" class="hidden">
                </label>
                <div wire:loading wire:target="thumbnailUpload" class="ig-meta text-[12px] mt-1">Uploading…</div>
                @error('thumbnailUpload') <p class="text-[12px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
            </div>
            <div class="space-y-3 min-w-0">
                <div>
                    <label class="block text-[13px] font-bold mb-1">Course name</label>
                    <input type="text" wire:model="name" class="w-full rounded-lg border px-3 py-2 text-[14px]" style="border-color: var(--ig-line);">
                    @error('name') <p class="text-[12px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-[13px] font-bold mb-1">Description</label>
                    <textarea wire:model="description" rows="2" class="w-full rounded-lg border px-3 py-2 text-[14px]" style="border-color: var(--ig-line);"></textarea>
                </div>
                <div class="flex flex-wrap items-end gap-3">
                    @if($isNigerian)
                    <div>
                        <label class="block text-[13px] font-bold mb-1">NGN price</label>
                        <input type="number" min="0" step="0.01" wire:model="priceNgn" class="w-36 rounded-lg border px-3 py-2 text-[14px]" style="border-color: var(--ig-line);">
                        @error('priceNgn') <p class="text-[12px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                    </div>
                    @endif
                    <div>
                        <label class="block text-[13px] font-bold mb-1">USD price</label>
                        <input type="number" min="0" step="0.01" wire:model="priceUsd" class="w-36 rounded-lg border px-3 py-2 text-[14px]" style="border-color: var(--ig-line);">
                        @error('priceUsd') <p class="text-[12px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="cb-free-preview" class="block text-[13px] font-bold mb-1">Free preview lessons</label>
                        <select id="cb-free-preview" wire:model="freePreviewLessons" class="rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                            <option value="0">0 lessons</option>
                            <option value="1">1 lesson</option>
                            <option value="2">2 lessons</option>
                            <option value="3">3 lessons</option>
                        </select>
                        @error('freePreviewLessons') <p class="text-[12px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                    </div>
                    <button class="ig-btn ig-btn-ghost" wire:loading.attr="disabled" wire:target="saveBasics,thumbnailUpload" style="font-size: 13px; min-height: 38px;">
                        <span wire:loading.remove wire:target="saveBasics,thumbnailUpload">Save details</span><span wire:loading wire:target="saveBasics,thumbnailUpload">Saving…</span>
                    </button>
                </div>
                <p class="ig-meta text-[12px]">Choose how many of your first published lessons buyers can watch for free before purchasing your course. Changes apply immediately.</p>
            </div>
        </form>
    </section>

    {{-- Modules --}}
    <section aria-label="Curriculum">
    <div class="flex items-center justify-between mb-3">
        <div>
            <h2 class="ig-h2 text-[17px]">Curriculum</h2>
            <p class="ig-meta text-[12.5px] mt-0.5">Modules hold lessons. Lessons hold content blocks.</p>
        </div>
        <button wire:click="startAddModule" class="ig-btn ig-btn-primary" style="font-size: 13px; min-height: 40px;">+ Add Module</button>
    </div>

    @if($showModuleForm)
        <div class="ig-card p-4 mb-3 flex flex-wrap gap-2 items-end">
            <div class="flex-1 min-w-[220px]">
                <label class="block text-[13px] font-bold mb-1">{{ $editingModuleId ? 'Edit module' : 'Module title' }}</label>
                    <input type="text" wire:model="moduleTitle" wire:keydown.enter="saveModule" placeholder="Everyday French"
                    class="w-full rounded-lg border px-3 py-2 text-[14px]" style="border-color: var(--ig-line);">
                @error('moduleTitle') <p class="text-[12px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
            </div>
            <button wire:click="saveModule" wire:loading.attr="disabled" wire:target="saveModule" class="ig-btn ig-btn-primary" style="font-size: 13px; min-height: 38px;">
                <span wire:loading.remove wire:target="saveModule">Save Module</span><span wire:loading wire:target="saveModule">Saving…</span>
            </button>
            <button wire:click="cancelModuleForm" class="ig-btn ig-btn-ghost" style="font-size: 13px; min-height: 38px;">Cancel</button>
        </div>
    @endif

    @if($modules->isEmpty())
        <div class="ig-card p-8 sm:p-10 text-center">
            <p class="ig-h2 text-[17px]">No modules yet</p>
            <p class="ig-meta mt-1.5 text-[13.5px]">Modules organise your course into chapters. Add your first one to continue.</p>
            <button wire:click="startAddModule" class="ig-btn ig-btn-primary mt-5" style="font-size: 13px; min-height: 40px;">+ Add Module</button>
        </div>
    @else
        <div class="space-y-3">
            @foreach($modules as $i => $module)
                <div class="ig-card p-4">
                    <div class="flex items-center gap-2">
                        <button type="button" wire:click="toggleModule({{ $module->id }})" class="flex items-center gap-2 flex-1 min-w-0 text-left rounded-lg" aria-expanded="{{ !in_array($module->id, $collapsedModules, true) ? 'true' : 'false' }}">
                            <span class="text-[12px] transition-transform {{ in_array($module->id, $collapsedModules, true) ? '' : 'rotate-90' }}" style="color: var(--ig-muted);">▸</span>
                            <span class="text-[11px] font-extrabold px-2 py-0.5 rounded-full shrink-0" style="background:#eff6ff; color:#1d4ed8;">MODULE {{ $i + 1 }}</span>
                            <span class="font-bold text-[15px] flex-1 min-w-0 truncate">{{ $module->title }}</span>
                            <span class="ig-meta text-[12px] shrink-0 hidden sm:inline">{{ $module->lessons->count() }} {{ Str::plural('lesson', $module->lessons->count()) }}</span>
                        </button>
                        <div class="flex gap-1 shrink-0">
                            <button wire:click="moveModuleUp({{ $module->id }})" title="Move up" class="px-2 py-1 rounded-lg border text-[12px]" style="border-color: var(--ig-line);">↑</button>
                            <button wire:click="moveModuleDown({{ $module->id }})" title="Move down" class="px-2 py-1 rounded-lg border text-[12px]" style="border-color: var(--ig-line);">↓</button>
                            <button wire:click="startEditModule({{ $module->id }})" class="px-2.5 py-1 rounded-lg border text-[12px] font-bold" style="border-color: var(--ig-line);">Edit</button>
                            @if($confirmingDeleteModule === $module->id)
                                <button wire:click="deleteModule({{ $module->id }})" class="px-2.5 py-1 rounded-lg text-[12px] font-bold text-white" style="background:#b91c1c;">Confirm</button>
                            @else
                                <button wire:click="$set('confirmingDeleteModule', {{ $module->id }})" class="px-2.5 py-1 rounded-lg border text-[12px] font-bold" style="border-color: var(--ig-line); color:#b91c1c;">Delete</button>
                            @endif
                        </div>
                    </div>

                    {{-- Lessons --}}
                    @if(!in_array($module->id, $collapsedModules, true))
                    <div class="mt-3 pl-3 sm:pl-4 space-y-2" style="border-left: 2px solid var(--ig-line);">
                        @foreach($module->lessons as $j => $lesson)
                            <div class="rounded-lg px-3 py-2.5 flex flex-wrap items-center gap-2" style="background: #f8fafc; border: 1px solid var(--ig-line);">
                                <div class="flex-1 min-w-[180px]">
                                    <p class="font-bold text-[13.5px]">Lesson {{ $j + 1 }} · {{ $lesson->title }}
                                        @unless($lesson->published)<span class="ig-chip ml-1">Draft</span>@endunless
                                    </p>
                                    <p class="text-[12px]" style="color: var(--ig-muted);">{{ $lesson->cells->count() }} content {{ Str::plural('block', $lesson->cells->count()) }}</p>
                                </div>
                                <a href="{{ route('teach.lesson', [$course->slug, $lesson->slug]) }}" class="ig-btn ig-btn-primary" style="font-size: 12px; min-height: 30px; padding: 3px 12px;">{{ $lesson->cells->isNotEmpty() ? 'Edit Content' : 'Add Content' }}</a>
                                <button wire:click="moveLessonUp({{ $lesson->id }})" title="Move up" class="px-2 py-0.5 rounded-lg border text-[12px]" style="border-color: var(--ig-line); background:#fff;">↑</button>
                                <button wire:click="moveLessonDown({{ $lesson->id }})" title="Move down" class="px-2 py-0.5 rounded-lg border text-[12px]" style="border-color: var(--ig-line); background:#fff;">↓</button>
                                <button wire:click="startEditLesson({{ $lesson->id }})" class="px-2 py-0.5 rounded-lg border text-[12px] font-bold" style="border-color: var(--ig-line); background:#fff;">Rename</button>
                                @if($confirmingDeleteLesson === $lesson->id)
                                    <button wire:click="deleteLesson({{ $lesson->id }})" class="px-2 py-0.5 rounded-lg text-[12px] font-bold text-white" style="background:#b91c1c;">Confirm</button>
                                @else
                                    <button wire:click="$set('confirmingDeleteLesson', {{ $lesson->id }})" class="px-2 py-0.5 rounded-lg border text-[12px] font-bold" style="border-color: var(--ig-line); background:#fff; color:#b91c1c;">Delete</button>
                                @endif
                            </div>
                        @endforeach

                        @if($lessonModuleId === $module->id)
                            <div class="rounded-lg px-3 py-2.5 flex flex-wrap gap-2 items-end" style="background:#eff6ff; border: 1px solid #bfdbfe;">
                        <div class="flex-1 min-w-[200px]">
                            <label class="block text-[12.5px] font-bold mb-1">{{ $editingLessonId ? 'Rename lesson' : 'Lesson title' }}</label>
                            <input type="text" wire:model="lessonTitle" wire:keydown.enter="saveLesson" placeholder="Ordering a meal at a restaurant"
                                class="w-full rounded-lg border px-3 py-2 text-[13.5px] bg-white" style="border-color: var(--ig-line);">
                            @error('lessonTitle') <p class="text-[12px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                        </div>
                        @unless($editingLessonId)
                            <label class="flex items-start gap-2 w-full text-[12.5px] cursor-pointer" style="color:var(--ig-ink);">
                                <input type="checkbox" wire:model="lessonStarterTemplate" class="mt-0.5 accent-blue-600">
                                <span><strong>Start with a suggested sequence</strong><br><span class="ig-meta">Video → Notes → Quiz → Resources. You can skip, edit, reorder, or remove any part. The lesson stays unpublished until you’re ready.</span></span>
                            </label>
                        @endunless
                        <button wire:click="saveLesson" wire:loading.attr="disabled" wire:target="saveLesson" class="ig-btn ig-btn-primary" style="font-size: 12.5px; min-height: 36px;">
                                    <span wire:loading.remove wire:target="saveLesson">{{ $editingLessonId ? 'Save' : 'Create Lesson' }}</span><span wire:loading wire:target="saveLesson">Saving…</span>
                                </button>
                                <button wire:click="cancelLessonForm" class="ig-btn ig-btn-ghost" style="font-size: 12.5px; min-height: 36px;">Cancel</button>
                            </div>
                        @else
                            <button wire:click="startAddLesson({{ $module->id }})" class="text-[13px] font-bold hover:underline" style="color: var(--ig-blue, #2563eb);">+ Add Lesson</button>
                        @endif
                    </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
    </section>

    {{-- Publish checklist --}}
    <section class="ig-card p-5 sm:p-6" aria-label="Course readiness">
        <h2 class="ig-h2 text-[17px]">Course readiness</h2>
        <ul class="mt-3 space-y-1.5 text-[13.5px]">
        @foreach([['title','Course title'],['description','Description'],['module','At least one module'],['lesson','At least one lesson'],['content','Lesson content']] as [$key,$label])
                <li class="flex items-center gap-2">
                    <span class="w-5 h-5 rounded-full flex items-center justify-center text-[12px] font-extrabold"
                        style="{{ $checklist[$key] ? 'background:#dcfce7; color:#15803d;' : 'background:#f1f5f9; color: var(--ig-muted);' }}">
                        {{ $checklist[$key] ? '✓' : '·' }}
                    </span>
                    <span style="{{ $checklist[$key] ? '' : 'color: var(--ig-muted);' }}">{{ $label }}</span>
                </li>
            @endforeach
        </ul>
        <div class="flex flex-wrap gap-2.5 mt-4">
            @if($course->moderation_status === \App\Models\Course::STATUS_PENDING_REVIEW)
                <span class="ig-btn ig-btn-ghost" style="font-size: 13px; min-height: 40px; opacity: .75; cursor: default;">Awaiting administrator review</span>
            @elseif($course->isVisible())
                <a href="{{ route('course.show', $course->slug) }}" class="ig-btn ig-btn-ghost" style="font-size: 13px; min-height: 40px;">Preview Course</a>
                <button wire:click="unpublish" wire:loading.attr="disabled" wire:target="unpublish" class="ig-btn ig-btn-ghost" style="font-size: 13px; min-height: 40px; color:#a16207;">
                    <span wire:loading.remove wire:target="unpublish">Withdraw from public view</span><span wire:loading wire:target="unpublish">Saving…</span>
                </button>
            @else
                <button wire:click="submitForReview" wire:loading.attr="disabled" wire:target="submitForReview" class="ig-btn ig-btn-primary" style="font-size: 13px; min-height: 40px; background:#15803d;">
                    <span wire:loading.remove wire:target="submitForReview">
                        {{ in_array($course->moderation_status, [\App\Models\Course::STATUS_REJECTED, \App\Models\Course::STATUS_CHANGES_REQUESTED, \App\Models\Course::STATUS_UNPUBLISHED_CHANGES], true) ? 'Resubmit for Review' : 'Submit for Review' }}
                    </span>
                    <span wire:loading wire:target="submitForReview">Submitting…</span>
                </button>
                <span class="ig-meta text-[12px] self-center">An administrator reviews the course before it becomes public.</span>
            @endif
        </div>
    </section>
    </div>
</div>
