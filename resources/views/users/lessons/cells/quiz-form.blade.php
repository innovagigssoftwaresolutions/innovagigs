{{-- Knowledge check. Rendered inline at a quiz cell (or legacy bottom position) by
     livewire.learn.lesson-player. Requires the LessonPlayer Livewire scope
     ($quiz, $responses, $quizSubmitted, $quizPassed, $quizScore,
     $showCorrectAnswers). --}}
@php
    $totalQuestions = $quiz->questions->count();
    $answeredCount = ($quizSubmitted ?? false)
        ? $totalQuestions
        : count(array_filter($responses ?? [], fn ($v) => $v !== null && $v !== ''));
    $quizPercent = $totalQuestions > 0 ? (int) round($answeredCount / $totalQuestions * 100) : 0;
@endphp
<div class="quiz-container border rounded-2xl p-4 sm:p-6 space-y-5">
    <div class="flex items-baseline justify-between gap-3">
        <h3 class="font-extrabold text-[17px]" style="color: var(--ig-ink);">{{ $quiz->title ?: 'Knowledge check' }}</h3>
        <span class="ig-meta text-[12.5px] tabular-nums shrink-0">{{ $answeredCount }} / {{ $totalQuestions }}</span>
    </div>
    @if (filled($quiz->meta['description'] ?? null))
        <p class="ig-meta text-[14px] leading-relaxed -mt-3">{{ $quiz->meta['description'] }}</p>
    @endif
    <div style="max-width: 200px; margin-top: -12px;">
        <x-learn.progress-bar :value="$quizPercent" label="Quiz progress" />
    </div>

    {{-- QUESTIONS --}}
    @foreach ($quiz->questions as $question)
        <div class="space-y-2.5">
            <p class="ig-meta text-[12px] font-bold">Question {{ $loop->iteration }} of {{ $totalQuestions }}</p>
            <p class="font-semibold text-[15px] leading-snug" style="color: var(--ig-ink);">
                {{ $question->text }}
            </p>
            @if ($errors->has("responses.{$question->id}"))
                <p class="text-[13px] font-semibold" role="alert" style="color:#dc2626;">
                    {{ $errors->first("responses.{$question->id}") }}
                </p>
            @endif
            <div class="space-y-2">
                @foreach ($question->answers as $answer)
                    @php
                        $selected = ($responses[$question->id] ?? null) == $answer->id;
                        $isCorrect = $answer->is_correct;

                        // Default Neutral Style
                        $innerStyle =
                            'border: 1px solid rgba(128,128,128,0.2); background: transparent; color: inherit;';

                        if ($quizSubmitted) {
                            if ($selected && $isCorrect) {
                                // Correct Selection
                                $innerStyle =
                                    'border: 1px solid #16a34a; background: #f0fdf4; color: #16a34a; font-weight: 600;';
                            } elseif ($selected && !$isCorrect) {
                                // Wrong Selection
                                $innerStyle =
                                    'border: 1px solid #dc2626; background: #fef2f2; color: #dc2626; font-weight: 600;';
                            } elseif ($showCorrectAnswers && $isCorrect) {
                                // Reveal Correct Answer (if user missed it)
                                $innerStyle =
                                    'border: 1px dashed #16a34a; background: #f0fdf4; color: #16a34a;';
                            }
                        } elseif ($selected) {
                            // Active selection before submission
                            $innerStyle = "border: 2px solid #2563eb; background: rgba(37, 99, 235, 0.05); color: #2563eb;
        font-weight: 600;";
                        }
                    @endphp

                    <label class="flex items-center gap-3 p-3 rounded-xl cursor-pointer transition-all"
                        style="{{ $innerStyle }} margin-bottom: 8px;">

                        <input type="radio" wire:model="responses.{{ $question->id }}"
                            value="{{ $answer->id }}" @disabled($quizSubmitted)
                            style="cursor: pointer; width: 18px; height: 18px;" required>

                        <span style="font-size: 15px;">{{ $answer->text }}</span>

                        {{-- Optional Status Icon --}}
                        @if ($quizSubmitted && $selected)
                            <span style="margin-left: auto; font-size: 14px;">
                                {{ $isCorrect ? '✅' : '❌' }}
                            </span>
                        @endif
                    </label>
                @endforeach

                @if ($quizSubmitted)
                    <div class="mt-2 flex items-center gap-2 text-sm" style="color:rgb(32, 168, 32) ;">
                        <span class="text-lg">✅</span>
                        <span>
                            <strong>Correct answer:</strong>
                            {{ $question->answers->firstWhere('is_correct', true)?->text }}
                        </span>
                    </div>
                @endif
            </div>
        </div>
    @endforeach

    {{-- RESULT --}}
    @if ($quizSubmitted)
        <div class="border-t pt-4 space-y-2" style="border-color: var(--ig-line);">
            @if ($quizPassed)
                <p class="font-bold text-[15px]" style="color: var(--ig-green-ink);">
                    ✔ {{ $quizScore }}% — you passed. Continue when ready.
                </p>
            @else
                <p class="font-bold text-[15px] flex flex-wrap items-center gap-3" style="color: var(--ig-danger);">
                    <span>✖ {{ $quizScore }}% — review the answers and try again.</span>
                    <button type="button" wire:click="resetQuiz"
                        class="ig-btn ig-btn-ghost" style="min-height: 42px; padding: 8px 18px; font-size: 13.5px;">
                        Retry
                    </button>
                </p>
            @endif
        </div>
    @else
        <button wire:click="submitQuiz" wire:confirm="Are you sure you want to submit your quiz?"
            wire:loading.attr="disabled" wire:target="submitQuiz"
            class="ig-btn ig-btn-primary w-full sm:w-auto" style="min-height: 46px;">
            <span wire:loading wire:target="submitQuiz" class="ig-spinner"></span>
            <span wire:loading.remove wire:target="submitQuiz">Check answers</span>
            <span wire:loading wire:target="submitQuiz">Checking…</span>
        </button>
    @endif

</div>
