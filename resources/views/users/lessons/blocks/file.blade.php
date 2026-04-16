@if(is_array($data))
<div style="display: flex; flex-direction: column; gap: 32px;">
    <h2 class="text-gray-900 dark:text-white" style="font-size: 20px; font-weight: 800; margin: 0;">Resources &
        Attachments</h2>

    @foreach($data as $block)
    {{-- IMAGES STRIP --}}
    @if($block['type'] === 'images')
    <div style="position: relative;"> {{-- Crucial: Makes buttons stay inside this block --}}
        <h3
            style="font-size: 14px; font-weight: 700; text-transform: uppercase; opacity: 0.5; letter-spacing: 1px; margin-bottom: 16px;">
            Gallery
        </h3>

        <div style="position: relative; group">
            {{-- LEFT BUTTON --}}
            <button
                onclick="this.parentElement.querySelector('.image-strip').scrollBy({ left: -300, behavior: 'smooth' })"
                style="position: absolute; left: -10px; top: 50%; transform: translateY(-50%); z-index: 10; width: 40px; height: 40px; border-radius: 50%; background: gray; border: 1px solid rgba(128,128,128,0.2); box-shadow: 0 4px 12px rgba(0,0,0,0.1); cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.2s ease;"
                onmouseover="this.style.background='#2563eb'; this.style.color='white';"
                onmouseout="this.style.background='white'; this.style.color='black';">
                <span style="font-size: 14px;">◀</span>
            </button>

            {{-- THE STRIP (Added class 'image-strip') --}}
            <div class="image-strip"
                style="display: flex; gap: 16px; overflow-x: auto; padding: 10px 5px; scrollbar-width: none; -ms-overflow-style: none;">
                @foreach($block['files'] as $file)
                <a href="{{ $file['url'] }}" target="_blank"
                    style="flex: 0 0 280px; height: 180px; border-radius: 16px; overflow: hidden; border: 1px solid rgba(128,128,128,0.2); transition: transform 0.3s ease; box-shadow: 0 4px 10px rgba(0,0,0,0.05);"
                    onmouseover="this.style.transform='scale(1.02)'" onmouseout="this.style.transform='scale(1)'">
                    <img src="{{ $file['url'] }}" style="width: 100%; height: 100%; object-fit: cover;">
                </a>
                @endforeach
            </div>

            {{-- RIGHT BUTTON --}}
            <button
                onclick="this.parentElement.querySelector('.image-strip').scrollBy({ left: 300, behavior: 'smooth' })"
                style="position: absolute; right: -10px; top: 50%; transform: translateY(-50%); z-index: 10; width: 40px; height: 40px; border-radius: 50%; background: gray; border: 1px solid rgba(128,128,128,0.2); box-shadow: 0 4px 12px rgba(0,0,0,0.1); cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.2s ease;"
                onmouseover="this.style.background='#2563eb'; this.style.color='white';"
                onmouseout="this.style.background='white'; this.style.color='black';">
                <span style="font-size: 14px;">▶</span>
            </button>
        </div>
    </div>

    <style>
        .image-strip::-webkit-scrollbar {
            display: none;
        }
    </style>
    @endif

    {{-- LINKS --}}
    @if($block['type'] === 'links')
    <div>
        <h3
            style="font-size: 14px; font-weight: 700; text-transform: uppercase; opacity: 0.5; letter-spacing: 1px; margin-bottom: 16px;">
            Useful Links
        </h3>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 12px;">
            @foreach($block['items'] as $link)
            <a href="{{ $link['url'] }}" target="_blank" class="bg-gray-50/50 dark:bg-zinc-800/50"
                style="display: flex; align-items: center; justify-content: space-between; padding: 10px; border-radius: 14px; border: 1px solid rgba(128,128,128,0.2); text-decoration: none; color: inherit; transition: all 0.2s ease;"
                onmouseover="this.style.borderColor='#2563eb'; this.style.transform='translateY(-2px)';"
                onmouseout="this.style.borderColor='rgba(128,128,128,0.2)'; this.style.transform='translateY(0)';">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <span style="font-size: 18px;">🔗</span>
                    <span style="font-weight: 600; font-size: 14px;">{{ $link['title'] ?? 'Visit link' }}</span>
                </div>
                <span style="opacity: 0.4;">→</span>
            </a>
            @endforeach
        </div>
    </div>
    @endif
    @endforeach
</div>
@endif