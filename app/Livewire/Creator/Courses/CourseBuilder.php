<?php

namespace App\Livewire\Creator\Courses;

use App\Livewire\Creator\ResolvesCreator;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Module;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

class CourseBuilder extends Component
{
    use ResolvesCreator, WithFileUploads;

    public Course $course;

    // basics form
    public string $name = '';
    public string $description = '';
    public string $price = '0';
    public string $priceNgn = '0';
    public string $priceUsd = '0';
    public int|string $freePreviewLessons = 3;
    public $thumbnailUpload = null;
    public ?string $thumbnailPreview = null;

    // module form
    public ?int $editingModuleId = null;
    public string $moduleTitle = '';
    public bool $showModuleForm = false;

    // lesson form
    public ?int $lessonModuleId = null;
    public ?int $editingLessonId = null;
    public string $lessonTitle = '';
    public bool $lessonStarterTemplate = false;

    public ?int $confirmingDeleteModule = null;
    public ?int $confirmingDeleteLesson = null;

    /** @var array<int> collapsed module ids for the builder outline */
    public array $collapsedModules = [];

    /**
     * Runs before EVERY Livewire request after mount. Public `$course` is
     * re-hydrated from the client payload, so a tampered course ID must be
     * re-authorized here — mount-only checks are bypassable.
     */
    public function hydrate(): void
    {
        $this->authorizeCourse();
    }

    protected function authorizeCourse(): void
    {
        \Illuminate\Support\Facades\Gate::authorize('update', $this->course);
    }

    public function toggleModule(int $id): void
    {
        $this->collapsedModules = in_array($id, $this->collapsedModules, true)
            ? array_values(array_diff($this->collapsedModules, [$id]))
            : [...$this->collapsedModules, $id];
    }

    public function mount(Course $course): void
    {
        // Centralized ownership (CoursePolicy::update). The inline check
        // below stays as defense-in-depth with a tailored message.
        \Illuminate\Support\Facades\Gate::authorize('update', $course);

        $creator = $this->creatorProfile();
        // Ownership: creators manage only their own courses (admins bypass).
        if (! auth()->user()->isAdmin() && $course->creator_id !== $creator->id) {
            abort(403, 'You can only manage your own courses.');
        }

        $this->course = $course;
        $this->name = $course->name;
        $this->description = $course->description ?? '';
        $this->price = (string) ($course->price ?? 0);
        $this->priceNgn = (string) ($course->price_ngn ?? $course->price ?? 0);
        $this->priceUsd = (string) ($course->price_usd ?? 0);
        $this->freePreviewLessons = $course->freePreviewLessonsCount();
    }

    // ---------- basics ----------

    public function updatedThumbnailUpload(): void
    {
        $this->validateOnly('thumbnailUpload', ['thumbnailUpload' => 'image|max:5120']);
        $this->thumbnailPreview = $this->thumbnailUpload->temporaryUrl();
    }

    public function saveBasics(): void
    {
        $creator = $this->creatorProfile();
        $rules = [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:20000',
            'priceUsd' => 'nullable|numeric|min:0|max:1000000',
            'freePreviewLessons' => ['required', 'integer', 'in:0,1,2,3'],
            'thumbnailUpload' => 'nullable|image|max:5120',
        ];
        if ($creator->isNigerian()) {
            $rules['priceNgn'] = 'nullable|numeric|min:0|max:1000000';
        }
        $validated = $this->validate($rules);

        $priceNgn = $creator->isNigerian()
            ? ($validated['priceNgn'] ?? null)
            : $this->course->price_ngn;
        $priceUsd = $validated['priceUsd'] ?? null;
        $legacyPrice = $creator->isNigerian()
            ? ($priceNgn ?? $priceUsd ?? 0)
            : ($priceUsd ?? $this->course->price ?? 0);

        $data = [
            'name' => trim($this->name),
            'description' => trim($this->description) ?: null,
            'price' => (float) $legacyPrice,
            'price_usd' => $priceUsd !== null ? (float) $priceUsd : null,
            'free_preview_lessons' => (int) $validated['freePreviewLessons'],
        ];
        if ($creator->isNigerian()) {
            $data['price_ngn'] = $priceNgn !== null ? (float) $priceNgn : null;
        }

        if ($this->thumbnailUpload) {
            $path = $this->thumbnailUpload->store('course-thumbnails', 'public');
            $data['thumbnail'] = Storage::disk('public')->url($path);

            // Delete the replaced thumbnail so public/ doesn't fill with orphans.
            $old = $this->course->thumbnail;
            if (is_string($old) && str_contains($old, 'course-thumbnails/')) {
                $oldPath = substr($old, strpos($old, 'course-thumbnails/'));
                Storage::disk('public')->delete($oldPath);
            }

            $this->thumbnailPreview = null;
            $this->thumbnailUpload = null;
        }

        $this->course->update($data);
        $this->course->refresh();

        session()->flash('status', 'Course details saved.');
    }

