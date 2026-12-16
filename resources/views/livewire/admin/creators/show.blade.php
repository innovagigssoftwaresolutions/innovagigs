<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-7xl mx-auto space-y-5 min-w-0">
        <a href="{{ route('admin.creators.index') }}" class="ig-meta font-bold hover:underline text-[13px]" wire:navigate>← All creators</a>

        <header class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h1 class="ig-display text-[22px] sm:text-[26px] break-words">{{ $creator->name }}</h1>
                <p class="ig-meta mt-1 text-[13px] ig-break-id">{{ $creator->email }}</p>
            </div>
            <span class="inline-block px-3 py-1.5 rounded-full text-[12.5px] font-bold shrink-0"
                style="{{ $user?->suspended_at ? 'background:#fee2e2; color:#b91c1c;' : 'background:#dcfce7; color:#15803d;' }}">
                {{ $user?->suspended_at ? 'Suspended' : 'Active' }}
            </span>
        </header>

        @if (session('status'))
            <div class="rounded-lg border px-4 py-3 text-[13.5px] font-semibold break-words" style="border-color: #bbf7d0; background: #f0fdf4; color: #15803d;">{{ session('status') }}</div>
        @endif

        {{-- Profile --}}
        <section aria-label="Creator profile" class="ig-card p-5 min-w-0">
            <h2 class="ig-h2 text-[16px] mb-3">Profile</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-3 text-[13.5px]">
                <div class="min-w-0"><dt class="ig-meta text-[12px]">Name</dt><dd class="font-bold break-words">{{ $creator->name }}</dd></div>
                <div class="min-w-0"><dt class="ig-meta text-[12px]">Email</dt><dd class="font-bold ig-break-id">{{ $creator->email }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Phone</dt><dd class="font-bold break-words">{{ $creator->phone ?: '—' }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Account status</dt><dd class="font-bold">{{ $user?->suspended_at ? 'Suspended' : 'Active' }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Approval</dt><dd class="font-bold">{{ $user && in_array($user->role, ['creator', 'admin'], true) ? 'Approved educator' : 'Pending / legacy link' }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Country</dt><dd class="font-bold">{{ $creator->countryCode() }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Joined</dt><dd class="font-bold">{{ $creator->created_at->format('M d, Y') }}</dd></div>
                @if ($user?->suspended_at)
                    <div class="min-w-0"><dt class="ig-meta text-[12px]">Suspension reason</dt><dd class="font-bold break-words">{{ $user->suspension_reason ?: '—' }}</dd></div>
                @endif
            </dl>
            @if ($creator->bio)
                <p class="text-[13.5px] mt-3 break-words" style="color: var(--ig-muted);">{{ $creator->bio }}</p>
            @endif
        </section>

        {{-- Business summary --}}
        <section aria-label="Business summary" class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <div class="ig-card ig-stat"><div class="ig-stat-ic" aria-hidden="true">📚</div><div class="min-w-0"><p class="ig-stat-num" title="{{ \App\Support\NumberFormat::full($totalCourses) }}">{{ formatNumber($totalCourses) }}</p><p class="ig-stat-label">Courses</p></div></div>
            <div class="ig-card ig-stat"><div class="ig-stat-ic" aria-hidden="true">🌐</div><div class="min-w-0"><p class="ig-stat-num" title="{{ \App\Support\NumberFormat::full($publishedCourses) }}">{{ formatNumber($publishedCourses) }}</p><p class="ig-stat-label">Published</p></div></div>
            <div class="ig-card ig-stat"><div class="ig-stat-ic" aria-hidden="true">🛒</div><div class="min-w-0"><p class="ig-stat-num" title="{{ \App\Support\NumberFormat::full($purchaseCount) }}">{{ formatNumber($purchaseCount) }}</p><p class="ig-stat-label">Purchases</p></div></div>
            <div class="ig-card ig-stat"><div class="ig-stat-ic" aria-hidden="true">💰</div><div class="min-w-0"><p class="ig-stat-label">Net earnings</p>@forelse($earningsByCurrency as $currency => $amount) @php $symbol = $currency === 'USD' ? '$' : ($currency === 'NGN' ? '₦' : $currency . ' '); @endphp <p class="font-extrabold text-[14px] break-words">{{ $symbol }}{{ number_format((float) $amount, 2) }}</p>@empty<p class="ig-meta text-[13px]">—</p>@endforelse</div></div>
        </section>

        {{-- Courses --}}
        <section aria-label="Creator courses" class="ig-card overflow-hidden min-w-0">
            <h2 class="ig-h2 text-[16px] px-4 pt-4 pb-1">Courses ({{ formatNumber($totalCourses) }})</h2>
            @if ($courses->isEmpty())
                <p class="ig-meta px-4 pb-5 text-[13px]">No courses yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-[13.5px] min-w-[680px]">
                        <thead>
                            <tr class="text-left border-b" style="border-color: var(--ig-line); color: var(--ig-muted);">
                                <th class="px-4 py-3 font-bold">Course</th>
                                <th class="px-4 py-3 font-bold">Content</th>
                                <th class="px-4 py-3 font-bold">Price</th>
                                <th class="px-4 py-3 font-bold">Status</th>
                                <th class="px-4 py-3 font-bold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($courses as $course)
                                <tr class="border-b last:border-0" style="border-color: var(--ig-line);">
                                    <td class="px-4 py-3 font-bold break-words min-w-0 max-w-[280px]">{{ $course->name }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap" style="color: var(--ig-muted);">{{ formatNumber($course->modules_count) }} mod · {{ formatNumber($course->lessons_count) }} les</td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        @if($course->price_ngn !== null || $creator->isNigerian())
                                            <span class="block">₦{{ number_format((float) ($course->price_ngn ?? $course->price), 2) }}</span>
                                        @endif
                                        @if($course->price_usd !== null)
                                            <span class="block">${{ number_format((float) $course->price_usd, 2) }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="inline-block px-2.5 py-1 rounded-full text-[12px] font-bold"
                                            style="@if($course->suspended_at) background:#fee2e2; color:#b91c1c; @elseif($course->published) background:#dcfce7; color:#15803d; @else background:#f1f5f9; color: var(--ig-muted); @endif">
                                            {{ $course->statusLabel() }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <a href="{{ route('admin.courses.show', $course) }}" class="ig-btn ig-btn-ghost" style="min-height: 34px; padding: 5px 12px; font-size: 12.5px;" wire:navigate>Inspect</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Reviews + purchases --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <section aria-label="Reviews" class="ig-card p-5 min-w-0">
                <h2 class="ig-h2 text-[16px]">Reviews</h2>
                @if ($reviewsCount > 0)
                    <p class="font-extrabold text-[19px] mt-1" style="color: var(--ig-ink);">★ {{ number_format((float) $averageRating, 1) }} <span class="ig-meta font-semibold text-[13px]">· {{ formatNumber($reviewsCount) }} {{ \Illuminate\Support\Str::plural('review', $reviewsCount) }}</span></p>
                @else
                    <p class="ig-meta text-[13px] mt-1">No reviews yet.</p>
                @endif
                <a href="{{ route('admin.reviews.index') }}" class="ig-meta font-bold hover:underline text-[12.5px] mt-2 inline-block">Open review moderation →</a>
            </section>
            <section aria-label="Recent purchases" class="ig-card p-5 min-w-0">
                <h2 class="ig-h2 text-[16px]">Recent purchases</h2>
                @if ($purchases->isEmpty())
                    <p class="ig-meta text-[13px] mt-1">No purchases yet.</p>
                @else
                    <ul class="mt-2 space-y-2 text-[13px]">
                        @foreach ($purchases as $p)
                            <li class="flex justify-between gap-2">
                                <span class="min-w-0"><span class="font-bold break-words">{{ $p->course->name ?? '—' }}</span> <span class="ig-meta break-words">· {{ $p->user->name ?? '—' }}</span></span>
                                <span class="font-bold shrink-0">{{ $p->paidAmountLabel() }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        {{-- Suspension controls --}}
        <section aria-label="Creator controls" class="ig-card p-5 min-w-0">
            <h2 class="ig-h2 text-[16px] mb-1">Creator controls</h2>
            <p class="ig-meta text-[12.5px] mb-4">Suspending blocks the whole creator workspace server-side. Content is only suspended if you explicitly choose it.</p>
            @if ($user?->suspended_at)
                <div class="space-y-3 max-w-xl">
                    <label class="flex items-start gap-2 text-[13.5px] font-semibold" style="color: var(--ig-ink);">
                        <input type="checkbox" wire:model="restoreContent" class="rounded mt-1">
                        <span>Also restore content auto-suspended with this creator <span class="ig-meta font-normal">(content suspended independently is never auto-republished)</span></span>
                    </label>
                    <button wire:click="unsuspend" wire:confirm="Restore access for this creator?"
                        class="ig-btn ig-btn-primary" style="min-height: 40px; font-size: 13.5px; background: #15803d;">Unsuspend creator</button>
                </div>
            @else
                @if ($confirmingSuspension)
                    <div class="space-y-3 max-w-xl">
                        <label class="block text-[13px] font-bold" style="color: var(--ig-ink);">Suspension reason (optional)
                            <textarea wire:model="suspendReason" rows="2" maxlength="500" placeholder="e.g. Policy violation…"
                                class="mt-1.5 w-full rounded-lg border px-3.5 py-2.5 text-[14px] font-normal" style="border-color: var(--ig-line); background: #fff;"></textarea>
                        </label>
                        @error('suspendReason') <p class="text-[12.5px] break-words" style="color: #dc2626;">{{ $message }}</p> @enderror
                        <label class="flex items-start gap-2 text-[13.5px] font-semibold" style="color: var(--ig-ink);">
                            <input type="checkbox" wire:model="suspendContent" class="rounded mt-1">
                            <span>Suspend creator <strong>AND</strong> their published content <span class="ig-meta font-normal">(otherwise: creator only)</span></span>
                        </label>
                        <div class="flex flex-wrap gap-2">
                            <button wire:click="suspend" class="ig-btn" style="min-height: 40px; font-size: 13.5px; background: #b91c1c; color: #fff;">Confirm suspension</button>
                            <button wire:click="cancelSuspend" class="ig-btn ig-btn-ghost" style="min-height: 40px; font-size: 13.5px;">Cancel</button>
                        </div>
                    </div>
                @else
                    <button wire:click="startSuspend" class="ig-btn" style="min-height: 40px; font-size: 13.5px; background: #b91c1c; color: #fff;">Suspend creator</button>
                @endif
            @endif
        </section>
    </div>
</div>
