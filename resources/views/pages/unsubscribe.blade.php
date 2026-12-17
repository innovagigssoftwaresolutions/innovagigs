<x-layouts.auth :title="__('Unsubscribed')">
    <div class="flex flex-col gap-5 text-center">
        <h1 class="ig-display text-[24px]">You've been unsubscribed</h1>
        <p class="text-[14px] leading-relaxed" style="color: var(--ig-muted);">
            You will no longer receive Crescias promotional email campaigns.
        </p>
        <a href="{{ route('home') }}" class="ig-btn ig-btn-primary ig-btn-block">Return to Crescias</a>
    </div>
</x-layouts.auth>