    // ---------- modules ----------

    public function startAddModule(): void
    {
        $this->showModuleForm = true;
        $this->editingModuleId = null;
        $this->moduleTitle = '';
        $this->confirmingDeleteModule = null;
    }

    public function startEditModule(int $id): void
    {
        $module = $this->course->modules()->findOrFail($id);
        $this->showModuleForm = true;
        $this->editingModuleId = $module->id;
        $this->moduleTitle = $module->title;
    }

    public function cancelModuleForm(): void
    {
        $this->showModuleForm = false;
        $this->editingModuleId = null;
        $this->moduleTitle = '';
    }

    public function saveModule(): void
    {
        $this->validate(['moduleTitle' => 'required|string|max:255']);

        if ($this->editingModuleId) {
            $this->course->modules()->findOrFail($this->editingModuleId)
                ->update(['title' => trim($this->moduleTitle)]);
        } else {
            $max = $this->course->modules()->max('order') ?? 0;
            $title = trim($this->moduleTitle);
            $this->course->modules()->create([
                'title' => $title,
                'slug' => $this->uniqueModuleSlug($title),
                'order' => $max + 1,
                'published' => true,
            ]);
        }

        $this->cancelModuleForm();
    }

    protected function uniqueModuleSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'module';
        $slug = $base;
        $i = 2;
        while (Module::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    public function moveModuleUp(int $id): void
    {
        $this->swapModule($id, -1);
    }

    public function moveModuleDown(int $id): void
    {
        $this->swapModule($id, 1);
    }

    protected function swapModule(int $id, int $dir): void
    {
        $ordered = $this->course->modules()->orderBy('order')->orderBy('id')->get();
        $index = $ordered->search(fn ($m) => $m->id === $id);
        $other = $index === false ? null : ($ordered[$index + $dir] ?? null);

        if (! $other) {
            return;
        }

        [$ordered[$index]->order, $other->order] = [$other->order, $ordered[$index]->order];
        $ordered[$index]->save();
        $other->save();
    }

    public function deleteModule(int $id): void
    {
        $this->course->modules()->findOrFail($id)->delete();
        $this->confirmingDeleteModule = null;
    }

    // ---------- lessons ----------

    public function startAddLesson(int $moduleId): void
    {
        $this->course->modules()->findOrFail($moduleId);
        $this->lessonModuleId = $moduleId;
        $this->editingLessonId = null;
        $this->lessonTitle = '';
        $this->lessonStarterTemplate = false;
        $this->confirmingDeleteLesson = null;
    }

    public function startEditLesson(int $id): void
    {
        $lesson = Lesson::whereHas('module', fn ($q) => $q->where('course_id', $this->course->id))->findOrFail($id);
        $this->lessonModuleId = $lesson->module_id;
        $this->editingLessonId = $lesson->id;
        $this->lessonTitle = $lesson->title;
    }

    public function cancelLessonForm(): void
    {
        $this->lessonModuleId = null;
        $this->editingLessonId = null;
        $this->lessonTitle = '';
        $this->lessonStarterTemplate = false;
    }

    public function saveLesson(): void
    {
        $this->validate(['lessonTitle' => 'required|string|max:255']);
        $module = $this->course->modules()->findOrFail($this->lessonModuleId);

        if ($this->editingLessonId) {
            Lesson::where('module_id', $module->id)->findOrFail($this->editingLessonId)
                ->update(['title' => trim($this->lessonTitle)]);
        } else {
            $max = $module->lessons()->max('order') ?? 0;
            $title = trim($this->lessonTitle);
            $lesson = $module->lessons()->create([
                'title' => $title,
                'slug' => $this->uniqueLessonSlug($module->id, $title),
                'content_type' => 'text',
                'order' => $max + 1,
                // A lesson with an unfilled starter is kept private until the
                // educator has reviewed it and explicitly publishes it.
                'published' => ! $this->lessonStarterTemplate,
            ]);

            if ($this->lessonStarterTemplate) {
                $lesson->cells()->createMany([
                    ['type' => 'video', 'content' => ['url' => '', 'title' => '', 'description' => ''], 'sort_order' => 1],
                    ['type' => 'text', 'content' => ['html' => ''], 'sort_order' => 2],
                    ['type' => 'quiz', 'content' => ['quiz_id' => null, 'title' => 'Knowledge check'], 'sort_order' => 3],
                    ['type' => 'link', 'content' => ['title' => '', 'url' => '', 'description' => ''], 'sort_order' => 4],
                ]);
            }
        }

        $this->cancelLessonForm();
    }

    protected function uniqueLessonSlug(int $moduleId, string $title): string
    {
        $base = Str::slug($title) ?: 'lesson';
        $slug = $base;
        $i = 2;
        while (Lesson::where('module_id', $moduleId)->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    public function moveLessonUp(int $id): void
    {
        $this->swapLesson($id, -1);
    }

    public function moveLessonDown(int $id): void
    {
        $this->swapLesson($id, 1);
    }

    protected function swapLesson(int $id, int $dir): void
    {
        $lesson = Lesson::whereHas('module', fn ($q) => $q->where('course_id', $this->course->id))->findOrFail($id);
        $ordered = Lesson::where('module_id', $lesson->module_id)->orderBy('order')->orderBy('id')->get();
        $index = $ordered->search(fn ($l) => $l->id === $id);
        $other = $index === false ? null : ($ordered[$index + $dir] ?? null);

        if (! $other) {
            return;
        }

        [$ordered[$index]->order, $other->order] = [$other->order, $ordered[$index]->order];
        $ordered[$index]->save();
        $other->save();
    }

    public function deleteLesson(int $id): void
    {
        Lesson::whereHas('module', fn ($q) => $q->where('course_id', $this->course->id))
            ->findOrFail($id)->delete();
        $this->confirmingDeleteLesson = null;
    }

    // ---------- publish / moderation ----------

    /**
     * Creators never publish directly. This submits the course to the
     * administrator moderation queue; it remains private until approved.
     */
    public function submitForReview(): mixed
    {
        $checklist = $this->checklist();

        if (in_array(false, $checklist, true)) {
            session()->flash('status', 'Complete the checklist below before submitting for review.');

            return null;
        }

        $course = app(\App\Services\CourseModeration::class)
            ->submit($this->course, auth()->user());

        $this->course = $course->fresh();

        return redirect()->route('creator.courses.edit', $this->course)
            ->with('status', 'Your course was submitted for review. It stays private until an administrator approves it.');
    }

    /** Backward-compatible alias: publishing now means "submit for review". */
    public function publish(): mixed
    {
        return $this->submitForReview();
    }

    public function unpublish(): void
    {
        // Withdrawing a live course is safe: it stays enrolled learners'
        // content but disappears from public discovery until resubmitted
        // and approved again.
        $this->course->forceFill([
            'published' => false,
            'moderation_status' => Course::STATUS_DRAFT,
        ])->save();

        $this->course->refresh();
        session()->flash('status', 'Course withdrawn from public view and moved back to draft.');
    }

    public function checklist(): array
    {
        $this->course->loadMissing(['modules.lessons.cells', 'modules.lessons.quizzes']);

        $hasModule = $this->course->modules->isNotEmpty();
        $hasLesson = $this->course->modules->flatMap->lessons->isNotEmpty();
        $hasContent = $this->course->modules->flatMap->lessons
            ->some(fn ($l) => $l->cells->isNotEmpty());

        return [
            'title' => trim((string) $this->course->name) !== '',
            'description' => trim((string) $this->course->description) !== '',
            'module' => $hasModule,
            'lesson' => $hasLesson,
            'content' => $hasContent,
        ];
    }

    public function render()
    {
        $modules = $this->course->modules()
            ->with(['lessons.cells', 'lessons.quizzes'])
            ->orderBy('order')->orderBy('id')
            ->get();

        return view('livewire.creator.courses.builder', [
            'modules' => $modules,
            'checklist' => $this->checklist(),
            'isNigerian' => $this->creatorProfile()->isNigerian(),
        ])->layout('components.layouts.creator', ['title' => $this->course->name]);
    }
}
