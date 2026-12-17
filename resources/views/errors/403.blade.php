<x-layouts.auth :title="__('403 - Access denied')">
    <div class="flex flex-col gap-5 text-center">
        <h1 class="ig-display text-[24px]">403 - Access denied</h1>
        <p class="text-[14px] leading-relaxed" style="color: var(--ig-muted);">You don't have permission to access this page.</p>
        <div class="flex flex-col gap-2.5">
            <a href="{{ auth()->check() ? (auth()->user()->isAdmin() ? route('admin.dashboard') : (auth()->user()->isCreator() ? route('creator.dashboard') : route('dashboard'))) : route('home') }}" class="ig-btn ig-btn-primary ig-btn-block">Go to Dashboard</a>
            <button type="button" onclick="history.length > 1 ? history.back() : (window.location.href='{{ route('home') }}')" class="ig-btn ig-btn-ghost ig-btn-block">Return to Previous Page</button>
        </div>
    </div>
</x-layouts.auth>
