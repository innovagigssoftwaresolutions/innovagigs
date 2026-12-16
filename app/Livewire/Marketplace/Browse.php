<?php

namespace App\Livewire\Marketplace;

use App\Models\Course;
use App\Models\Creators;
use App\Support\PublicCourse;
use App\Support\Seo;
use Livewire\Component;

class Browse extends Component
{
    public string $search = '';
    public string $level = 'all';
    public string $price = 'all';
    public string $educator = 'all';

    public array $levels = [];
    public array $educators = [];

    public function mount()
    {
        // Cached filter sources: levels derived from course meta, educators
        // with visible courses. 1h TTL with observer invalidation.
        $this->levels = \Illuminate\Support\Facades\Cache::remember('browse:levels', 3600, function () {
            return Course::visible()
                ->get(['meta'])
                ->map(fn ($c) => $c->meta['level'] ?? null)
                ->filter()
                ->unique()
                ->values()
                ->toArray();
        });

        $this->educators = \Illuminate\Support\Facades\Cache::remember('browse:educators', 3600, function () {
            return Creators::whereHas('courses', fn ($q) => $q->visible())
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn ($e) => ['id' => (string) $e->id, 'name' => $e->name])
                ->toArray();
        });
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'level', 'price', 'educator']);
    }

    public function getCoursesProperty()
    {
        // Column-limited eager loads: cards only need creator identity,
        // published lesson counts, and rating aggregates — never SELECT *.
        $query = Course::visible()->with([
            'creator:id,name,avatar,meta',
            'modules:id,course_id,published',
            'modules.lessons:id,module_id,published',
        ]);

        if (trim($this->search) !== '') {
            $term = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhereHas('creator', fn ($c) => $c->where('name', 'like', $term));
            });
        }

        if ($this->level !== 'all') {
            $query->where('meta->level', $this->level);
        }

        if ($this->price === 'free') {
            $query->where('price', '<=', 0);
        } elseif ($this->price === 'paid') {
            $query->where('price', '>', 0);
        }

        if ($this->educator !== 'all') {
            $query->where('creator_id', $this->educator);
        }

        // Capped at 60: MVP browse renders a card grid (no pagination yet).
        // A hard cap bounds memory per Livewire update; add real pagination
        // when the catalog grows (see PRODUCTION_READINESS.md remaining risks).
        return $query->withAvg(['reviews as reviews_avg_rating' => fn ($q) => $q->visible()], 'rating')
            ->withCount(['reviews as reviews_count' => fn ($q) => $q->visible()])
            ->latest()->take(60)->get()->map(fn ($c) => PublicCourse::toCard($c));
    }

    public function render()
    {
        return view('livewire.marketplace.browse', [
            'courses' => $this->courses,
        ])->layout('components.layouts.public', [
            'title' => 'Courses',
            'description' => 'Browse practical courses from Crescias educators and learning organisations. Learn at your own pace and grow your skills.',
            'canonical' => Seo::url('/courses'),
            'robots' => 'index, follow',
        ]);
    }
}
