<div class="ig-page ig-no-overflow sm:rounded-3xl sm:px-5 sm:py-6">
    <div class="max-w-7xl mx-auto">
        <header class="mb-5">
            <p class="ig-eyebrow">Library</p>
            <h1 class="ig-display text-[24px] sm:text-[30px] mt-1">My courses</h1>
            <p class="ig-meta mt-1 text-[13.5px]">Everything you're learning, in one place.</p>
        </header>

        @if (empty($courses))
            <x-learn.empty-state />
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 sm:gap-5">
                @foreach ($courses as $course)
                    <x-learn.course-card :course="$course" />
                @endforeach
            </div>
        @endif
    </div>
</div>
