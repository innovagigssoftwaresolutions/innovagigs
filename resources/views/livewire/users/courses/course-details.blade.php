<div class="grid grid-cols-1 lg:grid-cols-4 gap-6">

    <!-- Main Learning Area -->
    <div class="lg:col-span-3">

        <div class="lesson-panel"
            style="border: 1px solid rgba(128,128,128,0.2); border-radius: 24px; overflow: hidden; display: flex; flex-direction: column; transition: all 0.3s ease;">

            {{-- HERO SECTION --}}
            <div style="position: relative; height: 320px; width: 100%; overflow: hidden;">
                <img src="{{ $course->thumbnail ?? 'https://picsum.photos/800/400' }}" alt="{{ $course->name }}"
                    style="width: 100%; height: 100%; object-fit: cover;">

                {{-- Glassmorphism Overlay --}}
                <div
                    style="position: absolute; inset: 0; background: linear-gradient(to bottom, rgba(0,0,0,0.2), rgba(0,0,0,0.8)); display: flex; align-items: flex-end; padding: 40px;">
                    <div>
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px;">
                            <span
                                style="background: rgba(255,255,255,0.2); backdrop-filter: blur(10px); color: white; padding: 4px 12px; border-radius: 8px; font-size: 11px; font-weight: 800; text-transform: uppercase; border: 1px solid rgba(255,255,255,0.3);">
                                v{{ $course->version }}
                            </span>
                            <span
                                style="background: #2563eb; color: white; padding: 4px 12px; border-radius: 8px; font-size: 11px; font-weight: 800; text-transform: uppercase;">
                                {{ $lesson->meta['level'] ?? 'Beginner' }}
                            </span>
                        </div>
                        <h1
                            style="color: white; font-weight: 800; font-size: 36px; letter-spacing: -0.02em; margin: 0;">
                            {{ $course->name }}
                        </h1>
                    </div>
                </div>
            </div>

            {{-- CONTENT BODY --}}
            <div style="padding: 40px;">

                {{-- PRO TIP SECTION --}}
                <div style="margin-bottom: 40px;">
                    <h2
                        style="font-size: 14px; font-weight: 800; text-transform: uppercase; letter-spacing: 2px; color: #2563eb; margin-bottom: 16px; display: flex; align-items: center; gap: 8px;">
                        <span style="width: 20px; height: 2px; background: #2563eb;"></span> Pro Tip
                    </h2>
                    <p style="font-size: 18px; line-height: 1.7; opacity: 0.8; margin-bottom: 24px;">
                        Don't worry if concepts feel challenging at first. Our beginner-friendly approach is designed
                        for you to learn at your own pace—feel free to revisit lessons as many times as you need!
                    </p>

                    {{-- Strategy Card --}}
                    <div
                        style="background: rgba(37, 99, 235, 0.05); border-left: 4px solid #2563eb; padding: 24px; border-radius: 12px; margin: 24px 0;">
                        <ul
                            style="list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 12px;">
                            <li style="display: flex; gap: 12px; font-size: 15px; font-weight: 600;">
                                <span style="color: #2563eb;">01.</span>
                                <span>Important: Take your time with each lesson. This is a marathon, not a
                                    sprint.</span>
                            </li>
                            <li style="display: flex; gap: 12px; font-size: 15px; opacity: 0.8;">
                                <span style="color: #2563eb;">02.</span>
                                <span>Complete all lessons and practice the quizzes to maximize your learning
                                    value.</span>
                            </li>
                        </ul>
                    </div>
                </div>

                {{-- WARNING/NOTIFICATION SECTION --}}
                <div
                    style="background: rgba(249, 115, 22, 0.08); border: 1px solid rgba(249, 115, 22, 0.2); padding: 20px; border-radius: 16px; margin-bottom: 40px; display: flex; gap: 16px;">
                    <div style="color: #f97316; flex-shrink: 0;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="16" x2="12" y2="12"></line>
                            <line x1="12" y1="8" x2="12.01" y2="8"></line>
                        </svg>
                    </div>
                    <div>
                        <p style="margin: 0; font-size: 14px; font-weight: 600; color: #ea580c; line-height: 1.5;">
                            Note: Quizzes are required for certificates.
                        </p>
                        <p style="margin: 4px 0 0 0; font-size: 13px; opacity: 0.7; line-height: 1.5;">
                            Failure to attempt quizzes may restrict certificate access. However, your learning flow is
                            not blocked—you can proceed and return to quizzes later.
                        </p>
                    </div>
                </div>

                <hr style="border: none; border-top: 1px solid rgba(128,128,128,0.15); margin: 40px 0;">

                {{-- DESCRIPTION SECTION --}}
                <div style="margin-bottom: 40px;">
                    <h3 style="font-size: 22px; font-weight: 800; margin-bottom: 12px; letter-spacing: -0.01em;">
                        Course Overview
                    </h3>
                    <p style="font-size: 16px; line-height: 1.8; opacity: 0.75; padding-left: 4px;">
                        {{ $course->description }}
                    </p>
                </div>

                {{-- ACTION BUTTON --}}
                @php
                $firstLesson = optional(optional($course->modules->first())->lessons->first());
                @endphp

                @if($firstLesson)
                <div style="padding-top: 20px;">
                    <a href="{{ route('learn.lesson', [$course->slug, $firstLesson->slug]) }}"
                        style="display: inline-flex; align-items: center; justify-content: center; padding: 16px 32px; background: #2563eb; color: #ffffff; text-decoration: none; border-radius: 16px; font-size: 16px; font-weight: 700; transition: all 0.3s ease; box-shadow: 0 10px 20px rgba(37, 99, 235, 0.2);"
                        onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 15px 30px rgba(37, 99, 235, 0.3)'; this.style.background='#1d4ed8';"
                        onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 10px 20px rgba(37, 99, 235, 0.2)'; this.style.background='#2563eb';">
                        Start Learning Now <span style="margin-left: 10px;">→</span>
                    </a>
                </div>
                @endif

            </div>
        </div>

    </div>

    <!-- Table of Contents -->
    <div class="lg:col-span-1">
        <div class="toc-panel border border-gray-200 dark:border-zinc-700 p-4 rounded-lg">
            <h3 class="text-gray-900 dark:text-white font-semibold mb-4">
                Course Modules
            </h3>

            <ul class="space-y-2">
                @foreach($course->modules as $module)
                <li class="text-sm text-gray-700 dark:text-gray-300">
                    <div class="font-semibold">
                        {{ $module->title }}
                    </div>

                    <ul class="ml-4 mt-1 space-y-1">
                        @foreach($module->lessons as $lesson)
                        @php
                        $completed = \App\Models\LessonProgress::where('lesson_id', $lesson->id)
                        ->where('user_id', auth()->id())
                        ->where('completed', true)
                        ->exists();
                        @endphp
                        <li class="text-xs opacity-80">
                            <a href="{{ route('learn.lesson', [$course->slug, $lesson->slug]) }}" target="_blank"
                                rel="noopener noreferrer">
                                @if($completed)
                                <span class="text-green-500 font-bold">✓</span>
                                @else
                                <span class="text-gray-400 font-bold">•</span>
                                @endif
                                {{ $lesson->title }}
                            </a>
                        </li>
                        @endforeach
                    </ul>
                </li>
                @endforeach
            </ul>
        </div>
    </div>

</div>