<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-7xl mx-auto space-y-5 min-w-0">
        <header>
            <h1 class="ig-display text-[22px] sm:text-[26px]">Customers</h1>
            <p class="ig-meta mt-1 text-[13px]">Inspect real accounts from the existing users table. Suspend or unsuspend with confirmation.</p>
        </header>

        <div class="flex flex-wrap gap-2.5">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search name or email…"
                class="rounded-lg border px-3.5 py-2 text-[13.5px] bg-white min-w-0 flex-1 sm:max-w-xs" style="border-color: var(--ig-line);">
            <select wire:model.live="status" class="rounded-lg border px-3 py-2 text-[13px] bg-white" style="border-color: var(--ig-line);">
                <option value="all">All statuses</option>
                <option value="customers">Customers</option>
                <option value="creators">Creators</option>
                <option value="admins">Admins</option>
                <option value="active">Active</option>
                <option value="suspended">Suspended</option>
            </select>
        </div>

        {{-- Mobile cards --}}
        <div class="grid gap-3 sm:hidden">
            @forelse ($users as $u)
                <a href="{{ route('admin.users.show', $u) }}" class="ig-card ig-card-hover p-4 block min-w-0" wire:navigate>
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-bold text-[14px] break-words">{{ $u->name }}</p>
                            <p class="ig-meta text-[12px] ig-break-id">{{ $u->email }}</p>
                        </div>
                        <span class="inline-block px-2.5 py-1 rounded-full text-[11.5px] font-bold shrink-0"
                            style="{{ $u->suspended_at ? 'background:#fee2e2; color:#b91c1c;' : 'background:#dcfce7; color:#15803d;' }}">
                            {{ $u->suspended_at ? 'Suspended' : ucfirst($u->role ?? 'user') }}
                        </span>
                    </div>
                    <p class="ig-meta text-[12.5px] mt-2">{{ formatNumber($u->enrollments_count) }} {{ \Illuminate\Support\Str::plural('enrollment', $u->enrollments_count) }} · Joined {{ $u->created_at->format('M d, Y') }}</p>
                </a>
            @empty
                <div class="ig-card p-8 text-center"><p class="ig-meta text-[13.5px]">No users found.</p></div>
            @endforelse
        </div>

        {{-- Desktop table --}}
        <div class="ig-card overflow-hidden hidden sm:block">
            <div class="overflow-x-auto">
                <table class="w-full text-[13.5px] min-w-[760px]">
                    <thead>
                        <tr class="text-left border-b" style="border-color: var(--ig-line); color: var(--ig-muted);">
                            <th class="px-4 py-3 font-bold">Customer</th>
                            <th class="px-4 py-3 font-bold">Role</th>
                            <th class="px-4 py-3 font-bold">Enrollments</th>
                            <th class="px-4 py-3 font-bold">Status</th>
                            <th class="px-4 py-3 font-bold">Joined</th>
                            <th class="px-4 py-3 font-bold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $u)
                            <tr class="border-b last:border-0" style="border-color: var(--ig-line);">
                                <td class="px-4 py-3 min-w-0">
                                    <p class="font-bold break-words">{{ $u->name }}</p>
                                    <p class="ig-meta text-[12px] ig-break-id">{{ $u->email }}</p>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ ucfirst($u->role ?? 'user') }}</td>
                                <td class="px-4 py-3 whitespace-nowrap" title="{{ \App\Support\NumberFormat::full($u->enrollments_count) }}">{{ formatNumber($u->enrollments_count) }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-block px-2.5 py-1 rounded-full text-[12px] font-bold"
                                        style="{{ $u->suspended_at ? 'background:#fee2e2; color:#b91c1c;' : 'background:#dcfce7; color:#15803d;' }}">
                                        {{ $u->suspended_at ? 'Suspended' : 'Active' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap" style="color: var(--ig-muted);">{{ $u->created_at->format('M d, Y') }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.users.show', $u) }}" class="ig-btn ig-btn-ghost" style="min-height: 34px; padding: 5px 12px; font-size: 12.5px;" wire:navigate>Inspect</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-10 text-center" style="color: var(--ig-muted);">No users found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div>{{ $users->links() }}</div>
    </div>
</div>
