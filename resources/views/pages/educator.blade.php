<x-layouts.public title="Become an Educator" description="Apply to become a Crescias educator and share practical knowledge with learners worldwide.">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 sm:py-14">
        <div class="grid lg:grid-cols-[1.2fr_1fr] gap-8 lg:gap-12 items-start">
            <div>
                <p class="ig-eyebrow text-[11px]">Teach on Crescias</p>
                <h1 class="ig-display text-[28px] sm:text-[36px] mt-1.5">Share your knowledge. Teach real skills.</h1>
                <p class="ig-body mt-4 text-[15.5px]" style="color: var(--ig-muted);">
                    Create structured courses with modules, lessons, videos, code and quizzes —
                    and reach learners through the Crescias marketplace.
                </p>
                <div class="flex flex-wrap gap-3 mt-6">
                    <a href="{{ route('educator.register') }}" class="ig-btn ig-btn-primary">Become an educator <span aria-hidden="true">→</span></a>
                    <a href="{{ route('courses') }}" class="ig-btn ig-btn-ghost">See live courses</a>
                </div>
            </div>
            <div class="ig-card p-6 sm:p-7">
                <h2 class="ig-h2 text-[19px]">How it works</h2>
                <ol class="mt-4 space-y-3 text-[14px] leading-relaxed" style="color: var(--ig-muted);">
                    <li><strong style="color: var(--ig-ink);">1. Apply in a minute</strong> — just your name, email and phone number.</li>
                    <li><strong style="color: var(--ig-ink);">2. Get approved</strong> — we review every application and email you the decision.</li>
                    <li><strong style="color: var(--ig-ink);">3. Build and publish</strong> — create modules, lessons and lesson content, then publish when ready.</li>
                </ol>
                <a href="{{ route('educator.register') }}" class="ig-btn ig-btn-primary ig-btn-block mt-5">Apply now <span aria-hidden="true">→</span></a>
            </div>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 mt-10">
            @foreach ([
                ['Build structured courses', 'Organise your knowledge into modules and bite-sized lesson blocks.'],
                ['Teach with rich content', 'Mix text, video, images, code, downloads and knowledge checks.'],
                ['Track learner progress', 'See how learners move through your course, lesson by lesson.'],
            ] as [$title, $body])
                <div class="ig-card p-5">
                    <p class="font-bold text-[15px]" style="color: var(--ig-ink);">{{ $title }}</p>
                    <p class="ig-meta mt-1.5 text-[13.5px] leading-relaxed">{{ $body }}</p>
                </div>
            @endforeach
        </div>
    </div>
</x-layouts.public>
