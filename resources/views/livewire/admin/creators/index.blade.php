<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-7xl mx-auto space-y-5 min-w-0">
        <header>
            <h1 class="ig-display text-[22px] sm:text-[26px]">Creators</h1>
            <p class="ig-meta mt-1 text-[13px]">Every educator from the existing creators table — no separate creator database.</p>
        </header>

        <div class="flex flex-wrap gap-2.5">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search name or email…"
                class="rounded-lg border px-3.5 py-2 text-[13.5px] bg-white min-w-0 flex-1 sm:max-w-xs" style="border-color: var(--ig-line);">
            <select wire:model.live="status" class="rounded-lg border px-3 py-2 text-[13px] bg-white" style="border-color: var(--ig-line);">
                <option value="all">All statuses</option>
                <option value="active">Active</option>
                <option value="suspended">Suspended</option>
            </select>
        </div>

        {{-- Mobile cards --}}
        <div class="grid gap-3 sm:hidden">
            @forelse ($creators as $c)
                <a href="{{ route('admin.creators.show', $c) }}" class="ig-card ig-card-hover p-4 block min-w-0" wire:navigate>
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-bold text-[14px] break-words">{{ $c->name }}</p>
                            <p class="ig-meta text-[12px] ig-break-id">{{ $c->email }}</p>
                        </div>
                        <span class="inline-block px-2.5 py-1 rounded-full text-[11.5px] font-bold shrink-0"
                            style="{{ $c->user?->suspended_at ? 'background:#fee2e2; color:#b91c1c;' : 'background:#dcfce7; color:#15803d;' }}">
                            {{ $c->user?->suspended_at ? 'Suspended' : 'Active' }}
                        </span>
                    </div>
                    <p class="ig-meta text-[12.5px] mt-2">{{ formatNumber($c->courses_count) }} courses · {{ formatNumber($c->published_count) }} published · Joined {{ $c->created_at->format('M d, Y') }}</p>
                </a>
            @empty
                <div class="ig-card p-8 text-center"><p class="ig-meta text-[13.5px]">No creators found.</p></div>
            @endforelse
        </div>

        {{-- Desktop table --}}
        <div class="ig-card overflow-hidden hidden sm:block">
            <div class="overflow-x-auto">
                <table class="w-full text-[13.5px] min-w-[820px]">
                    <thead>
                        <tr class="text-left border-b" style="border-color: var(--ig-line); color: var(--ig-muted);">
                            <th class="px-4 py-3 font-bold">Creator</th>
                            <th class="px-4 py-3 font-bold">Courses</th>
                            <th class="px-4 py-3 font-bold">Published</th>
                            <th class="px-4 py-3 font-bold">Reviews</th>
                            <th class="px-4 py-3 font-bold">Status</th>
                            <th class="px-4 py-3 font-bold">Joined</th>
                            <th class="px-4 py-3 font-bold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($creators as $c)
                            <tr class="border-b last:border-0" style="border-color: var(--ig-line);">
                                <td class="px-4 py-3 min-w-0">
                                    <p class="font-bold break-words">{{ $c->name }}</p>
                                    <p class="ig-meta text-[12px] ig-break-id">{{ $c->email }}</p>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap" title="{{ \App\Support\NumberFormat::full($c->courses_count) }}">{{ formatNumber($c->courses_count) }}</td>
                                <td class="px-4 py-3 whitespace-nowrap" title="{{ \App\Support\NumberFormat::full($c->published_count) }}">{{ formatNumber($c->published_count) }}</td>
                                <td class="px-4 py-3 whitespace-nowrap" title="{{ \App\Support\NumberFormat::full($c->reviews_count) }}">{{ formatNumber($c->reviews_count) }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-block px-2.5 py-1 rounded-full text-[12px] font-bold"
                                        style="{{ $c->user?->suspended_at ? 'background:#fee2e2; color:#b91c1c;' : 'background:#dcfce7; color:#15803d;' }}">
                                        {{ $c->user?->suspended_at ? 'Suspended' : 'Active' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap" style="color: var(--ig-muted);">{{ $c->created_at->format('M d, Y') }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.creators.show', $c) }}" class="ig-btn ig-btn-ghost" style="min-height: 34px; padding: 5px 12px; font-size: 12.5px;" wire:navigate>Inspect</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-10 text-center" style="color: var(--ig-muted);">No creators found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div>{{ $creators->links() }}</div>
    </div>
</div>
