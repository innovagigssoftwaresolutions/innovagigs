<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-7xl mx-auto space-y-5 min-w-0">
        <header>
            <h1 class="ig-display text-[22px] sm:text-[26px]">Settings</h1>
            <p class="ig-meta mt-1 text-[13px]">System overview — real configuration and data. Read-only by design.</p>
        </header>

        <section aria-label="Platform data" class="ig-card p-5 min-w-0">
            <h2 class="ig-h2 text-[16px] mb-3">Platform data</h2>
            <dl class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-x-6 gap-y-3 text-[13.5px]">
                <div><dt class="ig-meta text-[12px]">Users</dt><dd class="font-extrabold text-[17px]" title="{{ \App\Support\NumberFormat::full($stats['users']) }}">{{ formatNumber($stats['users']) }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Admins</dt><dd class="font-extrabold text-[17px]" title="{{ \App\Support\NumberFormat::full($stats['admins']) }}">{{ formatNumber($stats['admins']) }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Creators</dt><dd class="font-extrabold text-[17px]" title="{{ \App\Support\NumberFormat::full($stats['creators']) }}">{{ formatNumber($stats['creators']) }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Courses</dt><dd class="font-extrabold text-[17px]" title="{{ \App\Support\NumberFormat::full($stats['courses']) }}">{{ formatNumber($stats['courses']) }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Enrollments</dt><dd class="font-extrabold text-[17px]" title="{{ \App\Support\NumberFormat::full($stats['enrollments']) }}">{{ formatNumber($stats['enrollments']) }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Reviews</dt><dd class="font-extrabold text-[17px]" title="{{ \App\Support\NumberFormat::full($stats['reviews']) }}">{{ formatNumber($stats['reviews']) }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Pending applications</dt><dd class="font-extrabold text-[17px]" title="{{ \App\Support\NumberFormat::full($stats['pending_applications']) }}">{{ formatNumber($stats['pending_applications']) }}</dd></div>
            </dl>
        </section>

        <section aria-label="Mail configuration" class="ig-card p-5 min-w-0">
            <h2 class="ig-h2 text-[16px] mb-1">Mail configuration</h2>
            <p class="ig-meta text-[12.5px] mb-3">Uses the existing configured mail system (.env). Credentials are never shown here.</p>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-[13.5px]">
                <div class="min-w-0"><dt class="ig-meta text-[12px]">Mailer</dt><dd class="font-bold break-words">{{ $mail['mailer'] ?? '—' }}</dd></div>
                <div class="min-w-0"><dt class="ig-meta text-[12px]">Host</dt><dd class="font-bold break-words">{{ $mail['host'] ?? '—' }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Port</dt><dd class="font-bold">{{ $mail['port'] ?? '—' }}</dd></div>
                <div class="min-w-0"><dt class="ig-meta text-[12px]">From address</dt><dd class="font-bold ig-break-id">{{ $mail['from'] ?? '—' }}</dd></div>
            </dl>
        </section>

        <section aria-label="Environment" class="ig-card p-5 min-w-0">
            <h2 class="ig-h2 text-[16px] mb-3">Environment</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-[13.5px]">
                <div class="min-w-0"><dt class="ig-meta text-[12px]">App URL</dt><dd class="font-bold ig-break-id">{{ config('app.url') }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Environment</dt><dd class="font-bold">{{ config('app.env') }}</dd></div>
                <div><dt class="ig-meta text-[12px]">Admin login</dt><dd class="font-bold ig-break-id">{{ route('admin.login') }}</dd></div>
            </dl>
        </section>
    </div>
</div>
