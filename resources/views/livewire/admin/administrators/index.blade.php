<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-7xl mx-auto space-y-5 min-w-0">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h1 class="ig-display text-[22px] sm:text-[26px]">Administrators</h1>
                <p class="ig-meta mt-1 text-[13px]">Who can manage the platform. The primary admin is protected from deletion, demotion and suspension.</p>
            </div>
            <a href="{{ route('admin.administrators.create') }}" class="ig-btn ig-btn-primary" style="min-height: 40px; font-size: 13.5px;" wire:navigate>+ Create Admin</a>
        </header>

        @if (session('status'))
            <div class="rounded-lg border px-4 py-3 text-[13.5px] font-semibold break-words" style="border-color: #bbf7d0; background: #f0fdf4; color: #15803d;">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-lg border px-4 py-3 text-[13.5px] font-semibold break-words" style="border-color: #fecaca; background: #fef2f2; color: #b91c1c;">{{ session('error') }}</div>
        @endif

        {{-- Mobile cards --}}
        <div class="grid gap-3 sm:hidden">
            @foreach ($admins as $a)
                <div class="ig-card p-4 min-w-0">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-bold text-[14px] break-words">{{ $a->name }}
                                @if ($a->isPrimaryAdmin())<span class="ig-meta text-[11.5px] font-bold">· PRIMARY</span>@endif
                            </p>
                            <p class="ig-meta text-[12px] ig-break-id">{{ $a->email }}</p>
                        </div>
                        <span class="inline-block px-2.5 py-1 rounded-full text-[11.5px] font-bold shrink-0"
                            style="{{ $a->suspended_at ? 'background:#fee2e2; color:#b91c1c;' : 'background:#dcfce7; color:#15803d;' }}">
                            {{ $a->suspended_at ? 'Suspended' : 'Active' }}
                        </span>
                    </div>
                    @if (! $a->isPrimaryAdmin() && $a->id !== auth()->id())
                        <div class="flex flex-wrap gap-2 mt-3">
                            @if ($a->suspended_at)
                                <button wire:click="unsuspend({{ $a->id }})" class="ig-btn ig-btn-ghost" style="min-height: 36px; padding: 6px 14px; font-size: 12.5px;">Unsuspend</button>
                            @else
                                <button wire:click="suspend({{ $a->id }})" wire:confirm="Suspend this administrator?" class="ig-btn ig-btn-ghost" style="min-height: 36px; padding: 6px 14px; font-size: 12.5px; color: #b91c1c;">Suspend</button>
                            @endif
                            <button wire:click="demote({{ $a->id }})" wire:confirm="Demote {{ $a->name }} to a customer account?" class="ig-btn ig-btn-ghost" style="min-height: 36px; padding: 6px 14px; font-size: 12.5px;">Demote</button>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- Desktop table --}}
        <div class="ig-card overflow-hidden hidden sm:block">
            <div class="overflow-x-auto">
                <table class="w-full text-[13.5px] min-w-[720px]">
                    <thead>
                        <tr class="text-left border-b" style="border-color: var(--ig-line); color: var(--ig-muted);">
                            <th class="px-4 py-3 font-bold">Administrator</th>
                            <th class="px-4 py-3 font-bold">Designation</th>
                            <th class="px-4 py-3 font-bold">Status</th>
                            <th class="px-4 py-3 font-bold">Joined</th>
                            <th class="px-4 py-3 font-bold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($admins as $a)
                            <tr class="border-b last:border-0" style="border-color: var(--ig-line);">
                                <td class="px-4 py-3 min-w-0"><p class="font-bold break-words">{{ $a->name }}</p><p class="ig-meta text-[12px] ig-break-id">{{ $a->email }}</p></td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $a->isPrimaryAdmin() ? 'Primary admin' : 'Admin' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-block px-2.5 py-1 rounded-full text-[12px] font-bold"
                                        style="{{ $a->suspended_at ? 'background:#fee2e2; color:#b91c1c;' : 'background:#dcfce7; color:#15803d;' }}">
                                        {{ $a->suspended_at ? 'Suspended' : 'Active' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap" style="color: var(--ig-muted);">{{ $a->created_at->format('M d, Y') }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    @if ($a->isPrimaryAdmin() || $a->id === auth()->id())
                                        <span class="ig-meta text-[12px]">Protected</span>
                                    @else
                                        @if ($a->suspended_at)
                                            <button wire:click="unsuspend({{ $a->id }})" class="ig-btn ig-btn-ghost" style="min-height: 34px; padding: 5px 12px; font-size: 12.5px;">Unsuspend</button>
                                        @else
                                            <button wire:click="suspend({{ $a->id }})" wire:confirm="Suspend this administrator?" class="ig-btn ig-btn-ghost" style="min-height: 34px; padding: 5px 12px; font-size: 12.5px; color: #b91c1c;">Suspend</button>
                                        @endif
                                        <button wire:click="demote({{ $a->id }})" wire:confirm="Demote {{ $a->name }} to a customer account?" class="ig-btn ig-btn-ghost" style="min-height: 34px; padding: 5px 12px; font-size: 12.5px;">Demote</button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
