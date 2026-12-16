<div class="ig-page ig-no-overflow sm:rounded-3xl sm:px-5 sm:py-6">
    <div class="max-w-7xl mx-auto">
        <header class="mb-5">
            <p class="ig-eyebrow text-[11px]">Achievements</p>
            <h1 class="ig-display text-[24px] sm:text-[30px] mt-1">Certificates</h1>
            <p class="ig-meta mt-1 text-[13.5px]">Download or request certificates for the courses you have completed.</p>
        </header>

        @if (empty($completedCourses))
            <div class="ig-card p-8 sm:p-10 text-center max-w-lg mx-auto">
                <p class="font-bold text-[16px]" style="color: var(--ig-ink);">No certificates yet.</p>
                <p class="ig-meta mt-1.5 text-[13.5px]">Complete a course and it will appear here, ready for your certificate.</p>
                <a href="{{ route('my-courses') }}" class="ig-btn ig-btn-primary mt-5">Go to my courses <span aria-hidden="true">→</span></a>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5">
                @foreach ($completedCourses as $course)
                    <article class="ig-card flex flex-col overflow-hidden">
                        <div class="relative aspect-[16/9] shrink-0 overflow-hidden">
                            @if (!empty($course['thumbnail']))
                                <img src="{{ $course['thumbnail'] }}" alt="{{ $course['title'] }} course artwork"
                                    loading="lazy" class="w-full h-full object-cover">
                            @else
                                <div class="ig-thumb-fallback w-full h-full" role="img" aria-label="{{ $course['title'] }} artwork"></div>
                            @endif

                            <span class="ig-chip is-green absolute left-3 top-3"
                                style="background: rgba(6,15,36,.65); color: #fff; border-color: rgba(255,255,255,.25); backdrop-filter: blur(6px);">
                                Completed
                            </span>
                            <span class="ig-chip absolute right-3 top-3"
                                style="background: rgba(6,15,36,.65); color: #fff; border-color: rgba(255,255,255,.25); backdrop-filter: blur(6px);">
                                {{ (float) ($course['price'] ?? 0) > 0 ? (($course['price_currency'] ?? 'NGN') === 'USD' ? '$' . number_format((float) $course['price'], 2) : '₦' . number_format((float) $course['price'], 0)) : 'Free' }}
                            </span>
                        </div>

                        <div class="flex flex-col flex-1 p-4">
                            <p class="ig-meta text-[11px] font-extrabold uppercase tracking-wide">Version {{ $course['version'] }}</p>
                            <h2 class="ig-h2 text-[16px] sm:text-[17px] mt-1 leading-snug line-clamp-2">{{ $course['title'] }}</h2>
                            <p class="ig-meta mt-1 line-clamp-2 text-[13px]">{{ $course['description'] }}</p>

                            <div class="mt-3 flex items-center gap-2">
                                @if (!empty($course['creator_avatar']))
                                    <img src="{{ $course['creator_avatar'] }}" alt=""
                                        class="w-7 h-7 rounded-lg object-cover">
                                @else
                                    <span class="w-7 h-7 rounded-lg flex items-center justify-center text-white text-[10px] font-extrabold"
                                        style="background: linear-gradient(135deg, #2563eb, #1d4ed8);" aria-hidden="true">
                                        {{ strtoupper(substr($course['creator_name'], 0, 2)) }}
                                    </span>
                                @endif
                                <span class="ig-meta font-semibold truncate text-[12.5px]">{{ $course['creator_name'] }}</span>
                            </div>

                            <div class="mt-auto pt-4">
                                @if ($course['progress_percent'] == 100 && $course['certificate_issued'] == false)
                                    <a href="#" class="ig-btn ig-btn-primary ig-btn-block" style="min-height: 44px; font-size: 13.5px;">
                                        Request certificate <span aria-hidden="true">→</span>
                                    </a>
                                @elseif ($course['certificate_issued'] == true && $course['progress_percent'] == 100)
                                    <a href="#" class="ig-btn ig-btn-block" style="min-height: 44px; font-size: 13.5px; background: var(--ig-success); color: #fff;">
                                        Download certificate <span aria-hidden="true">⤓</span>
                                    </a>
                                @else
                                    <a href="{{ route('my-course', ['slug' => $course['slug']]) }}"
                                        class="ig-btn ig-btn-ghost ig-btn-block" style="min-height: 44px; font-size: 13.5px;">
                                        Continue learning <span aria-hidden="true">→</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</div>
