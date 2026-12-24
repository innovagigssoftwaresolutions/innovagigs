<?php

namespace App\Livewire\Teach;

use App\Models\Answer;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonCell;
use App\Models\Question;
use App\Models\Quiz;
use App\Services\BunnyStreamService;
use App\Support\LessonHtml;
use App\Support\VideoUrl;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

class LessonBuilder extends Component
{
    use WithFileUploads;

    public Course $course;
    public Lesson $lesson;

    /** @var array<int, array> ordered cell rows for display */
    public array $cells = [];
    public array $uploadedVideoPreviewUrls = [];

    public bool $previewMode = false;

    // form state
    public ?int $editingId = null;
    public string $formType = 'text';
    public array $form = [];
    public $imageUpload = null;
    public $fileUpload = null;

    // lesson settings state
    public string $lessonTitle = '';
    public bool $lessonPublished = true;

    // Quiz editor state.
    public ?int $quizIdToAttach = null;
    public ?int $quizCellId = null;
    public string $quizTitle = '';
    public string $quizDescription = '';
    public int|string $passingScore = 70;
    public array $quizQuestions = [];

    public ?int $confirmingDelete = null;

    /**
     * Per-request guard: public $course/$lesson hydrate from the client
     * payload, so ownership is re-verified on every Livewire update, not
     * just in mount(). Also re-scopes the lesson to the course.
     */
    public function hydrate(): void
    {
        \Illuminate\Support\Facades\Gate::authorize('manageContent', $this->course);

        $lesson = Lesson::where('id', $this->lesson->id)
            ->whereHas('module', fn ($q) => $q->where('course_id', $this->course->id))
            ->firstOrFail();

        \Illuminate\Support\Facades\Gate::authorize('update', $lesson);
    }

    public const CODE_LANGUAGES = [
        'html', 'css', 'javascript', 'php', 'python',
        'dart', 'go', 'java', 'csharp', 'cpp',
        'blade', 'json', 'bash', 'sql', 'plaintext',
    ];

    public const IMAGE_MAX_KB = 5120;
    public const FILE_MAX_KB = 20480;
    public const FILE_MIMES = 'pdf,zip,doc,docx,ppt,pptx,xls,xlsx,txt,md,csv';

    public function mount(string $courseSlug, string $lessonSlug)
    {
        abort_unless(auth()->check(), 403);

        $this->course = Course::where('slug', $courseSlug)->firstOrFail();

        // Centralized ownership: owner-creator or admin (CoursePolicy).
        // Replaces the previous inline profile lookup.
        \Illuminate\Support\Facades\Gate::authorize('manageContent', $this->course);

        $this->lesson = Lesson::where('slug', $lessonSlug)
            ->whereHas('module', fn ($q) => $q->where('course_id', $this->course->id))
            ->with(['quiz', 'quizzes.questions.answers'])
            ->firstOrFail();

        \Illuminate\Support\Facades\Gate::authorize('update', $this->lesson);

        $this->lessonTitle = $this->lesson->title;
        $this->lessonPublished = (bool) $this->lesson->published;

        $this->loadCells();
    }

    public function loadCells(): void
    {
        $rawCells = $this->lesson->cells()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $this->uploadedVideoPreviewUrls = [];
        foreach ($rawCells as $cell) {
            if ($cell->type === 'video' && ($url = $this->uploadedVideoEmbedUrl($cell->content ?? null))) {
                $this->uploadedVideoPreviewUrls[$cell->id] = $url;
            }
        }

        $this->cells = $rawCells->map(function (LessonCell $cell): array {
                return [
                    'id' => $cell->id,
                    'type' => $cell->type,
                    'content' => $this->publicCellContent($cell->content ?? []),
                    'sort_order' => $cell->sort_order,
                    'summary' => $this->summarize($cell),
                ];
            })
            ->toArray();
    }

    protected function summarize(LessonCell $cell): string
    {
        $c = $cell->content ?? [];

        return match ($cell->type) {
            'heading' => (string) ($c['text'] ?? ''),
            'text' => Str::limit(strip_tags((string) ($c['html'] ?? '')), 90),
            'video' => (string) ($c['title'] ?? $c['url'] ?? 'Video lesson'),
            'audio' => (string) ($c['title'] ?? $c['original_name'] ?? 'Audio lesson'),
            'image' => (string) ($c['caption'] ?? $c['path'] ?? ''),
            'code' => (($c['title'] ?? null) ? $c['title'] . ' · ' : '') . ($c['language'] ?? ''),
            'file' => (string) ($c['display_name'] ?? $c['name'] ?? ''),
            'link' => (string) ($c['title'] ?? $c['url'] ?? ''),
            'quiz' => (string) ($c['title'] ?? 'Quiz'),
            'callout' => Str::limit((string) ($c['text'] ?? ''), 90),
            default => '',
        };
    }

