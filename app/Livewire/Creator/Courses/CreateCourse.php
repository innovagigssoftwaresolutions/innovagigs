<?php

namespace App\Livewire\Creator\Courses;

use App\Livewire\Creator\ResolvesCreator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

class CreateCourse extends Component
{
    use ResolvesCreator, WithFileUploads;

    public string $name = '';
    public string $slug = '';
    public bool $slugTouched = false;
    public $thumbnailUpload = null;
    public ?string $thumbnailPreview = null;
    public string $shortDescription = '';
    public string $description = '';
    public string $level = 'beginner';
    public string $price = '0';
    public string $priceNgn = '0';
    public string $priceUsd = '0';
    public int|string $freePreviewLessons = 3;

    public function updatedName(): void
    {
        if (! $this->slugTouched) {
            $this->slug = Str::slug($this->name);
        }
    }

    public function updatedSlug(): void
    {
        $this->slugTouched = true;
        $this->slug = Str::slug($this->slug);
    }

    public function updatedThumbnailUpload(): void
    {
        $this->validateOnly('thumbnailUpload', ['thumbnailUpload' => 'image|max:5120']);
        $this->thumbnailPreview = $this->thumbnailUpload->temporaryUrl();
    }

    public function save(): mixed
    {
        \Illuminate\Support\Facades\Gate::authorize('create', \App\Models\Course::class);

        $creator = $this->creatorProfile();
        $rules = [
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:courses,slug',
            'thumbnailUpload' => 'nullable|image|max:5120',
            'shortDescription' => 'nullable|string|max:300',
            'description' => 'nullable|string|max:20000',
            'level' => 'nullable|string|max:50',
            'priceUsd' => 'nullable|numeric|min:0|max:1000000',
            'freePreviewLessons' => ['required', 'integer', 'in:0,1,2,3'],
        ];
        if ($creator->isNigerian()) {
            $rules['priceNgn'] = 'nullable|numeric|min:0|max:1000000';
        }
        $validated = $this->validate($rules);

        $priceNgn = $creator->isNigerian() ? ($validated['priceNgn'] ?? null) : null;
        $priceUsd = $validated['priceUsd'] ?? null;
        $legacyPrice = $creator->isNigerian()
            ? ($priceNgn ?? $priceUsd ?? 0)
            : ($priceUsd ?? 0);

        $thumbnail = null;
        if ($this->thumbnailUpload) {
            $path = $this->thumbnailUpload->store('course-thumbnails', 'public');
            $thumbnail = Storage::disk('public')->url($path);
        }

        $fullDescription = trim($this->description) !== ''
            ? trim($this->description)
            : (trim($this->shortDescription) !== '' ? trim($this->shortDescription) : null);

        $course = $creator->courses()->create([
            'name' => trim($this->name),
            'slug' => Str::slug($this->slug),
            'description' => $fullDescription,
            'thumbnail' => $thumbnail,
            'price' => (float) $legacyPrice,
            'price_ngn' => $priceNgn !== null ? (float) $priceNgn : null,
            'price_usd' => $priceUsd !== null ? (float) $priceUsd : null,
            'free_preview_lessons' => (int) $validated['freePreviewLessons'],
            'published' => false, // drafts only — never auto-publish
            'meta' => array_filter([
                'level' => $this->level ?: null,
                'short_description' => trim($this->shortDescription) ?: null,
            ]),
        ]);

        return redirect()->route('creator.courses.edit', $course);
    }

    public function render()
    {
        return view('livewire.creator.courses.create', [
            'isNigerian' => $this->creatorProfile()->isNigerian(),
        ])
            ->layout('components.layouts.creator', ['title' => 'Create Course']);
    }
}
