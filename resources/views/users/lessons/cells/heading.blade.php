@php
    $text = $cell->content['text'] ?? '';
    $level = (int) ($cell->content['level'] ?? 2);
    $level = in_array($level, [1, 2, 3]) ? $level : 2;
    $tag = 'h' . $level;
@endphp
<{{ $tag }} @if (!empty($cell->id ?? null)) id="lesson-cell-{{ $cell->id }}" @endif class="text-gray-900" style="{{ $level === 1 ? 'font-size: clamp(22px, 2.6vw, 26px); font-weight: 800; letter-spacing: -0.02em;' : ($level === 2 ? 'font-size: clamp(19px, 2.2vw, 21px); font-weight: 800; letter-spacing: -0.01em;' : 'font-size: 17px; font-weight: 700;') }} margin: 0; scroll-margin-top: 90px;">
    {{ $text }}
</{{ $tag }}>
