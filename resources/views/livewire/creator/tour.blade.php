<div>
    @if ($open)
        @php
            $total = count($steps);
            $current = $steps[$step] ?? $steps[0];
            $progress = (int) round((($step + 1) / $total) * 100);
            $isLast = $step === $total - 1;
        @endphp

        <div class="fixed inset-0 z-[100] flex items-end sm:items-center justify-center p-0 sm:p-6"
            role="dialog" aria-modal="true" aria-labelledby="creator-tour-title"
            x-data
            x-on:keydown.escape.window="$wire.skip()"
            wire:key="creator-tour-{{ $step }}">
            <div class="absolute inset-0 bg-slate-900/55 backdrop-blur-[2px]" wire:click="skip" aria-hidden="true"></div>

            <div class="relative w-full sm:max-w-lg rounded-t-3xl sm:rounded-3xl bg-white shadow-2xl overflow-hidden"
                style="border: 1px solid var(--ig-line);">
                <div class="h-1.5 w-full bg-slate-100" role="progressbar" aria-valuemin="0" aria-valuemax="100"
                    aria-valuenow="{{ $progress }}" aria-label="Tour progress">
                    <div class="h-full bg-blue-600 transition-[width] duration-300" style="width: {{ $progress }}%;"></div>
                </div>

                <div class="p-5 sm:p-7">
                    <div class="flex items-center justify-between gap-3">
                        <p class="ig-eyebrow text-[11px]">Educator tour · Step {{ $step + 1 }} of {{ $total }}</p>
                        <button type="button" wire:click="skip"
                            class="ig-meta text-[12.5px] font-bold hover:underline" aria-label="Skip tour">
                            Skip tour
                        </button>
                    </div>

                    <div class="mt-4 flex items-start gap-3">
                        <span class="shrink-0 inline-flex h-10 w-10 items-center justify-center rounded-2xl text-[15px] font-extrabold"
                            style="background: var(--ig-learn-soft, #eff6ff); color: var(--ig-learn, #2563eb);"
                            aria-hidden="true">{{ $step + 1 }}</span>
                        <div class="min-w-0">
                            <h2 id="creator-tour-title" class="ig-h2 text-[19px] leading-snug">{{ $current['title'] }}</h2>
                            <p class="mt-2 text-[14px] leading-relaxed" style="color: var(--ig-muted);">{{ $current['body'] }}</p>
                            <p class="mt-3 inline-flex rounded-lg px-2.5 py-1.5 text-[12px] font-bold"
                                style="background: #f8fafc; color: var(--ig-ink);">{{ $current['hint'] }}</p>
                        </div>
                    </div>

                    <div class="mt-6 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <button type="button" wire:click="back" @disabled($step === 0)
                                class="ig-btn ig-btn-ghost" style="min-height: 40px; font-size: 13px;"
                                @if ($step === 0) disabled @endif>
                                ← Back
                            </button>
                            <button type="button" wire:click="restart"
                                class="ig-meta text-[12.5px] font-bold hover:underline px-2">
                                Restart
                            </button>
                        </div>
                        <button type="button" wire:click="next"
                            class="ig-btn ig-btn-primary" style="min-height: 40px; font-size: 13.5px;">
                            {{ $isLast ? 'Finish tour' : 'Next →' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
