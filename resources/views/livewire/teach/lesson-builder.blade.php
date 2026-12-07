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
        <p class="ig-meta text-[12.5px] mt-0.5 mb-3">Add the elements you need. Students see them in this order.</p>
        <div class="flex flex-wrap gap-2">
            @foreach (\App\Models\LessonCell::TYPES as $type)
                <button type="button" wire:click="startAdd('{{ $type }}')"
                    class="px-3 py-2 rounded-xl text-[12.5px] font-bold border transition"
                    style="{{ $formType === $type && $editingId === null ? 'border-color: #2563eb; background: #eff6ff; color: #1d4ed8;' : 'border-color: var(--ig-line); color: var(--ig-ink); background: #fff;' }}">
                    {{ ['text' => 'Written content', 'video' => 'Video', 'audio' => 'Audio', 'image' => 'Image', 'file' => 'Downloadable file', 'link' => 'Resource link', 'code' => 'Code example', 'quiz' => 'Quiz', 'heading' => 'Heading', 'callout' => 'Tip or note', 'separator' => 'Divider'][$type] ?? ucfirst($type) }}
                </button>
            @endforeach
        </div>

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
                    <div wire:key="lesson-rich-editor-{{ $editingId ?? 'new' }}-{{ $formType }}" class="min-w-0 space-y-2"
                        x-data="{
                            editorHtml: @js($form['html'] ?? ''),
                            sync() { this.$wire.set('form.html', this.$refs.editor.innerHTML, false); },
                            format(command, value = null) {
                                this.$refs.editor.focus();
                                document.execCommand(command, false, value);
                                this.sync();
                            },
                            addLink() {
                                const url = window.prompt('Paste a web link (https://…)');
                                if (url) this.format('createLink', url);
                            }
                        }"
                        x-init="$nextTick(() => { $refs.editor.innerHTML = editorHtml; document.execCommand('defaultParagraphSeparator', false, 'p'); })">
                        <label class="block text-[13px] font-bold mb-1">Written content</label>
                        <div role="toolbar" aria-label="Written content formatting" class="flex flex-wrap items-center gap-1 rounded-t-lg border border-b-0 p-2" style="border-color: var(--ig-line); background:#f8fafc;">
                            <button type="button" class="ig-editor-tool" aria-label="Bold" title="Bold" @mousedown.prevent @click="format('bold')"><strong>B</strong></button>
                            <button type="button" class="ig-editor-tool" aria-label="Italic" title="Italic" @mousedown.prevent @click="format('italic')"><em>I</em></button>
                            <button type="button" class="ig-editor-tool" aria-label="Heading" title="Heading" @mousedown.prevent @click="format('formatBlock', 'h2')">H2</button>
                            <button type="button" class="ig-editor-tool" aria-label="Subheading" title="Subheading" @mousedown.prevent @click="format('formatBlock', 'h3')">H3</button>
                            <button type="button" class="ig-editor-tool" aria-label="Paragraph" title="Paragraph" @mousedown.prevent @click="format('formatBlock', 'p')">P</button>
                            <button type="button" class="ig-editor-tool" title="Bulleted list" aria-label="Bulleted list" @mousedown.prevent @click="format('insertUnorderedList')">• List</button>
                            <button type="button" class="ig-editor-tool" title="Numbered list" aria-label="Numbered list" @mousedown.prevent @click="format('insertOrderedList')">1. List</button>
                            <button type="button" class="ig-editor-tool" title="Add link" aria-label="Add link" @mousedown.prevent @click="addLink()">Link</button>
                        </div>
                        <div wire:ignore x-ref="editor" contenteditable="true" role="textbox" aria-multiline="true"
                            aria-label="Written lesson content"
                            data-placeholder="Write your explanation, examples, or notes here…"
                            class="ig-rich-editor w-full rounded-b-lg border px-3.5 py-3 text-[15px] leading-relaxed bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                            style="border-color: var(--ig-line); min-height: 180px; overflow-wrap:anywhere;"
                            @input="sync()"
                            @blur="sync()"></div>
                        <p class="ig-meta text-[12px]">Use the toolbar to format your text. No HTML needed.</p>
                        @error('form.html') <p class="text-[12.5px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                    </div>
                @endif

                @if ($formType === 'video')
                    <div class="max-w-xs">
                        <label class="block text-[13px] font-bold mb-1">Video source</label>
                        <select wire:model.live="form.provider"
                            class="w-full rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color:var(--ig-line);">
                            <option value="external">YouTube, Vimeo, or direct video link</option>
                            <option value="crescias_upload">Upload Video</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[13px] font-bold mb-1">Video title <span class="font-normal ig-meta">(optional)</span></label>
                        <input x-ref="videoTitle" type="text" wire:model="form.title" maxlength="255" placeholder="For example, Conversation practice: ordering coffee"
                            class="w-full rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                    </div>
                    <div>
                        <label class="block text-[13px] font-bold mb-1">Description or supporting explanation <span class="font-normal ig-meta">(optional)</span></label>
                        <textarea wire:model="form.description" rows="2" maxlength="2000"
                            class="w-full rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);"></textarea>
                    </div>
                    @if (($form['provider'] ?? 'external') === 'crescias_upload')
                        <div class="rounded-xl border p-4 space-y-3" style="border-color:var(--ig-line);background:#fff;">
                            <div>
                                <h4 class="font-bold text-[14px]">Upload video to Crescias</h4>
                                <p class="ig-meta text-[12px] mt-1">Your video uploads securely to Crescias. It is not stored on this website.</p>
                            </div>
                            @unless($bunnyConfigured)
                                <p class="rounded-lg px-3 py-2 text-[12.5px]" style="background:#fff7ed;color:#9a3412;">
                                    Video uploads are not configured on this Crescias environment yet.
                                </p>
                            @endunless
                            <div x-data="{
                                progress: {{ (int) ($form['encode_progress'] ?? 0) }},
                                status: @js($form['status'] ?? 'not_uploaded'),
                                videoId: @js($form['video_id'] ?? ''),
                                uploading: false,
                                polling: false,
                                error: '',
                                fileFingerprint(file) { return `${file.name}|${file.size}|${file.lastModified}`; },
                                storageKey(file) { return `crescias:video-upload:{{ $lesson->id }}:${encodeURIComponent(this.fileFingerprint(file))}`; },
                                async startUpload() {
                                    const file = this.$refs.bunnyFile.files?.[0];
                                    if (!file || this.uploading) return;
                                    this.error = '';
                                    this.uploading = true;
                                    try {
                                        const savedId = localStorage.getItem(this.storageKey(file)) || this.videoId || null;
                                        const credentials = await this.$wire.beginVideoUpload(
                                            file.name, file.type, file.size, file.lastModified, savedId
                                        );
                                        this.videoId = credentials.videoId;
                                        this.status = credentials.status;
                                        if (credentials.alreadyUploaded) {
                                            this.progress = 100;
                                            this.uploading = false;
                                            this.startPolling();
                                            return;
                                        }
                                        localStorage.setItem(this.storageKey(file), credentials.videoId);
                                        const fingerprint = `crescias-video-${credentials.videoId}-${this.fileFingerprint(file)}`;
                                        const upload = new window.CresciasTus.Upload(file, {
                                            endpoint: credentials.endpoint,
                                            retryDelays: [0, 3000, 5000, 10000, 20000, 60000],
                                            fingerprint: () => Promise.resolve(fingerprint),
                                            headers: {
                                                AuthorizationSignature: credentials.signature,
                                                AuthorizationExpire: String(credentials.expirationTime),
                                                VideoId: credentials.videoId,
                                                LibraryId: credentials.libraryId,
                                            },
                                            metadata: {
                                                filetype: file.type,
                                                title: this.$refs.videoTitle.value || file.name,
                                            },
                                            onShouldRetry(error) {
                                                const status = error.originalResponse?.getStatus();
                                                return !(status >= 400 && status < 500 && status !== 409 && status !== 423);
                                            },
                                            onProgress: (sent, total) => {
                                                this.progress = total ? Math.floor((sent / total) * 100) : 0;
                                            },
                                            onError: async (uploadError) => {
                                                this.error = uploadError.message || 'The video upload failed. You can retry it.';
                                                this.uploading = false;
                                                try {
                                                await this.$wire.markVideoUploadFailed(credentials.videoId);
                                                } catch (_) {}
                                            },
                                            onSuccess: async () => {
                                                this.progress = 100;
                                                this.uploading = false;
                                                localStorage.removeItem(this.storageKey(file));
                                                try {
                                                    const result = await this.$wire.markVideoUploadComplete(credentials.videoId);
                                                    this.status = result.status;
                                                    this.progress = result.progress ?? 0;
                                                } catch (_) {
                                                    this.status = 'uploaded';
                                                    this.error = 'Upload finished. Video processing status will refresh shortly.';
                                                }
                                                this.startPolling();
                                            },
                                        });
                                        const previousUploads = await upload.findPreviousUploads();
                                        if (previousUploads.length) upload.resumeFromPreviousUpload(previousUploads[0]);
                                        upload.start();
                                    } catch (uploadError) {
                                        this.error = uploadError?.message || 'Could not start the video upload.';
                                        this.uploading = false;
                                    }
                                },
                                async startPolling() {
                                    if (this.polling || !this.videoId) return;
                                    this.polling = true;
                                    try {
                                        const result = await this.$wire.refreshVideoStatus(this.videoId);
                                        this.status = result.status;
                                        this.progress = result.progress ?? this.progress;
                                    } catch (statusError) {
                                        this.error = statusError?.message || 'Could not refresh video processing status.';
                                    } finally {
                                        this.polling = false;
                                    }
                                    if (['created', 'uploaded', 'processing'].includes(this.status)) {
                                        window.setTimeout(() => this.startPolling(), 8000);
                                    }
                                }
                            }"
                            x-init="$nextTick(() => { if (['created', 'uploaded', 'processing'].includes(status) && videoId) startPolling(); })"
                            class="space-y-3">
                                <div>
                                    <label class="block text-[13px] font-bold mb-1">Choose a video file (MP4, M4V, MOV, WEBM, or MKV · max 2 GB)</label>
                                    <input x-ref="bunnyFile" type="file" accept="video/mp4,video/webm,video/quicktime,video/x-m4v,video/x-matroska,.mp4,.m4v,.mov,.webm,.mkv"
                                        :disabled="uploading || !{{ $bunnyConfigured ? 'true' : 'false' }} || ['uploaded','processing','ready','error','unavailable'].includes(status)"
                                        class="w-full text-[13px] file:mr-3 file:px-4 file:py-2 file:rounded-xl file:border-0 file:bg-blue-600 file:text-white file:text-[13px] file:font-bold disabled:opacity-50">
                                    @foreach (['file_name', 'file_type', 'file_size', 'file_last_modified'] as $uploadField)
                                        @error($uploadField) <p class="text-[12px] mt-1" role="alert" style="color:#dc2626;">{{ $message }}</p> @enderror
                                    @endforeach
                                </div>
                                @if ($bunnyConfigured)
                                    <button type="button" x-show="!videoId || ['created','upload_failed'].includes(status)" @click="startUpload()" :disabled="uploading"
                                        class="ig-btn ig-btn-primary" style="min-height:40px;">
                                        <span x-show="!uploading" x-text="status === 'upload_failed' ? 'Retry video upload' : (videoId ? 'Resume video upload' : 'Upload Video to Crescias')"></span>
                                        <span x-show="uploading">Uploading video…</span>
                                    </button>
                                @endif
                                <div x-show="uploading || progress > 0" class="space-y-1">
                                    <div class="flex justify-between gap-2 text-[12px]">
                                            <span x-text="uploading ? 'Uploading video' : 'Upload progress'"></span>
                                        <span x-text="`${progress}%`"></span>
                                    </div>
                                    <div class="h-2 overflow-hidden rounded-full bg-slate-100" role="progressbar"
                                        aria-label="Video upload progress" :aria-valuenow="progress" aria-valuemin="0" aria-valuemax="100">
                                        <div class="h-full rounded-full bg-blue-600 transition-[width]" :style="`width:${progress}%`"></div>
                                    </div>
                                </div>
                                <p x-show="status && status !== 'not_uploaded'" class="ig-meta text-[12.5px]" aria-live="polite">
                                    Status: <span class="font-semibold" x-text="({
                                        created: 'Ready to upload',
                                        uploaded: 'Uploaded — waiting for processing',
                                        processing: 'Preparing your video…',
                                        ready: 'Video is ready to preview',
                                        upload_failed: 'Upload failed — select the same file and retry',
                                        error: 'We could not prepare this video. Please try another file.',
                                        unavailable: 'Video status is unavailable'
                                    })[status] || status"></span>
                                    <template x-if="status === 'processing' && progress > 0">
                                        <span x-text="` (${progress}% encoding)`"></span>
                                    </template>
                                </p>
                                <p x-show="status === 'error'" class="ig-meta text-[12px]">Remove this video block and add a new video to replace the failed upload.</p>
                                <p x-show="error" x-text="error" role="alert" class="text-[12.5px]" style="color:#dc2626;"></p>
                                @error('bunnyUpload') <p class="text-[12.5px]" role="alert" style="color:#dc2626;">{{ $message }}</p> @enderror
                            </div>
                            @if (($form['status'] ?? null) === 'ready' && !empty($form['video_id']) && $bunnyFormPreviewUrl)
                                @php
                                    $bunnyPreviewCell = (object) ['type' => 'video', 'content' => [
                                        'provider' => 'crescias_upload',
                                        'title' => $form['title'] ?? '',
                                        'description' => $form['description'] ?? '',
                                        'status' => 'ready',
                                    ]];
                                @endphp
                                @include('users.lessons.cells.video', ['cell' => $bunnyPreviewCell, 'uploadedEmbedUrl' => $bunnyFormPreviewUrl])
                            @elseif(in_array($form['status'] ?? '', ['uploaded', 'processing'], true))
                                <p class="ig-meta text-[12.5px]">The upload is complete. Preview will appear when video preparation finishes.</p>
                            @endif
                        </div>
                    @else
                        <div class="min-w-0">
                            <label class="block text-[13px] font-bold mb-1">Video URL <span class="font-normal ig-meta">(YouTube, Vimeo, or direct video link)</span></label>
                            <input type="url" wire:model="form.url" placeholder="https://www.youtube.com/watch?v=…"
                                class="w-full rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                            @error('form.url') <p class="text-[12.5px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                        </div>
                    @endif
                @endif

                @if ($formType === 'audio')
                    <div class="min-w-0">
                        <label class="block text-[13px] font-bold mb-1">Audio file (MP3, WAV, OGG, M4A, AAC, or WEBM; up to 20 MB)</label>
                        <input type="file" wire:model="fileUpload" accept="audio/*,.mp3,.wav,.ogg,.m4a,.aac,.webm"
                            class="w-full text-[13px] file:mr-3 file:px-4 file:py-2 file:rounded-xl file:border-0 file:bg-blue-600 file:text-white file:text-[13px] file:font-bold">
                        @if ($editingId && !empty($form['original_name']))
                            <p class="ig-meta text-[12px] mt-1">Current audio: {{ $form['original_name'] }}. Leave empty to keep it.</p>
                        @endif
                        <div wire:loading wire:target="fileUpload" class="ig-meta text-[12.5px] mt-1">Uploading…</div>
                        @error('fileUpload') <p class="text-[12.5px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-[13px] font-bold mb-1">Audio title <span class="font-normal ig-meta">(optional)</span></label>
                        <input type="text" wire:model="form.title" maxlength="255" placeholder="For example, French nasal vowel practice"
                            class="w-full rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                    </div>
                    <div>
                        <label class="block text-[13px] font-bold mb-1">Description <span class="font-normal ig-meta">(optional)</span></label>
                        <textarea wire:model="form.description" rows="2" maxlength="2000"
                            class="w-full rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);"></textarea>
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
                            <label class="block text-[13px] font-bold mb-1">Caption shown beneath the image <span class="font-normal ig-meta">(optional)</span></label>
                            <input type="text" wire:model="form.caption"
                                class="w-full rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                        </div>
                        <div>
                            <label class="block text-[13px] font-bold mb-1">Image description for screen readers <span class="font-normal ig-meta">(optional)</span></label>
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
                        <label class="block text-[13px] font-bold mb-1">Choose a file {{ $editingId ? '(leave empty to keep current)' : '' }} — PDF, ZIP, documents, slides, audio, or text (max 20 MB)</label>
                        <input type="file" wire:model="fileUpload" accept=".pdf,.zip,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.md,.csv,.mp3,.wav,.ogg,.m4a,.aac"
                            class="w-full text-[13px] file:mr-3 file:px-4 file:py-2 file:rounded-xl file:border-0 file:bg-blue-600 file:text-white file:text-[13px] file:font-bold">
                        <div wire:loading wire:target="fileUpload" class="ig-meta text-[12.5px] mt-1">Uploading…</div>
                        @error('fileUpload') <p class="text-[12.5px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-[13px] font-bold mb-1">Display name <span class="font-normal ig-meta">(defaults to the original filename)</span></label>
                        <input type="text" wire:model="form.display_name" maxlength="255"
                            class="w-full rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                    </div>
                    <div>
                        <label class="block text-[13px] font-bold mb-1">Description <span class="font-normal ig-meta">(optional)</span></label>
                        <input type="text" wire:model="form.caption"
                            class="w-full rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                    </div>
                @endif

                @if ($formType === 'link')
                    <div>
                        <label class="block text-[13px] font-bold mb-1">Resource title</label>
                        <input type="text" wire:model="form.title" maxlength="255" placeholder="Free French pronunciation guide"
                            class="w-full rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                        @error('form.title') <p class="text-[12.5px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-[13px] font-bold mb-1">Web address</label>
                        <input type="url" wire:model="form.url" maxlength="2000" placeholder="https://example.com"
                            class="w-full rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                        @error('form.url') <p class="text-[12.5px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-[13px] font-bold mb-1">Description <span class="font-normal ig-meta">(optional)</span></label>
                        <textarea wire:model="form.description" rows="2" maxlength="2000"
                            class="w-full rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);"></textarea>
                    </div>
                @endif

                @if ($formType === 'quiz')
                    <div class="space-y-4">
                        <div class="grid sm:grid-cols-[1fr_auto] gap-2 items-end">
                            <div>
                                <label class="block text-[13px] font-bold mb-1">Use an existing quiz from this course</label>
                                <select wire:model="quizIdToAttach" class="w-full rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                                    <option value="">Create a new quiz</option>
                                    @foreach ($availableQuizzes as $availableQuiz)
                                        <option value="{{ $availableQuiz->id }}">{{ $availableQuiz->title }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="button" wire:click="loadExistingQuiz({{ (int) $quizIdToAttach }})"
                                @disabled(!$quizIdToAttach)
                                class="ig-btn ig-btn-ghost disabled:opacity-50" style="min-height:40px;">
                                Load quiz
                            </button>
                        </div>
                        <button type="button" wire:click="startNewQuiz" class="text-[13px] font-bold hover:underline" style="color:#2563eb;">
                            + Start a new quiz
                        </button>
                        @if ($quizIdToAttach)
                            <p class="ig-meta text-[12px]">Editing an existing quiz also updates it wherever it is attached.</p>
                        @endif
                        <div>
                            <label class="block text-[13px] font-bold mb-1">Quiz title</label>
                            <input type="text" wire:model="quizTitle" maxlength="255" placeholder="Module knowledge check"
                                class="w-full rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                            @error('quizTitle') <p class="text-[12.5px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[13px] font-bold mb-1">Description <span class="font-normal ig-meta">(optional)</span></label>
                            <textarea wire:model="quizDescription" rows="2" maxlength="2000"
                                class="w-full rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);"></textarea>
                        </div>
                        <div class="max-w-xs">
                            <label class="block text-[13px] font-bold mb-1">Passing score (%)</label>
                            <input type="number" wire:model="passingScore" min="0" max="100"
                                class="w-full rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color: var(--ig-line);">
                            @error('passingScore') <p class="text-[12.5px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                        </div>

                        <div class="space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <h4 class="font-bold text-[14px]">Questions</h4>
                                <button type="button" wire:click="addQuizQuestion" class="ig-btn ig-btn-ghost" style="min-height:36px;font-size:12px;">+ Add question</button>
                            </div>
                            @foreach ($quizQuestions as $questionIndex => $questionData)
                                <fieldset wire:key="quiz-question-{{ $questionData['id'] ?? 'new-'.$questionIndex }}" class="rounded-xl border p-3 sm:p-4 space-y-3" style="border-color:var(--ig-line);">
                                    <legend class="px-1 text-[12px] font-bold ig-meta">Question {{ $questionIndex + 1 }}</legend>
                                    <div class="flex gap-2">
                                        <textarea wire:model="quizQuestions.{{ $questionIndex }}.text" rows="2" maxlength="2000"
                                            aria-label="Question {{ $questionIndex + 1 }} text" placeholder="Write your question…"
                                            class="min-w-0 flex-1 rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color:var(--ig-line);"></textarea>
                                        <div class="flex flex-col gap-1">
                                            <button type="button" wire:click="moveQuizQuestionUp({{ $questionIndex }})" aria-label="Move question up" class="ig-editor-tool">↑</button>
                                            <button type="button" wire:click="moveQuizQuestionDown({{ $questionIndex }})" aria-label="Move question down" class="ig-editor-tool">↓</button>
                                            <button type="button" wire:click="removeQuizQuestion({{ $questionIndex }})" aria-label="Remove question" class="ig-editor-tool text-red-700">×</button>
                                        </div>
                                    </div>
                                    @error("quizQuestions.$questionIndex.text") <p class="text-[12px]" style="color:#dc2626;">{{ $message }}</p> @enderror
                                    <div class="space-y-2">
                                        <p class="ig-meta text-[12px]">Answer options · select the correct answer</p>
                                        @foreach ($questionData['answers'] as $answerIndex => $answerData)
                                            <div wire:key="quiz-answer-{{ $answerData['id'] ?? $questionIndex.'-'.$answerIndex }}" class="flex items-center gap-2">
                                                <input type="radio" name="correct-{{ $questionIndex }}"
                                                    wire:model="quizQuestions.{{ $questionIndex }}.correct_index"
                                                    value="{{ $answerIndex }}" aria-label="Mark answer {{ $answerIndex + 1 }} correct">
                                                <input type="text" wire:model="quizQuestions.{{ $questionIndex }}.answers.{{ $answerIndex }}.text"
                                                    maxlength="1000" aria-label="Answer option {{ $answerIndex + 1 }}"
                                                    class="min-w-0 flex-1 rounded-lg border px-3 py-2 text-[14px] bg-white" style="border-color:var(--ig-line);">
                                                <button type="button" wire:click="removeQuizAnswer({{ $questionIndex }}, {{ $answerIndex }})"
                                                    aria-label="Remove answer option {{ $answerIndex + 1 }}" class="ig-editor-tool text-red-700">×</button>
                                            </div>
                                            @error("quizQuestions.$questionIndex.answers.$answerIndex.text") <p class="text-[12px]" style="color:#dc2626;">{{ $message }}</p> @enderror
                                        @endforeach
                                        @error("quizQuestions.$questionIndex.correct_index") <p class="text-[12px]" style="color:#dc2626;">{{ $message }}</p> @enderror
                                        <button type="button" wire:click="addQuizAnswer({{ $questionIndex }})" class="text-[12px] font-bold hover:underline" style="color:#2563eb;">+ Add answer option</button>
                                    </div>
                                </fieldset>
                            @endforeach
                        </div>
                        @if ($quizIdToAttach)
                            <button type="button" wire:click="removeQuizFromLesson" wire:confirm="Remove this quiz from the lesson? The quiz and its question history will remain in the course."
                                class="text-[12px] font-bold text-red-700 hover:underline">Remove quiz from this lesson</button>
                        @endif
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
                        @disabled($formType === 'video' && ($form['provider'] ?? 'external') === 'crescias_upload' && !in_array($form['status'] ?? '', ['uploaded', 'processing', 'ready'], true))
                        class="ig-btn ig-btn-primary" style="font-size: 13px; min-height: 40px;">
                        <span wire:loading wire:target="save" class="ig-spinner"></span>
                        <span wire:loading.remove wire:target="save">{{ $formType === 'video' && ($form['provider'] ?? 'external') === 'crescias_upload' ? 'Save video to lesson' : ($editingId ? 'Save changes' : 'Add to lesson') }}</span><span wire:loading wire:target="save">Saving…</span>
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
                            @if ($quiz)
                                @include('users.lessons.cells.quiz-preview', ['quiz' => $quiz])
                            @else
                                @include('users.lessons.cells.quiz-note', ['cell' => $previewCell])
                            @endif
                        @else
                            @if ($cell['type'] !== 'text' || trim(strip_tags($cell['content']['html'] ?? '')) !== '')
                                @includeIf('users.lessons.cells.' . $cell['type'], ['cell' => $previewCell])
                            @endif
                        @endif
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    </div>
</div>