    // ---------- add / edit ----------

    public function startAdd(string $type): void
    {
        abort_unless(in_array($type, LessonCell::TYPES, true), 404);

        $this->editingId = null;
        $this->formType = $type;
        $this->form = $this->defaultsFor($type);
        $this->imageUpload = null;
        $this->fileUpload = null;
        $this->confirmingDelete = null;

        if ($type === 'quiz') {
            $this->quizCellId = null;
            $this->loadQuizEditor($this->attachedQuiz());
        }
    }

    public function startEdit(int $id): void
    {
        $cell = $this->lesson->cells()->findOrFail($id);

        $this->editingId = $cell->id;
        $this->formType = $cell->type;
        $this->form = array_merge($this->defaultsFor($cell->type), $cell->content ?? []);
        if ($cell->type === 'video' && ($this->form['provider'] ?? null) === 'bunny_stream') {
            $this->form['provider'] = 'crescias_upload';
            unset($this->form['library_id'], $this->form['file_fingerprint']);
        }
        $this->imageUpload = null;
        $this->fileUpload = null;
        $this->confirmingDelete = null;

        if ($cell->type === 'video' && empty($this->form['description'])) {
            $this->form['description'] = $this->form['caption'] ?? '';
        }

        if ($cell->type === 'file' && empty($this->form['display_name'])) {
            $this->form['display_name'] = $this->form['name'] ?? '';
        }

        if ($cell->type === 'quiz') {
            $this->quizCellId = $cell->id;
            $this->loadQuizEditor($this->quizFromCell($cell));
        }
    }

    public function cancelForm(): void
    {
        $this->editingId = null;
        $this->form = [];
        $this->imageUpload = null;
        $this->fileUpload = null;
        $this->quizCellId = null;
    }

    protected function defaultsFor(string $type): array
    {
        return match ($type) {
            'heading' => ['text' => '', 'level' => 2],
            'text' => ['html' => ''],
            'video' => ['provider' => 'external', 'url' => '', 'title' => '', 'description' => '', 'caption' => ''],
            'audio' => ['title' => '', 'description' => ''],
            'image' => ['caption' => '', 'alt' => ''],
            'code' => ['language' => 'html', 'code' => '', 'title' => ''],
            'file' => ['caption' => '', 'display_name' => ''],
            'link' => ['title' => '', 'url' => '', 'description' => ''],
            'quiz' => ['quiz_id' => null, 'title' => ''],
            'callout' => ['text' => '', 'tone' => 'tip'],
            default => [],
        };
    }

    public function save(): void
    {
        if ($this->formType === 'quiz') {
            $this->saveQuiz();
            return;
        }

        if ($this->formType === 'video' && ($this->form['provider'] ?? 'external') === 'crescias_upload') {
            $this->saveBunnyVideo();
            return;
        }

        $content = $this->validateForm();

        if ($this->editingId) {
            $cell = $this->lesson->cells()->findOrFail($this->editingId);
            // Merge upload-kept fields (path/url/size) that are not part of the form.
            if ($this->formType !== 'video') {
                $content = array_merge($cell->content ?? [], $content);
            }
            $cell->update(['type' => $this->formType, 'content' => $content]);
        } else {
            $max = $this->lesson->cells()->max('sort_order') ?? 0;
            $this->lesson->cells()->create([
                'type' => $this->formType,
                'content' => $content,
                'sort_order' => $max + 1,
            ]);
        }

        $this->cancelForm();
        $this->loadCells();
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateForm(): array
    {
        return match ($this->formType) {
            'heading' => $this->validateHeading(),
            'text' => $this->validateText(),
            'video' => $this->validateVideo(),
            'audio' => $this->validateAudio(),
            'image' => $this->validateImage(),
            'code' => $this->validateCode(),
            'file' => $this->validateFile(),
            'link' => $this->validateLink(),
            'callout' => $this->validateCallout(),
            'separator' => [],
            default => abort(422, 'Unknown cell type.'),
        };
    }

    protected function validateHeading(): array
    {
        $this->validate([
            'form.text' => 'required|string|max:255',
            'form.level' => 'required|integer|in:1,2,3',
        ]);

        return ['text' => trim($this->form['text']), 'level' => (int) $this->form['level']];
    }

    protected function validateText(): array
    {
        $this->validate(['form.html' => 'required|string|max:20000']);
        $clean = LessonHtml::clean($this->form['html']);

        if (trim(strip_tags($clean)) === '' && trim($clean) === '') {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'form.html' => 'Enter some text content.',
            ]);
        }

