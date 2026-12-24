<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-7xl mx-auto space-y-5">
    <header>
        <p class="ig-eyebrow text-[11px]">Step 1 of 2 · Course basics</p>
        <h1 class="ig-display text-[22px] sm:text-[26px] mt-1">Create your course</h1>
        <p class="ig-meta mt-1 text-[13px]">Start with the basics. You will add modules and lessons next.</p>
    </header>

    <form wire:submit="save" class="space-y-5 max-w-2xl">
        <section class="ig-card p-5 sm:p-6" aria-label="Basic information">
            <h2 class="ig-h2 text-[17px] mb-4">Basic Information</h2>
            <div class="space-y-4">
            <div>
                <label for="cc-name" class="block text-[13px] font-bold mb-1.5">Course name</label>
                <input id="cc-name" type="text" wire:model.live.debounce.300ms="name" placeholder="Everyday French: confident conversations"
                    class="w-full rounded-lg border px-3.5 py-2.5 text-[14px]" style="border-color: var(--ig-line);">
                @error('name') <p class="text-[12.5px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
            </div>

            @if($name !== '')
                <div class="rounded-lg px-3.5 py-2.5 text-[12.5px]" style="background: #f8fafc; border: 1px solid var(--ig-line); color: var(--ig-muted);">
                    Course URL<br>
                    <span class="font-semibold" style="color: var(--ig-ink);">{{ rtrim(config('app.url'), '/') }}/courses/<span class="font-mono">{{ $slug ?: 'your-course-slug' }}</span></span>
                </div>
            @endif

            <div>
                <label for="cc-slug" class="block text-[13px] font-bold mb-1.5">Slug <span class="font-normal" style="color: var(--ig-muted);">(editable)</span></label>
                <input id="cc-slug" type="text" wire:model="slug" class="w-full rounded-lg border px-3.5 py-2.5 text-[13.5px] font-mono" style="border-color: var(--ig-line); background: #f8fafc;">
                @error('slug') <p class="text-[12.5px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
            </div>
            </div>
        </section>

        <section class="ig-card p-5 sm:p-6" aria-label="Course image">
            <h2 class="ig-h2 text-[17px] mb-1">Course Image</h2>
            <p class="ig-meta text-[12.5px] mb-4">Optional. Learners see this on the homepage, marketplace and course page.</p>
            <div>
                <span class="block text-[13px] font-bold mb-1.5">Course image</span>
                <div class="rounded-xl border-2 border-dashed p-5 text-center" style="border-color: var(--ig-line);">
                    @if($thumbnailPreview)
                        <img src="{{ $thumbnailPreview }}" alt="Course image preview" class="mx-auto rounded-lg max-h-44 object-cover">
                        <label class="ig-btn ig-btn-ghost mt-3 cursor-pointer" style="font-size: 12.5px;">Replace image
                            <input type="file" wire:model="thumbnailUpload" accept="image/*" class="hidden">
                        </label>
                    @else
                        <p class="text-[14px] font-bold">Upload course image</p>
                        <p class="text-[12.5px] mt-1" style="color: var(--ig-muted);">This is the image learners see everywhere. JPG or PNG, up to 5MB.</p>
                        <label class="ig-btn ig-btn-ghost mt-3 cursor-pointer" style="font-size: 12.5px;">Upload
                            <input type="file" wire:model="thumbnailUpload" accept="image/*" class="hidden">
                        </label>
                    @endif
                </div>
                <div wire:loading wire:target="thumbnailUpload" class="text-[12.5px] mt-2" style="color: var(--ig-muted);">Uploading…</div>
                @error('thumbnailUpload') <p class="text-[12.5px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
            </div>
        </section>

        <section class="ig-card p-5 sm:p-6" aria-label="Course details">
            <h2 class="ig-h2 text-[17px] mb-4">Course Details</h2>
            <div class="space-y-4">
            <div>
                <label for="cc-short" class="block text-[13px] font-bold mb-1.5">Short description</label>
                <input id="cc-short" type="text" wire:model="shortDescription" maxlength="300" placeholder="One sentence learners will remember."
                    class="w-full rounded-lg border px-3.5 py-2.5 text-[14px]" style="border-color: var(--ig-line);">
            </div>

            <div>
                <label for="cc-desc" class="block text-[13px] font-bold mb-1.5">Full description</label>
                <textarea id="cc-desc" wire:model="description" rows="4" placeholder="What will learners be able to do after this course?"
                    class="w-full rounded-lg border px-3.5 py-2.5 text-[14px]" style="border-color: var(--ig-line);"></textarea>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[13px] font-bold mb-1.5">Level</label>
                    <select wire:model="level" class="w-full rounded-lg border px-3 py-2.5 text-[14px] bg-white" style="border-color: var(--ig-line);">
                        <option value="beginner">Beginner</option>
                        <option value="intermediate">Intermediate</option>
                        <option value="advanced">Advanced</option>
                        <option value="all-levels">All levels</option>
                    </select>
                </div>
                @if($isNigerian)
                <div>
                    <label class="block text-[13px] font-bold mb-1.5">NGN price (0 = free)</label>
                    <input type="number" min="0" step="0.01" wire:model="priceNgn" class="w-full rounded-lg border px-3.5 py-2.5 text-[14px]" style="border-color: var(--ig-line);">
                    @error('priceNgn') <p class="text-[12.5px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                </div>
                @endif
                <div>
                    <label class="block text-[13px] font-bold mb-1.5">USD price (0 = free)</label>
                    <input type="number" min="0" step="0.01" wire:model="priceUsd" class="w-full rounded-lg border px-3.5 py-2.5 text-[14px]" style="border-color: var(--ig-line);">
                    @error('priceUsd') <p class="text-[12.5px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="rounded-xl border p-4" style="border-color: var(--ig-line); background: #f8fafc;">
                <label for="cc-free-preview" class="block text-[13px] font-bold mb-1" style="color: var(--ig-ink);">Free preview lessons</label>
                <p class="ig-meta text-[12.5px] mb-2.5">Choose how many of your first published lessons buyers can watch for free before purchasing your course.</p>
                <select id="cc-free-preview" wire:model="freePreviewLessons" class="w-full sm:w-64 rounded-lg border px-3 py-2.5 text-[14px] bg-white" style="border-color: var(--ig-line);">
                    <option value="0">0 lessons (all lessons locked until purchase)</option>
                    <option value="1">1 lesson</option>
                    <option value="2">2 lessons</option>
                    <option value="3">3 lessons</option>
                </select>
                @error('freePreviewLessons') <p class="text-[12.5px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
            </div>
            </div>
        </section>

        <div class="flex flex-wrap gap-2.5">
            <button type="submit" wire:loading.attr="disabled" class="ig-btn ig-btn-primary" style="min-height: 44px; padding: 10px 28px;">
                <span wire:loading.remove>Save Draft &amp; Continue →</span><span wire:loading>Saving…</span>
            </button>
            <a href="{{ route('creator.courses.index') }}" class="ig-btn ig-btn-ghost" style="min-height: 44px;">Cancel</a>
        </div>
        <p class="text-[12.5px]" style="color: var(--ig-muted);">Your course is saved as a draft. Nothing goes public until you publish it.</p>
    </form>
    </div>
</div>
