@php
    $url = $cell->content['url'] ?? null;
    $caption = $cell->content['caption'] ?? null;
    $alt = $cell->content['alt'] ?? $caption ?? 'Lesson image';
@endphp
@if ($url)
    <figure style="margin: 0;">
        <img src="{{ $url }}" alt="{{ $alt }}" loading="lazy"
            style="width: 100%; height: auto; border-radius: 16px; border: 1px solid rgba(128,128,128,0.15);">
        @if ($caption)
            <figcaption style="text-align: center; font-size: 14px; opacity: 0.6; margin-top: 10px;">
                {{ $caption }}
            </figcaption>
        @endif
    </figure>
@endif
