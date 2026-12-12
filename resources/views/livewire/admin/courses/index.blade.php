<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-7xl mx-auto space-y-5 min-w-0">
        <header>
            <h1 class="ig-display text-[22px] sm:text-[26px]">Courses & Content</h1>
            <p class="ig-meta mt-1 text-[13px]">Review submissions, inspect real course content and moderate what learners see.</p>
        </header>

        @if ($pendingCount > 0)
            <div class="rounded-xl border px-4 py-3 text-[13.5px] flex flex-wrap items-center justify-between gap-2" style="border-color: #fde68a; background: #fffbeb; color: #92400e;" role="status">
                <span><strong>{{ $pendingCount }}</strong> {{ \Illuminate\Support\Str::plural('course', $pendingCount) }} waiting for review.</span>
                <button wire:click="$set('status', 'pending_review')" class="ig-btn" style="min-height: 34px; padding: 4px 12px; font-size: 12.5px; background: #92400e; color: #fff;">Open queue</button>
            </div>
        @endif

        <div class="flex flex-wrap gap-2.5">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search title or slug…"
                class="rounded-lg border px-3.5 py-2 text-[13.5px] bg-white min-w-0 flex-1 sm:max-w-xs" style="border-color: var(--ig-line);">
            <select wire:model.live="status" class="rounded-lg border px-3 py-2 text-[13px] bg-white" style="border-color: var(--ig-line);">
                <option value="all">All statuses</option>
                <option value="pending_review">Pending review</option>
                <option value="changes_requested">Changes requested</option>
                <option value="rejected">Rejected</option>
                <option value="unpublished_changes">Updates pending review</option>
                <option value="published">Published</option>
                <option value="draft">Draft</option>
                <option value="suspended">Suspended</option>
            </select>
            <select wire:model.live="creator" class="rounded-lg border px-3 py-2 text-[13px] bg-white max-w-[220px]" style="border-color: var(--ig-line);">
                <option value="all">All creators</option>
                @foreach ($creators as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
            </select>
        </div>

        {{-- Mobile cards --}}
        <div class="grid gap-3 sm:hidden">
            @forelse ($courses as $course)
                <a href="{{ route('admin.courses.show', $course) }}" class="ig-card ig-card-hover p-4 block min-w-0" wire:navigate>
                    <div class="flex items-start justify-between gap-2">
                        <p class="font-bold text-[14px] break-words min-w-0">{{ $course->name }}</p>
                        <span class="inline-block px-2.5 py-1 rounded-full text-[11.5px] font-bold shrink-0"
                            style="@if($course->suspended_at) background:#fee2e2; color:#b91c1c; @elseif($course->isVisible()) background:#dcfce7; color:#15803d; @elseif($course->moderation_status === \App\Models\Course::STATUS_PENDING_REVIEW) background:#fef3c7; color:#92400e; @elseif($course->moderation_status === \App\Models\Course::STATUS_REJECTED) background:#fee2e2; color:#b91c1c; @else background:#f1f5f9; color: var(--ig-muted); @endif">
                            {{ $course->statusLabel() }}
                        </span>
                    </div>
                    <p class="ig-meta text-[12.5px] mt-1 break-words">by {{ $course->creator->name ?? '—' }}</p>
                    <p class="ig-meta text-[12.5px] mt-1">{{ formatNumber($course->modules_count) }} modules · {{ formatNumber($course->lessons_count) }} lessons · {{ formatNumber($course->enrollments_count) }} enrollments</p>
                </a>
            @empty
                <div class="ig-card p-8 text-center"><p class="ig-meta text-[13.5px]">No courses found.</p></div>
            @endforelse
        </div>

        {{-- Desktop table --}}
        <div class="ig-card overflow-hidden hidden sm:block">
            <div class="overflow-x-auto">
                <table class="w-full text-[13.5px] min-w-[840px]">
                    <thead>
                        <tr class="text-left border-b" style="border-color: var(--ig-line); color: var(--ig-muted);">
                            <th class="px-4 py-3 font-bold">Course</th>
                            <th class="px-4 py-3 font-bold">Creator</th>
                            <th class="px-4 py-3 font-bold">Content</th>
                            <th class="px-4 py-3 font-bold">Enrollments</th>
                            <th class="px-4 py-3 font-bold">Status</th>
                            <th class="px-4 py-3 font-bold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($courses as $course)
                            <tr class="border-b last:border-0" style="border-color: var(--ig-line);">
                                <td class="px-4 py-3 font-bold break-words min-w-0 max-w-[280px]">{{ $course->name }}</td>
                                <td class="px-4 py-3 break-words min-w-0 max-w-[180px]">{{ $course->creator->name ?? '—' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap" style="color: var(--ig-muted);">{{ formatNumber($course->modules_count) }} mod · {{ formatNumber($course->lessons_count) }} les</td>
                                <td class="px-4 py-3 whitespace-nowrap" title="{{ \App\Support\NumberFormat::full($course->enrollments_count) }}">{{ formatNumber($course->enrollments_count) }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-block px-2.5 py-1 rounded-full text-[12px] font-bold"
                                        style="@if($course->suspended_at) background:#fee2e2; color:#b91c1c; @elseif($course->isVisible()) background:#dcfce7; color:#15803d; @elseif($course->moderation_status === \App\Models\Course::STATUS_PENDING_REVIEW) background:#fef3c7; color:#92400e; @elseif($course->moderation_status === \App\Models\Course::STATUS_REJECTED) background:#fee2e2; color:#b91c1c; @else background:#f1f5f9; color: var(--ig-muted); @endif">
                                        {{ $course->statusLabel() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.courses.show', $course) }}" class="ig-btn ig-btn-ghost" style="min-height: 34px; padding: 5px 12px; font-size: 12.5px;" wire:navigate>Inspect</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-10 text-center" style="color: var(--ig-muted);">No courses found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div>{{ $courses->links() }}</div>
    </div>
</div>
