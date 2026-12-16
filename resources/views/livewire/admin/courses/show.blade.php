<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-7xl mx-auto space-y-5 min-w-0">
        <a href="{{ route('admin.courses.index') }}" class="ig-meta font-bold hover:underline text-[13px]" wire:navigate>← All courses</a>

        <header class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h1 class="ig-display text-[22px] sm:text-[26px] break-words">{{ $course->name }}</h1>
                <p class="ig-meta mt-1 text-[13px] break-words">by {{ $course->creator->name ?? '—' }} · {{ $course->slug }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('admin.courses.preview', $course) }}" class="ig-btn ig-btn-ghost" style="min-height: 38px; font-size: 12.5px;">Preview as learner</a>
                <span class="inline-block px-3 py-1.5 rounded-full text-[12.5px] font-bold"
                    style="@if($course->suspended_at) background:#fee2e2; color:#b91c1c; @elseif($course->isVisible()) background:#dcfce7; color:#15803d; @elseif($course->moderation_status === \App\Models\Course::STATUS_PENDING_REVIEW) background:#fef3c7; color:#92400e; @elseif($course->moderation_status === \App\Models\Course::STATUS_REJECTED) background:#fee2e2; color:#b91c1c; @else background:#f1f5f9; color: var(--ig-muted); @endif">
                    {{ $course->statusLabel() }}
                </span>
            </div>
        </header>

        @if (session('status'))
            <div class="rounded-lg border px-4 py-3 text-[13.5px] font-semibold break-words" style="border-color: #bbf7d0; background: #f0fdf4; color: #15803d;">{{ session('status') }}</div>
        @endif

        {{-- Summary --}}
        <section aria-label="Course summary" class="grid grid-cols-2 lg:grid-cols-5 gap-3.5">
            <div class="ig-card ig-stat"><div class="ig-stat-ic" aria-hidden="true">📦</div><div class="min-w-0"><p class="ig-stat-num" title="{{ \App\Support\NumberFormat::full($moduleCount) }}">{{ formatNumber($moduleCount) }}</p><p class="ig-stat-label">Modules</p></div></div>
            <div class="ig-card ig-stat"><div class="ig-stat-ic" aria-hidden="true">📄</div><div class="min-w-0"><p class="ig-stat-num" title="{{ \App\Support\NumberFormat::full($lessonCount) }}">{{ formatNumber($lessonCount) }}</p><p class="ig-stat-label">Lessons</p></div></div>
            <div class="ig-card ig-stat"><div class="ig-stat-ic" aria-hidden="true">🧩</div><div class="min-w-0"><p class="ig-stat-num" title="{{ \App\Support\NumberFormat::full($cellCount) }}">{{ formatNumber($cellCount) }}</p><p class="ig-stat-label">Content cells</p></div></div>
            <div class="ig-card ig-stat"><div class="ig-stat-ic" aria-hidden="true">🛒</div><div class="min-w-0"><p class="ig-stat-num" title="{{ \App\Support\NumberFormat::full($enrollmentCount) }}">{{ formatNumber($enrollmentCount) }}</p><p class="ig-stat-label">Enrollments</p></div></div>
            <div class="ig-card ig-stat col-span-2 lg:col-span-1"><div class="ig-stat-ic" aria-hidden="true">⭐</div><div class="min-w-0"><p class="ig-stat-num">{{ $averageRating !== null ? number_format($averageRating, 1).' ★' : '—' }}</p><p class="ig-stat-label">{{ formatNumber($reviewsCount) }} reviews</p></div></div>
        </section>

        {{-- Details --}}
        <section aria-label="Course details" class="ig-card p-5 min-w-0">
            <h2 class="ig-h2 text-[16px] mb-3">Details</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-3 text-[13.5px]">
                <div>
                    <dt class="ig-meta text-[12px]">Prices</dt>
                    <dd class="font-bold">
                        @if($course->price_ngn !== null || $course->creator->isNigerian())
                            <span class="block">₦{{ number_format((float) ($course->price_ngn ?? $course->price), 2) }}</span>
                        @endif
                        @if($course->price_usd !== null)
                            <span class="block">${{ number_format((float) $course->price_usd, 2) }}</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="ig-meta text-[12px]">Sales after gateway fees</dt>
                    <dd class="font-bold">
                        @forelse($settledSalesByCurrency as $currency => $amount)
                            @php $symbol = $currency === 'USD' ? '$' : ($currency === 'NGN' ? '₦' : $currency . ' '); @endphp
                            <span class="block">{{ $symbol }}{{ number_format((float) $amount, 2) }}</span>
                        @empty
                            —
                        @endforelse
                    </dd>
                </div>
                <div><dt class="ig-meta text-[12px]">Version</dt><dd class="font-bold break-words">{{ $course->version ?? '—' }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Created</dt><dd class="font-bold">{{ $course->created_at->format('M d, Y') }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Last updated</dt><dd class="font-bold">{{ $course->updated_at->format('M d, Y') }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Moderation status</dt><dd class="font-bold">{{ $course->statusLabel() }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Submitted</dt><dd class="font-bold">{{ $course->submitted_at?->format('M d, Y H:i') ?? '—' }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Approved</dt><dd class="font-bold">{{ $course->approved_at?->format('M d, Y H:i') ?? '—' }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Last reviewed</dt><dd class="font-bold">{{ $course->reviewed_at?->format('M d, Y H:i') ?? '—' }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Reviewed by</dt><dd class="font-bold break-words">{{ $course->reviewer?->name ?? '—' }}</dd></div>
                @if ($course->suspended_at)
                    <div><dt class="ig-meta text-[12px]">Suspended at</dt><dd class="font-bold">{{ $course->suspended_at->format('M d, Y H:i') }}</dd></div>
                    <div class="min-w-0"><dt class="ig-meta text-[12px]">Suspension reason</dt><dd class="font-bold break-words">{{ $course->suspension_reason ?: '—' }}</dd></div>
                @endif
            </dl>
            @if ($course->description)
                <p class="text-[13.5px] mt-3 break-words leading-relaxed" style="color: var(--ig-muted);">{{ $course->description }}</p>
            @endif
        </section>

        {{-- Content tree --}}
        <section aria-label="Course content" class="ig-card p-5 min-w-0">
            <h2 class="ig-h2 text-[16px] mb-3">Content tree</h2>
            @if ($course->modules->isEmpty())
                <p class="ig-meta text-[13px]">No modules yet.</p>
            @else
                <div class="space-y-3">
                    @foreach ($course->modules as $module)
                        <details class="rounded-xl border min-w-0" style="border-color: var(--ig-line);">
                            <summary class="cursor-pointer px-4 py-3 font-bold text-[14px] break-words list-none">
                                {{ $module->title ?? 'Module #'.$module->id }}
                                <span class="ig-meta font-semibold text-[12px]">· {{ formatNumber($module->lessons->count()) }} {{ \Illuminate\Support\Str::plural('lesson', $module->lessons->count()) }}</span>
                            </summary>
                            <div class="px-4 pb-3 space-y-2">
                                @forelse ($module->lessons as $lesson)
                                    <div class="rounded-lg px-3 py-2 text-[13px] min-w-0" style="background: #f8fafc;">
                                        <p class="font-bold break-words">{{ $lesson->title ?? 'Lesson #'.$lesson->id }}</p>
                                        <p class="ig-meta text-[12px] break-words">{{ formatNumber($lesson->cells->count()) }} {{ \Illuminate\Support\Str::plural('cell', $lesson->cells->count()) }}@if($lesson->cells->isNotEmpty()) · {{ $lesson->cells->pluck('type')->unique()->take(5)->implode(', ') }}@endif</p>
                                    </div>
                                @empty
                                    <p class="ig-meta text-[12.5px]">No lessons in this module.</p>
                                @endforelse
                            </div>
                        </details>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Review & approval --}}
        <section aria-label="Course review" class="ig-card p-5 min-w-0">
            <h2 class="ig-h2 text-[16px] mb-1">Review &amp; approval</h2>
            <p class="ig-meta text-[12.5px] mb-4">
                Inspect every module, lesson and material with “Preview as learner” before deciding.
                Approval publishes the course and emails the creator; rejection and change requests keep it private.
            </p>

            @if ($isSelfLinked)
                <div class="rounded-xl border px-4 py-3 text-[13px]" style="border-color: #fde68a; background: #fffbeb; color: #92400e;">
                    This course is linked to your own account, so you cannot approve or reject it. Another administrator must review it.
                </div>
            @else
                @if ($course->moderation_status === \App\Models\Course::STATUS_PENDING_REVIEW)
                    <div class="rounded-lg border px-4 py-3 text-[13px] mb-3" style="border-color: #fde68a; background: #fffbeb; color: #92400e;">
                        Submitted {{ $course->submitted_at?->diffForHumans() ?? 'recently' }} and waiting for a decision.
                    </div>
                @endif

                @if ($decisionMode)
                    <div class="space-y-3 max-w-2xl">
                        <label class="block text-[13px] font-bold" style="color: var(--ig-ink);">
                            {{ $decisionMode === 'reject' ? 'Rejection reason (sent to the creator)' : 'Requested changes (sent to the creator)' }}
                            <textarea wire:model="decisionReason" rows="4" maxlength="2000"
                                placeholder="{{ $decisionMode === 'reject' ? 'e.g. The course contains unlicensed copyrighted material.' : 'e.g. Please add learning objectives and fix the broken quiz question.' }}"
                                class="mt-1.5 w-full rounded-lg border px-3.5 py-2.5 text-[14px] font-normal" style="border-color: var(--ig-line); background: #fff;"></textarea>
                        </label>
                        @error('decisionReason') <p class="text-[12.5px] break-words" style="color: #dc2626;">{{ $message }}</p> @enderror
                        <div class="flex flex-wrap gap-2">
                            <button wire:click="{{ $decisionMode === 'reject' ? 'reject' : 'requestChanges' }}" wire:loading.attr="disabled"
                                class="ig-btn" style="min-height: 40px; font-size: 13.5px; background: {{ $decisionMode === 'reject' ? '#b91c1c' : '#15803d' }}; color: #fff;">
                                {{ $decisionMode === 'reject' ? 'Confirm rejection' : 'Send change request' }}
                            </button>
                            <button wire:click="cancelDecision" class="ig-btn ig-btn-ghost" style="min-height: 40px; font-size: 13.5px;">Cancel</button>
                        </div>
                    </div>
                @else
                    <div class="flex flex-wrap gap-2">
                        @unless ($course->isVisible())
                            <button wire:click="approve" wire:confirm="Approve and publish this course? The creator will be notified by email."
                                class="ig-btn ig-btn-primary" style="min-height: 40px; font-size: 13.5px; background: #15803d;">
                                Approve &amp; publish
                            </button>
                        @endunless
                        <button wire:click="startDecision('changes')" class="ig-btn ig-btn-ghost" style="min-height: 40px; font-size: 13.5px;">Request changes</button>
                        <button wire:click="startDecision('reject')" class="ig-btn ig-btn-ghost" style="min-height: 40px; font-size: 13.5px; color: #b91c1c;">Reject</button>
                    </div>
                @endif
            @endif

            @if ($course->moderation_status === \App\Models\Course::STATUS_REJECTED && $course->rejection_reason)
                <div class="mt-4 rounded-lg border px-4 py-3 text-[13px]" style="border-color: #fecaca; background: #fef2f2; color: #991b1b;">
                    <p class="font-bold">Rejection reason</p>
                    <p class="mt-1 whitespace-pre-line break-words">{{ $course->rejection_reason }}</p>
                </div>
            @elseif ($course->moderation_note)
                <div class="mt-4 rounded-lg border px-4 py-3 text-[13px]" style="border-color: #fde68a; background: #fffbeb; color: #92400e;">
                    <p class="font-bold">Latest feedback</p>
                    <p class="mt-1 whitespace-pre-line break-words">{{ $course->moderation_note }}</p>
                </div>
            @endif
        </section>

        {{-- Suspension --}}
        <section aria-label="Content moderation" class="ig-card p-5 min-w-0">
            <h2 class="ig-h2 text-[16px] mb-1">Suspension</h2>
            <p class="ig-meta text-[12.5px] mb-4">A suspended course is hidden publicly and cannot be purchased. The creator still sees it marked as suspended. Nothing is deleted.</p>
            @if ($course->suspended_at)
                <button wire:click="restore" wire:confirm="Restore this course to its previous state?"
                    class="ig-btn ig-btn-primary" style="min-height: 40px; font-size: 13.5px; background: #15803d;">Restore course</button>
            @else
                @if ($confirmingSuspension)
                    <div class="space-y-3 max-w-xl">
                        <label class="block text-[13px] font-bold" style="color: var(--ig-ink);">Suspension reason (optional)
                            <textarea wire:model="suspendReason" rows="2" maxlength="500" placeholder="e.g. Copyright concern…"
                                class="mt-1.5 w-full rounded-lg border px-3.5 py-2.5 text-[14px] font-normal" style="border-color: var(--ig-line); background: #fff;"></textarea>
                        </label>
                        @error('suspendReason') <p class="text-[12.5px] break-words" style="color: #dc2626;">{{ $message }}</p> @enderror
                        <div class="flex flex-wrap gap-2">
                            <button wire:click="suspend" class="ig-btn" style="min-height: 40px; font-size: 13.5px; background: #b91c1c; color: #fff;">Confirm suspension</button>
                            <button wire:click="cancelSuspend" class="ig-btn ig-btn-ghost" style="min-height: 40px; font-size: 13.5px;">Cancel</button>
                        </div>
                    </div>
                @else
                    <button wire:click="startSuspend" class="ig-btn" style="min-height: 40px; font-size: 13.5px; background: #b91c1c; color: #fff;">Suspend course</button>
                @endif
            @endif
        </section>
    </div>
</div>
