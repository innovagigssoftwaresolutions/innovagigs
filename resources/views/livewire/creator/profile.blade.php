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
                    <p class="ig-meta text-[12px] mt-1">To change your email address safely, use the Email Address section below.</p>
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

        {{-- Secure Email Address Change --}}
        <section class="ig-card p-5 sm:p-6 space-y-4" aria-label="Change email address">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="ig-h2 text-[17px]">Change email address</h2>
                    <p class="ig-meta text-[12.5px] mt-0.5">
                        @if ($kycApproved)
                            Your account is KYC-verified. Changing your email requires your password, an authorization code sent to your <strong>current email</strong>, and a verification code sent to your <strong>new email</strong>.
                        @else
                            Changing your email requires your current password and a 6-digit verification code sent to your <strong>new email</strong>.
                        @endif
                    </p>
                </div>
                <span class="ig-chip {{ $kycApproved ? 'is-green' : 'is-blue' }}">
                    {{ $kycApproved ? 'KYC Verified · Dual OTP' : 'Pre-KYC · New Email OTP' }}
                </span>
            </div>

            @if (session('email_change_status'))
                <div class="rounded-xl border px-4 py-3 text-[13px] font-semibold" role="status" style="border-color: #bbf7d0; background: #f0fdf4; color: #15803d;">
                    {{ session('email_change_status') }}
                </div>
            @endif
            @error('emailChange')
                <div class="rounded-xl border px-4 py-3 text-[13px]" role="alert" style="border-color: #fecaca; background: #fef2f2; color: #b91c1c;">
                    {{ $message }}
                </div>
            @enderror

            @if ($activeEmailChange && $activeEmailChange->isAwaitingOldOtp())
                <div class="rounded-xl border px-5 py-4 space-y-3" style="border-color: #bfdbfe; background: #eff6ff;">
                    <p class="text-[13.5px] font-bold" style="color: #1e40af;">Step 1 of 2: Authorize from your current email</p>
                    <p class="text-[12.5px]" style="color: #1e3a8a;">
                        Enter the 6-digit code sent to <strong>{{ $activeEmailChange->old_email }}</strong> to authorize changing your email to <strong>{{ $activeEmailChange->new_email }}</strong>.
                    </p>
                    <form wire:submit="verifyOldEmailOtp" class="flex flex-wrap items-end gap-2.5">
                        <div>
                            <label for="old-email-otp" class="block text-[12.5px] font-bold mb-1">Current email code</label>
                            <input id="old-email-otp" type="text" maxlength="6" inputmode="numeric" wire:model="oldEmailOtp" placeholder="123456"
                                class="w-40 rounded-xl border px-3.5 py-2 text-[14px] font-mono tracking-widest bg-white" style="border-color: var(--ig-line);">
                        </div>
                        <button type="submit" class="ig-btn ig-btn-primary" style="min-height: 40px; font-size: 13px;">Verify current email</button>
                        <button type="button" wire:click="resendEmailChangeOtp" class="ig-btn ig-btn-ghost" style="min-height: 40px; font-size: 13px; background: #fff;">Resend</button>
                        <button type="button" wire:click="cancelEmailChange" class="ig-btn ig-btn-ghost" style="min-height: 40px; font-size: 13px; color: #b91c1c; background: #fff;">Cancel</button>
                    </form>
                    @error('oldEmailOtp') <p class="text-[12px]" style="color: #dc2626;">{{ $message }}</p> @enderror
                </div>
            @elseif ($activeEmailChange && $activeEmailChange->isAwaitingNewOtp())
                <div class="rounded-xl border px-5 py-4 space-y-3" style="border-color: #bbf7d0; background: #f0fdf4;">
                    <p class="text-[13.5px] font-bold" style="color: #166534;">
                        {{ $activeEmailChange->requires_old_email_otp ? 'Step 2 of 2: Confirm your new email' : 'Confirm your new email' }}
                    </p>
                    <p class="text-[12.5px]" style="color: #15803d;">
                        Enter the 6-digit verification code sent to <strong>{{ $activeEmailChange->new_email }}</strong> to complete the email update.
                    </p>
                    <form wire:submit="verifyNewEmailOtp" class="flex flex-wrap items-end gap-2.5">
                        <div>
                            <label for="new-email-otp" class="block text-[12.5px] font-bold mb-1">New email code</label>
                            <input id="new-email-otp" type="text" maxlength="6" inputmode="numeric" wire:model="newEmailOtp" placeholder="123456"
                                class="w-40 rounded-xl border px-3.5 py-2 text-[14px] font-mono tracking-widest bg-white" style="border-color: var(--ig-line);">
                        </div>
                        <button type="submit" class="ig-btn ig-btn-primary" style="min-height: 40px; font-size: 13px;">Verify &amp; update email</button>
                        <button type="button" wire:click="resendEmailChangeOtp" class="ig-btn ig-btn-ghost" style="min-height: 40px; font-size: 13px; background: #fff;">Resend</button>
                        <button type="button" wire:click="cancelEmailChange" class="ig-btn ig-btn-ghost" style="min-height: 40px; font-size: 13px; color: #b91c1c; background: #fff;">Cancel</button>
                    </form>
                    @error('newEmailOtp') <p class="text-[12px]" style="color: #dc2626;">{{ $message }}</p> @enderror
                </div>
            @else
                <form wire:submit="startEmailChange" class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="chg-new-email" class="block text-[13px] font-bold mb-1">New email address</label>
                        <input id="chg-new-email" type="email" wire:model="newEmail" placeholder="you@example.com"
                            class="w-full rounded-xl border px-3.5 py-2.5 text-[14px] bg-white" style="border-color: var(--ig-line);">
                        @error('newEmail') <p class="text-[12px] mt-1" style="color: #dc2626;">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="chg-curr-pass" class="block text-[13px] font-bold mb-1">Current password</label>
                        <input id="chg-curr-pass" type="password" wire:model="currentPasswordForEmail" autocomplete="current-password"
                            class="w-full rounded-xl border px-3.5 py-2.5 text-[14px] bg-white" style="border-color: var(--ig-line);">
                        @error('currentPasswordForEmail') <p class="text-[12px] mt-1" style="color: #dc2626;">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2 flex flex-wrap items-center justify-between gap-2">
                        <button type="submit" wire:loading.attr="disabled" class="ig-btn ig-btn-primary" style="min-height: 40px; font-size: 13px;">
                            <span wire:loading.remove wire:target="startEmailChange">
                                {{ $kycApproved ? 'Send authorization code to current email' : 'Send verification code to new email' }}
                            </span>
                            <span wire:loading wire:target="startEmailChange">Sending…</span>
                        </button>
                        @if ($kycApproved)
                            <span class="ig-meta text-[12px]">Lost access to your old email? Contact support for admin-assisted recovery.</span>
                        @endif
                    </div>
                </form>
            @endif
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
