@props(['icon' => '●', 'value' => '0', 'label' => ''])

<div class="ig-card ig-stat">
    <span class="ig-stat-ic" aria-hidden="true">{{ $icon }}</span>
    <span class="min-w-0">
        <span class="ig-stat-num block truncate" title="{{ is_numeric($value) ? \App\Support\NumberFormat::full($value) : $value }}">{{ $value }}</span>
        <span class="ig-stat-label block">{{ $label }}</span>
    </span>
</div>
