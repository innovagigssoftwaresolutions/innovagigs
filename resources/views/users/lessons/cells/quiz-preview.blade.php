<section class="quiz-container border rounded-2xl p-4 sm:p-5 space-y-4" aria-label="Quiz preview">
    <div>
        <h3 class="font-extrabold text-[17px]" style="color:var(--ig-ink);">{{ $quiz->title ?: 'Knowledge check' }}</h3>
        @if (filled($quiz->meta['description'] ?? null))
            <p class="ig-meta text-[13px] mt-1">{{ $quiz->meta['description'] }}</p>
        @endif
    </div>
    @foreach ($quiz->questions->sortBy('order')->values() as $question)
        <div class="space-y-2">
            <p class="text-[13px] font-bold" style="color:var(--ig-ink);">{{ $loop->iteration }}. {{ $question->text }}</p>
            <ul class="space-y-1.5">
                @foreach ($question->answers->sortBy('order') as $answer)
                    <li class="rounded-lg border px-3 py-2 text-[13px] {{ $answer->is_correct ? 'bg-green-50' : 'bg-white' }}"
                        style="border-color:{{ $answer->is_correct ? '#86efac' : 'var(--ig-line)' }};">
                        {{ $answer->text }}
                        @if ($answer->is_correct)<span class="font-bold text-green-700"> · Correct answer</span>@endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
    <p class="ig-meta text-[12px]">Preview only — learners will select an answer and submit this quiz.</p>
</section>
