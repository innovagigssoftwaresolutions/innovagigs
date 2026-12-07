<x-layouts.admin :title="__('Application Details')">
    <div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-3xl mx-auto w-full min-w-0">
        <a href="{{ route('admin.educator-applications.index') }}" class="ig-meta font-bold hover:underline text-[13px]" wire:navigate>← Back to applications</a>
        <h1 class="ig-display text-[22px] sm:text-[26px] mt-2 break-words">{{ $application->name }}</h1>

        @if(session('status'))
            <div class="mt-4 rounded-lg border px-4 py-3 text-[13.5px] font-semibold break-words" style="border-color: #bbf7d0; background: #f0fdf4; color: #15803d;">{{ session('status') }}</div>
        @endif

        <div class="ig-card p-6 mt-5 space-y-3 text-[14px] min-w-0">
            <div class="flex justify-between gap-4"><span style="color: var(--ig-muted);">Email</span><strong class="ig-break-id text-right min-w-0">{{ $application->email }}</strong></div>
            <div class="flex justify-between gap-4"><span style="color: var(--ig-muted);">Phone</span><strong class="text-right">{{ $application->phone }}</strong></div>
            <div class="flex justify-between gap-4"><span style="color: var(--ig-muted);">Applied</span><strong class="text-right">{{ $application->created_at->format('M d, Y H:i') }}</strong></div>
            <div class="flex justify-between gap-4"><span style="color: var(--ig-muted);">Status</span><strong>{{ ucfirst($application->status) }}</strong></div>
            @if($application->admin_note)
                <div class="pt-2 min-w-0"><span style="color: var(--ig-muted);">Admin note</span><p class="mt-1 break-words">{{ $application->admin_note }}</p></div>
            @endif
        </div>

        @if($application->isPending())
            <div class="ig-card p-6 mt-4 min-w-0">
                <h2 class="ig-h2 text-[16px]">Decide</h2>
                <div class="flex flex-wrap gap-2.5 mt-4">
                    <form method="POST" action="{{ route('admin.educator-applications.approve', $application) }}">@csrf
                        <button class="ig-btn ig-btn-primary" style="min-height: 42px; font-size: 13.5px; background: #15803d;">Approve educator</button>
                    </form>
                </div>
                <form method="POST" action="{{ route('admin.educator-applications.reject', $application) }}" class="mt-4">@csrf
                    <label class="block text-[13px] font-bold mb-1.5">Rejection reason (optional, sent to applicant)</label>
                    <textarea name="admin_note" rows="3" class="w-full rounded-lg border px-3.5 py-2.5 text-[14px]" style="border-color: var(--ig-line); background: #fff;" placeholder="e.g. Please re-apply with a portfolio link."></textarea>
                    <button class="ig-btn ig-btn-ghost mt-3" style="min-height: 42px; font-size: 13.5px; color: #b91c1c;" onclick="return confirm('Reject this application?')">Reject application</button>
                </form>
            </div>
        @endif
    </div>
    </div>
</x-layouts.admin>
