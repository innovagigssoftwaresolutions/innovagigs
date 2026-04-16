<div class="container mx-auto px-4 py-8">

    <div>
        <h1 class="text-lg font-semibold text-gray-800 dark:text-gray-100">
            My Courses
        </h1>
    </div>
    <br @if(empty($courses)) <p class="text-gray-600 dark:text-zinc-400">
    You are not enrolled in any courses yet.
    </p>
    @else
    <div class="courses-grid grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">

        @foreach($courses as $course)
        <div class="group"
            onmouseover="this.style.transform='translateY(-6px)'; this.style.boxShadow='0 12px 30px rgba(0,0,0,0.1)';"
            onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='none';"
            style="border: 1px solid rgba(128,128,128,0.2); border-radius: 24px; overflow: hidden; display: flex; flex-direction: column; transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); position: relative; height: 100%;">

            <div style="position: relative; height: 160px; width: 100%; overflow: hidden;">
                <img src="{{ $course['thumbnail'] ?? 'https://picsum.photos/600/400?random=7' }}"
                    alt="{{ $course['name'] }}"
                    style="width: 100%; h-full; object-fit: cover; transition: transform 0.6s ease;"
                    onmouseover="this.style.transform='scale(1.08)';" onmouseout="this.style.transform='scale(1)';">

                <div
                    style="position: absolute; top: 12px; left: 12px; background: rgba(0,0,0,0.6); backdrop-filter: blur(8px); color: white; padding: 4px 12px; border-radius: 10px; font-size: 12px; font-weight: 700; border: 1px solid rgba(255,255,255,0.2);">
                    ₦ {{ number_format($course['price'], 0) }}
                </div>
            </div>

            <div style="padding: 20px; display: flex; flex-direction: column; flex-grow: 1;">

                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                    <span
                        style="font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; opacity: 0.5;">
                        Version {{ $course['version'] }}
                    </span>
                    {{-- If you still have status, you can put the badge here --}}
                </div>

                <h2
                    style="font-size: 18px; font-weight: 700; margin: 0 0 8px 0; line-height: 1.3; letter-spacing: -0.01em;">
                    {{ $course['name'] }}
                </h2>

                <p
                    style="font-size: 14px; line-height: 1.5; opacity: 0.7; margin-bottom: 20px; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;">
                    {{ $course['description'] }}
                </p>

                <div
                    style="display: flex; align-items: center; gap: 12px; margin-top: auto; padding-top: 16px; border-top: 1px solid rgba(128,128,128,0.15); margin-bottom: 20px;">
                    @if($course['creator_avatar'])
                    <img src="{{ $course['creator_avatar'] }}"
                        style="width: 36px; height: 36px; border-radius: 12px; object-fit: cover; border: 2px solid rgba(128,128,128,0.1);">
                    @else
                    <div
                        style="width: 36px; height: 36px; border-radius: 12px; background: linear-gradient(135deg, #2563eb, #6366f1); display: flex; align-items: center; justify-content: center; color: white; font-size: 12px; font-weight: 800; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);">
                        {{ substr($course['creator_name'], 0, 1) }}{{ substr(explode(' ', $course['creator_name'])[1] ??
                        '', 0, 1) }}
                    </div>
                    @endif

                    <div style="display: flex; flex-direction: column;">
                        <span
                            style="font-size: 10px; text-transform: uppercase; opacity: 0.5; font-weight: 700; letter-spacing: 0.5px;">Instructor</span>
                        <span style="font-size: 13px; font-weight: 700; letter-spacing: -0.01em;">{{
                            $course['creator_name'] }}</span>
                    </div>
                </div>

                <a href="{{ route('my-course', ['slug' => $course['slug']]) }}"
                    style="display: flex; align-items: center; justify-content: center; width: 100%; padding: 12px; border-radius: 14px; background: #2563eb; color: #ffffff; text-decoration: none; font-size: 14px; font-weight: 700; transition: all 0.2s ease;"
                    onmouseover="this.style.background='#1d4ed8'; this.style.transform='scale(1.02)';"
                    onmouseout="this.style.background='#2563eb'; this.style.transform='scale(1)';">
                    Continue Learning <span style="margin-left: 8px;">→</span>
                </a>

            </div>
        </div>
        @endforeach

    </div>
    @endif
</div>