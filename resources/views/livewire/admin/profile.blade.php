<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-2xl mx-auto space-y-5 min-w-0">
        <header>
            <h1 class="ig-display text-[22px] sm:text-[26px]">Admin Profile</h1>
            <p class="ig-meta mt-1 text-[13px]">Your independent admin account — separate from learner and creator profiles.</p>
        </header>

        @if (session('status'))
            <div class="rounded-lg border px-4 py-3 text-[13.5px] font-semibold break-words" style="border-color: #bbf7d0; background: #f0fdf4; color: #15803d;">{{ session('status') }}</div>
        @endif

        {{-- Profile details --}}
        <form wire:submit="saveProfile" class="ig-card p-6 space-y-4 min-w-0">
            <h2 class="ig-h2 text-[16px]">Profile details</h2>
            @if (session('profile_status'))
                <div class="rounded-lg border px-4 py-3 text-[13.5px] font-semibold break-words" style="border-color: #bbf7d0; background: #f0fdf4; color: #15803d;">{{ session('profile_status') }}</div>
            @endif
            <div class="min-w-0">
                <label for="admin-profile-name" class="block text-[13px] font-bold mb-1.5" style="color: var(--ig-ink);">Full name</label>
                <input id="admin-profile-name" type="text" wire:model="name" class="w-full rounded-lg border px-3.5 py-2.5 text-[14px] bg-white break-words" style="border-color: var(--ig-line);">
                @error('name') <p class="text-[12.5px] mt-1 break-words" style="color: #dc2626;">{{ $message }}</p> @enderror
            </div>
            <div class="min-w-0">
                <label for="admin-profile-email" class="block text-[13px] font-bold mb-1.5" style="color: var(--ig-ink);">Email</label>
                <input id="admin-profile-email" type="email" wire:model="email" class="w-full rounded-lg border px-3.5 py-2.5 text-[14px] bg-white ig-break-id" style="border-color: var(--ig-line);">
                @error('email') <p class="text-[12.5px] mt-1 break-words" style="color: #dc2626;">{{ $message }}</p> @enderror
            </div>
            <div class="min-w-0">
                <label for="admin-profile-phone" class="block text-[13px] font-bold mb-1.5" style="color: var(--ig-ink);">Mobile phone</label>
                <input id="admin-profile-phone" type="tel" wire:model="phone" class="w-full rounded-lg border px-3.5 py-2.5 text-[14px] bg-white" style="border-color: var(--ig-line);">
                @error('phone') <p class="text-[12.5px] mt-1 break-words" style="color: #dc2626;">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="ig-btn ig-btn-primary" style="min-height: 42px; font-size: 13.5px;">Save profile</button>
        </form>

        {{-- Password / security --}}
        <form wire:submit="savePassword" class="ig-card p-6 space-y-4 min-w-0">
            <h2 class="ig-h2 text-[16px]">Password & security</h2>
            @if (session('password_status'))
                <div class="rounded-lg border px-4 py-3 text-[13.5px] font-semibold break-words" style="border-color: #bbf7d0; background: #f0fdf4; color: #15803d;">{{ session('password_status') }}</div>
            @endif
            <div>
                <label for="admin-current-password" class="block text-[13px] font-bold mb-1.5" style="color: var(--ig-ink);">Current password</label>
                <input id="admin-current-password" type="password" wire:model="current_password" autocomplete="current-password" class="w-full rounded-lg border px-3.5 py-2.5 text-[14px] bg-white" style="border-color: var(--ig-line);">
                @error('current_password') <p class="text-[12.5px] mt-1 break-words" style="color: #dc2626;">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="admin-new-password" class="block text-[13px] font-bold mb-1.5" style="color: var(--ig-ink);">New password</label>
                <input id="admin-new-password" type="password" wire:model="password" autocomplete="new-password" class="w-full rounded-lg border px-3.5 py-2.5 text-[14px] bg-white" style="border-color: var(--ig-line);">
                @error('password') <p class="text-[12.5px] mt-1 break-words" style="color: #dc2626;">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="admin-confirm-password" class="block text-[13px] font-bold mb-1.5" style="color: var(--ig-ink);">Confirm new password</label>
                <input id="admin-confirm-password" type="password" wire:model="password_confirmation" autocomplete="new-password" class="w-full rounded-lg border px-3.5 py-2.5 text-[14px] bg-white" style="border-color: var(--ig-line);">
            </div>
            <button type="submit" class="ig-btn ig-btn-primary" style="min-height: 42px; font-size: 13.5px;">Update password</button>
        </form>
    </div>
</div>
