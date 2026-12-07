@php
    $url = $cell->content['url'] ?? null;
    $caption = $cell->content['caption'] ?? null;
    $alt = $cell->content['alt'] ?? $caption ?? 'Lesson image';
@endphp
@if ($url)
    <figure style="margin: 0;">
        <img src="{{ $url }}" alt="{{ $alt }}" loading="lazy"
            style="display:block; width: 100%; max-width: 100%; height: auto; border-radius: 12px;">
        @if ($caption)
            <figcaption class="ig-learning-media-description" style="text-align: center; margin: 8px 0 0;">
                {{ $caption }}
            </figcaption>
        @endif
    </figure>
@endif
