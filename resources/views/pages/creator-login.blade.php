<x-layouts.public title="Creator Login" description="Sign in to your Crescias creator workspace to build and manage your courses." robots="noindex, nofollow">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 sm:py-14">
        <div class="max-w-md mx-auto">
            <div class="flex items-center gap-2.5 justify-center">
                <img src="{{ asset('assets/logos/favicon.png') }}" alt="" class="w-9 h-9 object-contain">
                <span class="font-extrabold tracking-tight text-[18px]" style="color: var(--ig-ink);">Crescias</span>
            </div>
            <h1 class="font-extrabold text-[26px] text-center mt-4" style="color: var(--ig-ink);">Creator Login</h1>
            <p class="text-center text-[14px] mt-1.5" style="color: var(--ig-muted);">Sign in to create and manage your courses.</p>

            <div class="mt-6">
                <livewire:creator.auth.creator-login />
            </div>

            <p class="text-center text-[13px] mt-5" style="color: var(--ig-muted);">
                Not an educator yet? <a href="{{ route('educator.register') }}" class="font-bold hover:underline" style="color: var(--ig-blue, #2563eb);">Apply here</a>
            </p>
        </div>
    </div>
</x-layouts.public>
