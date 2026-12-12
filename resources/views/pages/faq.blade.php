<x-layouts.public title="FAQ" description="Answers to common questions about Crescias accounts, courses, enrolment and educator applications.">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 py-10 sm:py-14">
        <p class="ig-eyebrow text-[11px]">Help</p>
        <h1 class="ig-display text-[28px] sm:text-[34px] mt-1.5">Frequently asked questions.</h1>

        <div class="space-y-2.5 mt-8">
            @foreach ([
                ['What is Crescias?', 'Crescias is an online learning marketplace. Educators and learning organisations publish structured courses, and learners enrol to study them at their own pace.'],
                ['How do I enrol in a course?', 'Open any course, choose “Buy this course” (or “Enrol now” for free courses), create an account or sign in, and review your order on the checkout page. Online payment is being integrated — nothing is charged yet.'],
                ['Can I learn at my own pace?', 'Yes. Start any time, revisit completed lessons, and your progress is saved so you can continue exactly where you left off.'],
                ['Who creates the courses?', 'Independent educators and learning organisations. Each course page shows the instructor, so you always know who teaches what.'],
                ['Can educators publish courses?', 'Yes. Visit the Become an Educator page to see how teaching on Crescias works.'],
                ['Can schools and organisations join?', 'Yes — schools, academies and training companies can bring their educators and programmes onto the platform. See the For Organisations page.'],
                ['Do courses include certificates?', 'When you complete all lessons in a course, you can request a certificate from your dashboard.'],
                ['How does course progress work?', 'Opening lessons and passing lesson quizzes marks them complete. Your dashboard shows per-course progress at all times.'],
            ] as [$q, $a])
                <details class="ig-module">
                    <summary class="px-4 py-3.5 font-bold text-[14.5px]" style="color: var(--ig-ink);">{{ $q }}</summary>
                    <p class="px-4 pb-4 text-[13.5px] leading-relaxed" style="color: var(--ig-muted);">{{ $a }}</p>
                </details>
            @endforeach
        </div>
    </div>
</x-layouts.public>
