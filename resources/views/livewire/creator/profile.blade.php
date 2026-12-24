<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-3xl mx-auto space-y-5">
        <header>
            <h1 class="ig-display text-[22px] sm:text-[26px]">Creator Profile</h1>
            <p class="ig-meta mt-1 text-[13px]">How learners and the marketplace see you as an educator.</p>
        </header>

        <section class="ig-card p-5 sm:p-6" aria-label="Profile information">
            <h2 class="ig-h2 text-[17px]">Profile information</h2>

            <div class="flex items-center gap-4 mt-4">
                @if($profile->avatar)
                    <img src="{{ $profile->avatar }}" alt="Creator avatar" class="w-16 h-16 rounded-2xl object-cover">
                @else
                    <span class="w-16 h-16 rounded-2xl flex items-center justify-center text-[20px] font-extrabold" style="background: #dbeafe; color: #1d4ed8;">
                        {{ auth()->user()->initials() }}
                    </span>
                @endif
                <div class="min-w-0">
                    <p class="font-bold text-[15px] truncate">{{ auth()->user()->name }}</p>
                    <p class="ig-meta text-[12.5px] truncate">{{ auth()->user()->email }}</p>
                    <label class="ig-btn ig-btn-ghost mt-2 cursor-pointer" style="min-height: 34px; padding: 5px 14px; font-size: 12.5px;">Change photo
                        <input type="file" wire:model="avatarUpload" accept="image/*" class="hidden">
                    </label>
                </div>
            </div>
            @error('avatarUpload') <p class="text-[12.5px] mt-2" style="color: #dc2626;">{{ $message }}</p> @enderror

            <form wire:submit="save" class="mt-5 space-y-4">
                <div>
                    <label for="cp-name" class="block text-[13px] font-bold mb-1.5" style="color: var(--ig-ink);">Full name</label>
                    <input id="cp-name" type="text" wire:model="name"
                        class="w-full rounded-xl border px-3.5 py-2.5 text-[14px]" style="border-color: var(--ig-line); background: #fff;">
                    @error('name') <p class="text-[12.5px] mt-1" style="color: #dc2626;">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-[13px] font-bold mb-1.5" style="color: var(--ig-ink);">Email address</label>
                    <input type="email" value="{{ auth()->user()->email }}" disabled
                        class="w-full rounded-xl border px-3.5 py-2.5 text-[14px]" style="border-color: var(--ig-line); background: #f8fafc; color: var(--ig-muted);">
                    <p class="ig-meta text-[12px] mt-1">Email is tied to your educator account and cannot be changed here.</p>
                </div>

                <div>
                    <label for="cp-country" class="block text-[13px] font-bold mb-1.5" style="color: var(--ig-ink);">Country</label>
                    <select id="cp-country" wire:model="country" @disabled($countryLocked)
                        class="w-full rounded-xl border px-3.5 py-2.5 text-[14px]"
                        style="border-color: var(--ig-line); background: {{ $countryLocked ? '#f8fafc' : '#fff' }}; color: {{ $countryLocked ? 'var(--ig-muted)' : 'inherit' }};">
                        @foreach ($countries as $code => $info)
                            <option value="{{ $code }}">{{ $info['name'] }} ({{ $code }})</option>
                        @endforeach
                    </select>
                    <p class="ig-meta text-[12px] mt-1">
                        @if ($countryLocked)
                            Verified and locked via Bachs KYC. <a href="{{ route('creator.kyc') }}" class="underline font-semibold" style="color: var(--ig-learn);">Request a country change</a> if you relocated.
                        @else
                            Your country is synchronized with <a href="{{ route('creator.kyc') }}" class="underline font-semibold" style="color: var(--ig-learn);">Identity Verification (KYC)</a> and determines your available wallets, pricing currencies, and payout routes.
                        @endif
                    </p>
                    @error('country') <p class="text-[12.5px] mt-1" style="color: #dc2626;">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="cp-phone" class="block text-[13px] font-bold mb-1.5" style="color: var(--ig-ink);">Mobile phone</label>
                    <input id="cp-phone" type="tel" wire:model="phone" placeholder="+234 801 234 5678"
                        class="w-full rounded-xl border px-3.5 py-2.5 text-[14px]" style="border-color: var(--ig-line); background: #fff;">
                    @error('phone') <p class="text-[12.5px] mt-1" style="color: #dc2626;">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="cp-bio" class="block text-[13px] font-bold mb-1.5" style="color: var(--ig-ink);">Bio</label>
                    <textarea id="cp-bio" wire:model="bio" rows="3" placeholder="A short public bio shown next to your courses."
                        class="w-full rounded-xl border px-3.5 py-2.5 text-[14px]" style="border-color: var(--ig-line); background: #fff;"></textarea>
                    @error('bio') <p class="text-[12.5px] mt-1" style="color: #dc2626;">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center gap-3 pt-1">
                    <button type="submit" wire:loading.attr="disabled" class="ig-btn ig-btn-primary" style="min-height: 42px; font-size: 13.5px;">
                        <span wire:loading.remove>Save changes</span><span wire:loading>Saving…</span>
                    </button>
                    @if(session('status'))
                        <span class="text-[13px] font-bold" style="color: #15803d;">{{ session('status') }}</span>
                    @endif
                </div>
            </form>
        </section>

        <section class="ig-card p-5 sm:p-6" aria-label="Security">
            <h2 class="ig-h2 text-[17px]">Security</h2>
            <div class="flex flex-wrap items-center justify-between gap-3 mt-3">
                <div>
                    <p class="font-bold text-[14px]">Password</p>
                    <p class="ig-meta text-[12.5px]">Use a long, unique password to protect your courses and earnings.</p>
                </div>
                <a href="{{ route('creator.security') }}" class="ig-btn ig-btn-ghost" style="min-height: 40px; font-size: 13px;">Change password</a>
            </div>
        </section>
    </div>
</div>
