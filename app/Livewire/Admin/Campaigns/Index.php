<?php

namespace App\Livewire\Admin\Campaigns;

use App\Jobs\SendCampaignRecipientJob;
use App\Models\EmailCampaign;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';
    public string $audience = 'students';
    public string $statusFilter = 'all';
    public string $name = '';
    public string $subject = '';
    public string $heading = '';
    public string $message = '';
    public string $buttonText = '';
    public string $buttonUrl = '';
    public array $selected = [];
    public bool $selectAllFiltered = false;
    public bool $preview = false;
    public string $notice = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedAudience(): void
    {
        $this->resetPage();
        $this->selected = [];
        $this->selectAllFiltered = false;
    }

    public function audienceQuery()
    {
        $query = User::query()
            ->whereNull('marketing_unsubscribed_at')
            ->whereNotNull('email_verified_at')
            ->whereNull('suspended_at')
            ->whereNotIn('role', ['admin']);

        if ($this->audience === 'creators') {
            $query->where('role', 'creator');
        } elseif ($this->audience === 'students') {
            $query->where('role', 'user');
        }

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term));
        }

        return $query;
    }

    public function recipientCount(): int
    {
        if ($this->selectAllFiltered) {
            return $this->audienceQuery()->distinct('id')->count();
        }

        return count(array_unique(array_map('intval', $this->selected)));
    }

    public function previewEmail(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'subject' => ['required', 'string', 'max:200'],
            'heading' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:10000'],
            'buttonText' => ['nullable', 'string', 'max:50'],
            'buttonUrl' => ['nullable', 'url', 'max:2048'],
        ]);
        $this->preview = true;
    }

    public function sendCampaign(): void
    {
        Gate::authorize('access-admin');

        $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'subject' => ['required', 'string', 'max:200'],
            'heading' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:10000'],
            'buttonText' => ['nullable', 'string', 'max:50'],
            'buttonUrl' => ['nullable', 'url', 'max:2048'],
        ]);

        $recipientIds = $this->selectAllFiltered
            ? $this->audienceQuery()->pluck('id')
            : collect(array_unique(array_map('intval', $this->selected)));

        if ($recipientIds->isEmpty()) {
            $this->addError('selected', 'Select at least one eligible recipient.');
            return;
        }

        $campaign = EmailCampaign::create([
            'created_by' => auth()->id(),
            'name' => trim($this->name),
            'subject' => trim($this->subject),
            'heading' => trim($this->heading),
            'message' => trim($this->message),
            'button_text' => trim($this->buttonText) ?: null,
            'button_url' => trim($this->buttonUrl) ?: null,
            'audience' => $this->audience,
            'status' => 'sending',
            'started_at' => now(),
        ]);

        $eligible = $this->audienceQuery()
            ->whereIn('id', $recipientIds)
            ->orderBy('id')
            ->get(['id', 'name', 'email']);

        foreach ($eligible as $user) {
            $recipient = $campaign->recipients()->create([
                'user_id' => $user->id,
                'email' => $user->email,
                'name' => $user->name,
                'status' => 'pending',
            ]);
            SendCampaignRecipientJob::dispatch($recipient);
        }

        $campaign->forceFill([
            'recipient_count' => $campaign->recipients()->count(),
        ])->save();

        if ($campaign->recipient_count === 0) {
            $campaign->forceFill(['status' => 'completed', 'finished_at' => now()])->save();
        }

        $this->notice = 'Campaign queued. '.$campaign->recipient_count.' recipients will be processed.';
        $this->reset(['name', 'subject', 'heading', 'message', 'buttonText', 'buttonUrl', 'selected', 'selectAllFiltered', 'preview']);
        $this->resetPage();
    }

    public function retryFailed(int $campaignId): void
    {
        Gate::authorize('access-admin');
        $campaign = EmailCampaign::findOrFail($campaignId);
        $count = 0;
        foreach ($campaign->recipients()->where('status', 'failed')->cursor() as $recipient) {
            $recipient->forceFill(['status' => 'pending', 'error' => null])->save();
            SendCampaignRecipientJob::dispatch($recipient);
            $count++;
        }
        $campaign->forceFill([
            'status' => $count > 0 ? 'sending' : 'completed',
            'finished_at' => $count > 0 ? null : $campaign->finished_at,
        ])->save();
    }

    public function render()
    {
        $recipients = $this->audienceQuery()->latest()->paginate(15)->withQueryString();
        $campaigns = EmailCampaign::query()->with('creator:id,name')->latest()->paginate(10, ['*'], 'campaignPage');

        return view('livewire.admin.campaigns.index', compact('recipients', 'campaigns'))
            ->layout('components.layouts.admin', ['title' => 'Email Campaigns']);
    }
}
