<x-layouts.auth :title="__('Session expired')">
    <div class="flex flex-col gap-5 text-center">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full"
            style="background: #eff6ff; color: #1d4ed8;">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8"
                stroke="currentColor" class="h-6 w-6" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M12 6v6l4 2m6-2a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z" />
            </svg>
        </div>

        <div>
            <h1 class="ig-display text-[22px] sm:text-[24px]">Your session has expired</h1>
            <p class="mt-2 text-[13.5px] leading-relaxed" style="color: var(--ig-muted, #5d6b62);">
                For your security we sign you out after a long period of inactivity.
                Your account and saved work are safe. Please sign in again to continue.
            </p>
        </div>

        <div class="flex flex-col gap-2.5">
            <a href="{{ route('login') }}" class="ig-btn ig-btn-primary ig-btn-block" style="min-height: 44px;">
                Sign in again
            </a>
            <a href="{{ url()->previous() }}" class="text-[13px] font-semibold hover:underline"
                style="color: var(--ig-learn, #2563eb);">
                Go back to the previous page
            </a>
        </div>

        <p class="text-[12.5px]" style="color: var(--ig-muted, #5d6b62);">
            Educators can sign in at
            <a href="{{ route('creator.login') }}" class="font-semibold hover:underline">the creator login</a>;
            administrators at
            <a href="{{ route('admin.login') }}" class="font-semibold hover:underline">the admin login</a>.
        </p>
    </div>
</x-layouts.auth>
