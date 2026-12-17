@php
    $audienceLabels = [
        'students' => 'Students',
        'creators' => 'Creators / Educators',
        'both' => 'Students & Creators',
    ];
    $currentAudienceLabel = $audienceLabels[$audience] ?? 'Recipients';
@endphp

<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-7xl mx-auto space-y-6 min-w-0">
        {{-- Header --}}
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <p class="text-[11px] font-extrabold uppercase tracking-[0.14em]" style="color: #15803d;">Crescias Communications</p>
                <h1 class="ig-display text-[24px] sm:text-[28px] mt-1">Email Campaigns</h1>
                <p class="ig-meta mt-1 text-[14px]">Select eligible students or creators, compose your message, and preview the exact Crescias template before sending.</p>
            </div>
            <div class="flex flex-wrap gap-2 text-[12.5px]">
                <span class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 font-semibold bg-white" style="border-color: #c6e2cd; color: #166534;">
                    <span class="h-2 w-2 rounded-full" style="background:#15803d;"></span>
                    {{ number_format($audienceCounts['students']) }} eligible {{ \Illuminate\Support\Str::plural('student', $audienceCounts['students']) }}
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 font-semibold bg-white" style="border-color: #c6e2cd; color: #166534;">
                    <span class="h-2 w-2 rounded-full" style="background:#15803d;"></span>
                    {{ number_format($audienceCounts['creators']) }} eligible {{ \Illuminate\Support\Str::plural('creator', $audienceCounts['creators']) }}
                </span>
            </div>
        </header>

        @if ($notice)
            <div role="status" class="rounded-2xl border px-4 py-3.5 text-[14px] font-semibold flex items-start gap-3" style="background:#edf6ef; border-color:#bbf7d0; color:#166534;">
                <span aria-hidden="true" class="text-[16px] leading-none mt-0.5">✓</span>
                <span>{{ $notice }}</span>
            </div>
        @endif

        {{-- 3-Stage Workflow Stepper --}}
        <nav aria-label="Campaign workflow stages" class="ig-card p-3 sm:p-4">
            <ol class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                @php
                    $stages = [
                        1 => ['title' => 'Choose recipients', 'subtitle' => $selectedCount > 0 ? $selectedCount.' selected' : 'Search & select audience'],
                        2 => ['title' => 'Write email', 'subtitle' => 'Subject, message & CTA'],
                        3 => ['title' => 'Preview & send', 'subtitle' => 'Review template & queue'],
                    ];
                @endphp
                @foreach ($stages as $stageNum => $stageInfo)
                    @php
                        $isActive = $step === $stageNum;
                        $isDone = $step > $stageNum;
                        $canJump = $stageNum === 1 || ($stageNum === 2 && $selectedCount > 0) || ($stageNum === 3 && $selectedCount > 0 && filled($name) && filled($subject) && ! \App\Support\CampaignHtml::isEffectivelyEmpty($message));
                    @endphp
                    <li>
                        <button
                            type="button"
                            wire:click="goToStep({{ $stageNum }})"
                            @if (! $canJump && ! $isActive) disabled @endif
                            class="w-full text-left flex items-center gap-3 rounded-xl px-3.5 py-2.5 border transition {{ $canJump || $isActive ? 'cursor-pointer' : 'cursor-not-allowed opacity-60' }}"
                            style="{{ $isActive
                                ? 'background:#edf6ef; border-color:#15803d; color:#15241b;'
                                : ($isDone
                                    ? 'background:#ffffff; border-color:#c6e2cd; color:#166534;'
                                    : 'background:#f8fafc; border-color:#e2e8f0; color:#475569;') }}"
                        >
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-[12.5px] font-extrabold"
                                style="{{ $isActive || $isDone ? 'background:#15803d; color:#ffffff;' : 'background:#e2e8f0; color:#475569;' }}">
                                {{ $isDone ? '✓' : $stageNum }}
                            </span>
                            <span class="min-w-0">
                                <span class="block text-[13.5px] font-bold leading-tight truncate">{{ $stageInfo['title'] }}</span>
                                <span class="block text-[12px] opacity-80 truncate">{{ $stageInfo['subtitle'] }}</span>
                            </span>
                        </button>
                    </li>
                @endforeach
            </ol>
        </nav>

        {{-- ================= STAGE 1: CHOOSE RECIPIENTS ================= --}}
        @if ($step === 1)
            <div class="space-y-5">
                {{-- Audience Selector --}}
                <section class="ig-card p-5 sm:p-6">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <div>
                            <h2 class="ig-h2 text-[18px]">1. Choose your audience</h2>
                            <p class="ig-meta text-[13px] mt-0.5">Active, subscribed accounts with valid email addresses. Administrators and system accounts are always excluded.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-4" role="radiogroup" aria-label="Target audience">
                        @php
                            $audiences = [
                                'students' => [
                                    'label' => 'Students',
                                    'desc' => 'Student accounts (role: user)',
                                    'count' => $audienceCounts['students'],
                                ],
                                'creators' => [
                                    'label' => 'Creators / Educators',
                                    'desc' => 'Course creators & educators',
                                    'count' => $audienceCounts['creators'],
                                ],
                                'both' => [
                                    'label' => 'All eligible students & creators',
                                    'desc' => 'Combined deduplicated list',
                                    'count' => $audienceCounts['both'],
                                ],
                            ];
                        @endphp
                        @foreach ($audiences as $key => $meta)
                            @php $activeAudience = $audience === $key; @endphp
                            <label
                                wire:key="audience-option-{{ $key }}"
                                class="flex items-start justify-between gap-3 rounded-xl border-2 p-4 cursor-pointer transition"
                                style="{{ $activeAudience ? 'border-color:#15803d; background:#f3faf5;' : 'border-color:#e2e8f0; background:#ffffff;' }}"
                            >
                                <div class="flex items-start gap-3 min-w-0">
                                    <input
                                        type="radio"
                                        wire:model.live="audience"
                                        value="{{ $key }}"
                                        class="mt-1 h-4 w-4 accent-[#15803d]"
                                    >
                                    <div class="min-w-0">
                                        <span class="block text-[14.5px] font-bold text-[#15241b]">{{ $meta['label'] }}</span>
                                        <span class="block text-[12.5px] text-[#5d6b62] mt-0.5">{{ $meta['desc'] }}</span>
                                    </div>
                                </div>
                                <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[12px] font-bold"
                                    style="{{ $activeAudience ? 'background:#15803d; color:#ffffff;' : 'background:#f1f5f9; color:#334155;' }}">
                                    {{ number_format($meta['count']) }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                </section>

                {{-- Recipient Search & Selection + Selected Summary --}}
                <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,0.95fr)] gap-5 items-start">
                    {{-- Left: Search & Paginated Eligible Users --}}
                    <section class="ig-card p-5 sm:p-6 min-w-0">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="ig-h2 text-[17px]">Find &amp; select recipients</h3>
                            <span class="text-[12.5px] font-semibold text-[#5d6b62]">
                                {{ number_format($recipients->total()) }} matching {{ \Illuminate\Support\Str::plural('account', $recipients->total()) }}
                            </span>
                        </div>

                        {{-- Search Box --}}
                        <div class="mt-3 relative">
                            <label for="campaign-recipient-search" class="sr-only">Search recipients by name or email address</label>
                            <div class="relative flex items-center">
                                <span class="pointer-events-none absolute left-3.5 text-[#64748b]" aria-hidden="true">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m0 0A7.5 7.5 0 1 0 6.05 6.05a7.5 7.5 0 0 0 10.6 10.6Z" />
                                    </svg>
                                </span>
                                <input
                                    id="campaign-recipient-search"
                                    type="search"
                                    wire:model.live.debounce.300ms="search"
                                    placeholder="Search by name or email address..."
                                    autocomplete="off"
                                    class="w-full rounded-xl border border-slate-300 bg-white pl-10 pr-20 py-3 text-[14.5px] text-[#15241b] placeholder:text-slate-400 focus:border-[#15803d] focus:outline-none focus:ring-2 focus:ring-[#15803d]/20"
                                >
                                @if (trim($search) !== '')
                                    <button
                                        type="button"
                                        wire:click="clearSearch"
                                        class="absolute right-2.5 rounded-lg px-2.5 py-1 text-[12px] font-semibold text-slate-600 hover:bg-slate-100 hover:text-slate-900"
                                    >
                                        Clear
                                    </button>
                                @endif
                            </div>

                            {{-- Search Hints & Loading Feedback --}}
                            <div class="mt-2 min-h-[20px] flex flex-wrap items-center justify-between gap-2 text-[12.5px]">
                                <div wire:loading wire:target="search,audience,gotoPage,nextPage,previousPage,setPage,clearSearch" class="inline-flex items-center gap-2 font-semibold" style="color:#166534;">
                                    <span class="inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-[#15803d] border-t-transparent"></span>
                                    <span>
                                        @if (trim($search) !== '')
                                            Searching {{ strtolower($currentAudienceLabel) }}...
                                        @else
                                            Loading recipients...
                                        @endif
                                    </span>
                                </div>

                                <p wire:loading.remove wire:target="search,audience,gotoPage,nextPage,previousPage,setPage,clearSearch" class="text-[#5d6b62]">
                                    @php $trimmedSearch = trim($search); @endphp
                                    @if ($trimmedSearch === '')
                                        Type at least 2 characters to find recipients by full name, partial name, or email.
                                    @elseif (mb_strlen($trimmedSearch) === 1)
                                        Type at least 2 characters to find recipients.
                                    @elseif ($recipients->total() > 0)
                                        Showing {{ $recipients->firstItem() }}–{{ $recipients->lastItem() }} of {{ number_format($recipients->total()) }} eligible matches for "{{ $trimmedSearch }}".
                                    @else
                                        No matching users found for "{{ $trimmedSearch }}".
                                    @endif
                                </p>
                            </div>
                        </div>

                        {{-- Bulk Selection Actions --}}
                        <div class="mt-3 flex flex-wrap items-center gap-2 border-y py-3" style="border-color: var(--ig-line);">
                            <button
                                type="button"
                                wire:click="selectAllMatching"
                                @disabled($recipients->total() === 0)
                                class="inline-flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-[13px] font-bold transition disabled:opacity-45 disabled:cursor-not-allowed cursor-pointer"
                                style="border-color:#15803d; background:#f3faf5; color:#166534;"
                            >
                                Select all matching ({{ number_format($recipients->total()) }})
                            </button>

                            @if ($recipients->isNotEmpty())
                                <button
                                    type="button"
                                    wire:click="selectCurrentPage({{ json_encode($recipients->pluck('id')->all()) }})"
                                    class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-[13px] font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
                                >
                                    Select this page ({{ $recipients->count() }})
                                </button>
                            @endif

                            <label class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-[12.5px] font-semibold text-slate-700 cursor-pointer">
                                <input type="checkbox" wire:model.live="verifiedOnly" class="h-4 w-4 accent-[#15803d]">
                                <span>Verified emails only</span>
                            </label>

                            @if ($selectedCount > 0)
                                <button
                                    type="button"
                                    wire:click="clearSelection"
                                    class="inline-flex items-center rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-[13px] font-semibold text-red-700 hover:bg-red-100 cursor-pointer ml-auto"
                                >
                                    Clear selection
                                </button>
                            @endif
                        </div>

                        @error('selected')
                            <p role="alert" class="mt-3 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-[13px] font-semibold text-red-700">{{ $message }}</p>
                        @enderror

                        {{-- Recipient List --}}
                        <div class="mt-3 divide-y rounded-xl border border-slate-200 bg-white overflow-hidden">
                            @forelse ($recipients as $recipient)
                                @php
                                    $isChecked = in_array((int) $recipient->id, $selectedOnPage, true);
                                    $isCreator = $recipient->isCreator();
                                @endphp
                                <div
                                    wire:key="recipient-row-{{ $recipient->id }}"
                                    wire:click="toggleRecipient({{ $recipient->id }})"
                                    role="checkbox"
                                    aria-checked="{{ $isChecked ? 'true' : 'false' }}"
                                    tabindex="0"
                                    @keydown.space.prevent="$wire.toggleRecipient({{ $recipient->id }})"
                                    @keydown.enter.prevent="$wire.toggleRecipient({{ $recipient->id }})"
                                    class="flex items-center justify-between gap-3 px-4 py-3.5 cursor-pointer transition select-none"
                                    style="{{ $isChecked ? 'background:#f3faf5;' : 'background:#ffffff;' }}"
                                >
                                    <div class="flex items-center gap-3 min-w-0">
                                        <input
                                            type="checkbox"
                                            checked="{{ $isChecked ? 'checked' : '' }}"
                                            @checked($isChecked)
                                            tabindex="-1"
                                            aria-label="Select {{ $recipient->name }}"
                                            class="h-4.5 w-4.5 shrink-0 rounded border-slate-300 accent-[#15803d] pointer-events-none"
                                        >
                                        <span class="hidden sm:flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-[12px] font-bold"
                                            style="{{ $isCreator ? 'background:#dcfce7; color:#166534;' : 'background:#eff6ff; color:#1d4ed8;' }}">
                                            {{ $recipient->initials() ?: 'U' }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="text-[14px] font-bold text-[#15241b] truncate">{{ $recipient->name }}</p>
                                            <p class="text-[12.5px] text-[#5d6b62] ig-break-id">{{ $recipient->email }}</p>
                                        </div>
                                    </div>

                                    <div class="flex flex-col sm:flex-row items-end sm:items-center gap-1.5 shrink-0">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11.5px] font-bold"
                                            style="{{ $isCreator ? 'background:#dcfce7; color:#166534;' : 'background:#f1f5f9; color:#334155;' }}">
                                            {{ $isCreator ? 'Creator' : 'Student' }}
                                        </span>
                                        @if ($recipient->email_verified_at)
                                            <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                ✓ Verified
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                                Unverified
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="p-8 text-center space-y-2">
                                    <p class="text-[14.5px] font-bold text-[#15241b]">No matching users found.</p>
                                    <p class="text-[13px] text-[#5d6b62]">
                                        @if (trim($search) !== '')
                                            No eligible {{ strtolower($currentAudienceLabel) }} matched "{{ trim($search) }}".
                                        @else
                                            There are currently no eligible {{ strtolower($currentAudienceLabel) }} in this category.
                                        @endif
                                    </p>
                                    @if (! empty($excludedSearchDiagnostics))
                                        <div class="mx-auto max-w-md rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-[12.5px] text-amber-900 text-left mt-3">
                                            <p class="font-bold">Why matching accounts were excluded:</p>
                                            <ul class="list-disc pl-4 mt-1 space-y-0.5">
                                                @if (! empty($excludedSearchDiagnostics['unverified']))
                                                    <li>{{ $excludedSearchDiagnostics['unverified'] }} {{ \Illuminate\Support\Str::plural('account', $excludedSearchDiagnostics['unverified']) }} excluded because their email is not verified yet.</li>
                                                @endif
                                                @if (! empty($excludedSearchDiagnostics['unsubscribed']))
                                                    <li>{{ $excludedSearchDiagnostics['unsubscribed'] }} {{ \Illuminate\Support\Str::plural('account', $excludedSearchDiagnostics['unsubscribed']) }} opted out of marketing emails.</li>
                                                @endif
                                                @if (! empty($excludedSearchDiagnostics['suspended']))
                                                    <li>{{ $excludedSearchDiagnostics['suspended'] }} {{ \Illuminate\Support\Str::plural('account', $excludedSearchDiagnostics['suspended']) }} currently suspended.</li>
                                                @endif
                                                @if (! empty($excludedSearchDiagnostics['invalid_email']))
                                                    <li>{{ $excludedSearchDiagnostics['invalid_email'] }} {{ \Illuminate\Support\Str::plural('account', $excludedSearchDiagnostics['invalid_email']) }} excluded due to missing or invalid email address.</li>
                                                @endif
                                                @if (! empty($excludedSearchDiagnostics['admin']))
                                                    <li>{{ $excludedSearchDiagnostics['admin'] }} administrator {{ \Illuminate\Support\Str::plural('account', $excludedSearchDiagnostics['admin']) }} excluded from campaigns.</li>
                                                @endif
                                                @if (! empty($excludedSearchDiagnostics['other_audience']))
                                                    <li>{{ $excludedSearchDiagnostics['other_audience'] }} matching {{ \Illuminate\Support\Str::plural('account', $excludedSearchDiagnostics['other_audience']) }} belong to a different audience filter (try switching to "All eligible students &amp; creators").</li>
                                                @endif
                                            </ul>
                                        </div>
                                    @endif
                                </div>
                            @endforelse
                        </div>

                        <div class="mt-4">{{ $recipients->links() }}</div>
                    </section>

                    {{-- Right: Selected Recipients Summary --}}
                    <aside class="ig-card p-5 sm:p-6 lg:sticky lg:top-6 min-w-0">
                        <div class="flex items-center justify-between gap-2 pb-3 border-b" style="border-color: var(--ig-line);">
                            <div>
                                <p class="text-[11px] font-extrabold uppercase tracking-[0.12em] text-[#5d6b62]">Campaign Recipients</p>
                                <h3 class="text-[18px] font-extrabold text-[#15241b] mt-0.5">
                                    Recipients selected: <span style="color:#15803d;">{{ number_format($selectedCount) }}</span>
                                </h3>
                            </div>
                            @if ($selectedCount > 0)
                                <button
                                    type="button"
                                    wire:click="clearSelection"
                                    class="text-[12.5px] font-semibold text-red-700 hover:underline cursor-pointer"
                                >
                                    Clear all
                                </button>
                            @endif
                        </div>

                        @if ($selectedCount === 0)
                            <div class="py-8 text-center">
                                <p class="text-[14px] font-semibold text-[#15241b]">No recipients selected yet</p>
                                <p class="text-[13px] text-[#5d6b62] mt-1">Check individual users on the left, or click <strong>Select all matching</strong> to include everyone in your filtered results.</p>
                            </div>
                        @else
                            <div class="mt-3 space-y-2">
                                @if ($selectedPreview)
                                    @foreach ($selectedPreview as $selectedUser)
                                        <div wire:key="selected-summary-{{ $selectedUser->id }}" class="flex items-center justify-between gap-2.5 rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2">
                                            <div class="min-w-0">
                                                <p class="text-[13.5px] font-bold text-[#15241b] truncate">{{ $selectedUser->name }}</p>
                                                <p class="text-[12px] text-[#5d6b62] ig-break-id truncate">{{ $selectedUser->email }}</p>
                                            </div>
                                            <div class="flex items-center gap-2 shrink-0">
                                                <span class="rounded-full px-2 py-0.5 text-[11px] font-bold"
                                                    style="{{ $selectedUser->isCreator() ? 'background:#dcfce7; color:#166534;' : 'background:#e2e8f0; color:#334155;' }}">
                                                    {{ $selectedUser->isCreator() ? 'Creator' : 'Student' }}
                                                </span>
                                                <button
                                                    type="button"
                                                    wire:click="removeSelected({{ $selectedUser->id }})"
                                                    title="Remove {{ $selectedUser->name }}"
                                                    aria-label="Remove {{ $selectedUser->name }}"
                                                    class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:border-red-300 hover:bg-red-50 hover:text-red-700 cursor-pointer font-bold"
                                                >
                                                    ×
                                                </button>
                                            </div>
                                        </div>
                                    @endforeach

                                    @if ($selectedPreview->hasPages())
                                        <div class="pt-2">
                                            {{ $selectedPreview->links() }}
                                        </div>
                                    @endif
                                @endif
                            </div>
                        @endif

                        <div class="mt-5 pt-4 border-t" style="border-color: var(--ig-line);">
                            <button
                                type="button"
                                wire:click="goToCompose"
                                @disabled($selectedCount === 0)
                                class="w-full inline-flex items-center justify-center gap-2 rounded-xl px-5 py-3.5 text-[15px] font-bold text-white shadow-sm transition cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed"
                                style="background:#15803d;"
                            >
                                <span>Continue to Write Email</span>
                                <span aria-hidden="true">→</span>
                            </button>
                            <p class="text-[12px] text-[#5d6b62] text-center mt-2">
                                You will preview the full email before anything is sent.
                            </p>
                        </div>
                    </aside>
                </div>
            </div>
        @endif

        {{-- ================= STAGE 2: WRITE EMAIL ================= --}}
        @if ($step === 2)
            <section class="ig-card p-5 sm:p-8 space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border px-4 py-3" style="background:#f3faf5; border-color:#c6e2cd;">
                    <div class="text-[13.5px] font-semibold" style="color:#166534;">
                        Composing email for <strong>{{ number_format($selectedCount) }}</strong> selected {{ \Illuminate\Support\Str::plural('recipient', $selectedCount) }}.
                    </div>
                    <button type="button" wire:click="goToStep(1)" class="text-[13px] font-bold underline cursor-pointer" style="color:#15803d;">
                        Change recipients
                    </button>
                </div>

                <div>
                    <h2 class="ig-h2 text-[20px]">2. Write your email</h2>
                    <p class="ig-meta text-[13.5px] mt-0.5">All fields below are clearly editable. Recipients only see the subject, heading, message, and optional button.</p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    {{-- Campaign Name --}}
                    <div>
                        <label for="campaign-name" class="block text-[13.5px] font-bold text-[#15241b]">
                            Campaign name <span class="text-red-600">*</span>
                        </label>
                        <p class="text-[12px] text-[#5d6b62] mt-0.5">Internal campaign reference only — not shown to recipients.</p>
                        <input
                            id="campaign-name"
                            type="text"
                            wire:model="name"
                            maxlength="150"
                            placeholder="e.g. January Course Launch Announcement"
                            class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-[15px] text-[#15241b] placeholder:text-slate-400 focus:border-[#15803d] focus:outline-none focus:ring-2 focus:ring-[#15803d]/20"
                        >
                        @error('name') <p class="text-red-600 text-[12.5px] font-semibold mt-1.5">{{ $message }}</p> @enderror
                    </div>

                    {{-- Email Subject --}}
                    <div>
                        <label for="campaign-subject" class="block text-[13.5px] font-bold text-[#15241b]">
                            Email subject <span class="text-red-600">*</span>
                        </label>
                        <p class="text-[12px] text-[#5d6b62] mt-0.5">Shown in the recipient's inbox.</p>
                        <input
                            id="campaign-subject"
                            type="text"
                            wire:model="subject"
                            maxlength="200"
                            placeholder="Enter your email subject"
                            class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-[15px] text-[#15241b] placeholder:text-slate-400 focus:border-[#15803d] focus:outline-none focus:ring-2 focus:ring-[#15803d]/20"
                        >
                        @error('subject') <p class="text-red-600 text-[12.5px] font-semibold mt-1.5">{{ $message }}</p> @enderror
                    </div>

                    {{-- Email Heading (Optional) --}}
                    <div class="lg:col-span-2">
                        <label for="campaign-heading" class="block text-[13.5px] font-bold text-[#15241b]">
                            Email heading <span class="font-normal text-[#5d6b62]">(optional)</span>
                        </label>
                        <p class="text-[12px] text-[#5d6b62] mt-0.5">Optional headline displayed inside the email right below the greeting.</p>
                        <input
                            id="campaign-heading"
                            type="text"
                            wire:model="heading"
                            maxlength="200"
                            placeholder="Optional headline inside the email"
                            class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-[15px] text-[#15241b] placeholder:text-slate-400 focus:border-[#15803d] focus:outline-none focus:ring-2 focus:ring-[#15803d]/20"
                        >
                        @error('heading') <p class="text-red-600 text-[12.5px] font-semibold mt-1.5">{{ $message }}</p> @enderror
                    </div>

                    {{-- Email Message (Rich Text Editor) --}}
                    <div
                        class="lg:col-span-2"
                        x-data="{
                            initialHtml: @js($message),
                            sync() {
                                if (this.$refs.editor) {
                                    this.$wire.set('message', this.$refs.editor.innerHTML, false);
                                }
                            },
                            format(command, value = null) {
                                this.$refs.editor.focus();
                                document.execCommand(command, false, value);
                                this.sync();
                            },
                            addLink() {
                                const url = window.prompt('Enter destination link (must start with https:// or http://):', 'https://');
                                if (! url) return;
                                const trimmed = url.trim();
                                if (! /^https?:\/\//i.test(trimmed) && ! /^mailto:/i.test(trimmed)) {
                                    window.alert('Please enter a valid link starting with https://, http://, or mailto:.');
                                    return;
                                }
                                this.format('createLink', trimmed);
                            },
                            clearFormatting() {
                                this.$refs.editor.focus();
                                document.execCommand('removeFormat', false, null);
                                this.sync();
                            }
                        }"
                        x-init="$nextTick(() => {
                            if ($refs.editor) {
                                $refs.editor.innerHTML = initialHtml || '';
                                try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (e) {}
                            }
                        })"
                        @campaign-editor-sync.window="sync()"
                    >
                        <label class="block text-[13.5px] font-bold text-[#15241b]">
                            Email message <span class="text-red-600">*</span>
                        </label>
                        <p class="text-[12px] text-[#5d6b62] mt-0.5 mb-2">Write your email body below. Supports paragraphs, headings, bold, italics, lists, and safe links.</p>

                        <div class="rounded-xl border border-slate-300 bg-white overflow-hidden focus-within:border-[#15803d] focus-within:ring-2 focus-within:ring-[#15803d]/20">
                            <div role="toolbar" aria-label="Email formatting toolbar" class="flex flex-wrap items-center gap-1.5 border-b border-slate-200 bg-slate-50 px-3 py-2.5">
                                <button type="button" class="ig-editor-tool cursor-pointer" title="Bold" aria-label="Bold" @mousedown.prevent @click="format('bold')"><strong>B</strong></button>
                                <button type="button" class="ig-editor-tool cursor-pointer" title="Italic" aria-label="Italic" @mousedown.prevent @click="format('italic')"><em>I</em></button>
                                <span class="h-5 w-px bg-slate-300 mx-0.5" aria-hidden="true"></span>
                                <button type="button" class="ig-editor-tool cursor-pointer" title="Heading" aria-label="Heading" @mousedown.prevent @click="format('formatBlock', 'h2')">H2</button>
                                <button type="button" class="ig-editor-tool cursor-pointer" title="Subheading" aria-label="Subheading" @mousedown.prevent @click="format('formatBlock', 'h3')">H3</button>
                                <button type="button" class="ig-editor-tool cursor-pointer" title="Paragraph" aria-label="Paragraph" @mousedown.prevent @click="format('formatBlock', 'p')">Paragraph</button>
                                <span class="h-5 w-px bg-slate-300 mx-0.5" aria-hidden="true"></span>
                                <button type="button" class="ig-editor-tool cursor-pointer" title="Bulleted list" aria-label="Bulleted list" @mousedown.prevent @click="format('insertUnorderedList')">• Bullet List</button>
                                <button type="button" class="ig-editor-tool cursor-pointer" title="Numbered list" aria-label="Numbered list" @mousedown.prevent @click="format('insertOrderedList')">1. Numbered</button>
                                <span class="h-5 w-px bg-slate-300 mx-0.5" aria-hidden="true"></span>
                                <button type="button" class="ig-editor-tool cursor-pointer" title="Insert link" aria-label="Insert link" @mousedown.prevent @click="addLink()">Link</button>
                                <button type="button" class="ig-editor-tool cursor-pointer" title="Clear formatting" aria-label="Clear formatting" @mousedown.prevent @click="clearFormatting()">Clear format</button>
                            </div>

                            <div
                                wire:ignore
                                x-ref="editor"
                                contenteditable="true"
                                role="textbox"
                                aria-multiline="true"
                                aria-label="Email message body"
                                data-placeholder="Write your email message here..."
                                class="ig-rich-editor w-full bg-white px-4 py-4 text-[15px] leading-relaxed text-[#15241b] focus:outline-none min-h-[220px] sm:min-h-[320px]"
                                @input="sync()"
                                @keyup="sync()"
                                @paste="setTimeout(() => sync(), 20)"
                                @blur="sync()"
                            ></div>
                        </div>
                        @error('message') <p class="text-red-600 text-[12.5px] font-semibold mt-1.5">{{ $message }}</p> @enderror
                    </div>

                    {{-- Optional Call-to-Action Button --}}
                    <div class="lg:col-span-2 rounded-xl border border-slate-200 bg-slate-50/70 p-4 sm:p-5 space-y-4">
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input
                                type="checkbox"
                                wire:model.live="hasButton"
                                class="h-4.5 w-4.5 rounded border-slate-300 accent-[#15803d]"
                            >
                            <span>
                                <span class="block text-[14px] font-bold text-[#15241b]">Include an optional call-to-action button</span>
                                <span class="block text-[12.5px] text-[#5d6b62]">Uncheck to send a clean message without any button.</span>
                            </span>
                        </label>

                        @if ($hasButton)
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-200">
                                <div>
                                    <label for="campaign-button-text" class="block text-[13px] font-bold text-[#15241b]">Button text</label>
                                    <input
                                        id="campaign-button-text"
                                        type="text"
                                        wire:model="buttonText"
                                        maxlength="50"
                                        placeholder="e.g. Explore courses"
                                        class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-[14.5px] text-[#15241b] placeholder:text-slate-400 focus:border-[#15803d] focus:outline-none focus:ring-2 focus:ring-[#15803d]/20"
                                    >
                                    @error('buttonText') <p class="text-red-600 text-[12.5px] font-semibold mt-1">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="campaign-button-url" class="block text-[13px] font-bold text-[#15241b]">Destination URL</label>
                                    <input
                                        id="campaign-button-url"
                                        type="url"
                                        wire:model="buttonUrl"
                                        maxlength="2048"
                                        placeholder="https://crescias.com/courses"
                                        class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-[14.5px] text-[#15241b] placeholder:text-slate-400 focus:border-[#15803d] focus:outline-none focus:ring-2 focus:ring-[#15803d]/20"
                                    >
                                    @error('buttonUrl') <p class="text-red-600 text-[12.5px] font-semibold mt-1">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Stage 2 Actions --}}
                <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t" style="border-color: var(--ig-line);">
                    <button
                        type="button"
                        wire:click="goToStep(1)"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-5 py-3 text-[14px] font-bold text-slate-700 hover:bg-slate-50 cursor-pointer"
                    >
                        ← Back to Recipients
                    </button>
                    <button
                        type="button"
                        @click="$dispatch('campaign-editor-sync')"
                        wire:click="previewEmail"
                        wire:loading.attr="disabled"
                        class="inline-flex items-center gap-2 rounded-xl px-6 py-3 text-[14.5px] font-bold text-white shadow-sm transition cursor-pointer disabled:opacity-60"
                        style="background:#15803d;"
                    >
                        <span>Preview Email</span>
                        <span aria-hidden="true">→</span>
                    </button>
                </div>
            </section>
        @endif

        {{-- ================= STAGE 3: PREVIEW & SEND ================= --}}
        @if ($step === 3)
            <section class="ig-card p-5 sm:p-8 space-y-6">
                {{-- Pre-send Confirmation Banner --}}
                <div class="rounded-2xl border p-5 space-y-4" style="background:#f3faf5; border-color:#c6e2cd;">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <p class="text-[11px] font-extrabold uppercase tracking-[0.12em]" style="color:#166534;">Final Confirmation</p>
                            <h2 class="text-[20px] font-extrabold text-[#15241b] mt-0.5">
                                You are about to send this email to {{ number_format($selectedCount) }} {{ \Illuminate\Support\Str::plural('recipient', $selectedCount) }}.
                            </h2>
                        </div>
                        <span class="inline-flex items-center rounded-full px-3.5 py-1.5 text-[13px] font-bold text-white shrink-0" style="background:#15803d;">
                            {{ number_format($selectedCount) }} {{ \Illuminate\Support\Str::plural('Recipient', $selectedCount) }}
                        </span>
                    </div>

                    <dl class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-3 border-t text-[13.5px]" style="border-color:#c6e2cd;">
                        <div>
                            <dt class="text-[11.5px] font-bold uppercase tracking-wider text-[#5d6b62]">Campaign name (internal)</dt>
                            <dd class="font-bold text-[#15241b] mt-0.5 break-words">{{ $name }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11.5px] font-bold uppercase tracking-wider text-[#5d6b62]">Email subject</dt>
                            <dd class="font-bold text-[#15241b] mt-0.5 break-words">{{ $subject }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11.5px] font-bold uppercase tracking-wider text-[#5d6b62]">Call-to-action button</dt>
                            <dd class="font-bold text-[#15241b] mt-0.5 break-words">
                                @if (($hasButton || filled($buttonUrl)) && filled($buttonUrl))
                                    {{ $buttonText ?: 'Learn more' }} ({{ $buttonUrl }})
                                @else
                                    None
                                @endif
                            </dd>
                        </div>
                    </dl>
                </div>

                {{-- Template Preview Controls --}}
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="ig-h2 text-[17px]">Crescias email template preview</h3>
                        <p class="ig-meta text-[13px]">Rendered with the exact Crescias logo, header, body formatting, unsubscribe link, and footer.</p>
                    </div>
                    <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1 text-[12.5px] font-bold">
                        <button
                            type="button"
                            wire:click="$set('previewViewport', 'desktop')"
                            class="rounded-lg px-3 py-1.5 cursor-pointer transition {{ $previewViewport === 'desktop' ? 'bg-white text-[#15241b] shadow-sm' : 'text-[#5d6b62]' }}"
                        >
                            Desktop view
                        </button>
                        <button
                            type="button"
                            wire:click="$set('previewViewport', 'mobile')"
                            class="rounded-lg px-3 py-1.5 cursor-pointer transition {{ $previewViewport === 'mobile' ? 'bg-white text-[#15241b] shadow-sm' : 'text-[#5d6b62]' }}"
                        >
                            Mobile view
                        </button>
                    </div>
                </div>

                {{-- Isolated Template Iframe Preview --}}
                <div class="rounded-2xl border border-slate-200 bg-slate-100 p-3 sm:p-6 flex justify-center">
                    <div class="w-full transition-all duration-200 rounded-xl overflow-hidden shadow-md bg-white border border-slate-200"
                        style="max-width: {{ $previewViewport === 'mobile' ? '390px' : '680px' }};">
                        <div class="border-b border-slate-200 bg-slate-50 px-4 py-2.5 text-[12.5px] text-[#5d6b62] flex items-center justify-between gap-2">
                            <span class="truncate"><strong>Subject:</strong> {{ $subject }}</span>
                            <span class="shrink-0 text-[11px] font-semibold text-[#166534]">Live Template</span>
                        </div>
                        <iframe
                            title="Crescias email template preview"
                            srcdoc="{{ $previewHtml }}"
                            class="w-full border-0 bg-white"
                            style="min-height: 620px; height: 640px;"
                            sandbox="allow-same-origin"
                        ></iframe>
                    </div>
                </div>

                {{-- Stage 3 Actions --}}
                <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t" style="border-color: var(--ig-line);">
                    <button
                        type="button"
                        wire:click="backToEdit"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-5 py-3 text-[14px] font-bold text-slate-700 hover:bg-slate-50 cursor-pointer"
                    >
                        ← Back to Edit
                    </button>
                    <button
                        type="button"
                        wire:click="sendCampaign"
                        wire:confirm="You are about to send this email to {{ $selectedCount }} {{ \Illuminate\Support\Str::plural('recipient', $selectedCount) }}. Proceed?"
                        wire:target="sendCampaign"
                        wire:loading.attr="disabled"
                        class="inline-flex items-center gap-2 rounded-xl px-6 py-3.5 text-[15px] font-extrabold text-white shadow-sm transition cursor-pointer disabled:opacity-60 disabled:cursor-wait"
                        style="background:#15803d;"
                    >
                        <span wire:loading.remove wire:target="sendCampaign">Confirm and Send to {{ number_format($selectedCount) }} {{ \Illuminate\Support\Str::plural('Recipient', $selectedCount) }}</span>
                        <span wire:loading wire:target="sendCampaign" class="inline-flex items-center gap-2">
                            <span class="inline-block h-4 w-4 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                            Queueing campaign...
                        </span>
                    </button>
                </div>
            </section>
        @endif

        {{-- ================= CAMPAIGN HISTORY ================= --}}
        <section class="ig-card p-5 sm:p-6">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <div>
                    <h2 class="ig-h2 text-[18px]">Campaign history</h2>
                    <p class="ig-meta text-[13px] mt-0.5">Individual queue delivery status. Failed recipients can be retried without resending to already delivered recipients.</p>
                </div>
            </div>

            {{-- Mobile Campaign Cards --}}
            <div class="mt-4 grid gap-3 sm:hidden">
                @forelse ($campaigns as $campaign)
                    <div wire:key="campaign-card-{{ $campaign->id }}" class="rounded-xl border border-slate-200 p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-bold text-[14.5px] text-[#15241b] break-words">{{ $campaign->name }}</p>
                                <p class="text-[12.5px] text-[#5d6b62] break-words">{{ $campaign->subject }}</p>
                            </div>
                            <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[11.5px] font-bold"
                                style="{{ $campaign->status === 'completed' ? 'background:#dcfce7; color:#166534;' : 'background:#fef3c7; color:#92400e;' }}">
                                {{ ucfirst($campaign->status) }}
                            </span>
                        </div>
                        <p class="text-[12.5px] text-[#5d6b62]">
                            {{ $audienceLabels[$campaign->audience] ?? ucfirst($campaign->audience) }} ·
                            <strong>{{ $campaign->recipient_count }}</strong> total ·
                            <span style="color:#15803d;">{{ $campaign->sent_count }} sent</span> ·
                            <span class="{{ $campaign->failed_count > 0 ? 'text-red-700 font-bold' : '' }}">{{ $campaign->failed_count }} failed</span>
                        </p>
                        <div class="flex flex-wrap gap-2 pt-1">
                            <button type="button" wire:click="toggleCampaignDetails({{ $campaign->id }})" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-[12.5px] font-semibold text-slate-700">
                                {{ $viewingCampaignId === $campaign->id ? 'Hide details' : 'Details' }}
                            </button>
                            @if ($campaign->failed_count > 0)
                                <button type="button" wire:click="retryFailed({{ $campaign->id }})" class="rounded-lg border border-red-300 bg-red-50 px-3 py-1.5 text-[12.5px] font-bold text-red-700">
                                    Retry failed ({{ $campaign->failed_count }})
                                </button>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="py-6 text-center ig-meta text-[13.5px]">No campaigns sent yet.</p>
                @endforelse
            </div>

            {{-- Desktop Campaign Table --}}
            <div class="mt-4 overflow-x-auto hidden sm:block">
                <table class="w-full text-[13.5px] min-w-[780px]">
                    <thead>
                        <tr class="text-left border-b text-[#5d6b62]" style="border-color:var(--ig-line)">
                            <th class="py-3 pr-4 font-bold">Campaign</th>
                            <th class="py-3 pr-4 font-bold">Audience</th>
                            <th class="py-3 pr-4 font-bold">Recipients</th>
                            <th class="py-3 pr-4 font-bold">Sent</th>
                            <th class="py-3 pr-4 font-bold">Failed</th>
                            <th class="py-3 pr-4 font-bold">Status</th>
                            <th class="py-3 pr-4 font-bold">Created</th>
                            <th class="py-3 text-right font-bold">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($campaigns as $campaign)
                            <tr wire:key="campaign-row-{{ $campaign->id }}" class="border-b last:border-0" style="border-color:var(--ig-line)">
                                <td class="py-3.5 pr-4">
                                    <strong class="block text-[#15241b]">{{ $campaign->name }}</strong>
                                    <span class="ig-meta text-[12px]">{{ $campaign->subject }}</span>
                                </td>
                                <td class="py-3.5 pr-4 whitespace-nowrap">{{ $audienceLabels[$campaign->audience] ?? ucfirst($campaign->audience) }}</td>
                                <td class="py-3.5 pr-4 whitespace-nowrap font-semibold">{{ number_format($campaign->recipient_count) }}</td>
                                <td class="py-3.5 pr-4 whitespace-nowrap font-semibold" style="color:#15803d;">{{ number_format($campaign->sent_count) }}</td>
                                <td class="py-3.5 pr-4 whitespace-nowrap font-semibold {{ $campaign->failed_count > 0 ? 'text-red-700' : '' }}">{{ number_format($campaign->failed_count) }}</td>
                                <td class="py-3.5 pr-4 whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11.5px] font-bold"
                                        style="{{ $campaign->status === 'completed' ? 'background:#dcfce7; color:#166534;' : 'background:#fef3c7; color:#92400e;' }}">
                                        {{ ucfirst($campaign->status) }}
                                    </span>
                                </td>
                                <td class="py-3.5 pr-4 whitespace-nowrap text-[#5d6b62]">{{ $campaign->created_at->format('M d, Y') }}</td>
                                <td class="py-3.5 text-right whitespace-nowrap space-x-1.5">
                                    <button type="button" wire:click="toggleCampaignDetails({{ $campaign->id }})" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-[12.5px] font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                                        {{ $viewingCampaignId === $campaign->id ? 'Hide details' : 'Details' }}
                                    </button>
                                    @if ($campaign->failed_count > 0)
                                        <button type="button" wire:click="retryFailed({{ $campaign->id }})" class="rounded-lg border border-red-300 bg-red-50 px-3 py-1.5 text-[12.5px] font-bold text-red-700 hover:bg-red-100 cursor-pointer">
                                            Retry failed
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="py-8 text-center ig-meta">No campaigns yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Expanded Campaign Recipient Delivery Details --}}
            @if ($viewingCampaign)
                <div class="mt-5 rounded-2xl border border-slate-200 bg-slate-50/70 p-4 sm:p-5 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-[15px] font-extrabold text-[#15241b]">Delivery log: {{ $viewingCampaign->name }}</h3>
                            <p class="text-[12.5px] text-[#5d6b62]">Showing up to 50 recipients (failed/pending prioritized).</p>
                        </div>
                        <button type="button" wire:click="toggleCampaignDetails({{ $viewingCampaign->id }})" class="text-[12.5px] font-bold text-slate-600 hover:text-slate-900 cursor-pointer">Close ×</button>
                    </div>
                    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                        <table class="w-full text-[13px] min-w-[560px]">
                            <thead>
                                <tr class="text-left border-b border-slate-200 bg-slate-50 text-[#5d6b62]">
                                    <th class="px-3.5 py-2.5 font-bold">Recipient</th>
                                    <th class="px-3.5 py-2.5 font-bold">Status</th>
                                    <th class="px-3.5 py-2.5 font-bold">Timestamp / Note</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($viewingCampaign->recipients as $logRow)
                                    <tr class="border-b border-slate-100 last:border-0">
                                        <td class="px-3.5 py-2.5">
                                            <span class="font-bold text-[#15241b]">{{ $logRow->name }}</span>
                                            <span class="block text-[12px] text-[#5d6b62] ig-break-id">{{ $logRow->email }}</span>
                                        </td>
                                        <td class="px-3.5 py-2.5 whitespace-nowrap">
                                            @php
                                                $badgeStyle = match ($logRow->status) {
                                                    'sent' => 'background:#dcfce7; color:#166534;',
                                                    'failed' => 'background:#fee2e2; color:#b91c1c;',
                                                    'skipped' => 'background:#f1f5f9; color:#475569;',
                                                    default => 'background:#fef3c7; color:#92400e;',
                                                };
                                            @endphp
                                            <span class="inline-block rounded-full px-2.5 py-0.5 text-[11.5px] font-bold" style="{{ $badgeStyle }}">{{ ucfirst($logRow->status) }}</span>
                                        </td>
                                        <td class="px-3.5 py-2.5 text-[12.5px] text-[#5d6b62]">
                                            @if ($logRow->sent_at)
                                                Sent {{ $logRow->sent_at->format('M d, Y H:i') }}
                                            @elseif ($logRow->error)
                                                {{ $logRow->error }}
                                            @else
                                                Queued for delivery
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="px-3.5 py-6 text-center text-[#5d6b62]">No recipient records found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <div class="mt-4">{{ $campaigns->links() }}</div>
        </section>
    </div>
</div>
