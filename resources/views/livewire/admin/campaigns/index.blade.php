<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-7xl mx-auto space-y-6">
        <header>
            <h1 class="ig-display text-[22px] sm:text-[26px]">Email Campaigns</h1>
            <p class="ig-meta mt-1 text-[13px]">Create and queue announcements for eligible Crescias accounts.</p>
        </header>

        @if ($notice)
            <p role="status" class="rounded-xl p-3 text-[13px] font-bold" style="background:#dcfce7;color:#166534;">{{ $notice }}</p>
        @endif

        <section class="ig-card p-5 sm:p-6">
            <h2 class="ig-h2 text-[17px]">Audience</h2>
            <div class="grid sm:grid-cols-[240px_1fr] gap-3 mt-4">
                <select wire:model.live="audience" class="ig-input">
                    <option value="students">Students / users</option>
                    <option value="creators">Creators</option>
                    <option value="both">Both groups</option>
                </select>
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search name or email…" class="ig-input">
            </div>
            <div class="flex flex-wrap items-center gap-3 mt-3">
                <label class="text-[13px]"><input type="checkbox" wire:model.live="selectAllFiltered" class="mr-2">Select all {{ $this->recipientCount() }} filtered recipients</label>
                <span class="ig-meta text-[12px]">{{ $this->recipientCount() }} recipients selected</span>
            </div>
            @error('selected') <p class="text-[12.5px] mt-2" style="color:#dc2626;">{{ $message }}</p> @enderror

            <div class="mt-4 max-h-72 overflow-auto border rounded-xl" style="border-color:var(--ig-line)">
                @forelse ($recipients as $recipient)
                    <label class="flex items-center gap-3 px-4 py-3 border-b last:border-0" style="border-color:var(--ig-line)">
                        <input type="checkbox" wire:model.live="selected" value="{{ $recipient->id }}">
                        <span class="min-w-0"><strong class="block truncate text-[13.5px]">{{ $recipient->name }}</strong><span class="ig-meta block text-[12px]">{{ $recipient->email }}</span></span>
                    </label>
                @empty
                    <p class="p-6 text-center ig-meta text-[13px]">No eligible recipients found.</p>
                @endforelse
            </div>
            <div class="mt-3">{{ $recipients->links() }}</div>
        </section>

        <section class="ig-card p-5 sm:p-6">
            <h2 class="ig-h2 text-[17px]">Campaign content</h2>
            <div class="grid sm:grid-cols-2 gap-4 mt-4">
                <div><label class="ig-rail-title">Campaign name</label><input type="text" wire:model="name" class="ig-input mt-1.5">@error('name')<p class="text-red-600 text-[12px] mt-1">{{ $message }}</p>@enderror</div>
                <div><label class="ig-rail-title">Email subject</label><input type="text" wire:model="subject" class="ig-input mt-1.5">@error('subject')<p class="text-red-600 text-[12px] mt-1">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-2"><label class="ig-rail-title">Email heading</label><input type="text" wire:model="heading" class="ig-input mt-1.5">@error('heading')<p class="text-red-600 text-[12px] mt-1">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-2"><label class="ig-rail-title">Message</label><textarea wire:model="message" rows="8" class="ig-input mt-1.5"></textarea>@error('message')<p class="text-red-600 text-[12px] mt-1">{{ $message }}</p>@enderror</div>
                <div><label class="ig-rail-title">Optional button text</label><input type="text" wire:model="buttonText" class="ig-input mt-1.5"></div>
                <div><label class="ig-rail-title">Optional button URL</label><input type="url" wire:model="buttonUrl" class="ig-input mt-1.5">@error('buttonUrl')<p class="text-red-600 text-[12px] mt-1">{{ $message }}</p>@enderror</div>
            </div>
            <div class="flex flex-wrap gap-2 mt-5">
                <button type="button" wire:click="previewEmail" class="ig-btn ig-btn-ghost">Preview email</button>
                <button type="button" wire:click="sendCampaign" wire:confirm="Queue this campaign to {{ $this->recipientCount() }} recipients?" class="ig-btn ig-btn-primary">Confirm & queue {{ $this->recipientCount() }} emails</button>
            </div>
        </section>

        @if ($preview)
            <section class="ig-card p-5 sm:p-6">
                <h2 class="ig-h2 text-[17px]">Email preview</h2>
                <div class="mt-4 border rounded-2xl p-5 sm:p-8 bg-white max-w-2xl" style="border-color:var(--ig-line)">
                    <p class="ig-eyebrow text-[11px]">{{ $name }}</p>
                    <h3 class="ig-display text-[24px] mt-2">{{ $heading }}</h3>
                    <p class="text-[15px] leading-relaxed mt-4 whitespace-pre-line" style="color:var(--ig-muted)">{{ $message }}</p>
                    @if ($buttonUrl)
                        <a href="{{ $buttonUrl }}" class="ig-btn ig-btn-primary mt-5">{{ $buttonText ?: 'Learn more' }}</a>
                    @endif
                </div>
            </section>
        @endif

        <section class="ig-card p-5 sm:p-6">
            <h2 class="ig-h2 text-[17px]">Campaign history</h2>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-[13.5px] min-w-[760px]">
                    <thead><tr class="text-left border-b" style="border-color:var(--ig-line)">
                        <th class="py-3">Campaign</th><th>Audience</th><th>Recipients</th><th>Sent</th><th>Failed</th><th>Status</th><th>Created</th><th></th>
                    </tr></thead>
                    <tbody>
                    @forelse ($campaigns as $campaign)
                        <tr class="border-b" style="border-color:var(--ig-line)">
                            <td class="py-3"><strong>{{ $campaign->name }}</strong><br><span class="ig-meta text-[12px]">{{ $campaign->subject }}</span></td>
                            <td>{{ ucfirst($campaign->audience) }}</td><td>{{ $campaign->recipient_count }}</td><td>{{ $campaign->sent_count }}</td><td>{{ $campaign->failed_count }}</td>
                            <td>{{ ucfirst($campaign->status) }}</td><td>{{ $campaign->created_at->format('M d, Y') }}</td>
                            <td>@if ($campaign->failed_count > 0)<button type="button" wire:click="retryFailed({{ $campaign->id }})" class="ig-btn ig-btn-ghost" style="min-height:34px">Retry failed</button>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-8 text-center ig-meta">No campaigns yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $campaigns->links() }}</div>
        </section>
    </div>
</div>
