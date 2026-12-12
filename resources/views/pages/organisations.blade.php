<x-layouts.public title="For Organisations" description="Partner with Crescias to deliver structured, practical learning for your organisation.">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 sm:py-14">
        <div class="max-w-2xl">
            <p class="ig-eyebrow text-[11px]">For schools & learning organisations</p>
            <h1 class="ig-display text-[28px] sm:text-[36px] mt-1.5">Bring your learning programmes to Crescias.</h1>
            <p class="ig-body mt-4 text-[15.5px]" style="color: var(--ig-muted);">
                Schools, academies, training centres and companies can publish courses through
                their own educators — with organisation branding carried through to certificates.
            </p>
            <div class="flex flex-wrap gap-3 mt-6">
                <a href="mailto:{{ config('mail.from.address', 'hello@example.com') }}?subject=Organisation%20registration%20on%20Crescias" class="ig-btn ig-btn-primary">Register your organisation <span aria-hidden="true">→</span></a>
                <a href="{{ route('educator') }}" class="ig-btn ig-btn-ghost">For educators</a>
            </div>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 mt-10">
            @foreach ([
                ['Organisation profile', 'A public home for your academy, school or training brand.'],
                ['Your educators', 'Associate educators with your organisation across all their courses.'],
                ['Your courses', 'Publish and manage learning content under one roof.'],
                ['Branded certificates', 'Certificates carry Crescias branding together with your organisation logo.'],
                ['Learner progress', 'Track enrolment and completion across your programmes.'],
                ['One learner account', 'Your learners use a single Crescias account everywhere.'],
            ] as [$title, $body])
                <div class="ig-card p-5">
                    <p class="font-bold text-[15px]" style="color: var(--ig-ink);">{{ $title }}</p>
                    <p class="ig-meta mt-1.5 text-[13.5px] leading-relaxed">{{ $body }}</p>
                </div>
            @endforeach
        </div>

        <div class="rounded-3xl p-6 sm:p-8 mt-8" style="background: var(--ig-green-bg); border: 1px solid var(--ig-green-line);">
            <h2 class="ig-h2 text-[20px]">Organisation → Educators → Courses → Learners</h2>
            <p class="ig-meta mt-2 text-[14px] max-w-2xl">
                Organisation registration is currently onboarding-based: tell us about your programmes
                and we will set up your organisation profile, educators and first courses with you.
            </p>
        </div>
    </div>
</x-layouts.public>
