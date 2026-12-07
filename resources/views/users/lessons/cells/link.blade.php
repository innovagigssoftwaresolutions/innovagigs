@php
    $title = $cell->content['title'] ?? 'Open resource';
    $url = $cell->content['url'] ?? null;
    $description = $cell->content['description'] ?? '';
@endphp
@if ($url && in_array(strtolower(parse_url($url, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true))
    <article class="ig-resource-card">
        <div class="min-w-0 flex-1">
            <h3 class="ig-resource-title">{{ $title }}</h3>
            @if ($description)
                <p class="ig-resource-description">{{ $description }}</p>
            @endif
            <span class="ig-resource-host">{{ parse_url($url, PHP_URL_HOST) }}</span>
        </div>
        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer"
            class="ig-btn ig-btn-primary ig-resource-action"
            aria-label="Open {{ $title }} in a new tab">
            Open resource <span aria-hidden="true">↗</span>
        </a>
    </article>
@endif
