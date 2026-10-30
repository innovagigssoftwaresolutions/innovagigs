<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-7xl mx-auto space-y-5 min-w-0">
        <header>
            <h1 class="ig-display text-[22px] sm:text-[26px]">Reviews</h1>
            <p class="ig-meta mt-1 text-[13px]">Inspect learner feedback. Hide problematic reviews explicitly — never auto-delete.</p>
        </header>

        @if (session('status'))
            <div class="rounded-lg border px-4 py-3 text-[13.5px] font-semibold break-words" style="border-color: #bbf7d0; background: #f0fdf4; color: #15803d;">{{ session('status') }}</div>
        @endif

        <div class="flex flex-wrap gap-2.5">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search review, course or learner…"
                class="rounded-lg border px-3.5 py-2 text-[13.5px] bg-white min-w-0 flex-1 sm:max-w-xs" style="border-color: var(--ig-line);">
            <select wire:model.live="status" class="rounded-lg border px-3 py-2 text-[13px] bg-white" style="border-color: var(--ig-line);">
                <option value="all">All statuses</option>
                <option value="visible">Visible</option>
                <option value="hidden">Hidden</option>
            </select>
            <select wire:model.live="rating" class="rounded-lg border px-3 py-2 text-[13px] bg-white" style="border-color: var(--ig-line);">
                <option value="all">All ratings</option>
                <option value="5">5 stars</option>
                <option value="4">4 stars</option>
                <option value="3">3 stars</option>
                <option value="2">2 stars</option>
                <option value="1">1 star</option>
            </select>
        </div>

        @if ($reviews->isEmpty())
            <div class="ig-card p-8 text-center"><p class="ig-meta text-[13.5px]">No reviews found.</p></div>
        @else
            <ul class="space-y-3">
                @foreach ($reviews as $r)
                    <li class="ig-card p-4 min-w-0">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="font-bold text-[13.5px] break-words min-w-0">{{ $r->course->name ?? '—' }}</p>
                            <div class="flex items-center gap-2 shrink-0">
                                <p class="text-[13.5px] font-extrabold" aria-label="{{ $r->rating }} out of 5 stars">
                                    @for ($i = 1; $i <= 5; $i++)
                                        @if ($i <= (int) $r->rating)★@else☆@endif
                                    @endfor
                                </p>
                                <span class="inline-block px-2 py-0.5 rounded-full text-[11.5px] font-bold"
                                    style="{{ $r->hidden_at ? 'background:#fee2e2; color:#b91c1c;' : 'background:#dcfce7; color:#15803d;' }}">
                                    {{ $r->hidden_at ? 'Hidden' : 'Visible' }}
                                </span>
                            </div>
                        </div>
                        @if ($r->review)
                            <p class="mt-1.5 text-[13.5px] leading-relaxed break-words" style="color: var(--ig-ink);">“{{ $r->review }}”</p>
                        @endif
                        <p class="ig-meta mt-2 text-[12px] break-words">{{ $r->user->name ?? 'Learner' }} · {{ $r->created_at->format('M d, Y') }} · Creator: {{ $r->course->creator->name ?? '—' }}</p>
                        @if ($r->hidden_at)
                            <p class="ig-meta mt-1 text-[12px] break-words">Hidden reason: {{ $r->hidden_reason ?: '—' }}</p>
                        @endif

                        <div class="mt-3">
                            @if ($r->hidden_at)
                                <button wire:click="unhide({{ $r->id }})" wire:confirm="Restore this review to public pages?"
                                    class="ig-btn ig-btn-ghost" style="min-height: 36px; padding: 6px 14px; font-size: 12.5px;">Restore review</button>
                            @elseif ($hidingId === $r->id)
                                <div class="space-y-2.5 max-w-xl">
                                    <label class="block text-[12.5px] font-bold" style="color: var(--ig-ink);">Hide reason (optional)
                                        <input type="text" wire:model="hideReason" maxlength="500" placeholder="e.g. Spam / abusive language…"
                                            class="mt-1 w-full rounded-lg border px-3 py-2 text-[13px] font-normal" style="border-color: var(--ig-line); background: #fff;">
                                    </label>
                                    @error('hideReason') <p class="text-[12.5px] break-words" style="color: #dc2626;">{{ $message }}</p> @enderror
                                    <div class="flex flex-wrap gap-2">
                                        <button wire:click="hide" class="ig-btn" style="min-height: 36px; padding: 6px 14px; font-size: 12.5px; background: #b91c1c; color: #fff;">Confirm hide</button>
                                        <button wire:click="cancelHide" class="ig-btn ig-btn-ghost" style="min-height: 36px; padding: 6px 14px; font-size: 12.5px;">Cancel</button>
                                    </div>
                                </div>
                            @else
                                <button wire:click="startHide({{ $r->id }})"
                                    class="ig-btn ig-btn-ghost" style="min-height: 36px; padding: 6px 14px; font-size: 12.5px; color: #b91c1c;">Hide review</button>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4">{{ $reviews->links() }}</div>
        @endif
    </div>
</div>
