@php
    $tone = $cell->content['tone'] ?? 'tip';
    $styles = [
        'tip' => ['bg' => 'rgba(245, 158, 11, 0.1)', 'border' => '#f59e0b', 'icon' => '💡'],
        'info' => ['bg' => 'rgba(37, 99, 235, 0.07)', 'border' => '#2563eb', 'icon' => 'ℹ️'],
        'warn' => ['bg' => 'rgba(220, 38, 38, 0.07)', 'border' => '#dc2626', 'icon' => '⚠️'],
    ];
    $s = $styles[$tone] ?? $styles['tip'];
@endphp
<div class="ig-callout" style="background: {{ $s['bg'] }}; border-left: 4px solid {{ $s['border'] }};">
    <span style="font-size: 20px;">{{ $s['icon'] }}</span>
    <p style="opacity: 0.9;">
        {{ $cell->content['text'] ?? '' }}
    </p>
</div>
