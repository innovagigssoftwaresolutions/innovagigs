<x-layouts.public title="Why Choose Us" description="Why learners and educators choose Crescias for practical, expert-led online courses.">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 sm:py-14">
        <div class="grid lg:grid-cols-[1.2fr_1fr] gap-8 lg:gap-12 items-start">
            <div>
                <p class="ig-eyebrow text-[11px]">Why Crescias</p>
                <h1 class="ig-display text-[28px] sm:text-[36px] mt-1.5">Learning with structure, not just videos.</h1>
                <p class="ig-body mt-4 text-[15.5px]" style="color: var(--ig-muted);">
                    Crescias is a learning marketplace where educators and learning organisations publish
                    structured, practical courses — and learners study them at their own pace.
                </p>
                <div class="flex flex-wrap gap-3 mt-6">
                    <a href="{{ route('courses') }}" class="ig-btn ig-btn-primary">Explore courses <span aria-hidden="true">→</span></a>
                    <a href="{{ route('faq') }}" class="ig-btn ig-btn-ghost">Read the FAQ</a>
                </div>
            </div>
            <div class="ig-card p-6 sm:p-7">
                <h2 class="ig-h2 text-[19px]">How it works</h2>
                <ol class="mt-4 space-y-3 text-[14px] leading-relaxed" style="color: var(--ig-muted);">
                    <li><strong style="color: var(--ig-ink);">1. Find a course</strong> — browse the marketplace by topic, level or educator.</li>
                    <li><strong style="color: var(--ig-ink);">2. Enrol</strong> — free courses start instantly; paid checkout is coming soon.</li>
                    <li><strong style="color: var(--ig-ink);">3. Learn &amp; earn</strong> — track progress lesson by lesson and get certified.</li>
                </ol>
            </div>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 mt-10">
            @foreach ([
                ['Structured learning', 'Every course is organised into modules and bite-sized lessons with a clear order — always know what comes next.'],
                ['Educator-led courses', 'Courses are created and taught by real educators. See exactly who teaches what before you enrol.'],
                ['Practical content', 'Lessons mix explanation with video, code, images, downloads and short knowledge checks.'],
                ['Progress tracking', 'Completed lessons, course progress and certificates in one learner dashboard.'],
                ['Learn at your pace', 'Start any time, revisit any lesson, and pick up exactly where you left off.'],
                ['Organisations welcome', 'Schools, academies and training companies can bring their educators and programmes onto one platform.'],
            ] as [$title, $body])
                <div class="ig-card p-5">
                    <p class="font-bold text-[15px]" style="color: var(--ig-ink);">{{ $title }}</p>
                    <p class="ig-meta mt-1.5 text-[13.5px] leading-relaxed">{{ $body }}</p>
                </div>
            @endforeach
        </div>
    </div>
</x-layouts.public>
