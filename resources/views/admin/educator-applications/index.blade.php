<x-layouts.admin :title="__('Educator Applications')">
    <div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-7xl mx-auto w-full min-w-0">
        <h1 class="ig-display text-[22px] sm:text-[26px]">Educator Applications</h1>
        <p class="ig-meta mt-1 text-[13px]">Review, approve or reject people who applied to teach on Innovagigs.</p>

        @if(session('status'))
            <div class="mt-4 rounded-lg border px-4 py-3 text-[13.5px] font-semibold" style="border-color: #bbf7d0; background: #f0fdf4; color: #15803d;">{{ session('status') }}</div>
        @endif

        <div class="flex flex-wrap gap-2 mt-5">
            @foreach(['all' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $key => $label)
                <a href="{{ route('admin.educator-applications.index', ['status' => $key]) }}"
                   class="px-3.5 py-2 rounded-lg text-[13px] font-bold border"
                   style="{{ $status === $key || ($status === 'all' && $key === 'all') ? 'background: var(--ig-ink); color: #fff; border-color: var(--ig-ink);' : 'border-color: var(--ig-line); color: var(--ig-muted); background: #fff;' }}">
                    {{ $label }} ({{ $counts[$key] }})
                </a>
            @endforeach
        </div>

        <div class="ig-card mt-5 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-[13.5px] min-w-[720px]">
                    <thead>
                        <tr class="text-left border-b" style="border-color: var(--ig-line); color: var(--ig-muted);">
                            <th class="px-4 py-3 font-bold">Name</th>
                            <th class="px-4 py-3 font-bold">Email</th>
                            <th class="px-4 py-3 font-bold">Phone</th>
                            <th class="px-4 py-3 font-bold">Date</th>
                            <th class="px-4 py-3 font-bold">Status</th>
                            <th class="px-4 py-3 font-bold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($applications as $app)
                            <tr class="border-b last:border-0" style="border-color: var(--ig-line);">
                                <td class="px-4 py-3 font-bold break-words min-w-0" style="color: var(--ig-ink);">{{ $app->name }}</td>
                                <td class="px-4 py-3 ig-break-id min-w-0">{{ $app->email }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $app->phone }}</td>
                                <td class="px-4 py-3 whitespace-nowrap" style="color: var(--ig-muted);">{{ $app->created_at->format('M d, Y') }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-block px-2.5 py-1 rounded-full text-[12px] font-bold"
                                        style="@if($app->status==='approved') background:#dcfce7; color:#15803d; @elseif($app->status==='rejected') background:#fee2e2; color:#b91c1c; @else background:#fef9c3; color:#a16207; @endif">
                                        {{ ucfirst($app->status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('admin.educator-applications.show', $app) }}" class="ig-btn ig-btn-ghost" style="min-height: 34px; padding: 5px 12px; font-size: 12.5px;" wire:navigate>View</a>
                                        @if($app->isPending())
                                            <form method="POST" action="{{ route('admin.educator-applications.approve', $app) }}">@csrf
                                                <button class="ig-btn ig-btn-primary" style="min-height: 34px; padding: 5px 12px; font-size: 12.5px; background: #15803d;">Approve</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.educator-applications.reject', $app) }}">@csrf
                                                <button class="ig-btn ig-btn-ghost" style="min-height: 34px; padding: 5px 12px; font-size: 12.5px; color: #b91c1c;" onclick="return confirm('Reject this application?')">Reject</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-10 text-center" style="color: var(--ig-muted);">No applications found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4">{{ $applications->links() }}</div>
    </div>
    </div>
</x-layouts.admin>
