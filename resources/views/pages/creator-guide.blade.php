<x-layouts.creator title="Course Creation Guide">
<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-7xl mx-auto space-y-5">
    <header>
        <h1 class="ig-display text-[22px] sm:text-[26px]">How to create a course</h1>
        <p class="ig-meta mt-1 text-[13px]">Follow these 8 steps. Each one takes a few minutes.</p>
    </header>

    @php
        $steps = [
            [1, 'Create your course', 'Go to Create Course, enter the course name, and save. Your course starts as a private draft.'],
            [2, 'Add your course image', 'Upload a clear thumbnail. Learners see it on the homepage, marketplace and course page.'],
            [3, 'Create modules', 'Open your course and organise it into modules, such as "Everyday conversations" or "Getting started".'],
            [4, 'Add lessons', 'Inside each module, add lessons — one focused topic per lesson, such as "Ordering a meal" or "Choosing your first camera".'],
            [5, 'Add lesson content', 'Add the mix that suits your teaching: video, written notes, audio, images, files, links, or an optional code example.'],
            [6, 'Add quizzes', 'Create an optional knowledge check so learners can practise what they have learned.'],
            [7, 'Preview your course', 'Use Preview Course to see exactly what learners will see. Fix anything that looks off.'],
            [8, 'Publish', 'Complete the readiness checklist, then hit Publish Course. Your course goes live in the marketplace.'],
        ];
    @endphp

    <div class="mt-5 space-y-0">
        @foreach($steps as [$n, $title, $body])
            <div class="flex gap-4">
                <div class="flex flex-col items-center">
                    <span class="w-8 h-8 rounded-full flex items-center justify-center text-[13px] font-extrabold shrink-0" style="background: #1d4ed8; color: #fff;">{{ $n }}</span>
                    @if($n < 8)<span class="w-0.5 flex-1 my-1" style="background: var(--ig-line); min-height: 18px;"></span>@endif
                </div>
                <div class="pb-6">
                    <p class="font-bold text-[15px]">{{ $title }}</p>
                    <p class="text-[13.5px] mt-0.5" style="color: var(--ig-muted);">{{ $body }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <div class="ig-card p-5 mt-2">
        <h2 class="font-extrabold text-[17px]">The flow</h2>
        <pre class="mt-3 text-[12.5px] leading-relaxed font-mono overflow-x-auto p-4 rounded-lg" style="background:#0f172a; color:#e2e8f0;">CREATE COURSE
      │
      ▼
COURSE DETAILS
      │
      ▼
ADD MODULE
      │
      ▼
ADD LESSON
      │
      ▼
ADD CONTENT CELLS
       │
       ├── Video and audio
       ├── Written notes
       ├── Quiz (optional)
       └── Images, files, links and other resources
      │
      ▼
PREVIEW
      │
      ▼
PUBLISH</pre>
    </div>

    <div class="grid sm:grid-cols-2 gap-3.5 mt-3.5">
        <div class="ig-card p-5">
            <p class="font-bold text-[14px]">Tips for great courses</p>
            <ul class="text-[13px] mt-2 space-y-1.5" style="color: var(--ig-muted);">
                <li>· One focused topic per lesson — short lessons finish faster.</li>
                <li>· Choose the content types that work for your subject and learners.</li>
                <li>· Add a quiz when it helps learners check their understanding.</li>
            </ul>
        </div>
        <div class="ig-card p-5">
            <p class="font-bold text-[14px]">Before you publish</p>
            <ul class="text-[13px] mt-2 space-y-1.5" style="color: var(--ig-muted);">
                <li>· Preview every lesson on your phone as well as desktop.</li>
                <li>· Check the readiness checklist on the course builder.</li>
                <li>· You can move a course back to draft at any time.</li>
            </ul>
        </div>
    </div>

    <a href="{{ route('creator.courses.create') }}" class="ig-btn ig-btn-primary mt-2" style="min-height: 42px; font-size: 13.5px;">Start creating →</a>
    </div>
</div>
</x-layouts.creator>
