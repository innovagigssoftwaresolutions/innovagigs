<x-layouts.public title="Learn practical skills from educators">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        {{-- Hero --}}
        <section class="grid lg:grid-cols-2 gap-8 lg:gap-12 items-center pt-10 pb-12 sm:pt-14 sm:pb-16">
            <div class="min-w-0">
                <p class="ig-eyebrow text-[11px]">Innovagigs learning marketplace</p>
                <h1 class="ig-display text-[32px] sm:text-[40px] mt-2">Learn skills that move you forward.</h1>
                <p class="ig-body mt-4 text-[15.5px]" style="color: var(--ig-muted);">
                    Practical courses from educators, teachers and learning organisations.
                    Study at your own pace, track your progress, and earn certificates.
                </p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('courses') }}" class="ig-btn ig-btn-primary">Explore courses <span aria-hidden="true">→</span></a>
                    @guest
                        <a href="{{ route('register') }}" class="ig-btn ig-btn-ghost">Get started free</a>
                    @endauth
                </div>
                @if (($courseCount ?? 0) > 0)
                    <p class="ig-meta mt-5 text-[13px]">
                        {{ formatNumber($courseCount) }} {{ \Illuminate\Support\Str::plural('course', $courseCount) }}
                        @if (($educatorCount ?? 0) > 0)
                            · {{ formatNumber($educatorCount) }} {{ \Illuminate\Support\Str::plural('educator', $educatorCount) }}
                        @endif
                    </p>
                @endif
            </div>
            <div class="relative">
                <img src="{{ asset('assets/images/pic1.jpeg') }}"
                    alt="Learners studying together with a laptop" loading="eager" fetchpriority="high"
                    class="w-full aspect-[4/3] object-cover" style="border-radius: 20px; border: 1px solid var(--ig-line);">
            </div>
        </section>

        {{-- Top rated (real review aggregates) --}}
        @if (!empty($topRated) && count($topRated) > 0)
            <section aria-label="Top rated courses" class="py-4">
                <div class="flex items-end justify-between mb-4">
                    <div>
                        <h2 class="ig-h2 text-[22px] sm:text-[26px]">Top rated courses</h2>
                        <p class="ig-meta mt-1 text-[13px]">Loved by learners, ranked by real reviews.</p>
                    </div>
                    <a href="{{ route('courses') }}" class="ig-meta font-bold hover:underline text-[13px] shrink-0">View all →</a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($topRated as $course)
                        <x-learn.course-card :course="$course" :public="true" />
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Latest releases --}}
        @if (!empty($courses) && count($courses) > 0)
            <section aria-label="Latest courses" class="py-4">
                <div class="flex items-end justify-between mb-4">
                    <div>
                        <h2 class="ig-h2 text-[22px] sm:text-[26px]">Latest courses</h2>
                        <p class="ig-meta mt-1 text-[13px]">Fresh from our educators.</p>
                    </div>
                    <a href="{{ route('courses') }}" class="ig-meta font-bold hover:underline text-[13px] shrink-0">View all →</a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($courses as $course)
                        <x-learn.course-card :course="$course" :public="true" />
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Educators --}}
        @if (!empty($educators) && count($educators) > 0)
            <section aria-label="Educators" class="py-12 sm:py-14">
                <p class="ig-eyebrow text-[11px]">Marketplace</p>
                <h2 class="ig-h2 text-[22px] sm:text-[26px] mt-1.5">Learn from people who teach what they know.</h2>
                <p class="ig-meta mt-2 text-[14px] max-w-2xl">Every course is created and taught by an educator — not an anonymous content library.</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mt-6">
                    @foreach ($educators as $educator)
                        <div class="ig-card p-5 flex gap-4">
                            @if (!empty($educator['avatar']))
                                <img src="{{ $educator['avatar'] }}" alt="" loading="lazy" class="w-14 h-14 rounded-2xl object-cover shrink-0">
                            @else
                                <span class="w-14 h-14 rounded-2xl flex items-center justify-center text-white text-base font-extrabold shrink-0"
                                    style="background: linear-gradient(135deg, #2563eb, #1d4ed8);" aria-hidden="true">
                                    {{ strtoupper(substr($educator['name'] ?? 'I', 0, 2)) }}
                                </span>
                            @endif
                            <div class="min-w-0">
                                <p class="font-bold text-[15px]" style="color: var(--ig-ink);">{{ $educator['name'] }}</p>
                                @if (!empty($educator['bio']))
                                    <p class="ig-meta mt-0.5 text-[13px] line-clamp-2">{{ \Illuminate\Support\Str::limit($educator['bio'], 90) }}</p>
                                @endif
                                <p class="ig-meta mt-1.5 text-[12px] font-bold">{{ $educator['courses_count'] }} {{ \Illuminate\Support\Str::plural('course', $educator['courses_count']) }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Organisations band --}}
        <section aria-label="For organisations" class="rounded-3xl p-6 sm:p-10 my-4"
            style="background: var(--ig-green-bg); border: 1px solid var(--ig-green-line);">
            <div class="max-w-2xl">
                <p class="ig-eyebrow text-[11px]">For schools & learning organisations</p>
                <h2 class="ig-h2 text-[22px] sm:text-[26px] mt-1.5">Bring your learning programmes to Innovagigs.</h2>
                <p class="ig-meta mt-2 text-[14px]">Academies, training centres and companies can publish courses through their educators — with organisation branding on certificates to follow.</p>
                <a href="{{ route('organisations') }}" class="ig-btn ig-btn-primary mt-5">For organisations <span aria-hidden="true">→</span></a>
            </div>
        </section>

        {{-- Why strip --}}
        <section aria-label="Why Innovagigs" class="py-12 sm:py-14">
            <h2 class="ig-h2 text-[22px] sm:text-[26px]">Structured learning, honest progress.</h2>
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-6">
                @foreach ([
                    ['Structured courses', 'Modules, lessons and checkpoints in a clear order.'],
                    ['Educator-led', 'Learn directly from the people who created each course.'],
                    ['Progress tracking', 'Lesson completion and course progress, always visible.'],
                    ['Certificates', 'Request a certificate when you finish a course.'],
                ] as [$title, $body])
                    <div class="ig-card p-5">
                        <p class="font-bold text-[15px]" style="color: var(--ig-ink);">{{ $title }}</p>
                        <p class="ig-meta mt-1.5 text-[13.5px] leading-relaxed">{{ $body }}</p>
                    </div>
                @endforeach
            </div>
            <a href="{{ route('why') }}" class="ig-btn ig-btn-ghost mt-6">Why choose us <span aria-hidden="true">→</span></a>
        </section>
    </div>
</x-layouts.public>
