{{-- Shared price/enrol box. Scope: $course, $enrolled, $resumeSlug. --}}
@php $price = (float) ($course->price ?? 0); @endphp
<p class="text-[26px] font-extrabold tracking-tight tabular-nums" style="color: var(--ig-ink);">
    {{ $price > 0 ? '₦' . number_format($price, 0) : 'Free' }}
</p>

<div class="mt-4 space-y-2.5">
    @if ($enrolled)
        <a href="{{ $resumeSlug ? route('learn.lesson', [$course->slug, $resumeSlug]) : route('my-course', $course->slug) }}"
            class="ig-btn ig-btn-primary ig-btn-block">
            {{ $resumeSlug ? 'Continue learning' : 'Go to course' }} <span aria-hidden="true">→</span>
        </a>
        <p class="ig-meta text-[12.5px] text-center">✓ Already enrolled — in your library.</p>
    @else
        <a href="{{ route('buy', $course->slug) }}" class="ig-btn ig-btn-primary ig-btn-block">
            {{ $price > 0 ? 'Buy this course' : 'Enrol now' }} <span aria-hidden="true">→</span>
        </a>
        <p class="ig-meta text-[12.5px] text-center">Full access · Learn at your own pace</p>
    @endif
</div>
