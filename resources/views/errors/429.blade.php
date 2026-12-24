<x-layouts.auth :title="__('429 - Too many requests')">
    <div class="flex flex-col gap-5 text-center">
        <h1 class="ig-display text-[24px]">429 - Too many requests</h1>
        <p class="text-[14px] leading-relaxed" style="color: var(--ig-muted);">You've made too many requests in a short time. Please wait and try again.</p>
        <a href="{{ route('home') }}" class="ig-btn ig-btn-primary ig-btn-block">Go to Homepage</a>
    </div>
</x-layouts.auth>
