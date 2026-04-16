<div class="" wire:key="lesson-player-{{ $lesson->id }}">

    <style>
        .nav-bar {
            padding: 12px 16px;
        }

        /* Default Desktop Styles */
        .nav-btn {
            padding: 10px 20px;
            font-size: 14px;
        }

        .btn-icon {
            display: none;
        }

        /* Hide single arrows on desktop */
        .course-title {
            font-size: 16px;
        }

        .module-title {
            font-size: 14px;
        }



        /* Mobile Styles (Screens smaller than 640px) */
        @media screen and (max-width: 640px) {
            .nav-bar {
                padding: 8px 12px;
                font-size: 10px;
            }

            .nav-btn {
                padding: 2px 12px;
                /* Smaller padding */
                min-width: 44px;
                /* Circular feel for icon-only */
            }

            /* Swap text for icons to save space */
            .btn-text {
                display: none;
            }

            .btn-icon {
                display: inline-block;
                font-size: 18px;
                font-weight: bold;
            }

            /* Shrink the center text so it doesn't wrap awkwardly */
            .course-title {
                font-size: 11px;
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }

            .module-title {
                font-size: 12px;
                display: -webkit-box;
                -webkit-line-clamp: 1;
                /* Limit to 1 line */
                -webkit-box-orient: vertical;
                overflow: hidden;
            }
        }
    </style>
    {{-- MAIN LEARNING AREA --}}
    <div class="lg:col-span-3 space-y-6">
        {{-- 1. PREMIUM NAV BAR --}}
        <div class="nav-bar-container" style="padding: 0.5rem 1rem; margin-bottom: 2rem;">

            {{-- Tailwind handles the BG and Blur here --}}
            <div class="bg-white dark:bg-zinc-800 bg-opacity-40 backdrop-filter backdrop-blur-xl"
                style="border: 1px solid rgba(128,128,128,0.2); border-radius: 20px; display: flex; align-items: center; justify-content: space-between; padding: 10px 16px; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05);">

                {{-- Previous Button --}}
                <div style="flex: 1; display: flex; justify-content: flex-start;">
                    @if($previousLesson)
                    <a href="{{ route('learn.lesson', [$course->slug, $previousLesson->slug]) }}"
                        style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; background: #2563eb; color: #ffffff; text-decoration: none; border-radius: 12px; font-size: 13px; font-weight: 700; transition: all 0.2s ease;"
                        onmouseover="this.style.background='#1d4ed8'; this.style.transform='translateX(-3px)';"
                        onmouseout="this.style.background='#2563eb'; this.style.transform='translateX(0)';">
                        <span class="desktop-text">← Previous</span>
                        <span class="mobile-icon" style="display:none;">←</span>
                    </a>
                    @endif
                </div>

                {{-- Center Info: Breadcrumbs --}}
                <div style="flex: 2; text-align: center; padding: 0 10px;">
                    <div class="text-gray-900 dark:text-white"
                        style="font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; opacity: 0.5; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                        {{ $course->name }}
                    </div>
                    <div class="text-gray-900 dark:text-white"
                        style="font-size: 14px; font-weight: 700; letter-spacing: -0.01em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                        {{ $lesson->module->title }}
                    </div>
                </div>

                {{-- Next Button --}}
                <div style="flex: 1; display: flex; justify-content: flex-end;">
                    @if($nextLesson)
                    <a href="{{ route('learn.lesson', [$course->slug, $nextLesson->slug]) }}"
                        style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; background: #2563eb; color: #ffffff; text-decoration: none; border-radius: 12px; font-size: 13px; font-weight: 700; transition: all 0.2s ease;"
                        onmouseover="this.style.background='#1d4ed8'; this.style.transform='translateX(3px)';"
                        onmouseout="this.style.background='#2563eb'; this.style.transform='translateX(0)';">
                        <span class="desktop-text">Next →</span>
                        <span class="mobile-icon" style="display:none;">→</span>
                    </a>
                    @endif
                </div>
            </div>
        </div>

        <style>
            /* Responsive text for buttons */
            @media (max-width: 640px) {
                .desktop-text {
                    display: none !important;
                }

                .mobile-icon {
                    display: inline !important;
                    font-size: 18px;
                }
            }
        </style>

        {{-- 2. CINEMATIC VIDEO SECTION --}}
        <div style="width: 100%; max-width: 1000px; margin: 0 auto; padding: 0 1rem;">
            @if($lesson->content_type === 'video')
            <div class="video-wrapper"
                style="position: relative; padding-top: 56.25%; background: #000; border-radius: 24px; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); border: 1px solid rgba(128,128,128,0.1);">
                @if($lesson->video_type === 'youtube' || $lesson->video_type === 'vimeo')
                <div class="iframe-container" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;">
                    {!! $lesson->video_source !!}
                </div>
                @elseif($lesson->video_type === 'file')
                <video playsinline controls preload="metadata"
                    style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: contain;">
                    <source src="{{ $lesson->video_source }}" type="video/mp4">
                </video>
                @endif
            </div>
            @endif
        </div>

        <style>
            /* Ensure iframe covers the container */
            .iframe-container iframe {
                width: 100% !important;
                height: 100% !important;
                border: none !important;
            }



            /* Responsive text for buttons */
            @media (max-width: 640px) {
                .desktop-text {
                    display: none !important;
                }

                .mobile-icon {
                    display: inline !important;
                    font-size: 18px;
                }

                .nav-bar-container {
                    top: 0.5rem;
                }
            }
        </style>


        {{-- LESSON DETAILS --}}
        <div
            style="border: 1px solid rgba(128,128,128,0.2); border-radius: 24px; overflow: hidden; background: transparent;margin-top: 2rem; box-shadow: 0 10px 30px rgba(0,0,0,0.05);" wire:ignore>

            {{-- LESSON CONTENT --}}
            <div style="padding: 40px 24px;">
                <h1 class="text-gray-900 dark:text-white"
                    style="font-size: 32px; font-weight: 800; letter-spacing: -0.02em; margin-bottom: 24px;">
                    {{ $lesson->title }}
                </h1>

                {{-- CONTENT BLOCKS --}}
                @if(is_array($lesson->content))
                <div style="display: flex; flex-direction: column; gap: 32px;">
                    @foreach($lesson->content as $block)
                    @includeIf('users.lessons.blocks.' . $block['type'], ['data' => $block['data']])
                    @endforeach
                </div>
                @endif

                {{-- FILE ATTACHMENTS SECTION --}}
                @if(!empty($lesson->attachments))
                <div style="margin-top: 48px; padding-top: 32px; border-top: 1px solid rgba(128,128,128,0.15);">
                    @include('users.lessons.blocks.file', ['data' => $lesson->attachments])
                </div>
                @endif
            </div>
        </div>

        <br>


        {{-- QUIZ --}}
        @if($quiz)
        <h2 class="text-2xl font-semibold mt-5 dark:text-white"> Lesson Quiz</h2>
        <div class="quiz-container border rounded-xl p-6 space-y-6">

            <div class="rounded-2xl "
                style="position: relative; padding: 24px; background: rgba(255,255,255,0.02); backdrop-filter: blur(8px); margin-bottom: 30px;">

                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    {{-- Left Side: Titles --}}
                    <div>
                        <h2 class="text-2xl font-bold tracking-tight dark:text-white"
                            style="margin: 0; line-height: 1.2;">
                            Quiz: {{ $quiz->title }}
                        </h2>
                        <div class=" items-center gap-x-4 gap-y-1 mt-2">
                            <p class="text-sm font-medium dark:text-gray-400" style="margin: 0; opacity: 0.8;">
                                <span style="color: #3b82f6;">●</span> Passing Score: <span class="dark:text-white">{{
                                    $quiz->passing_score }}%</span>
                            </p>
                            <p class="text-sm font-medium dark:text-gray-400" style="margin: 0; opacity: 0.8;">
                                <span style="color: #6366f1;">●</span> Attempts Used: <span class="dark:text-white">{{
                                    $attemptNumber - 1 }}</span>
                            </p>
                        </div>
                    </div>

                    {{-- Right Side: Status Badges --}}
                    <div class="flex flex-col items-end gap-2">
                        @if($quizSubmitted && $quizPassed)
                        <span class="inline-flex items-center px-3 py-1 rounded-full font-bold uppercase tracking-wider"
                            style="background-color: rgb(142, 244, 142); color: rgb(22, 101, 22);">
                            ✔ Successfully Passed
                        </span>
                        @else
                        <span
                            class="inline-flex items-center px-3 py-1 rounded-full text-lg font-bold uppercase tracking-wider"
                            style="background-color: rgb(215, 228, 255); color: rgb(27, 75, 153);">
                            ✎ Quiz in Progress
                        </span>
                        @endif
                    </div>
                </div>

                {{-- @if($showCorrectAnswers && !$quizPassed) --}}
                <div
                    class="mt-4 p-3 rounded-lg bg-orange-50 dark:bg-orange-900/20 border border-orange-100 dark:border-orange-800/50">
                    <p class="text-sm text-orange-600 dark:text-orange-400 font-medium"
                        style="margin: 0; display: flex; align-items: center; gap: 8px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="16" x2="12" y2="12"></line>
                            <line x1="12" y1="8" x2="12.01" y2="8"></line>
                        </svg>
                        Correct answers are now revealed to help you improve after several attempts on your own.
                    </p>
                </div>
                {{-- @endif --}}

                <hr style="margin-top: 20px; border: 0; border-top: 1px solid rgba(0,0,0,0.1); opacity: 0.1;"
                    class="dark:border-gray-700">
            </div>

            {{-- QUESTIONS --}}
            @foreach($quiz->questions as $question)
            <div class="space-y-3">
                <p class="font-medium">
                    {{ $loop->iteration }}. {{ $question->text }}
                </p>
                <div class="space-y-2">
                    @foreach($question->answers as $answer)
                    @php
                    $selected = ($responses[$question->id] ?? null) == $answer->id;
                    $isCorrect = $answer->is_correct;

                    // Default Neutral Style
                    $innerStyle = "border: 1px solid rgba(128,128,128,0.2); background: transparent; color: inherit;";

                    if ($quizSubmitted) {
                    if ($selected && $isCorrect) {
                    // Correct Selection
                    $innerStyle = "border: 1px solid #16a34a; background: #f0fdf4; color: #16a34a; font-weight: 600;";
                    } elseif ($selected && !$isCorrect) {
                    // Wrong Selection
                    $innerStyle = "border: 1px solid #dc2626; background: #fef2f2; color: #dc2626; font-weight: 600;";
                    } elseif ($showCorrectAnswers && $isCorrect) {
                    // Reveal Correct Answer (if user missed it)
                    $innerStyle = "border: 1px dashed #16a34a; background: #f0fdf4; color: #16a34a;";
                    }
                    } elseif ($selected) {
                    // Active selection before submission
                    $innerStyle = "border: 2px solid #2563eb; background: rgba(37, 99, 235, 0.05); color: #2563eb;
                    font-weight: 600;";
                    }
                    @endphp

                    <label class="flex items-center gap-3 p-3 rounded-xl cursor-pointer transition-all"
                        style="{{ $innerStyle }} margin-bottom: 8px;">

                        <input type="radio" wire:model="responses.{{ $question->id }}" value="{{ $answer->id }}"
                            @disabled($quizSubmitted) style="cursor: pointer; width: 18px; height: 18px;" required>

                        <span style="font-size: 15px;">{{ $answer->text }}</span>

                        {{-- Optional Status Icon --}}
                        @if($quizSubmitted && $selected)
                        <span style="margin-left: auto; font-size: 14px;">
                            {{ $isCorrect ? '✅' : '❌' }}
                        </span>
                        @endif
                    </label>
                    @endforeach

                    {{-- ✅ SHOW CORRECT ANSWER ONCE --}}
                    @if($quizSubmitted && !$quizPassed && $showCorrectAnswers)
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
            @if($quizSubmitted)
            <div class="border-t pt-4 space-y-2">
                <p class="font-semibold">
                    Score: {{ $quizScore }}%
                </p>

                @if($quizPassed)
                <p class="font-medium text-green-600">
                    ✔ Quiz passed — you may proceed to the next lesson!
                </p>
                @else
                <p class="font-medium text-red-600 flex items-center">
                    ✖ Quiz failed — please retry
                    <button type="button" wire:click="resetQuiz"
                        class="ml-4 px-2 py-1 mx-2 text-sm font-medium text-white bg-red-500 rounded-lg">
                        Retry
                    </button>
                </p>
                @endif
            </div>
            @else
            <button wire:click="submitQuiz"
                class="inline-flex items-center px-6 py-3 bg-green-500 hover:bg-green-600 text-white font-medium rounded-lg">
                Submit Quiz
            </button>
            @endif

        </div>
        @endif


        {{-- LESSON FOOTER ACTIONS --}}
        <div class="lesson-actions-bar"
            style="margin-top: 60px; padding: 30px 0; border-top: 1px solid rgba(128,128,128,0.15); display: flex; align-items: center; justify-content: space-between; gap: 20px;">

            {{-- Left Side: Back to Curriculum --}}
            <a href="{{ route('my-course', $course->slug) }}" class="group"
                style="display: inline-flex; align-items: center; gap: 10px; padding: 12px 20px; border-radius: 14px; border: 1px solid rgba(128,128,128,0.2); text-decoration: none; color: inherit; transition: all 0.3s ease;"
                onmouseover="this.style.background='rgba(128,128,128,0.05)'; this.style.borderColor='rgba(128,128,128,0.4)';"
                onmouseout="this.style.background='transparent'; this.style.borderColor='rgba(128,128,128,0.2)';">
                <span
                    style="display: flex; align-items: center; justify-content: center; width: 24px; height: 24px; border-radius: 8px; background: rgba(128,128,128,0.1); font-size: 14px;">
                    ☰
                </span>
                <span class="text-gray-900 dark:text-white"
                    style="font-size: 14px; font-weight: 600; letter-spacing: -0.01em;">
                    Back to Table of Contents
                </span>
            </a>

            {{-- Right Side: Navigation / Completion --}}
            <div style="display: flex; align-items: center; gap: 12px;">

                {{-- Logic for Next Lesson --}}
                @if($nextLesson)
                <a href="{{ route('learn.lesson', [$course->slug, $nextLesson->slug]) }}"
                    style="display: inline-flex; align-items: center; gap: 10px; padding: 14px 28px; background: #2563eb; color: #ffffff; text-decoration: none; border-radius: 16px; font-size: 15px; font-weight: 700; transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275); box-shadow: 0 10px 20px rgba(37, 99, 235, 0.2);"
                    onmouseover="this.style.transform='translateY(-3px)'; this.style.filter='brightness(1.1)';"
                    onmouseout="this.style.transform='translateY(0)'; this.style.filter='brightness(1)';">
                    Next Lesson <span style="font-size: 18px;">→</span>
                </a>
                @else
                {{-- This appears only at the very end of the course --}}
                <button wire:click="markCompleted"
                    style="display: inline-flex; align-items: center; gap: 10px; padding: 14px 28px; background: linear-gradient(135deg, #7c3aed, #2563eb); color: #ffffff; border: none; border-radius: 16px; font-size: 15px; font-weight: 700; cursor: pointer; transition: all 0.3s ease; box-shadow: 0 10px 20px rgba(124, 58, 237, 0.2);"
                    onmouseover="this.style.transform='translateY(-3px) scale(1.02)'; this.style.filter='brightness(1.1)';"
                    onmouseout="this.style.transform='translateY(0) scale(1)'; this.style.filter='brightness(1)';">
                    ✨ Finish Course
                </button>
                @endif
            </div>
        </div>

        {{-- Responsive Mobile Adjustment --}}
        <style>
            @media (max-width: 640px) {
                .lesson-actions-bar {
                    flex-direction: column-reverse;
                    align-items: stretch;
                    text-align: center;
                }

                .lesson-actions-bar a,
                .lesson-actions-bar button {
                    width: 100%;
                    justify-content: center;
                }
            }
        </style>

    </div>

    {{-- JS for code highlighting --}}
    <script>
        document.addEventListener('livewire:navigated', () => {
            if (window.Prism) {
                Prism.highlightAll();
            }
        });
    </script>


</div>