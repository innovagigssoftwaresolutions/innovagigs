<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-7xl mx-auto space-y-5">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="ig-display text-[22px] sm:text-[26px]">Courses</h1>
                <p class="ig-meta mt-1 text-[13px]">Manage everything you teach.</p>
            </div>
            <a href="{{ route('creator.courses.create') }}" class="ig-btn ig-btn-primary" style="min-height: 42px; font-size: 13.5px;">+ Create Course</a>
        </header>

        <div class="flex gap-2" role="tablist" aria-label="Course filters">
            @foreach (['all' => 'All', 'published' => 'Published', 'drafts' => 'Drafts'] as $key => $label)
                <button type="button" wire:click="setFilter('{{ $key }}')"
                    class="px-4 py-2 rounded-xl text-[13px] font-bold border transition-colors"
                    style="{{ $filter === $key ? 'background: var(--ig-ink); color: #fff; border-color: var(--ig-ink);' : 'border-color: var(--ig-line); color: var(--ig-muted); background: var(--ig-surface);' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        @if ($courses->isEmpty())
            <div class="ig-card p-8 sm:p-10 text-center">
                <p class="ig-h2 text-[17px]">
                    @if ($filter === 'published') No published courses yet
                    @elseif ($filter === 'drafts') No drafts right now
                    @else No courses yet @endif
                </p>
                <p class="ig-meta mt-1.5 text-[13.5px]">
                    @if ($filter === 'published') Publish a course to see it here.
                    @elseif ($filter === 'drafts') All your courses are published. Create a new draft any time.
                    @else Create your first course to get started. @endif
                </p>
                <a href="{{ route('creator.courses.create') }}" class="ig-btn ig-btn-primary mt-5" style="min-height: 42px; font-size: 13.5px;">+ Create Course</a>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($courses as $course)
                    <x-creator.course-card :course="$course" />
                @endforeach
            </div>
        @endif
    </div>
</div>
