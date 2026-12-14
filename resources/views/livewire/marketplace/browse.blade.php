<div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 sm:py-10">
        <header>
            <p class="ig-eyebrow text-[11px]">Marketplace</p>
            <h1 class="ig-display text-[26px] sm:text-[30px] mt-1">Courses</h1>
            <p class="ig-meta mt-1 text-[13.5px]">Practical courses from educators and learning organisations.</p>
        </header>

        {{-- Search + filters --}}
        <div class="ig-card p-4 sm:p-5 mt-6">
            <div class="grid grid-cols-1 gap-3 min-[360px]:grid-cols-2 md:grid-cols-[minmax(0,1fr)_180px_150px_190px_auto]">
                <div class="min-[360px]:col-span-2 md:col-span-1">
                    <label for="course-search" class="sr-only">Search courses</label>
                    <input id="course-search" type="search" wire:model.live.debounce.400ms="search"
                        placeholder="Search courses, topics or educators…"
                        class="w-full rounded-xl border px-3.5 text-[16px]"
                        style="min-height: 46px; border-color: var(--ig-line); background: var(--ig-surface); color: var(--ig-ink);">
                </div>
                <div>
                    <label for="filter-level" class="sr-only">Level</label>
                    <select id="filter-level" wire:model.live="level"
                        class="w-full rounded-xl border px-3 text-[16px]"
                        style="min-height: 46px; border-color: var(--ig-line); background: var(--ig-surface); color: var(--ig-ink);">
                        <option value="all">All levels</option>
                        @foreach ($levels as $lvl)
                            <option value="{{ $lvl }}">{{ $lvl }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter-price" class="sr-only">Price</label>
                    <select id="filter-price" wire:model.live="price"
                        class="w-full rounded-xl border px-3 text-[16px]"
                        style="min-height: 46px; border-color: var(--ig-line); background: var(--ig-surface); color: var(--ig-ink);">
                        <option value="all">Any price</option>
                        <option value="free">Free</option>
                        <option value="paid">Paid</option>
                    </select>
                </div>
                <div>
                    <label for="filter-educator" class="sr-only">Educator</label>
                    <select id="filter-educator" wire:model.live="educator"
                        class="w-full rounded-xl border px-3 text-[16px]"
                        style="min-height: 46px; border-color: var(--ig-line); background: var(--ig-surface); color: var(--ig-ink);">
                        <option value="all">All educators</option>
                        @foreach ($educators as $edu)
                            <option value="{{ $edu['id'] }}">{{ $edu['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="button" wire:click="resetFilters"
                    class="ig-btn ig-btn-ghost min-[360px]:col-span-2 md:col-span-1" style="min-height: 46px; font-size: 13px;">
                    Reset
                </button>
            </div>
        </div>

        {{-- Results --}}
        <div class="mt-6" aria-live="polite">
            <p class="ig-meta text-[13px] mb-4">
                {{ count($courses) }} {{ \Illuminate\Support\Str::plural('course', count($courses)) }} found
            </p>

            @if (count($courses) === 0)
                <div class="ig-card p-7 sm:p-10 text-center max-w-lg mx-auto">
                    <p class="font-bold text-[16px]" style="color: var(--ig-ink);">No courses match your search.</p>
                    <p class="ig-meta mt-1.5 text-[13.5px]">Try a different keyword or clear the filters.</p>
                    <button type="button" wire:click="resetFilters" class="ig-btn ig-btn-ghost mt-5">Clear filters</button>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                    @foreach ($courses as $course)
                        <x-learn.course-card :course="$course" :public="true" />
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
