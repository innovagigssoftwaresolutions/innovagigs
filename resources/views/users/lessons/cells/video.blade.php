@php
    $source = $cell->content['source'] ?? 'youtube';
    $embedUrl = $cell->content['embed_url'] ?? null;
    $url = $cell->content['url'] ?? $embedUrl;
    $caption = $cell->content['caption'] ?? null;
@endphp
<figure style="margin: 0;">
    <div style="width: 100%; max-width: 800px; margin: 0 auto;">
        <div style="position: relative; padding-top: 56.25%; background: #000; border-radius: 16px; overflow: hidden; border: 1px solid rgba(128,128,128,0.15);">
            @if ($source === 'youtube' || $source === 'vimeo')
                @if ($embedUrl)
                    <iframe src="{{ $embedUrl }}" title="Lesson video" loading="lazy"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                        allowfullscreen
                        style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: none;"></iframe>
                @endif
            @elseif($url)
                <video controls playsinline preload="metadata"
                    style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: contain;">
                    <source src="{{ $url }}">
                </video>
            @endif
        </div>
    </div>
    @if ($caption)
        <figcaption style="text-align: center; font-size: 14px; opacity: 0.6; margin-top: 10px;">
            {{ $caption }}
        </figcaption>
    @endif
</figure>
