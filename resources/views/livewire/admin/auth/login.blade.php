<div>
    <form wire:submit="login" class="ig-card p-6 sm:p-7">
        <div class="space-y-4">
            <div class="min-w-0">
                <label for="admin-email" class="block text-[13px] font-bold mb-1.5" style="color: var(--ig-ink);">Email address</label>
                <input id="admin-email" type="email" wire:model="email" autocomplete="email" placeholder="you@example.com"
                    class="w-full rounded-lg border px-3.5 py-2.5 text-[14px] ig-break-id" style="border-color: var(--ig-line); background: #fff;">
                @error('email') <p class="text-[12.5px] mt-1 break-words" style="color: #dc2626;">{{ $message }}</p> @enderror
            </div>
            <div class="min-w-0">
                <div class="flex items-center justify-between mb-1.5">
                    <label for="admin-password" class="block text-[13px] font-bold" style="color: var(--ig-ink);">Password</label>
                    <a href="{{ route('password.request', \App\Support\AccountContext::params(\App\Support\AccountContext::ADMIN)) }}" class="text-[12.5px] font-bold hover:underline" style="color: var(--ig-blue, #2563eb);">Forgot password?</a>
                </div>
                <input id="admin-password" type="password" wire:model="password" autocomplete="current-password" placeholder="••••••••"
                    class="w-full rounded-lg border px-3.5 py-2.5 text-[14px]" style="border-color: var(--ig-line); background: #fff;">
                @error('password') <p class="text-[12.5px] mt-1 break-words" style="color: #dc2626;">{{ $message }}</p> @enderror
            </div>
            <label class="flex items-center gap-2 text-[13.5px]" style="color: var(--ig-muted);">
                <input type="checkbox" wire:model="remember" class="rounded"> Remember me
            </label>
        </div>
        <button type="submit" wire:loading.attr="disabled" class="ig-btn ig-btn-primary ig-btn-block mt-5" style="min-height: 44px;">
            <span wire:loading.remove>Sign in</span><span wire:loading>Signing in…</span>
        </button>
    </form>
</div>
