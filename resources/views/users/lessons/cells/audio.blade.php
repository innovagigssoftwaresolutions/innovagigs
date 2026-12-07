@php
    $url = $cell->content['url'] ?? null;
    $title = $cell->content['title'] ?? '';
    $description = $cell->content['description'] ?? '';
@endphp
@if ($url)
    <figure class="ig-learning-media ig-audio-card" style="margin: 0;">
        @if ($title)
            <h2 class="ig-learning-media-title">{{ $title }}</h2>
        @else
            <h2 class="ig-learning-media-title">Listen</h2>
        @endif
        @if ($description)
            <p class="ig-learning-media-description">{{ $description }}</p>
        @endif
        <audio class="ig-audio-player" controls preload="metadata">
            <source src="{{ $url }}">
            Your browser does not support audio playback.
        </audio>
    </figure>
@endif
