<x-layouts.auth :title="__('500 - Something went wrong')">
    <div class="flex flex-col gap-5 text-center">
        <h1 class="ig-display text-[24px]">500 - Something went wrong</h1>
        <p class="text-[14px] leading-relaxed" style="color: var(--ig-muted);">We encountered an unexpected problem. Please try again shortly.</p>
        <button type="button" onclick="location.reload()" class="ig-btn ig-btn-primary ig-btn-block">Try Again</button>
        <a href="{{ route('home') }}" class="ig-btn ig-btn-ghost ig-btn-block">Go to Homepage</a>
    </div>
</x-layouts.auth>
