<x-layouts.auth :title="__('404 - Page not found')">
    <div class="flex flex-col gap-5 text-center">
        <h1 class="ig-display text-[24px]">404 - Page not found</h1>
        <p class="text-[14px] leading-relaxed" style="color: var(--ig-muted);">The page you're looking for may have moved or no longer exists.</p>
        <div class="flex flex-col gap-2.5">
            <a href="{{ route('courses') }}" class="ig-btn ig-btn-primary ig-btn-block">Explore Courses</a>
            <a href="{{ route('home') }}" class="ig-btn ig-btn-ghost ig-btn-block">Go to Homepage</a>
        </div>
    </div>
</x-layouts.auth>
