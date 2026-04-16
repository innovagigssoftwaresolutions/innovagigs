{{-- list.blade.php --}}
<ul style="padding-left: 20px; list-style: none; margin: 0; display: flex; flex-direction: column; gap: 10px;">
    @foreach($data['items'] as $item)
        <li style="display: flex; gap: 12px; font-size: 16px; opacity: 0.8;">
            <span style="color: #2563eb; font-weight: bold;">•</span> {{ $item }}
        </li>
    @endforeach
</ul>