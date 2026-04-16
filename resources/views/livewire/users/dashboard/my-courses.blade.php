<div class="px-2 rounded-xl shadow-md mt-5">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-100 mb-4">
        My Courses
    </h3>

    <div class="courses-grid grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        @foreach($courses as $course)
        {{-- The Container: No BG or Text color specified here, allowing Tailwind/Flux to handle it --}}
        <div class="group courses-card-custom"
            onmouseover="this.style.transform='translateY(-6px)'; this.style.boxShadow='0 12px 24px rgba(0,0,0,0.1)';"
            onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='none';"
            style="border: 1px solid rgba(128,128,128,0.2); border-radius: 20px; padding: 24px; display: flex; flex-direction: column; transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); position: relative;">

            {{-- 1. HEADER: Status & Version --}}
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
                @php
                $statusColor = $course['status'] == 'completed' ? '#16a34a' : ($course['status'] == 'in_progress' ?
                '#2563eb' : '#dc2626');
                $statusBg = $course['status'] == 'completed' ? 'rgba(22, 163, 74, 0.12)' : ($course['status'] ==
                'in_progress' ? 'rgba(37, 99, 235, 0.12)' : 'rgba(220, 38, 38, 0.12)');
                @endphp

                <span
                    style="background: {{ $statusBg }}; color: {{ $statusColor }}; padding: 4px 14px; border-radius: 99px; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; border: 1px solid {{ $statusColor }}33;">
                    {{ ucfirst(str_replace('_', ' ', $course['status'])) }}
                </span>

                <span
                    style="font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 11px; opacity: 0.6; border: 1px solid rgba(128,128,128,0.3); padding: 2px 8px; border-radius: 6px; font-weight: 600;">
                    V{{ $course['version'] }}
                </span>
            </div>

            {{-- 2. BODY: Content --}}
            <div style="flex-grow: 1;">
                <h3
                    style="font-size: 20px; font-weight: 700; margin: 0 0 10px 0; letter-spacing: -0.025em; line-height: 1.2;">
                    {{ $course['name'] }}
                </h3>

                <p
                    style="font-size: 14px; line-height: 1.6; opacity: 0.7; margin: 0; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                    {{ Str::limit($course['description'], 85) }}
                </p>

                
                {{-- Author Branding --}}
                <div
                    style="display: flex; align-items: center; gap: 10px; margin-top: 20px; padding-top: 16px; border-top: 1px solid rgba(128,128,128,0.15);">

                    @if($course['creator_avatar'])
                    <img src="{{$course['creator_avatar']}}" alt="{{ $course['creator_name'] }}"
                        style="width: 32px; height: 32px; border-radius: 10px; object-fit: cover; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                    @else
                    <div
                        style="width: 32px; height: 32px; border-radius: 10px; background: linear-gradient(135deg, #2563eb, #3b82f6); display: flex; align-items: center; justify-content: center; color: white; font-size: 11px; font-weight: 900;">
                        {{ strtoupper(substr($course['creator_name'], 0, 2)) }}
                    </div>
                    @endif

                    <div style="display: flex; flex-direction: column;">
                        <span
                            style="font-size: 10px; text-transform: uppercase; opacity: 0.5; font-weight: 700; letter-spacing: 0.5px;">Instructor</span>
                        <span style="font-size: 13px; font-weight: 600;">{{ $course['creator_name'] }}</span>
                    </div>
                </div>
            </div>

            {{-- 3. FOOTER: Progress --}}
            <div style="margin-top: 24px;">
                <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 8px;">
                    <span
                        style="font-size: 11px; font-weight: 700; opacity: 0.5; text-transform: uppercase; letter-spacing: 0.5px;">Progress</span>
                    <span style="font-size: 14px; font-weight: 800; font-variant-numeric: tabular-nums;">{{
                        $course['progress'] }}%</span>
                </div>

                <div
                    style="width: 100%; background: rgba(128,128,128,0.15); height: 8px; border-radius: 10px; overflow: hidden; position: relative;">
                    <div
                        style="width: {{ $course['progress'] }}%; background: {{ $statusColor }}; height: 100%; border-radius: 10px; transition: width 0.8s cubic-bezier(0.34, 1.56, 0.64, 1);">
                    </div>
                </div>
            </div>

            {{-- 4. BUTTON --}}
            <div style="margin-top: 24px;">
                @php
                $btnBg = $course['status'] == 'completed' ? '#16a34a' : '#2563eb';
                @endphp

                <a href="{{ $course['status'] == 'completed' ? '#' : route('my-course', [$course['slug']]) }}"
                    style="display: flex; align-items: center; justify-content: center; width: 100%; padding: 14px; border-radius: 14px; background: {{ $btnBg }}; color: #ffffff; text-decoration: none; font-size: 14px; font-weight: 700; transition: transform 0.2s ease, filter 0.2s ease;"
                    onmouseover="this.style.filter='brightness(1.1)'; this.style.transform='scale(1.02)';"
                    onmouseout="this.style.filter='brightness(1)'; this.style.transform='scale(1)';">
                    @if($course['status'] == 'completed')
                    <span style="margin-right: 8px;">🏆</span> Request Certificate
                    @else
                    Continue Learning <span style="margin-left: 8px;">→</span>
                    @endif
                </a>
            </div>
        </div>
        @endforeach
    </div>

</div>