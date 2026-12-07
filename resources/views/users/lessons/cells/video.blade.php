@php
    $provider = $cell->content['provider'] ?? 'external';
    $source = $cell->content['source'] ?? 'youtube';
    $embedUrl = $cell->content['embed_url'] ?? null;
    $url = $cell->content['url'] ?? $embedUrl;
    $title = $cell->content['title'] ?? null;
    $description = $cell->content['description'] ?? $cell->content['caption'] ?? null;
    $videoStatus = $cell->content['status'] ?? 'not_uploaded';

    // Uploaded videos are resolved server-side; the provider itself is never
    // surfaced to educators or learners.
    $uploadedEmbedUrl = $uploadedEmbedUrl ?? null;
    if (! $uploadedEmbedUrl
        && in_array($provider, ['bunny_stream', 'crescias_upload'], true)
        && $videoStatus === 'ready'
        && ! empty($cell->content['video_id'])
        && ! empty($cell->content['library_id'])) {
        try {
            $uploadedEmbedUrl = app(\App\Services\BunnyStreamService::class)
                ->embedUrl((string) $cell->content['library_id'], (string) $cell->content['video_id']);
        } catch (\RuntimeException) {
            $videoStatus = 'unavailable';
        }
    }
@endphp
<figure class="ig-learning-media" style="margin: 0;">
    @if ($title)
        <h2 class="ig-learning-media-title">{{ $title }}</h2>
    @endif
    @if ($description)
        <p class="ig-learning-media-description">{{ $description }}</p>
    @endif
    @if (in_array($provider, ['bunny_stream', 'crescias_upload'], true))
        @if ($uploadedEmbedUrl)
            <div class="ig-video-frame">
                <iframe src="{{ $uploadedEmbedUrl }}" title="{{ $title ?: 'Lesson video' }}" loading="lazy"
                    referrerpolicy="strict-origin-when-cross-origin"
                    allow="autoplay; encrypted-media; picture-in-picture; fullscreen"
                    allowfullscreen></iframe>
            </div>
        @else
            @php
                $statusMessage = match ($videoStatus) {
                    'created', 'upload_failed' => 'This video is waiting for its upload to finish.',
                    'uploaded', 'processing' => 'This video is still being prepared and will be available soon.',
                    'error' => 'This video could not be prepared. Please contact the educator.',
                    'not_uploaded' => 'The educator is preparing this video.',
                    default => 'This video is temporarily unavailable.',
                };
            @endphp
            <p class="ig-video-status" role="status">{{ $statusMessage }}</p>
        @endif
    @elseif ($url)
        <div class="ig-video-frame">
            @if ($source === 'youtube' || $source === 'vimeo')
                @if ($embedUrl)
                    <iframe src="{{ $embedUrl }}" title="{{ $title ?: 'Lesson video' }}" loading="lazy"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                        allowfullscreen></iframe>
                @endif
            @elseif($url)
                <video controls playsinline preload="metadata">
                    <source src="{{ $url }}">
                </video>
            @endif
        </div>
    @endif
</figure>
