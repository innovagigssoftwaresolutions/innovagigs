<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-2xl mx-auto space-y-5 min-w-0">
        <a href="{{ route('admin.administrators.index') }}" class="ig-meta font-bold hover:underline text-[13px]" wire:navigate>← All administrators</a>

        <header>
            <h1 class="ig-display text-[22px] sm:text-[26px]">Create Admin</h1>
            <p class="ig-meta mt-1 text-[13px]">A secure temporary password is generated and emailed. It is only ever stored as a hash.</p>
        </header>

        <form wire:submit="save" class="ig-card p-6 space-y-4 min-w-0">
            <div class="min-w-0">
                <label for="admin-name" class="block text-[13px] font-bold mb-1.5" style="color: var(--ig-ink);">Full name</label>
                <input id="admin-name" type="text" wire:model="name" autocomplete="name" placeholder="Adaeze Obi"
                    class="w-full rounded-lg border px-3.5 py-2.5 text-[14px] bg-white break-words" style="border-color: var(--ig-line);">
                @error('name') <p class="text-[12.5px] mt-1 break-words" style="color: #dc2626;">{{ $message }}</p> @enderror
            </div>
            <div class="min-w-0">
                <label for="admin-email" class="block text-[13px] font-bold mb-1.5" style="color: var(--ig-ink);">Email</label>
                <input id="admin-email" type="email" wire:model="email" autocomplete="email" placeholder="admin@example.com"
                    class="w-full rounded-lg border px-3.5 py-2.5 text-[14px] bg-white ig-break-id" style="border-color: var(--ig-line);">
                @error('email') <p class="text-[12.5px] mt-1 break-words" style="color: #dc2626;">{{ $message }}</p> @enderror
            </div>
            <div class="min-w-0">
                <label for="admin-phone" class="block text-[13px] font-bold mb-1.5" style="color: var(--ig-ink);">Mobile phone</label>
                <input id="admin-phone" type="tel" wire:model="phone" autocomplete="tel" placeholder="+234 …"
                    class="w-full rounded-lg border px-3.5 py-2.5 text-[14px] bg-white" style="border-color: var(--ig-line);">
                @error('phone') <p class="text-[12.5px] mt-1 break-words" style="color: #dc2626;">{{ $message }}</p> @enderror
            </div>
            <button type="submit" wire:loading.attr="disabled" class="ig-btn ig-btn-primary" style="min-height: 44px;">
                <span wire:loading.remove>Create admin & send credentials</span><span wire:loading>Creating…</span>
            </button>
        </form>
    </div>
</div>