        return ['html' => $clean];
    }

    protected function validateVideo(): array
    {
        $this->validate([
            'form.url' => 'required|url|max:2000',
            'form.title' => 'nullable|string|max:255',
            'form.description' => 'nullable|string|max:2000',
            'form.caption' => 'nullable|string|max:2000',
        ]);

        $parsed = VideoUrl::parse($this->form['url']);

        if ($parsed['source'] === VideoUrl::SOURCE_UNKNOWN) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'form.url' => 'Use a YouTube, Vimeo or direct .mp4/.webm video link.',
            ]);
        }

        return [
            'provider' => 'external',
            'source' => $parsed['source'],
            'url' => trim($this->form['url']),
            'embed_url' => $parsed['embed_url'],
            'video_id' => $parsed['video_id'],
            'title' => trim((string) ($this->form['title'] ?? '')),
            'description' => trim((string) ($this->form['description'] ?? $this->form['caption'] ?? '')),
        ];
    }

    /**
     * Create/resume a video upload record and return a short-lived TUS
     * authorization. The video bytes travel directly from the browser to
     * Bunny Stream; Laravel receives metadata only.
     *
     * @return array<string, mixed>
     */
    public function beginVideoUpload(
        string $fileName,
        string $fileType,
        int $fileSize,
        int $fileLastModified,
        ?string $resumeVideoId = null,
    ): array {
        $lesson = $this->authorizeLessonForBunny();
        $service = app(BunnyStreamService::class);

        if (! $service->isConfigured()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'bunnyUpload' => 'Video uploads are not configured on this Crescias environment yet.',
            ]);
        }

        $this->validate([
            'form.provider' => 'required|in:crescias_upload',
            'form.title' => 'nullable|string|max:255',
            'form.description' => 'nullable|string|max:2000',
        ]);

        $metadata = Validator::make([
            'file_name' => $fileName,
            'file_type' => $fileType,
            'file_size' => $fileSize,
            'file_last_modified' => $fileLastModified,
        ], [
            'file_name' => 'required|string|max:255',
            'file_type' => ['required', Rule::in([
                'video/mp4',
                'video/webm',
                'video/quicktime',
                'video/x-m4v',
                'video/x-matroska',
            ])],
            'file_size' => 'required|integer|min:1|max:' . BunnyStreamService::MAX_UPLOAD_BYTES,
            'file_last_modified' => 'required|integer|min:0',
        ])->validate();

        $extension = Str::lower(pathinfo($metadata['file_name'], PATHINFO_EXTENSION));
        if (! in_array($extension, ['mp4', 'm4v', 'mov', 'webm', 'mkv'], true)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'bunnyUpload' => 'Choose an MP4, M4V, MOV, WEBM, or MKV video.',
            ]);
        }
        $allowedTypesForExtension = match ($extension) {
            'mp4' => ['video/mp4'],
            'm4v' => ['video/mp4', 'video/x-m4v'],
            'mov' => ['video/quicktime'],
            'webm' => ['video/webm'],
            'mkv' => ['video/x-matroska'],
        };
        if (! in_array($metadata['file_type'], $allowedTypesForExtension, true)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'bunnyUpload' => 'The selected video type does not match its file extension.',
            ]);
        }

        $title = trim((string) ($this->form['title'] ?? ''));
        if ($title === '') {
            $title = trim(pathinfo($metadata['file_name'], PATHINFO_FILENAME)) ?: 'Lesson video';
            $this->form['title'] = $title;
        }

        $description = trim((string) ($this->form['description'] ?? ''));
        $fingerprint = hash(
            'sha256',
            $metadata['file_name'] . '|' . $metadata['file_size'] . '|' . $metadata['file_last_modified']
        );

        $resumeVideoId ??= ($this->form['provider'] ?? null) === 'crescias_upload'
            ? ($this->form['video_id'] ?? null)
            : null;

        $cell = null;
        $videoId = null;

        if ($resumeVideoId) {
            $cell = $lesson->cells()
                ->where('type', 'video')
                ->where('content->provider', 'bunny_stream')
                ->where('content->video_id', $resumeVideoId)
                ->first();

            if ($cell && ($cell->content['file_fingerprint'] ?? null) === $fingerprint) {
                $remote = $service->videoStatus($resumeVideoId);

                if (! in_array($remote['raw_status'], [0, 6], true)) {
                    $this->storeBunnyStatus($cell, $remote);
                    $this->syncBunnyForm($cell->fresh());
                    $this->loadCells();

                    return [
                        'videoId' => $resumeVideoId,
                        'status' => $remote['status'],
                        'alreadyUploaded' => true,
                    ];
                }

                $videoId = $resumeVideoId;
            }
        }

        $videoId ??= $service->createVideo($title);
        $content = [
            'provider' => 'bunny_stream',
            'video_id' => $videoId,
            'library_id' => $service->libraryId(),
            'title' => $title,
            'description' => $description,
            'status' => 'created',
            'encode_progress' => 0,
            'file_fingerprint' => $fingerprint,
        ];

        if (! $cell && $this->editingId) {
            $cell = $lesson->cells()->whereKey($this->editingId)->where('type', 'video')->first();
        }

        if ($cell) {
            $cell->update(['content' => $content]);
        } else {
            $cell = $lesson->cells()->create([
                'type' => 'video',
                'content' => $content,
                'sort_order' => ($lesson->cells()->max('sort_order') ?? 0) + 1,
            ]);
        }

        $this->formType = 'video';
        $this->editingId = $cell->id;
        $this->form = array_merge($this->defaultsFor('video'), $content, ['provider' => 'crescias_upload']);
        unset($this->form['library_id'], $this->form['file_fingerprint']);
        $this->loadCells();

        return [
            ...$service->uploadAuthorization($videoId),
            'status' => 'created',
        ];
    }

    public function markVideoUploadComplete(string $videoId): array
    {
        $cell = $this->ownedBunnyCell($videoId);
        $cell->update([
            'content' => array_merge($cell->content ?? [], [
                'status' => 'uploaded',
                'encode_progress' => 0,
            ]),
        ]);

        try {
            return $this->refreshVideoStatus($videoId);
        } catch (\RuntimeException) {
            $cell->refresh();
            $this->syncBunnyForm($cell);
            $this->loadCells();

            return ['status' => 'uploaded', 'progress' => 0];
        }
    }

    public function markVideoUploadFailed(string $videoId): void
    {
        $cell = $this->ownedBunnyCell($videoId);
        $cell->update([
            'content' => array_merge($cell->content ?? [], ['status' => 'upload_failed']),
        ]);

        $cell->refresh();
        $this->syncBunnyForm($cell);
        $this->loadCells();
    }

    public function refreshVideoStatus(?string $videoId = null): array
    {
        $videoId ??= $this->form['video_id'] ?? null;
        if (! $videoId) {
            return ['status' => 'not_uploaded', 'progress' => 0];
        }

        $cell = $this->ownedBunnyCell($videoId);
        $remote = app(BunnyStreamService::class)->videoStatus($videoId);
        $this->storeBunnyStatus($cell, $remote);
        $cell->refresh();
        $this->syncBunnyForm($cell);
        $this->loadCells();

        return ['status' => $remote['status'], 'progress' => $remote['progress']];
    }

    protected function saveBunnyVideo(): void
    {
        $this->validate([
            'form.title' => 'required|string|max:255',
            'form.description' => 'nullable|string|max:2000',
            'form.video_id' => 'required|string',
        ]);

        $cell = $this->ownedBunnyCell((string) $this->form['video_id']);
        if (! in_array($cell->content['status'] ?? '', ['uploaded', 'processing', 'ready'], true)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'bunnyUpload' => 'Finish uploading the video before saving it to the lesson.',
            ]);
        }

        $cell->update([
            'content' => array_merge($cell->content ?? [], [
                'title' => trim($this->form['title']),
                'description' => trim((string) ($this->form['description'] ?? '')),
            ]),
        ]);

        $this->cancelForm();
        $this->loadCells();
    }

    protected function authorizeLessonForBunny(): Lesson
    {
        \Illuminate\Support\Facades\Gate::authorize('manageContent', $this->course);

        $lesson = Lesson::whereKey($this->lesson->id)
            ->whereHas('module', fn ($query) => $query->where('course_id', $this->course->id))
            ->firstOrFail();

        \Illuminate\Support\Facades\Gate::authorize('update', $lesson);

        return $lesson;
    }

    protected function ownedBunnyCell(string $videoId): LessonCell
    {
        $this->authorizeLessonForBunny();

        return $this->lesson->cells()
            ->where('type', 'video')
            ->where('content->provider', 'bunny_stream')
            ->where('content->video_id', $videoId)
            ->firstOrFail();
    }

    protected function storeBunnyStatus(LessonCell $cell, array $remote): void
    {
        $cell->update([
            'content' => array_merge($cell->content ?? [], [
                'status' => $remote['status'],
                'encode_progress' => $remote['progress'],
            ]),
        ]);
    }

    protected function syncBunnyForm(?LessonCell $cell): void
    {
        if ($cell && $this->editingId === $cell->id) {
            $this->form = array_merge($this->defaultsFor('video'), $cell->content ?? [], ['provider' => 'crescias_upload']);
            unset($this->form['library_id'], $this->form['file_fingerprint']);
        }
    }

    /**
     * The persistence layer records Bunny as the backend provider, but never
     * serializes that provider label to the educator-facing Livewire view.
     */
    protected function publicCellContent(array $content): array
    {
        if (($content['provider'] ?? null) === 'bunny_stream') {
            $content['provider'] = 'crescias_upload';
            unset($content['video_id'], $content['library_id'], $content['file_fingerprint']);
        }

        return $content;
    }

    protected function uploadedVideoEmbedUrl(?array $content): ?string
    {
        if (($content['provider'] ?? null) !== 'bunny_stream'
            || ($content['status'] ?? null) !== 'ready'
            || empty($content['library_id'])
            || empty($content['video_id'])) {
            return null;
        }

        try {
            return app(BunnyStreamService::class)->embedUrl(
                (string) $content['library_id'],
                (string) $content['video_id']
            );
        } catch (\RuntimeException) {
            return null;
        }
    }

    protected function currentUploadedVideoEmbedUrl(): ?string
    {
        return $this->uploadedVideoEmbedUrl(
            ($this->form['provider'] ?? null) === 'crescias_upload'
                ? [
                    'provider' => 'bunny_stream',
                    'status' => $this->form['status'] ?? null,
                    'library_id' => app(BunnyStreamService::class)->libraryId(),
                    'video_id' => $this->form['video_id'] ?? null,
                ]
                : null
        );
    }

    protected function validateAudio(): array
    {
        $this->validate([
            'form.title' => 'nullable|string|max:255',
            'form.description' => 'nullable|string|max:2000',
            'fileUpload' => ($this->editingId ? 'nullable' : 'required')
                . '|file|max:' . self::FILE_MAX_KB . '|mimes:mp3,wav,ogg,m4a,aac,webm',
        ]);

        $data = [
            'title' => trim((string) ($this->form['title'] ?? '')),
            'description' => trim((string) ($this->form['description'] ?? '')),
        ];

        if ($this->fileUpload) {
            $old = $this->editingId
                ? $this->lesson->cells()->findOrFail($this->editingId)->content['path'] ?? null
                : null;

            $path = $this->fileUpload->store('lesson-cells', 'public');
            $this->deleteStoredFile($old);

            $data['path'] = $path;
            $data['url'] = Storage::disk('public')->url($path);
            $data['original_name'] = $this->fileUpload->getClientOriginalName();
            $data['size'] = $this->fileUpload->getSize();
        }

        return $data;
    }

    protected function validateImage(): array
    {
        $this->validate([
            'form.caption' => 'nullable|string|max:255',
            'form.alt' => 'nullable|string|max:255',
            'imageUpload' => ($this->editingId ? 'nullable' : 'required') . '|image|max:' . self::IMAGE_MAX_KB,
        ]);

        $data = [
            'caption' => trim((string) ($this->form['caption'] ?? '')),
            'alt' => trim((string) ($this->form['alt'] ?? '')),
        ];

        if ($this->imageUpload) {
            $old = $this->editingId
                ? $this->lesson->cells()->findOrFail($this->editingId)->content['path'] ?? null
                : null;

            $path = $this->imageUpload->store('lesson-cells', 'public');
            $this->deleteStoredFile($old);

            $data['path'] = $path;
            $data['url'] = Storage::disk('public')->url($path);
        }

        return $data;
    }

    protected function validateCode(): array
    {
        $this->validate([
            'form.language' => 'required|string|in:' . implode(',', self::CODE_LANGUAGES),
            'form.code' => 'required|string|max:20000',
            'form.title' => 'nullable|string|max:255',
        ]);

        return [
            'language' => $this->form['language'],
            'code' => rtrim($this->form['code']),
            'title' => trim((string) ($this->form['title'] ?? '')),
        ];
    }

    protected function validateFile(): array
    {
        $this->validate([
            'form.caption' => 'nullable|string|max:255',
            'form.display_name' => 'nullable|string|max:255',
            'fileUpload' => ($this->editingId ? 'nullable' : 'required')
                . '|file|max:' . self::FILE_MAX_KB . '|mimes:' . self::FILE_MIMES . ',mp3,wav,ogg,m4a,aac',
        ]);

        $data = [
            'caption' => trim((string) ($this->form['caption'] ?? '')),
            'display_name' => trim((string) ($this->form['display_name'] ?? '')),
        ];

        if ($this->fileUpload) {
            $oldCell = $this->editingId ? $this->lesson->cells()->findOrFail($this->editingId)->content ?? [] : [];
            $old = $oldCell['path'] ?? null;
            $oldDisk = $oldCell['disk'] ?? 'public';

            $path = $this->fileUpload->store('lesson-cells', 'local');
            $this->deleteStoredFile($old, $oldDisk);

            $data['disk'] = 'local';
            $data['path'] = $path;
            $data['url'] = null;
            $data['original_name'] = $this->fileUpload->getClientOriginalName();
            $data['name'] = $data['display_name'] ?: $this->fileUpload->getClientOriginalName();
            $data['display_name'] = $data['name'];
            $data['size'] = $this->fileUpload->getSize();
        } elseif ($this->editingId) {
            $existing = $this->lesson->cells()->findOrFail($this->editingId)->content ?? [];
            $data['disk'] = $existing['disk'] ?? 'public';
            $data['path'] = $existing['path'] ?? null;
            $data['url'] = $existing['url'] ?? null;
            $data['original_name'] = $existing['original_name'] ?? $existing['name'] ?? '';
            $data['name'] = $data['display_name']
                ?: ($existing['display_name'] ?? $existing['name'] ?? 'Download file');
            $data['display_name'] = $data['name'];
        }

        return $data;
    }

    protected function validateLink(): array
    {
        $this->validate([
            'form.title' => 'required|string|max:255',
            'form.url' => ['required', 'string', 'max:2000', 'url', 'regex:/^https?:\\/\\//i'],
            'form.description' => 'nullable|string|max:2000',
        ]);

        $parts = parse_url(trim($this->form['url']));
        if (! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || empty($parts['host'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'form.url' => 'Enter a valid http or https resource URL.',
            ]);
        }

        return [
            'title' => trim($this->form['title']),
            'url' => trim($this->form['url']),
            'description' => trim((string) ($this->form['description'] ?? '')),
        ];
    }

    protected function attachedQuiz(?int $id = null): ?Quiz
    {
        $query = $this->lesson->quizzes()->with(['questions.answers']);

        if ($id !== null) {
            $query->where('quizzes.id', $id);
        }

        return $query->first();
    }

    protected function quizFromCell(LessonCell $cell): ?Quiz
    {
        $quizId = (int) ($cell->content['quiz_id'] ?? 0);

        return $quizId ? $this->attachedQuiz($quizId) : $this->attachedQuiz();
    }

    protected function loadQuizEditor(?Quiz $quiz): void
    {
        $this->quizIdToAttach = $quiz?->id;
        $this->quizTitle = $quiz?->title ?? '';
        $this->quizDescription = (string) ($quiz?->meta['description'] ?? '');
        $this->passingScore = $quiz?->passing_score ?? 70;

        $this->quizQuestions = $quiz
            ? $quiz->questions->sortBy('order')->values()->map(function (Question $question): array {
                $answers = $question->answers->sortBy('order')->values();
                $correctIndex = $answers->search(fn (Answer $answer) => (bool) $answer->is_correct);

                return [
                    'id' => $question->id,
                    'text' => $question->text,
                    'points' => $question->points,
                    'correct_index' => $correctIndex === false ? 0 : $correctIndex,
                    'answers' => $answers->map(fn (Answer $answer) => [
                        'id' => $answer->id,
                        'text' => $answer->text,
                    ])->all(),
                ];
            })->all()
            : [];

        if (empty($this->quizQuestions)) {
            $this->quizQuestions = [$this->blankQuestion()];
        }
    }

    protected function blankQuestion(): array
    {
        return [
            'id' => null,
            'text' => '',
            'points' => 1,
            'correct_index' => 0,
            'answers' => [
                ['id' => null, 'text' => ''],
                ['id' => null, 'text' => ''],
            ],
        ];
    }

    public function startNewQuiz(): void
    {
        $this->quizCellId = null;
        $this->loadQuizEditor(null);
    }

    public function loadExistingQuiz(int $id): void
    {
        $quiz = $this->availableQuizzes()->firstWhere('id', $id);

        abort_unless($quiz, 404);
        $this->loadQuizEditor($quiz);
        $this->quizCellId = $this->lesson->cells()
            ->where('type', 'quiz')
            ->where('content->quiz_id', $quiz->id)
            ->value('id');
    }

    public function addQuizQuestion(): void
    {
        $this->quizQuestions[] = $this->blankQuestion();
    }

    public function removeQuizQuestion(int $index): void
    {
        if (count($this->quizQuestions) <= 1 || ! array_key_exists($index, $this->quizQuestions)) {
            return;
        }

        unset($this->quizQuestions[$index]);
        $this->quizQuestions = array_values($this->quizQuestions);
    }

    public function moveQuizQuestionUp(int $index): void
    {
        if ($index <= 0 || ! array_key_exists($index, $this->quizQuestions)) {
            return;
        }

        [$this->quizQuestions[$index - 1], $this->quizQuestions[$index]] =
            [$this->quizQuestions[$index], $this->quizQuestions[$index - 1]];
        $this->quizQuestions = array_values($this->quizQuestions);
    }

    public function moveQuizQuestionDown(int $index): void
    {
        if ($index < 0 || $index >= count($this->quizQuestions) - 1) {
            return;
        }

        [$this->quizQuestions[$index + 1], $this->quizQuestions[$index]] =
            [$this->quizQuestions[$index], $this->quizQuestions[$index + 1]];
        $this->quizQuestions = array_values($this->quizQuestions);
    }

    public function addQuizAnswer(int $questionIndex): void
    {
        if (! isset($this->quizQuestions[$questionIndex]) || count($this->quizQuestions[$questionIndex]['answers']) >= 8) {
            return;
        }

        $this->quizQuestions[$questionIndex]['answers'][] = ['id' => null, 'text' => ''];
    }

    public function removeQuizAnswer(int $questionIndex, int $answerIndex): void
    {
        if (! isset($this->quizQuestions[$questionIndex]['answers'][$answerIndex])
            || count($this->quizQuestions[$questionIndex]['answers']) <= 2) {
            return;
        }

        unset($this->quizQuestions[$questionIndex]['answers'][$answerIndex]);
        $this->quizQuestions[$questionIndex]['answers'] = array_values($this->quizQuestions[$questionIndex]['answers']);

        $correct = (int) ($this->quizQuestions[$questionIndex]['correct_index'] ?? 0);
        if ($correct === $answerIndex) {
            $this->quizQuestions[$questionIndex]['correct_index'] = 0;
        } elseif ($correct > $answerIndex) {
            $this->quizQuestions[$questionIndex]['correct_index'] = $correct - 1;
        }
    }

    protected function availableQuizzes()
    {
        return Quiz::query()
            ->where(function ($query) {
                $query->whereHas('lesson.module', fn ($q) => $q->where('course_id', $this->course->id))
                    ->orWhereHas('lessons.module', fn ($q) => $q->where('course_id', $this->course->id));
            })
            ->with(['questions.answers'])
            ->orderBy('title')
            ->get();
    }

    protected function saveQuiz(): void
    {
        $this->validate([
            'quizTitle' => 'required|string|max:255',
            'quizDescription' => 'nullable|string|max:2000',
            'passingScore' => 'required|integer|min:0|max:100',
            'quizQuestions' => 'required|array|min:1|max:50',
            'quizQuestions.*.text' => 'required|string|max:2000',
            'quizQuestions.*.points' => 'required|integer|min:1|max:100',
            'quizQuestions.*.answers' => 'required|array|min:2|max:8',
            'quizQuestions.*.answers.*.text' => 'required|string|max:1000',
            'quizQuestions.*.correct_index' => 'required|integer|min:0',
        ]);

        foreach ($this->quizQuestions as $index => $question) {
            if (! array_key_exists((int) $question['correct_index'], $question['answers'] ?? [])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    "quizQuestions.$index.correct_index" => 'Choose one correct answer.',
                ]);
            }
        }

        $quiz = DB::transaction(function (): Quiz {
            if ($this->quizIdToAttach) {
                $quiz = $this->availableQuizzes()->firstWhere('id', $this->quizIdToAttach);
                abort_unless($quiz, 404);
            } else {
                $quiz = new Quiz;
                $quiz->lesson_id = $this->lesson->id;
            }

            $meta = is_array($quiz->meta) ? $quiz->meta : [];
            $description = trim($this->quizDescription);
            if ($description === '') {
                unset($meta['description']);
            } else {
                $meta['description'] = $description;
            }

            $quiz->fill([
                'title' => trim($this->quizTitle),
                'passing_score' => (int) $this->passingScore,
                'meta' => $meta,
            ])->save();

            $questionIds = [];
            foreach (array_values($this->quizQuestions) as $questionIndex => $questionData) {
                $question = ! empty($questionData['id'])
                    ? $quiz->questions()->whereKey($questionData['id'])->first()
                    : null;

                $question ??= new Question(['quiz_id' => $quiz->id]);
                $question->fill([
                    'text' => trim($questionData['text']),
                    'points' => (int) $questionData['points'],
                    'order' => $questionIndex + 1,
                ])->save();
                $questionIds[] = $question->id;

                $answerIds = [];
                foreach (array_values($questionData['answers']) as $answerIndex => $answerData) {
                    $answer = ! empty($answerData['id'])
                        ? $question->answers()->whereKey($answerData['id'])->first()
                        : null;

                    $answer ??= new Answer(['question_id' => $question->id]);
                    $answer->fill([
                        'text' => trim($answerData['text']),
                        'is_correct' => $answerIndex === (int) $questionData['correct_index'],
                        'order' => $answerIndex + 1,
                    ])->save();
                    $answerIds[] = $answer->id;
                }

                $question->answers()->whereNotIn('id', $answerIds)->delete();
            }

            $quiz->questions()->whereNotIn('id', $questionIds)->delete();

            // sync() ensures a lesson has one active assessment, while the
            // same quiz can also be attached to another lesson in this course.
            $this->lesson->quizzes()->sync([$quiz->id]);

            return $quiz;
        });

        $cell = $this->quizCellId
            ? $this->lesson->cells()->findOrFail($this->quizCellId)
            : $this->lesson->cells()->where('type', 'quiz')->first();

        $cellData = [
            'type' => 'quiz',
            'content' => ['quiz_id' => $quiz->id, 'title' => $quiz->title],
        ];

        if ($cell) {
            $cell->update($cellData);
        } else {
            $cellData['sort_order'] = ($this->lesson->cells()->max('sort_order') ?? 0) + 1;
            $cell = $this->lesson->cells()->create($cellData);
        }

        $this->lesson->cells()->where('type', 'quiz')->where('id', '!=', $cell?->id)->delete();
        $this->quizIdToAttach = $quiz->id;
        $this->cancelForm();
        $this->loadCells();
    }

    public function removeQuizFromLesson(): void
    {
        if (! $this->quizIdToAttach) {
            return;
        }

        $this->lesson->quizzes()->detach($this->quizIdToAttach);
        $this->lesson->cells()->where('type', 'quiz')
            ->where('content->quiz_id', $this->quizIdToAttach)
            ->delete();

        $this->cancelForm();
        $this->loadCells();
    }

    protected function validateCallout(): array
    {
        $this->validate([
            'form.text' => 'required|string|max:2000',
            'form.tone' => 'required|string|in:info,tip,warn',
        ]);

        return ['text' => trim($this->form['text']), 'tone' => $this->form['tone']];
    }

    protected function deleteStoredFile(?string $path, string $disk = 'public'): void
    {
        if ($path && Str::startsWith($path, 'lesson-cells/')) {
            Storage::disk($disk)->delete($path);
        }
    }

    // ---------- reorder / delete ----------

    public function moveUp(int $id): void
    {
        $ordered = $this->lesson->cells()->orderBy('sort_order')->orderBy('id')->get();
        $index = $ordered->search(fn ($c) => $c->id === $id);

        if ($index === false || $index === 0) {
            return;
        }

        $this->swapOrder($ordered[$index], $ordered[$index - 1]);
        $this->loadCells();
    }

    public function moveDown(int $id): void
    {
        $ordered = $this->lesson->cells()->orderBy('sort_order')->orderBy('id')->get();
        $index = $ordered->search(fn ($c) => $c->id === $id);

        if ($index === false || $index === count($ordered) - 1) {
            return;
        }

        $this->swapOrder($ordered[$index], $ordered[$index + 1]);
        $this->loadCells();
    }

    protected function swapOrder(LessonCell $a, LessonCell $b): void
    {
        [$a->sort_order, $b->sort_order] = [$b->sort_order, $a->sort_order];
        $a->save();
        $b->save();
    }

    public function askDelete(int $id): void
    {
        $this->confirmingDelete = $id;
    }

    public function cancelDelete(): void
    {
        $this->confirmingDelete = null;
    }

    public function delete(int $id): void
    {
        $cell = $this->lesson->cells()->findOrFail($id);
        $this->deleteStoredFile($cell->content['path'] ?? null);
        $cell->delete();

        $this->confirmingDelete = null;

        // Compact ordering so sort_order stays a clean 1..n sequence.
        $this->lesson->cells()->orderBy('sort_order')->orderBy('id')->get()
            ->each(function (LessonCell $c, int $i) {
                if ($c->sort_order !== $i + 1) {
                    $c->update(['sort_order' => $i + 1]);
                }
            });

        $this->loadCells();
    }

    // ---------- lesson settings ----------

    public function saveLessonSettings(): void
    {
        $this->validate([
            'lessonTitle' => 'required|string|max:255',
            'lessonPublished' => 'boolean',
        ]);

        // Slug is intentionally left untouched so existing links keep working.
        $this->lesson->update([
            'title' => trim($this->lessonTitle),
            'published' => $this->lessonPublished,
        ]);
    }

    public function togglePreview(): void
    {
        $this->previewMode = ! $this->previewMode;
    }

    public function render()
    {
        // Creators only (enforced in mount) — render inside the Creator
        // workspace so educators never land in the learner sidebar.
        return view('livewire.teach.lesson-builder', [
            'quiz' => $this->attachedQuiz(),
            'availableQuizzes' => $this->availableQuizzes(),
            'bunnyConfigured' => app(BunnyStreamService::class)->isConfigured(),
            'bunnyFormPreviewUrl' => $this->currentUploadedVideoEmbedUrl(),
            'uploadedVideoPreviewUrls' => $this->uploadedVideoPreviewUrls,
        ])->layout('components.layouts.creator', ['title' => $this->lesson->title]);
    }
}
