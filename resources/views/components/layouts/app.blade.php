<x-layouts.app.header :title="$title ?? null">
    <flux:main container
        class="{{ request()->routeIs('dashboard') ? 'max-lg:px-0!' : 'max-lg:px-4!' }} max-lg:py-5! max-lg:pb-[calc(5rem+env(safe-area-inset-bottom,0px))]!">
        @auth
            <div class="px-3 pt-3 sm:px-6 sm:pt-4">
                @livewire('auth.verify-email-banner')
            </div>
        @endauth

        {{ $slot }}
    </flux:main>
</x-layouts.app.header>
