<div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 sm:py-10">
        <a href="{{ route('courses') }}" class="ig-meta font-semibold hover:underline text-[12.5px]">← All courses</a>

        {{-- Header --}}
        <div class="grid lg:grid-cols-[1fr_320px] gap-6 lg:gap-8 mt-4 items-start">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    @if ($course->meta['level'] ?? null)
                        <span class="ig-chip is-blue">{{ $course->meta['level'] }}</span>
                    @endif
                    <span class="ig-chip">{{ $totalLessons }} lessons · {{ $moduleCount }} modules</span>
                    @if (! $hasAccess)
                        @if (count($previewLessonIds) > 0)
                            <span class="ig-chip is-green">{{ count($previewLessonIds) }} free {{ \Illuminate\Support\Str::plural('preview lesson', count($previewLessonIds)) }}</span>
                        @else
                            <span class="ig-chip">All lessons locked until purchase</span>
                        @endif
                    @endif
                </div>
                <h1 class="ig-display text-[26px] sm:text-[32px] mt-2">{{ $course->name }}</h1>
                @if ($course->description)
                    <p class="mt-3 text-[15px] leading-relaxed" style="color: var(--ig-muted);">{{ $course->description }}</p>
                @endif
                <p class="ig-meta mt-3 text-[13px]">
                    Created by <strong>{{ $educator['name'] }}</strong>
                </p>

                {{-- Mobile price card --}}
                <div class="ig-card p-5 mt-6 lg:hidden">
                    @include('livewire.marketplace.partials.price-box')
                </div>

                {{-- Curriculum --}}
                <section aria-label="Course content" class="mt-8">
                    @if (session('preview_locked'))
                        <p class="ig-card p-3 mb-3 text-[13px] font-semibold" role="status" style="color: var(--ig-ink);">🔒 {{ session('preview_locked') }}</p>
                    @endif
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="ig-h2 text-[20px]">Course content</h2>
                        @if (! $hasAccess)
                            <span class="ig-meta text-[12.5px]">
                                @if (count($previewLessonIds) > 0)
                                    Preview {{ count($previewLessonIds) }} of {{ $totalLessons }} {{ \Illuminate\Support\Str::plural('lesson', $totalLessons) }} free
                                @else
                                    All {{ $totalLessons }} {{ \Illuminate\Support\Str::plural('lesson', $totalLessons) }} unlock after purchase
                                @endif
                            </span>
                        @endif
                    </div>
                    <div class="space-y-3 mt-4">
                        @foreach ($course->modules as $mi => $module)
                            <details class="ig-module" @if ($mi === 0) open @endif>
                                <summary class="p-4 flex items-center gap-3">
                                    <span class="text-[11px] font-extrabold tabular-nums px-2 py-1 rounded-lg shrink-0"
                                        style="background: rgba(37,99,235,.1); color: var(--ig-learn);">
                                        {{ str_pad($mi + 1, 2, '0', STR_PAD_LEFT) }}
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block font-bold truncate text-[15px]" style="color: var(--ig-ink);">{{ $module->title }}</span>
                                        <span class="ig-meta block text-[12.5px]">{{ $module->lessons->count() }} lessons</span>
                                    </span>
                                </summary>
                                <ul class="px-4 pb-4 space-y-1">
                                    @foreach ($module->lessons as $lesson)
                                        @php $isPreview = ! $hasAccess && in_array((int) $lesson->id, $previewLessonIds, true); @endphp
                                        <li class="flex items-center gap-2.5 px-2 py-2.5 min-h-[44px] rounded-[10px]">
                                            <span aria-hidden="true" class="ig-meta text-[12px]">{{ $hasAccess ? '○' : ($isPreview ? '▶' : '🔒') }}</span>
                                            @if ($hasAccess)
                                                <a href="{{ route('learn.lesson', [$course->slug, $lesson->slug]) }}"
                                                    class="text-[14px] font-semibold hover:underline truncate" style="color: var(--ig-ink);">
                                                    {{ $lesson->title }}
                                                </a>
                                            @elseif ($isPreview)
                                                <a href="{{ route('course.preview', [$course->slug, $lesson->slug]) }}"
                                                    class="text-[14px] font-semibold hover:underline truncate" style="color: var(--ig-ink);">
                                                    {{ $lesson->title }}
                                                </a>
                                                <span class="ig-chip is-green shrink-0 ml-auto" style="font-size: 10.5px;">FREE PREVIEW</span>
                                            @else
                                                <span class="text-[14px] font-medium truncate" style="color: var(--ig-muted);">{{ $lesson->title }}</span>
                                                <span class="ig-meta text-[11px] font-semibold shrink-0 ml-auto">Locked</span>
                                                <span class="sr-only">(locked until purchase)</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </details>
                        @endforeach
                    </div>
                    @if (! $hasAccess)
                        <p class="ig-meta mt-3 text-[12.5px]">
                            @if (count($previewLessonIds))▶ Lessons marked FREE PREVIEW are open to everyone. @endif🔒 Buy the course to unlock all {{ $totalLessons }} lessons and track your progress.
                        </p>
                        <a href="{{ route('buy', ['slug' => $course->slug, 'currency' => $course->publicPriceCurrency()]) }}"
                            class="ig-btn ig-btn-primary mt-3" style="min-height: 44px;">Buy this course →</a>
                    @endif
                </section>

                {{-- Instructor --}}
                <section aria-label="Instructor" class="mt-8">
                    <h2 class="ig-h2 text-[20px]">Instructor</h2>
                    <div class="ig-card p-5 mt-4 flex gap-4">
                        @if (!empty($educator['avatar']))
                            <img src="{{ $educator['avatar'] }}" alt="{{ $educator['name'] }}" loading="lazy" class="w-16 h-16 rounded-2xl object-cover shrink-0">
                        @else
                            <span class="w-16 h-16 rounded-2xl flex items-center justify-center text-white text-lg font-extrabold shrink-0"
                                style="background: linear-gradient(135deg, #2563eb, #1d4ed8);" aria-hidden="true">
                                {{ strtoupper(substr($educator['name'] ?? 'I', 0, 2)) }}
                            </span>
                        @endif
                        <div class="min-w-0">
                            <p class="font-bold text-[16px]" style="color: var(--ig-ink);">{{ $educator['name'] }}</p>
                            @if (!empty($educator['bio']))
                                <p class="ig-meta mt-1 text-[13.5px] leading-relaxed">{{ $educator['bio'] }}</p>
                            @endif
                        </div>
                    </div>
                </section>
            </div>

            {{-- Sticky price card (desktop) --}}
            <aside class="hidden lg:block lg:sticky lg:top-20 min-w-0" aria-label="Enrolment">
                <div class="ig-card overflow-hidden">
                    @if ($course->thumbnail)
                        <img src="{{ $course->thumbnail }}" alt="" loading="lazy" class="w-full h-44 object-cover">
                    @else
                        <div class="ig-thumb-fallback w-full h-44" role="img" aria-label="{{ $course->name }} artwork"></div>
                    @endif
                    <div class="p-5">
                        @include('livewire.marketplace.partials.price-box')
                    </div>
                </div>
            </aside>
        </div>

        {{-- Ratings & reviews --}}
        <section aria-label="Ratings and reviews" class="mt-8" id="reviews">
            <h2 class="ig-h2 text-[20px]">Ratings & reviews</h2>

            <div class="ig-card p-5 mt-4">
                @if ($reviewsCount > 0)
                    <div class="flex items-center gap-3">
                        <p class="text-[30px] font-extrabold tabular-nums" style="color: var(--ig-ink);">{{ number_format((float) $averageRating, 1) }}</p>
                        <div>
                            <p class="text-[15px] font-bold tracking-tight" style="color: var(--ig-ink);" aria-label="{{ number_format((float) $averageRating, 1) }} out of 5 stars">
                                @for ($i = 1; $i <= 5; $i++)
                                    @if ($i <= round((float) $averageRating))★@else☆@endif
                                @endfor
                            </p>
                            <p class="ig-meta text-[12.5px]">Based on {{ $reviewsCount }} {{ \Illuminate\Support\Str::plural('review', $reviewsCount) }}</p>
                        </div>
                    </div>
                @else
                    <p class="font-bold text-[15px]" style="color: var(--ig-ink);">No reviews yet</p>
                    <p class="ig-meta mt-1 text-[13px]">Be the first learner to review this course.</p>
                @endif
            </div>

            {{-- Review form for eligible learners --}}
            @auth
                @if ($canReview)
                    <div class="ig-card p-5 mt-4">
                        @if (session('review_status'))
                            <p class="text-[13px] font-bold mb-3" style="color: #15803d;">{{ session('review_status') }}</p>
                        @endif
                        @if ($hasReviewed && !$editingReview)
                            <p class="font-bold text-[14.5px]" style="color: var(--ig-ink);">Your review</p>
                            <p class="text-[14px] mt-1" aria-label="Your rating: {{ $rating }} out of 5">
                                @for ($i = 1; $i <= 5; $i++)
                                    @if ($i <= (int) $rating)★@else☆@endif
                                @endfor
                            </p>
                            @if ($review)
                                <p class="mt-2 text-[13.5px] leading-relaxed" style="color: var(--ig-ink);">{{ $review }}</p>
                            @endif
                            <button type="button" wire:click="startEdit" class="ig-btn ig-btn-ghost mt-3" style="min-height: 44px; font-size: 13px;">Edit your review</button>
                        @else
                            <p class="font-bold text-[14.5px]" style="color: var(--ig-ink);">{{ $hasReviewed ? 'Edit your review' : 'Leave a review' }}</p>
                            <form wire:submit="saveReview" class="mt-3 space-y-3">
                                <div>
                                    <span class="block text-[13px] font-bold mb-1.5" style="color: var(--ig-ink);">Your rating</span>
                                    <div class="flex items-center gap-1" role="radiogroup" aria-label="Choose a rating from 1 to 5 stars">
                                        @for ($i = 1; $i <= 5; $i++)
                                            <button type="button" wire:click="setRating({{ $i }})" aria-label="Rate {{ $i }} star{{ $i > 1 ? 's' : '' }}"
                                                class="inline-flex h-11 w-11 items-center justify-center text-[26px] leading-none transition-transform hover:scale-110"
                                                style="color: {{ ($rating ?? 0) >= $i ? '#f59e0b' : '#cbd5e1' }};">★</button>
                                        @endfor
                                    </div>
                                    @error('rating') <p class="text-[12.5px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="review-text" class="block text-[13px] font-bold mb-1.5" style="color: var(--ig-ink);">Your review</label>
                                    <textarea id="review-text" wire:model="review" rows="3" placeholder="What did you think of this course?"
                                        class="w-full rounded-xl border px-3.5 py-2.5 text-[16px]" style="border-color: var(--ig-line); background: #fff;"></textarea>
                                    @error('review') <p class="text-[12.5px] mt-1" style="color:#dc2626;">{{ $message }}</p> @enderror
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <button type="submit" wire:loading.attr="disabled" class="ig-btn ig-btn-primary" style="min-height: 44px; font-size: 13.5px;">
                                        <span wire:loading.remove>{{ $hasReviewed ? 'Update review' : 'Submit review' }}</span><span wire:loading>Saving…</span>
                                    </button>
                                    @if ($hasReviewed)
                                        <button type="button" wire:click="cancelEdit" class="ig-btn ig-btn-ghost" style="min-height: 44px; font-size: 13.5px;">Cancel</button>
                                    @endif
                                </div>
                            </form>
                        @endif
                    </div>
                @elseif ($enrolled)
                    <p class="ig-meta mt-3 text-[12.5px]">Your enrollment is not active, so you can't leave a review.</p>
                @endif
            @endauth

            {{-- Recent reviews --}}
            @if (!empty($reviews))
                <ul class="mt-4 space-y-3">
                    @foreach ($reviews as $r)
                        <li class="ig-card p-4">
                            <p class="text-[14px] font-bold" aria-label="{{ $r['rating'] }} out of 5 stars">
                                @for ($i = 1; $i <= 5; $i++)
                                    @if ($i <= (int) $r['rating'])★@else☆@endif
                                @endfor
                            </p>
                            @if (!empty($r['review']))
                                <p class="mt-1.5 text-[13.5px] leading-relaxed" style="color: var(--ig-ink);">{{ $r['review'] }}</p>
                            @endif
                            <p class="ig-meta mt-2 text-[12px]">{{ $r['user_name'] }} · {{ \Carbon\Carbon::parse($r['created_at'])->diffForHumans() }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Related --}}
        @if (!empty($related))
            <section aria-label="Related courses" class="mt-12">
                <h2 class="ig-h2 text-[20px] mb-4">Related courses</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($related as $rel)
                        <x-learn.course-card :course="$rel" :public="true" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</div>
