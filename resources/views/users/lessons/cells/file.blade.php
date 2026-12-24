@php
    $isPrivate = ($cell->content['disk'] ?? null) === 'local' && ! empty($cell->content['path']);
    $url = $isPrivate && isset($course, $lesson)
        ? route('learn.cell.download', [$course->slug, $lesson->slug, $cell->id])
        : ($cell->content['url'] ?? null);
    $name = $cell->content['display_name'] ?? $cell->content['name'] ?? 'Download file';
    $originalName = $cell->content['original_name'] ?? $cell->content['name'] ?? $name;
    $bytes = (int) ($cell->content['size'] ?? 0);
    $caption = $cell->content['caption'] ?? null;
    $extension = strtoupper(pathinfo($originalName, PATHINFO_EXTENSION));
    $size = $bytes > 0
        ? ($bytes >= 1048576 ? round($bytes / 1048576, 1) . ' MB' : round(max($bytes / 1024, 1)) . ' KB')
        : null;
@endphp
@if ($url)
    <div>
        @if ($caption)
            <p style="font-size: 15px; opacity: 0.75; margin: 0 0 12px 0;">{{ $caption }}</p>
        @endif
        <a href="{{ $url }}" download aria-label="Download {{ $name }}"
            style="display: flex; align-items: center; gap: 14px; padding: 14px 18px; border-radius: 14px; border: 1px solid var(--ig-line); text-decoration: none; color: inherit; background: var(--ig-surface); transition: all 0.2s ease;"
            onmouseover="this.style.borderColor='#2563eb'; this.style.transform='translateY(-2px)';"
            onmouseout="this.style.transform='translateY(0)';">
            <span style="display: flex; align-items: center; justify-content: center; width: 42px; height: 42px; border-radius: 12px; background: #2563eb; color: #fff; font-size: 19px; flex-shrink: 0;" aria-hidden="true">⤓</span>
            <span style="min-width: 0;">
                <span style="display: block; font-weight: 700; font-size: 15px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $name }}</span>
                <span style="display: block; font-size: 13px; opacity: 0.65;">
                    {{ $extension ?: 'File' }}@if ($size) · {{ $size }}@endif · Download
                </span>
            </span>
            <span style="margin-left: auto; font-weight: 800; font-size: 13px; color: #2563eb; flex-shrink: 0;">Download</span>
        </a>
    </div>
@endif
