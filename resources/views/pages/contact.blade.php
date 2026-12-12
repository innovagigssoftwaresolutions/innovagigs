@php
    $supportEmail = config('crescias.support_email');
    $social = config('crescias.social', []);
@endphp

<x-layouts.public
    title="Contact & Support"
    description="Get help with your Crescias account, courses or educator application. Contact the Crescias support team."
    :canonical="\App\Support\Seo::url('/contact')"
>
    <div class="max-w-3xl mx-auto px-4 sm:px-6 py-10 sm:py-14">
        <p class="ig-eyebrow text-[11px]">Help centre</p>
        <h1 class="ig-display text-[28px] sm:text-[34px] mt-1.5">Contact &amp; support.</h1>
        <p class="ig-body mt-3 text-[15px]" style="color: var(--ig-muted);">
            We are here to help with your account, course access, payments and educator applications.
            Choose the option that fits your question.
        </p>

        <div class="grid gap-4 sm:grid-cols-2 mt-8">
            <section class="ig-card p-5 sm:p-6" aria-label="Account and learning support">
                <h2 class="ig-h2 text-[17px]">Account &amp; learning</h2>
                <p class="ig-meta mt-2 text-[13.5px] leading-relaxed">
                    Trouble signing in, resetting your password, accessing a course or tracking your progress?
                </p>
                <ul class="mt-4 space-y-2 text-[13.5px] font-semibold">
                    <li><a class="hover:underline" style="color: var(--ig-learn);" href="{{ route('faq') }}">Read the FAQ</a></li>
                    @if ($supportEmail)
                        <li><a class="hover:underline break-all" style="color: var(--ig-learn);" href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a></li>
                    @endif
                </ul>
            </section>

            <section class="ig-card p-5 sm:p-6" aria-label="Educator support">
                <h2 class="ig-h2 text-[17px]">Educator support</h2>
                <p class="ig-meta mt-2 text-[13.5px] leading-relaxed">
                    Questions about applications, course moderation, payouts or your creator workspace?
                </p>
                <ul class="mt-4 space-y-2 text-[13.5px] font-semibold">
                    <li><a class="hover:underline" style="color: var(--ig-learn);" href="{{ route('educator') }}">Become an educator</a></li>
                    <li><a class="hover:underline" style="color: var(--ig-learn);" href="{{ route('creator.guide') }}">Creator guide</a></li>
                </ul>
            </section>
        </div>

        <section class="ig-card p-5 sm:p-6 mt-4" aria-label="Follow Crescias">
            <h2 class="ig-h2 text-[17px]">Follow Crescias</h2>
            <p class="ig-meta mt-2 text-[13.5px]">Product updates, learning tips and creator stories.</p>
            <div class="flex flex-wrap gap-3 mt-4 text-[13.5px] font-bold">
                <a class="ig-btn ig-btn-ghost" style="min-height: 38px;" href="{{ $social['x'] ?? '#' }}" target="_blank" rel="noopener noreferrer">X</a>
                <a class="ig-btn ig-btn-ghost" style="min-height: 38px;" href="{{ $social['linkedin'] ?? '#' }}" target="_blank" rel="noopener noreferrer">LinkedIn</a>
                <a class="ig-btn ig-btn-ghost" style="min-height: 38px;" href="{{ $social['instagram'] ?? '#' }}" target="_blank" rel="noopener noreferrer">Instagram</a>
            </div>
        </section>

        <p class="ig-meta mt-8 text-[12.5px]">
            Official website:
            <a class="hover:underline font-semibold" style="color: var(--ig-learn);" href="https://crescias.com">crescias.com</a>
        </p>
    </div>
</x-layouts.public>
