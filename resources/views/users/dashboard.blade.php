<x-layouts.app :title="__('My Learning')">
    @php $firstName = explode(' ', trim(auth()->user()->name))[0] ?? auth()->user()->name; @endphp

    <div class="ig-page ig-no-overflow ig-student-dashboard sm:rounded-3xl sm:px-5 sm:py-6">
        <div class="max-w-7xl mx-auto min-w-0 space-y-5">
            {{-- Welcome header --}}
            <header>
                <h1 class="ig-display text-[21px] sm:text-[26px]">
                    Welcome back, {{ $firstName }}.
                </h1>
                <p class="ig-meta mt-1 text-[13px]">Pick up where you left off.</p>
            </header>

            <livewire:users.dashboard.my-courses />
        </div>
    </div>
</x-layouts.app>
