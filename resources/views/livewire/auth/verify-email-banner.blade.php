@php
    $user = auth()->user();
    $isVerified = $user?->hasVerifiedEmail() ?? false;
    $showVerifiedFlash = $isVerified && request()->boolean('verified');
    $linkSent = $this->feedback === 'verification-link-sent'
        || session('status') === 'verification-link-sent';
@endphp

<div>
    @if ($user && ! $isVerified)
        <div wire:poll.15s="check" class="w-full">
            <div role="status"
                class="mx-auto max-w-3xl rounded-2xl border px-4 py-3.5 sm:px-5"
                style="border-color: #fde68a; background: #fffbeb; color: #92400e;">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <p class="text-[13.5px] font-bold break-words">
                            Verify your email address
                        </p>
                        <p class="mt-1 text-[13px] leading-relaxed break-words" style="color: #78350f;">
                            We sent a verification link to <strong>{{ $user->email }}</strong>.
                            Confirm it to unlock course publishing and keep your account secure.
                        </p>
                        @if ($linkSent)
                            <p class="mt-2 text-[12.5px] font-semibold" style="color: #15803d;">
                                A new verification link has been sent. Check your inbox and spam folder.
                            </p>
                        @endif
                    </div>
                    <form wire:submit="resend" class="shrink-0">
                        <button type="submit"
                            class="inline-flex items-center justify-center rounded-lg border px-3.5 py-2 text-[12.5px] font-bold"
                            style="border-color: #d97706; background: #ffffff; color: #92400e;"
                            wire:loading.attr="disabled" wire:target="resend">
                            <span wire:loading.remove wire:target="resend">Resend email</span>
                            <span wire:loading wire:target="resend">Sending…</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @elseif ($showVerifiedFlash)
        <div class="w-full">
            <div role="status"
                class="mx-auto max-w-3xl rounded-2xl border px-4 py-3.5 sm:px-5 text-[13.5px] font-semibold"
                style="border-color: #bbf7d0; background: #f0fdf4; color: #15803d;">
                Your email address is verified. All account features are now unlocked.
            </div>
        </div>
    @endif
</div>
