<x-layouts.auth :title="__('503 - Service unavailable')">
    <div class="flex flex-col gap-5 text-center">
        <h1 class="ig-display text-[24px]">503 - Service unavailable</h1>
        <p class="text-[14px] leading-relaxed" style="color: var(--ig-muted);">Crescias is temporarily unavailable. Please try again shortly.</p>
        <button type="button" onclick="location.reload()" class="ig-btn ig-btn-primary ig-btn-block">Try Again</button>
    </div>
</x-layouts.auth>
