<x-layouts.auth>
    <div class="mt-4 flex flex-col gap-6">
        <div class="text-center">
            <h1 class="ig-display text-[22px] sm:text-[24px]">Verify your email address</h1>
            <p class="mt-2 text-[13.5px] leading-relaxed" style="color: var(--ig-muted, #5d6b62);">
                We sent a verification link to
                <strong class="break-all">{{ auth()->user()?->email }}</strong>.
                Open the link on this device to confirm your account.
            </p>
        </div>

        @if (session('status') == 'verification-link-sent')
            <div class="rounded-xl border px-4 py-3 text-center text-[13px] font-semibold"
                style="border-color: #bbf7d0; background: #f0fdf4; color: #15803d;">
                {{ __('A new verification link has been sent to the email address you provided during registration.') }}
            </div>
        @endif

        <div class="flex flex-col items-center justify-between space-y-3">
            <form method="POST" action="{{ route('verification.send') }}" class="w-full">
                @csrf
                <flux:button type="submit" variant="primary" class="w-full">
                    {{ __('Resend verification email') }}
                </flux:button>
            </form>

            <a href="{{ route('dashboard') }}" class="text-[13px] font-semibold hover:underline"
                style="color: var(--ig-learn, #2563eb);">
                {{ __('Continue to my dashboard') }}
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <flux:button variant="ghost" type="submit" class="text-sm cursor-pointer" data-test="logout-button">
                    {{ __('Log out') }}
                </flux:button>
            </form>
        </div>
    </div>
</x-layouts.auth>
