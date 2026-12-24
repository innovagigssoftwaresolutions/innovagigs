{{-- Shared price/enrol box. Scope: $course, $enrolled, $resumeSlug. --}}
@php
    $isNigerian = $course->creator->isNigerian();
    $ngnPrice = $course->priceForCurrency('NGN');
    $usdPrice = $course->priceForCurrency('USD');
    $displayPrice = $isNigerian ? $ngnPrice : $usdPrice;
    $displayCurrency = $isNigerian ? 'NGN' : 'USD';
    $price = (float) ($displayPrice ?? 0);
@endphp
<p class="text-[26px] font-extrabold tracking-tight tabular-nums" style="color: var(--ig-ink);">
    @if($displayPrice !== null && (float) $displayPrice > 0)
        {{ $displayCurrency === 'USD' ? '$' . number_format((float) $displayPrice, 2) : '₦' . number_format((float) $displayPrice, 0) }}
    @else
        Free
    @endif
</p>
@if($isNigerian && $usdPrice !== null && (float) $usdPrice > 0)
    <p class="ig-meta mt-1 text-[13px]">Also available for ${{ number_format((float) $usdPrice, 2) }}</p>
@endif

<div class="mt-4 space-y-2.5">
    @if ($enrolled)
        <a href="{{ $resumeSlug ? route('learn.lesson', [$course->slug, $resumeSlug]) : route('my-course', $course->slug) }}"
            class="ig-btn ig-btn-primary ig-btn-block">
            {{ $resumeSlug ? 'Continue learning' : 'Go to course' }} <span aria-hidden="true">→</span>
        </a>
        <p class="ig-meta text-[12.5px] text-center">✓ Already enrolled — in your library.</p>
    @else
        <a href="{{ route('buy', ['slug' => $course->slug, 'currency' => $displayCurrency]) }}" class="ig-btn ig-btn-primary ig-btn-block">
            {{ $price > 0 ? 'Buy this course' : 'Enrol now' }} <span aria-hidden="true">→</span>
        </a>
        <p class="ig-meta text-[12.5px] text-center">Full access · Learn at your own pace</p>
    @endif
</div>
