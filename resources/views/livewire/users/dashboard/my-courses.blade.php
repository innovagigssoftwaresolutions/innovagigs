<div>
    @php
        $all = collect($courses);
        $active = $all->filter(fn ($c) => ($c['status'] ?? '') !== 'completed')->values();
        $completed = $all->filter(fn ($c) => ($c['status'] ?? '') === 'completed')->values();
    @endphp

    @if ($all->isEmpty())
        <x-learn.empty-state />
    @else
        <section aria-label="My courses">
            <div class="flex items-end justify-between mb-3">
                <h2 class="ig-h2 text-[17px]">My courses</h2>
                <a href="{{ route('my-courses') }}" class="ig-meta font-bold hover:underline text-[13px]">View all →</a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($active as $course)
                    <x-learn.course-card :course="$course" />
                @endforeach
            </div>
        </section>

        @if ($completed->isNotEmpty())
            <section aria-label="Completed courses" class="mt-7">
                <h2 class="ig-h2 text-[17px] mb-3">Completed</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($completed as $course)
                        <x-learn.course-card :course="$course" />
                    @endforeach
                </div>
            </section>
        @endif
    @endif
</div>
