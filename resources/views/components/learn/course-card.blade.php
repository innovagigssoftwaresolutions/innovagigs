{{-- Polished learning card. Expects $course array:
     name, slug, description, thumbnail, version, progress, status,
     creator_name, creator_avatar, total_lessons, completed_lessons, level,
     price (public mode).
     Usage: <x-learn.course-card :course="$course" /> (dashboard, progress + continue)
            <x-learn.course-card :course="$course" :public="true" /> (marketplace, price + view) --}}
@props(['course', 'public' => false])

@php
    $c = $course;
    $done = ($c['status'] ?? '') === 'completed';
    $price = (float) ($c['price'] ?? 0);
    $currency = strtoupper((string) ($c['price_currency'] ?? 'NGN'));
    $priceLabel = $currency === 'USD' ? '$' . number_format($price, 2) : '₦' . number_format($price, 0);
@endphp
<article class="ig-card ig-card-hover flex min-w-0 flex-col overflow-hidden">
    <div class="relative aspect-[16/9] shrink-0 overflow-hidden">
        @if (!empty($c['thumbnail']))
            <img src="{{ $c['thumbnail'] }}" alt="" loading="lazy" class="w-full h-full object-cover">
        @else
            <div class="ig-thumb-fallback w-full h-full" role="img" aria-label="{{ $c['name'] }} course artwork"></div>
        @endif
        <span class="ig-chip is-blue absolute left-3 top-3" style="background: rgba(6,15,36,.65); color: #fff; border-color: rgba(255,255,255,.25); backdrop-filter: blur(6px);">
            {{ $c['level'] ?? 'Course' }}
        </span>
        @if ($done && !$public)
            <span class="ig-chip is-green absolute right-3 top-3" style="background: rgba(6,15,36,.65); backdrop-filter: blur(6px);">✓ Done</span>
        @endif
        @if ($public)
            <span class="ig-chip absolute right-3 top-3" style="background: rgba(6,15,36,.65); color: #fff; border-color: rgba(255,255,255,.25); backdrop-filter: blur(6px);">
                {{ $price > 0 ? $priceLabel : 'Free' }}
            </span>
        @endif
    </div>

    <div class="flex min-w-0 flex-1 flex-col p-4">
        <h3 class="ig-h2 text-[16px] sm:text-[17px] leading-snug line-clamp-2">
            <a href="{{ $public ? route('course.show', $c['slug']) : route('my-course', $c['slug']) }}" class="hover:text-blue-600 transition-colors">
                {{ $c['name'] }}
            </a>
        </h3>
        <p class="ig-meta mt-1 line-clamp-2 text-[13px]">{{ \Illuminate\Support\Str::limit($c['description'] ?? '', 80) }}</p>

        <div class="flex items-center gap-2 mt-3">
            @if (!empty($c['creator_avatar']))
                <img src="{{ $c['creator_avatar'] }}" alt="" class="w-7 h-7 rounded-lg object-cover">
            @else
                <span class="w-7 h-7 rounded-lg flex items-center justify-center text-white text-[10px] font-extrabold"
                    style="background: linear-gradient(135deg, #2563eb, #1d4ed8);" aria-hidden="true">
                    {{ strtoupper(substr($c['creator_name'] ?? 'I', 0, 2)) }}
                </span>
            @endif
            <span class="ig-meta font-semibold truncate text-[12.5px]">{{ $c['creator_name'] ?? 'Instructor' }}</span>
        </div>

        @if ($public)
            <div class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1">
                @if (!empty($c['rating_avg']) && ($c['reviews_count'] ?? 0) > 0)
                    <span class="text-[12.5px] font-extrabold" style="color: var(--ig-ink);" aria-label="Rated {{ number_format((float) $c['rating_avg'], 1) }} out of 5 from {{ $c['reviews_count'] }} reviews">★ {{ number_format((float) $c['rating_avg'], 1) }}</span>
                    <span class="ig-meta text-[12px]">({{ $c['reviews_count'] }})</span>
                    <span aria-hidden="true" class="ig-meta text-[12px]">·</span>
                @endif
                <span class="ig-meta font-semibold text-[12.5px]">
                    @if (($c['total_lessons'] ?? 0) > 0)
                        {{ $c['total_lessons'] }} lessons
                    @endif
                    @if (!empty($c['level'])) · {{ $c['level'] }} @endif
                    @if (($c['purchases_count'] ?? 0) > 0) · {{ formatNumber((int) $c['purchases_count']) }} learners @endif
                </span>
            </div>
            <a href="{{ route('course.show', $c['slug']) }}"
                class="ig-btn ig-btn-ghost ig-btn-block mt-4" style="min-height: 44px; font-size: 13.5px;">
                View course <span aria-hidden="true">→</span>
            </a>
        @else
            <div class="mt-3">
                <div class="flex items-baseline justify-between mb-1.5">
                    <span class="ig-meta font-bold uppercase tracking-wide text-[11px]">
                        {{ $c['completed_lessons'] ?? 0 }}/{{ $c['total_lessons'] ?? 0 }} lessons
                    </span>
                    <span class="text-sm font-extrabold tabular-nums" style="color: var(--ig-ink);">{{ $c['progress'] ?? 0 }}%</span>
                </div>
                <x-learn.progress-bar :value="$c['progress'] ?? 0" :label="$c['name'] . ' progress'" />
            </div>

            @php
                $resumeSlug = $c['resume_lesson_slug'] ?? null;
                $continueUrl = $done
                    ? route('get-certificates')
                    : ($resumeSlug ? route('learn.lesson', [$c['slug'], $resumeSlug]) : route('my-course', $c['slug']));
                $started = ($c['progress'] ?? 0) > 0;
            @endphp
            <a href="{{ $continueUrl }}"
                class="ig-btn {{ $done ? 'ig-btn-ghost' : 'ig-btn-primary' }} ig-btn-block mt-4" style="min-height: 44px; font-size: 13.5px;">
                @if ($done) 🏆 View certificate @elseif($started) Continue learning <span aria-hidden="true">→</span> @else Start learning <span aria-hidden="true">→</span> @endif
            </a>
            <a href="{{ route('course.show', $c['slug']) }}#reviews" class="ig-meta font-bold hover:underline text-[12.5px] block text-center mt-2 py-1.5">
                Review course →
            </a>
        @endif
    </div>
</article>
