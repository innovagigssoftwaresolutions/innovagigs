{{-- Shared curriculum list. Expects: $course, $modules, $lesson (current), $completedLessonIds.
     Optional: $collapsible (bool) — renders each module as a collapsed <details>, current module open. --}}
@php $collapsible = $collapsible ?? false; @endphp
@foreach ($modules as $mi => $module)
    @php $hasCurrent = $module->lessons->contains(fn ($l) => $l->id === $lesson->id); @endphp
    @if ($collapsible)
        <details class="mb-0.5" @if ($hasCurrent) open @endif>
            <summary class="flex items-center gap-2 px-2 py-1.5 cursor-pointer list-none rounded-[10px] hover:bg-[rgba(37,99,235,0.07)]">
                <span class="text-[11px] font-extrabold tabular-nums" style="color: var(--ig-learn);">{{ str_pad($mi + 1, 2, '0', STR_PAD_LEFT) }}</span>
                <span class="text-[12px] font-bold truncate" style="color: var(--ig-ink);">{{ $module->title }}</span>
                <span class="ig-meta text-[11px] tabular-nums ml-auto shrink-0">{{ $module->lessons->whereIn('id', $completedLessonIds)->count() }}/{{ $module->lessons->count() }}</span>
            </summary>
            <div class="pb-1.5">
    @else
        <div class="mb-1">
            <p class="px-3 pt-3 pb-1 text-[11px] font-extrabold uppercase tracking-[0.12em]" style="color: var(--ig-muted);">
                <span class="tabular-nums" style="color: var(--ig-learn);">{{ str_pad($mi + 1, 2, '0', STR_PAD_LEFT) }}</span>
                &nbsp;{{ $module->title }}
            </p>
    @endif
        <div class="{{ $collapsible ? 'pl-1 space-y-0.5' : 'space-y-0.5 pb-2' }}">
            @foreach ($module->lessons as $item)
                @php
                    $done = in_array($item->id, $completedLessonIds);
                    $current = $item->id === $lesson->id;
                @endphp
                <a href="{{ route('learn.lesson', [$course->slug, $item->slug]) }}"
                    class="ig-toc-item{{ $current ? ' is-current' : '' }}"
                    @if ($current) aria-current="page" @endif>
                    <span class="ig-state{{ $done ? ' is-done' : ($current ? ' is-current' : '') }}" aria-hidden="true">
                        @if ($done) ✓ @elseif($current) → @else ○ @endif
                    </span>
                    <span class="min-w-0">
                        <span class="block text-[13px] font-semibold leading-snug truncate" style="color: var(--ig-ink);">
                            {{ $item->title }}
                        </span>
                        <span class="sr-only">@if ($done) (completed) @elseif($current) (current lesson) @else (not started) @endif</span>
                    </span>
                </a>
            @endforeach
        </div>
    @if ($collapsible)
            </div>
        </details>
    @else
        </div>
    @endif
@endforeach
