<x-layouts.public title="Admin Login">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 sm:py-14">
        <div class="max-w-md mx-auto min-w-0">
            <div class="flex items-center gap-2.5 justify-center">
                <img src="{{ asset('assets/logos/favicon.png') }}" alt="" class="w-9 h-9 object-contain">
                <span class="font-extrabold tracking-tight text-[18px]" style="color: var(--ig-ink);">Innovagigs</span>
            </div>
            <h1 class="font-extrabold text-[26px] text-center mt-4" style="color: var(--ig-ink);">Admin Login</h1>
            <p class="text-center text-[14px] mt-1.5" style="color: var(--ig-muted);">Sign in to manage the platform.</p>

            <div class="mt-6">
                <livewire:admin.auth.admin-login />
            </div>
        </div>
    </div>
</x-layouts.public>
