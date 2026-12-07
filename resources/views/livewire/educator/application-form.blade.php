<div>
    @if($submitted)
        <div class="ig-card p-6 sm:p-8 text-center" style="border-color: #bbf7d0;">
            <div class="mx-auto w-11 h-11 rounded-full flex items-center justify-center font-extrabold text-[18px]" style="background: #dcfce7; color: #15803d;">✓</div>
            <h2 class="font-extrabold text-[20px] mt-3" style="color: var(--ig-ink);">Application received</h2>
            <p class="ig-body mt-2 text-[14.5px]" style="color: var(--ig-muted);">
                Thanks — your details are being reviewed. Please wait for approval;
                you will receive another email if your application is approved.
            </p>
            <a href="{{ route('home') }}" class="ig-btn ig-btn-ghost mt-5">Back to home</a>
        </div>
    @else
        <form wire:submit="submit" class="ig-card p-6 sm:p-8">
            <div class="space-y-4">
                <div>
                    <label for="edu-name" class="block text-[13px] font-bold mb-1.5" style="color: var(--ig-ink);">Full Name</label>
                    <input id="edu-name" type="text" wire:model="name" placeholder="e.g. Adaeze Okafor"
                        class="w-full rounded-lg border px-3.5 py-2.5 text-[14px]" style="border-color: var(--ig-line); background: #fff;">
                    @error('name') <p class="text-[12.5px] mt-1" style="color: #dc2626;">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="edu-email" class="block text-[13px] font-bold mb-1.5" style="color: var(--ig-ink);">Email Address</label>
                    <input id="edu-email" type="email" wire:model="email" placeholder="you@example.com"
                        class="w-full rounded-lg border px-3.5 py-2.5 text-[14px]" style="border-color: var(--ig-line); background: #fff;">
                    @error('email') <p class="text-[12.5px] mt-1" style="color: #dc2626;">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="edu-phone" class="block text-[13px] font-bold mb-1.5" style="color: var(--ig-ink);">Mobile Phone</label>
                    <input id="edu-phone" type="tel" wire:model="phone" placeholder="e.g. +234 801 234 5678"
                        class="w-full rounded-lg border px-3.5 py-2.5 text-[14px]" style="border-color: var(--ig-line); background: #fff;">
                    @error('phone') <p class="text-[12.5px] mt-1" style="color: #dc2626;">{{ $message }}</p> @enderror
                </div>
            </div>

            <button type="submit" wire:loading.attr="disabled" class="ig-btn ig-btn-primary ig-btn-block mt-6" style="min-height: 46px;">
                <span wire:loading.remove>Apply to Become an Educator</span>
                <span wire:loading>Submitting…</span>
            </button>
            <p class="ig-meta text-[12.5px] mt-3 text-center">We review every application by hand. No profile setup needed yet.</p>
        </form>
    @endif
</div>
