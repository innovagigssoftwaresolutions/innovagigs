<x-layouts.app :title="__('My Learning')">
    @php $firstName = explode(' ', trim(auth()->user()->name))[0] ?? auth()->user()->name; @endphp

    <div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
        <div class="max-w-7xl mx-auto space-y-5">
            {{-- Welcome header --}}
            <header>
                <h1 class="ig-display text-[22px] sm:text-[26px]">
                    Welcome back, {{ $firstName }}.
                </h1>
                <p class="ig-meta mt-1 text-[13px]">Pick up where you left off.</p>
            </header>

            <livewire:users.dashboard.my-courses />
        </div>
    </div>
</x-layouts.app>
