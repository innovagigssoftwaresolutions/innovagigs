{{-- Shimmer skeleton placeholder for content that is still loading.
     Usage: <x-preloader.skeleton :lines="3" :media="true" :title="true" />
     Props: lines (int), media (bool, 16:9 block), title (bool). --}}
@props(['lines' => 3, 'media' => false, 'title' => true])

@php
    $widths = [100, 94, 88, 96, 82];
@endphp
<div class="space-y-3" aria-hidden="true" aria-label="Loading content">
    @if ($title)
        <div class="ig-skeleton-title"></div>
    @endif
    @if ($media)
        <div class="ig-skeleton-media"></div>
    @endif
    @for ($i = 0; $i < (int) $lines; $i++)
        <div class="ig-skeleton-line" style="width: {{ $widths[$i % count($widths)] }}%;"></div>
    @endfor
</div>
