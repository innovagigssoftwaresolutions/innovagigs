@php
    $cresciasSiteUrl = config('crescias.site_url', 'https://crescias.com');
    $homeJsonLd = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebSite',
                'name' => config('crescias.site_name', 'Crescias'),
                'url' => $cresciasSiteUrl,
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => $cresciasSiteUrl.'/courses?search={search_term_string}',
                    'query-input' => 'required name=search_term_string',
                ],
            ],
            [
                '@type' => 'Organization',
                'name' => config('crescias.site_name', 'Crescias'),
                'url' => $cresciasSiteUrl,
                'logo' => config('crescias.logo_url'),
                'description' => config('crescias.company_description'),
            ],
        ],
    ];
@endphp

<x-layouts.public
    :title="config('crescias.default_title')"
    :description="config('crescias.default_description')"
    :structuredData="$homeJsonLd"
>
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        {{-- Hero --}}
        <section class="grid lg:grid-cols-2 gap-8 lg:gap-12 items-center pt-10 pb-12 sm:pt-14 sm:pb-16">
            <div class="min-w-0">
                <p class="ig-eyebrow text-[11px]">Crescias learning marketplace</p>
                <h1 class="ig-display text-[32px] sm:text-[40px] mt-2">Learn skills that move you forward.</h1>
                <p class="ig-body mt-4 text-[15.5px]" style="color: var(--ig-muted);">
                    Practical courses from educators, teachers and learning organisations.
                    Study at your own pace, track your progress, and earn certificates.
                </p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('courses') }}" class="ig-btn ig-btn-primary">Explore courses <span aria-hidden="true">→</span></a>
                    @guest
                        <a href="{{ route('register') }}" class="ig-btn ig-btn-ghost">Get started free</a>
                        <a href="{{ route('login') }}" class="ig-btn ig-btn-ghost">Login</a>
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
            <div class="relative min-w-0 mx-auto w-full max-w-[280px] sm:max-w-[340px] lg:ml-auto lg:max-w-[440px]">
                {{-- Soft brand glow so the photo sits naturally in the hero --}}
                <div aria-hidden="true" class="absolute -inset-2 sm:-inset-3"
                    style="border-radius: 26px; background: linear-gradient(135deg, rgba(37,99,235,.12), rgba(124,58,237,.12));"></div>
                <div class="relative overflow-hidden bg-white w-full"
                    style="border-radius: 20px; border: 1px solid var(--ig-line); box-shadow: var(--ig-shadow-md); aspect-ratio: 895 / 1120;">
                    <img src="{{ asset('assets/images/pic1.jpeg') }}?v={{ filemtime(public_path('assets/images/pic1.jpeg')) }}"
                        alt="Crescias learning experience: structured video lessons, written deep dives and interactive study materials"
                        width="895" height="1120"
                        loading="eager" fetchpriority="high" decoding="async"
                        class="block w-full h-full object-cover"
                        style="object-position: center;">
                </div>
            </div>
        </section>

        {{-- Recently uploaded --}}
        @if (($courseCount ?? 0) > 0)
            <section aria-label="Recently uploaded courses" class="py-4">
                <div class="flex items-end justify-between mb-4">
                    <div>
                        <h2 class="ig-h2 text-[22px] sm:text-[26px]">Recently uploaded</h2>
                        <p class="ig-meta mt-1 text-[13px]">The newest courses from our educators.</p>
                    </div>
                    <a href="{{ route('courses') }}" class="ig-meta font-bold hover:underline text-[13px] shrink-0 inline-flex items-center py-1.5 -my-1.5">View all →</a>
                </div>
                @if (!empty($courses))
                    <div class="home-course-rail" role="region" aria-label="Scroll recently uploaded courses" tabindex="0">
                        @foreach ($courses as $course)
                            <x-learn.course-card :course="$course" :public="true" />
                        @endforeach
                    </div>
                @else
                    <div class="ig-card p-6">
                        <p class="font-bold text-[15px]" style="color: var(--ig-ink);">New courses are on the way.</p>
                        <p class="ig-meta mt-1 text-[13.5px]">Check back soon, or browse all available courses.</p>
                    </div>
                @endif
            </section>
        @endif

        {{-- Most purchased (real active purchases only) --}}
        @if (($courseCount ?? 0) > 0)
            <section aria-label="Most purchased courses" class="py-4">
                <div class="flex items-end justify-between mb-4">
                    <div>
                        <h2 class="ig-h2 text-[22px] sm:text-[26px]">Most purchased</h2>
                        <p class="ig-meta mt-1 text-[13px]">Courses learners are choosing right now.</p>
                    </div>
                    <a href="{{ route('courses') }}" class="ig-meta font-bold hover:underline text-[13px] shrink-0 inline-flex items-center py-1.5 -my-1.5">View all →</a>
                </div>
                @if (!empty($mostPurchased))
                    <div class="home-course-rail" role="region" aria-label="Scroll most purchased courses" tabindex="0">
                        @foreach ($mostPurchased as $course)
                            <x-learn.course-card :course="$course" :public="true" />
                        @endforeach
                    </div>
                @else
                    <div class="ig-card p-6">
                        <p class="font-bold text-[15px]" style="color: var(--ig-ink);">No purchases yet.</p>
                        <p class="ig-meta mt-1 text-[13.5px]">This section fills up as learners enrol in courses.</p>
                    </div>
                @endif
            </section>
        @endif

        {{-- Highest rated (real visible review aggregates) --}}
        @if (($courseCount ?? 0) > 0)
            <section aria-label="Highest rated courses" class="py-4">
                <div class="flex items-end justify-between mb-4">
                    <div>
                        <h2 class="ig-h2 text-[22px] sm:text-[26px]">Highest rated</h2>
                        <p class="ig-meta mt-1 text-[13px]">Ranked by real reviews from enrolled learners.</p>
                    </div>
                    <a href="{{ route('courses') }}" class="ig-meta font-bold hover:underline text-[13px] shrink-0 inline-flex items-center py-1.5 -my-1.5">View all →</a>
                </div>
                @if (!empty($topRated))
                    <div class="home-course-rail" role="region" aria-label="Scroll highest rated courses" tabindex="0">
                        @foreach ($topRated as $course)
                            <x-learn.course-card :course="$course" :public="true" />
                        @endforeach
                    </div>
                @else
                    <div class="ig-card p-6">
                        <p class="font-bold text-[15px]" style="color: var(--ig-ink);">No ratings yet.</p>
                        <p class="ig-meta mt-1 text-[13.5px]">Courses appear here once enrolled learners leave a review.</p>
                    </div>
                @endif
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

        {{-- Educators band --}}
        <section aria-label="For educators" class="rounded-3xl p-6 sm:p-10 my-4 overflow-hidden"
            style="background: #eff6ff; border: 1px solid #bfdbfe;">
            <div class="grid lg:grid-cols-[1.2fr_1fr] gap-6 lg:gap-10 items-center">
                <div class="max-w-2xl">
                    <p class="ig-eyebrow text-[11px]">For educators & creators</p>
                    <h2 class="ig-h2 text-[22px] sm:text-[26px] mt-1.5">Teach what you know on Crescias.</h2>
                    <p class="ig-meta mt-2 text-[14px]">Build your own modules and lessons, upload video and learning materials, and publish when you are ready. You stay in control of every release.</p>
                    <div class="mt-5 flex flex-wrap gap-2.5">
                        <a href="{{ route('creator.login') }}" class="ig-btn ig-btn-primary">Login as an Educator <span aria-hidden="true">→</span></a>
                        <a href="{{ route('educator') }}" class="ig-btn ig-btn-ghost">Become an Educator</a>
                    </div>
                </div>
                <div class="relative min-w-0 overflow-hidden mx-auto w-full max-w-[420px] lg:ml-auto"
                    style="border-radius: 18px; border: 1px solid #bfdbfe; box-shadow: var(--ig-shadow-md); aspect-ratio: 3 / 4;">
                    <img src="{{ asset('assets/images/pic2.jpeg') }}?v={{ filemtime(public_path('assets/images/pic2.jpeg')) }}"
                        alt="Turn skills into income: teach what you know on Crescias across tech, business, creative and tutoring"
                        width="864" height="1152"
                        loading="lazy" decoding="async"
                        class="block w-full h-full object-cover"
                        style="object-position: center;">
                </div>
            </div>
        </section>

        {{-- Organisations band --}}
        <section aria-label="For organisations" class="rounded-3xl p-6 sm:p-10 my-4"
            style="background: var(--ig-green-bg); border: 1px solid var(--ig-green-line);">
            <div class="max-w-2xl">
                <p class="ig-eyebrow text-[11px]">For schools & learning organisations</p>
                <h2 class="ig-h2 text-[22px] sm:text-[26px] mt-1.5">Bring your learning programmes to Crescias.</h2>
                <p class="ig-meta mt-2 text-[14px]">Academies, training centres and companies can publish courses through their educators — with organisation branding on certificates to follow.</p>
                <a href="{{ route('organisations') }}" class="ig-btn ig-btn-primary mt-5">For organisations <span aria-hidden="true">→</span></a>
            </div>
        </section>

        {{-- Why strip --}}
        <section aria-label="Why Crescias" class="py-12 sm:py-14">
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
