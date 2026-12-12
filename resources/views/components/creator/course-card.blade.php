{{-- Creator course card. Expects $course (Course model with modules_count, lessons_count). --}}
@props(['course'])

@php
    $published = (bool) $course->published;
    $suspended = ! empty($course->suspended_at);
    $visible = $course->isVisible();
    $statusLabel = $course->statusLabel();
    $statusTone = $course->statusTone();
@endphp
<article class="ig-card ig-card-hover flex flex-col overflow-hidden min-w-0">
    <div class="relative h-32 shrink-0 overflow-hidden">
        @if (!empty($course->thumbnail))
            <img src="{{ $course->thumbnail }}" alt="" loading="lazy" class="w-full h-full object-cover">
        @else
            <div class="ig-thumb-fallback w-full h-full" role="img" aria-label="{{ $course->name }} course artwork"></div>
        @endif
        <span class="ig-chip absolute left-3 top-3 {{ $statusTone === 'success' ? 'is-green' : '' }}" style="background: rgba(6,15,36,.65); color: #fff; border-color: rgba(255,255,255,.25); backdrop-filter: blur(6px);">
            {{ $statusLabel }}
        </span>
    </div>

    <div class="flex flex-col flex-1 p-4 min-w-0">
        <h3 class="ig-h2 text-[15px] leading-snug line-clamp-2 break-words" style="min-height: 42px;" title="{{ $course->name }}">{{ $course->name }}</h3>
        <p class="ig-meta mt-1 text-[12.5px]">
            {{ formatNumber($course->modules_count ?? 0) }} {{ Str::plural('module', $course->modules_count ?? 0) }}
            · {{ formatNumber($course->lessons_count ?? 0) }} {{ Str::plural('lesson', $course->lessons_count ?? 0) }}
        </p>

        <div class="flex gap-2 mt-4">
            <a href="{{ route('creator.courses.edit', $course) }}"
                class="ig-btn {{ $visible ? 'ig-btn-ghost' : 'ig-btn-primary' }} flex-1" style="min-height: 40px; font-size: 13px;">
                {{ $visible ? 'Edit' : 'Continue' }}
            </a>
            @if ($visible)
                <a href="{{ route('course.show', $course->slug) }}"
                    class="ig-btn ig-btn-ghost flex-1" style="min-height: 40px; font-size: 13px;">Preview</a>
            @endif
        </div>
    </div>
</article>
