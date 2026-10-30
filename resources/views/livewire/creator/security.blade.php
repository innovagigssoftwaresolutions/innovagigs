<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-xl mx-auto space-y-5">
        <header>
            <h1 class="ig-display text-[22px] sm:text-[26px]">Security</h1>
            <p class="ig-meta mt-1 text-[13px]">Keep your creator account protected.</p>
        </header>

        @if($mustChange)
            <div class="rounded-xl border px-4 py-3.5 text-[13.5px] font-semibold" style="border-color: #fde68a; background: #fffbeb; color: #92400e;">
                You're signed in with a temporary password. Set a new password below to unlock your creator workspace.
            </div>
        @endif

        <section class="ig-card p-5 sm:p-6" aria-label="Change password">
            <h2 class="ig-h2 text-[17px]">Change password</h2>

            <form wire:submit="updatePassword" class="mt-4 space-y-4">
                <div>
                    <label for="cs-current" class="block text-[13px] font-bold mb-1.5" style="color: var(--ig-ink);">Current password</label>
                    <input id="cs-current" type="password" wire:model="current_password" autocomplete="current-password"
                        class="w-full rounded-xl border px-3.5 py-2.5 text-[14px]" style="border-color: var(--ig-line); background: #fff;">
                    @error('current_password') <p class="text-[12.5px] mt-1" style="color: #dc2626;">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="cs-new" class="block text-[13px] font-bold mb-1.5" style="color: var(--ig-ink);">New password</label>
                    <input id="cs-new" type="password" wire:model="password" autocomplete="new-password"
                        class="w-full rounded-xl border px-3.5 py-2.5 text-[14px]" style="border-color: var(--ig-line); background: #fff;">
                    @error('password') <p class="text-[12.5px] mt-1" style="color: #dc2626;">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="cs-confirm" class="block text-[13px] font-bold mb-1.5" style="color: var(--ig-ink);">Confirm new password</label>
                    <input id="cs-confirm" type="password" wire:model="password_confirmation" autocomplete="new-password"
                        class="w-full rounded-xl border px-3.5 py-2.5 text-[14px]" style="border-color: var(--ig-line); background: #fff;">
                </div>

                <button type="submit" wire:loading.attr="disabled" class="ig-btn ig-btn-primary" style="min-height: 42px; font-size: 13.5px;">
                    <span wire:loading.remove>Update password</span><span wire:loading>Updating…</span>
                </button>
            </form>
        </section>
    </div>
</div>
