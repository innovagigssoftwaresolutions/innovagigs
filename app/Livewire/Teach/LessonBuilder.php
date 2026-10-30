<?php

namespace App\Livewire\Teach;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonCell;
use App\Support\LessonHtml;
use App\Support\VideoUrl;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

class LessonBuilder extends Component
{
    use WithFileUploads;

    public Course $course;
    public Lesson $lesson;

    /** @var array<int, array> ordered cell rows for display */
    public array $cells = [];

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
            ->with('quiz')
            ->firstOrFail();

        \Illuminate\Support\Facades\Gate::authorize('update', $this->lesson);

        $this->lessonTitle = $this->lesson->title;
        $this->lessonPublished = (bool) $this->lesson->published;

        $this->loadCells();
    }

    public function loadCells(): void
    {
        $this->cells = $this->lesson->cells()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (LessonCell $c) => [
                'id' => $c->id,
                'type' => $c->type,
                'content' => $c->content ?? [],
                'sort_order' => $c->sort_order,
                'summary' => $this->summarize($c),
            ])
            ->toArray();
    }

    protected function summarize(LessonCell $cell): string
    {
        $c = $cell->content ?? [];

        return match ($cell->type) {
            'heading' => (string) ($c['text'] ?? ''),
            'text' => Str::limit(strip_tags((string) ($c['html'] ?? '')), 90),
            'video' => (string) ($c['url'] ?? ''),
            'image' => (string) ($c['caption'] ?? $c['path'] ?? ''),
            'code' => (($c['title'] ?? null) ? $c['title'] . ' · ' : '') . ($c['language'] ?? ''),
            'file' => (string) ($c['name'] ?? ''),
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
    }

    public function startEdit(int $id): void
    {
        $cell = $this->lesson->cells()->findOrFail($id);

        $this->editingId = $cell->id;
        $this->formType = $cell->type;
        $this->form = array_merge($this->defaultsFor($cell->type), $cell->content ?? []);
        $this->imageUpload = null;
        $this->fileUpload = null;
        $this->confirmingDelete = null;
    }

    public function cancelForm(): void
    {
        $this->editingId = null;
        $this->form = [];
        $this->imageUpload = null;
        $this->fileUpload = null;
    }

    protected function defaultsFor(string $type): array
    {
        return match ($type) {
            'heading' => ['text' => '', 'level' => 2],
            'text' => ['html' => ''],
            'video' => ['url' => '', 'caption' => ''],
            'image' => ['caption' => '', 'alt' => ''],
            'code' => ['language' => 'html', 'code' => '', 'title' => ''],
            'file' => ['caption' => ''],
            'quiz' => ['quiz_id' => $this->lesson->quiz?->id, 'title' => $this->lesson->quiz?->title ?? ''],
            'callout' => ['text' => '', 'tone' => 'tip'],
            default => [],
        };
    }

    public function save(): void
    {
        $content = $this->validateForm();

        if ($this->editingId) {
            $cell = $this->lesson->cells()->findOrFail($this->editingId);
            // Merge upload-kept fields (path/url/size) that are not part of the form.
            $content = array_merge($cell->content ?? [], $content);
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
            'image' => $this->validateImage(),
            'code' => $this->validateCode(),
            'file' => $this->validateFile(),
            'quiz' => $this->validateQuiz(),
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
            'form.caption' => 'nullable|string|max:255',
        ]);

        $parsed = VideoUrl::parse($this->form['url']);

        if ($parsed['source'] === VideoUrl::SOURCE_UNKNOWN) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'form.url' => 'Use a YouTube, Vimeo or direct .mp4/.webm video link.',
            ]);
        }

        return [
            'source' => $parsed['source'],
            'url' => trim($this->form['url']),
            'embed_url' => $parsed['embed_url'],
            'video_id' => $parsed['video_id'],
            'caption' => trim((string) ($this->form['caption'] ?? '')),
        ];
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
            'fileUpload' => ($this->editingId ? 'nullable' : 'required') . '|file|max:' . self::FILE_MAX_KB . '|mimes:' . self::FILE_MIMES,
        ]);

        $data = ['caption' => trim((string) ($this->form['caption'] ?? ''))];

        if ($this->fileUpload) {
            $old = $this->editingId
                ? $this->lesson->cells()->findOrFail($this->editingId)->content['path'] ?? null
                : null;

            $path = $this->fileUpload->store('lesson-cells', 'public');
            $this->deleteStoredFile($old);

            $data['path'] = $path;
            $data['url'] = Storage::disk('public')->url($path);
            $data['name'] = $this->fileUpload->getClientOriginalName();
            $data['size'] = $this->fileUpload->getSize();
        }

        return $data;
    }

    protected function validateQuiz(): array
    {
        $quiz = $this->lesson->quiz;

        if (! $quiz) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'form.quiz_id' => 'This lesson has no quiz yet.',
            ]);
        }

        $this->validate(['form.title' => 'nullable|string|max:255']);

        return [
            'quiz_id' => $quiz->id,
            'title' => trim((string) ($this->form['title'] ?? '')) ?: $quiz->title,
        ];
    }

    protected function validateCallout(): array
    {
        $this->validate([
            'form.text' => 'required|string|max:2000',
            'form.tone' => 'required|string|in:info,tip,warn',
        ]);

        return ['text' => trim($this->form['text']), 'tone' => $this->form['tone']];
    }

    protected function deleteStoredFile(?string $path): void
    {
        if ($path && Str::startsWith($path, 'lesson-cells/')) {
            Storage::disk('public')->delete($path);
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
            'quiz' => $this->lesson->quiz,
        ])->layout('components.layouts.creator', ['title' => $this->lesson->title]);
    }
}
