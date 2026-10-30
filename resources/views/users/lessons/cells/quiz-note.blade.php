@php
    $title = $cell->content['title'] ?? 'Knowledge check';
@endphp
<div style="border: 1px dashed rgba(37, 99, 235, 0.4); background: rgba(37, 99, 235, 0.04); padding: 20px 24px; border-radius: 16px; display: flex; gap: 12px; align-items: center;">
    <span style="font-size: 20px;">📝</span>
    <div>
        <div style="font-weight: 700; font-size: 15px;">{{ $title }}</div>
        <div style="font-size: 13px; opacity: 0.65;">Test what you just learned before continuing.</div>
    </div>
</div>
