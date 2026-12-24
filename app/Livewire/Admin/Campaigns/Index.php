<?php

namespace App\Livewire\Admin\Campaigns;

use App\Jobs\SendCampaignRecipientJob;
use App\Models\Creators;
use App\Models\EmailCampaign;
use App\Models\User;
use App\Support\CampaignHtml;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public int $step = 1;

    public string $search = '';
    public string $audience = 'students';
    public bool $verifiedOnly = false;
    public string $statusFilter = 'all';

    public string $name = '';
    public string $subject = '';
    public string $heading = '';
    public string $message = '';
    public bool $hasButton = false;
    public string $buttonText = '';
    public string $buttonUrl = '';

    public array $selected = [];
    public bool $selectAllFiltered = false;
    public array $excluded = [];
    public ?string $selectAllAudience = null;
    public string $selectAllSearch = '';

    public bool $preview = false;
    public string $previewViewport = 'desktop';
    public string $notice = '';
    public ?int $viewingCampaignId = null;
    public string $submissionToken = '';

    public function mount(): void
    {
        $this->submissionToken = (string) Str::uuid();
    }

    public function updatedSearch(): void
    {
        $this->resetPage('recipientPage');
    }

    public function updatedAudience(string $value): void
    {
        if (! in_array($value, ['students', 'creators', 'both'], true)) {
            $this->audience = 'students';
        }

        $this->resetPage('recipientPage');
    }

    public function updatedVerifiedOnly(): void
    {
        $this->resetPage('recipientPage');
    }

    public function updatedSelectAllFiltered($value): void
    {
        if ($value) {
            $this->selectAllAudience = $this->audience;
            $this->selectAllSearch = $this->search;
            $this->excluded = [];
        } else {
            $this->selectAllAudience = null;
            $this->selectAllSearch = '';
            $this->excluded = [];
        }
    }

    public function updatedHasButton($value): void
    {
        if (! $value) {
            $this->resetValidation(['buttonText', 'buttonUrl']);
        }
    }

    /**
     * Base eligibility query: active (non-suspended), subscribed, valid email,
     * and never administrators. Optionally filtered to verified emails only.
     */
    protected function eligibleBaseQuery(): Builder
    {
        $query = User::query()
            ->whereNull('users.suspended_at')
            ->whereNull('users.marketing_unsubscribed_at')
            ->whereNotNull('users.email')
            ->where('users.email', '!=', '')
            ->where('users.email', 'like', '%@%.%')
            ->where('users.role', '!=', 'admin');

        if ($this->verifiedOnly) {
            $query->whereNotNull('users.email_verified_at');
        }

        return $query;
    }

    /**
     * Apply actual database role + creators relationship scope.
     */
    protected function applyAudienceScope(Builder $query, string $audience): Builder
    {
        $unlinkedCreatorEmails = Creators::query()
            ->whereNull('user_id')
            ->whereNotNull('email')
            ->select('email');

        if ($audience === 'creators') {
            return $query->where(function (Builder $q) use ($unlinkedCreatorEmails) {
                $q->where('users.role', 'creator')
                    ->orWhereHas('creatorProfile')
                    ->orWhereIn('users.email', $unlinkedCreatorEmails);
            });
        }

        if ($audience === 'students') {
            return $query->where('users.role', 'user')
                ->whereDoesntHave('creatorProfile')
                ->whereNotIn('users.email', $unlinkedCreatorEmails);
        }

        // 'both' = all eligible students and creators (excludes admins and any non-student/creator system roles).
        return $query->where(function (Builder $q) use ($unlinkedCreatorEmails) {
            $q->whereIn('users.role', ['user', 'creator'])
                ->orWhereHas('creatorProfile')
                ->orWhereIn('users.email', $unlinkedCreatorEmails);
        });
    }

    /**
     * Tokenized server-side search across full/partial name, email, and creator profile.
     */
    protected function applySearch(Builder $query, string $search): Builder
    {
        $trimmed = trim($search);
        if ($trimmed === '') {
            return $query;
        }

        $tokens = preg_split('/\s+/u', $trimmed, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach ($tokens as $token) {
            $like = '%'.$token.'%';
            $query->where(function (Builder $q) use ($like) {
                $q->where('users.name', 'like', $like)
                    ->orWhere('users.email', 'like', $like)
                    ->orWhereHas('creatorProfile', function (Builder $creatorQuery) use ($like) {
                        $creatorQuery->where('name', 'like', $like)
                            ->orWhere('email', 'like', $like);
                    });
            });
        }

        return $query;
    }

    public function audienceQuery(): Builder
    {
        $query = $this->eligibleBaseQuery();
        $this->applyAudienceScope($query, $this->audience);
        $this->applySearch($query, $this->search);

        return $query;
    }

    protected function resolvedSelectedQuery(): Builder
    {
        $selectedIds = $this->normalizedIds($this->selected);
        $excludedIds = $this->normalizedIds($this->excluded);

        $query = $this->eligibleBaseQuery();

        if (! $this->selectAllFiltered && $selectedIds === []) {
            return $query->whereRaw('1 = 0');
        }

        $query->where(function (Builder $outer) use ($selectedIds, $excludedIds) {
            $hasClause = false;

            if ($selectedIds !== []) {
                $outer->whereIn('users.id', $selectedIds);
                $hasClause = true;
            }

            if ($this->selectAllFiltered) {
                $method = $hasClause ? 'orWhere' : 'where';
                $outer->{$method}(function (Builder $bulk) use ($excludedIds) {
                    $this->applyAudienceScope($bulk, $this->selectAllAudience ?? $this->audience);
                    if (trim($this->selectAllSearch) !== '') {
                        $this->applySearch($bulk, $this->selectAllSearch);
                    }
                    if ($excludedIds !== []) {
                        $bulk->whereNotIn('users.id', $excludedIds);
                    }
                });
            }
        });

        return $query;
    }

    public function recipientCount(): int
    {
        if (! $this->selectAllFiltered && $this->normalizedIds($this->selected) === []) {
            return 0;
        }

        return $this->resolvedSelectedQuery()->count('users.id');
    }

    public function toggleRecipient(int $userId): void
    {
        $eligible = $this->eligibleBaseQuery()->where('users.id', $userId)->exists();
        if (! $eligible) {
            return;
        }

        $selectedIds = $this->normalizedIds($this->selected);
        $excludedIds = $this->normalizedIds($this->excluded);
        $isCurrentlySelected = $this->resolvedSelectedQuery()->where('users.id', $userId)->exists();

        if ($isCurrentlySelected) {
            $this->selected = array_values(array_diff($selectedIds, [$userId]));
            if ($this->selectAllFiltered && ! in_array($userId, $excludedIds, true)) {
                $excludedIds[] = $userId;
                $this->excluded = array_values($excludedIds);
            }
        } else {
            $this->excluded = array_values(array_diff($excludedIds, [$userId]));
            if (! in_array($userId, $selectedIds, true)) {
                $selectedIds[] = $userId;
                $this->selected = array_values($selectedIds);
            }
        }

        $this->resetErrorBag('selected');
        $this->resetPage('selectedPage');
    }

    public function selectAllMatching(): void
    {
        $matchingQuery = $this->audienceQuery();
        $matchingCount = $matchingQuery->count('users.id');

        if ($matchingCount === 0) {
            return;
        }

        if ($matchingCount <= 500) {
            $ids = $matchingQuery->pluck('users.id')->map(fn ($id) => (int) $id)->all();
            $this->selected = array_values(array_unique(array_merge($this->normalizedIds($this->selected), $ids)));
            $this->excluded = array_values(array_diff($this->normalizedIds($this->excluded), $ids));
        } else {
            $this->selectAllFiltered = true;
            $this->selectAllAudience = $this->audience;
            $this->selectAllSearch = $this->search;
            $this->excluded = [];
        }

        $this->resetErrorBag('selected');
        $this->resetPage('selectedPage');
    }

    public function selectCurrentPage(array $ids): void
    {
        $cleanIds = $this->eligibleBaseQuery()
            ->whereIn('users.id', $this->normalizedIds($ids))
            ->pluck('users.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $this->selected = array_values(array_unique(array_merge($this->normalizedIds($this->selected), $cleanIds)));
        $this->excluded = array_values(array_diff($this->normalizedIds($this->excluded), $cleanIds));
        $this->resetErrorBag('selected');
    }

    public function removeSelected(int $userId): void
    {
        $this->selected = array_values(array_diff($this->normalizedIds($this->selected), [$userId]));
        if ($this->selectAllFiltered) {
            $excluded = $this->normalizedIds($this->excluded);
            if (! in_array($userId, $excluded, true)) {
                $excluded[] = $userId;
                $this->excluded = array_values($excluded);
            }
        }
        $this->resetPage('selectedPage');
    }

    public function clearSelection(): void
    {
        $this->selected = [];
        $this->selectAllFiltered = false;
        $this->excluded = [];
        $this->selectAllAudience = null;
        $this->selectAllSearch = '';
        $this->resetErrorBag('selected');
        $this->resetPage('selectedPage');
    }

    public function clearSearch(): void
    {
        $this->search = '';
        $this->resetPage('recipientPage');
    }

    public function goToCompose(): void
    {
        if ($this->recipientCount() === 0) {
            $this->addError('selected', 'Select at least one eligible recipient before writing your email.');
            return;
        }

        $this->resetErrorBag('selected');
        $this->step = 2;
        $this->preview = false;
    }

    public function goToStep(int $targetStep): void
    {
        if ($targetStep === 1) {
            $this->step = 1;
            $this->preview = false;
            return;
        }

        if ($targetStep === 2) {
            $this->goToCompose();
            return;
        }

        if ($targetStep === 3) {
            $this->previewEmail();
        }
    }

    public function backToEdit(): void
    {
        $this->step = 2;
        $this->preview = false;
    }

    public function previewEmail(): void
    {
        if ($this->recipientCount() === 0) {
            $this->step = 1;
            $this->addError('selected', 'Select at least one eligible recipient.');
            return;
        }

        $this->validateCampaignContent();
        $this->message = CampaignHtml::clean($this->message);
        $this->preview = true;
        $this->step = 3;
    }

    public function sendCampaign(): void
    {
        Gate::authorize('access-admin');

        $this->validateCampaignContent();

        if ($this->recipientCount() === 0) {
            $this->addError('selected', 'Select at least one eligible recipient.');
            return;
        }

        $lockKey = 'campaign-send:'.auth()->id().':'.($this->submissionToken ?: 'default');
        $lock = Cache::lock($lockKey, 30);

        if (! $lock->get()) {
            $this->notice = 'This campaign is already being queued.';
            return;
        }

        try {
            $cleanMessage = CampaignHtml::clean($this->message);
            if (CampaignHtml::isEffectivelyEmpty($cleanMessage)) {
                $this->addError('message', 'Please enter an email message.');
                $this->step = 2;
                return;
            }

            $useButton = $this->hasButton || filled($this->buttonUrl);
            $buttonText = $useButton ? (trim($this->buttonText) ?: null) : null;
            $buttonUrl = $useButton ? CampaignHtml::sanitizeHref($this->buttonUrl) : null;

            $campaign = null;
            $queuedRecipientIds = [];

            DB::transaction(function () use ($cleanMessage, $buttonText, $buttonUrl, &$campaign, &$queuedRecipientIds) {
                $campaign = EmailCampaign::create([
                    'created_by' => auth()->id(),
                    'name' => trim($this->name),
                    'subject' => trim($this->subject),
                    'heading' => trim($this->heading),
                    'message' => $cleanMessage,
                    'button_text' => $buttonText,
                    'button_url' => $buttonUrl,
                    'audience' => $this->resolveStoredAudience(),
                    'status' => 'sending',
                    'started_at' => now(),
                ]);

                $seenEmails = [];
                $now = now();

                $this->resolvedSelectedQuery()
                    ->orderBy('users.id')
                    ->select(['users.id', 'users.name', 'users.email'])
                    ->chunkById(250, function ($users) use ($campaign, &$seenEmails, &$queuedRecipientIds, $now) {
                        $rows = [];
                        foreach ($users as $user) {
                            $email = trim((string) $user->email);
                            $emailKey = strtolower($email);
                            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || isset($seenEmails[$emailKey])) {
                                continue;
                            }
                            $seenEmails[$emailKey] = true;

                            $rows[] = [
                                'email_campaign_id' => $campaign->id,
                                'user_id' => $user->id,
                                'email' => $email,
                                'name' => $user->name,
                                'status' => 'pending',
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }

                        if ($rows !== []) {
                            $campaign->recipients()->insert($rows);
                            $inserted = $campaign->recipients()
                                ->whereIn('user_id', array_column($rows, 'user_id'))
                                ->pluck('id')
                                ->all();
                            $queuedRecipientIds = array_merge($queuedRecipientIds, $inserted);
                        }
                    }, 'users.id', 'id');

                $totalRecipients = count($queuedRecipientIds);
                $campaign->forceFill([
                    'recipient_count' => $totalRecipients,
                    'status' => $totalRecipients === 0 ? 'completed' : 'sending',
                    'finished_at' => $totalRecipients === 0 ? now() : null,
                ])->save();
            });

            foreach ($campaign->recipients()->whereIn('id', $queuedRecipientIds)->cursor() as $recipient) {
                SendCampaignRecipientJob::dispatch($recipient);
            }

            $this->notice = 'Campaign queued. '.$campaign->recipient_count.' '.Str::plural('recipient', $campaign->recipient_count).' will be processed individually.';
            $this->reset([
                'name', 'subject', 'heading', 'message', 'hasButton', 'buttonText', 'buttonUrl',
                'selected', 'selectAllFiltered', 'excluded', 'selectAllAudience', 'selectAllSearch',
                'preview',
            ]);
            $this->step = 1;
            $this->submissionToken = (string) Str::uuid();
            $this->viewingCampaignId = $campaign->id;
            $this->resetPage('recipientPage');
            $this->resetPage('selectedPage');
            $this->resetPage('campaignPage');
        } finally {
            $lock->release();
        }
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

        $this->notice = $count > 0
            ? "Retrying {$count} failed ".Str::plural('recipient', $count)." for \"{$campaign->name}\"."
            : "No failed recipients left to retry for \"{$campaign->name}\".";
    }

    public function toggleCampaignDetails(int $campaignId): void
    {
        $this->viewingCampaignId = $this->viewingCampaignId === $campaignId ? null : $campaignId;
    }

    public function render()
    {
        $recipients = $this->audienceQuery()
            ->with('creatorProfile:id,user_id,name,email')
            ->latest('users.id')
            ->paginate(12, ['users.*'], 'recipientPage');

        $pageIds = $recipients->getCollection()->pluck('id')->all();
        $selectedOnPage = $pageIds === []
            ? []
            : $this->resolvedSelectedQuery()->whereIn('users.id', $pageIds)->pluck('users.id')->map(fn ($id) => (int) $id)->all();

        $selectedCount = $this->recipientCount();
        $selectedPreview = $selectedCount > 0
            ? $this->resolvedSelectedQuery()
                ->with('creatorProfile:id,user_id,name,email')
                ->orderBy('users.name')
                ->paginate(8, ['users.id', 'users.name', 'users.email', 'users.role'], 'selectedPage')
            : null;

        if ($selectedPreview && $selectedPreview->isEmpty() && $selectedPreview->currentPage() > 1) {
            $this->setPage(1, 'selectedPage');
            $selectedPreview = $this->resolvedSelectedQuery()
                ->with('creatorProfile:id,user_id,name,email')
                ->orderBy('users.name')
                ->paginate(8, ['users.id', 'users.name', 'users.email', 'users.role'], 'selectedPage', 1);
        }

        $audienceCounts = [
            'students' => $this->applyAudienceScope($this->eligibleBaseQuery(), 'students')->count('users.id'),
            'creators' => $this->applyAudienceScope($this->eligibleBaseQuery(), 'creators')->count('users.id'),
            'both' => $this->applyAudienceScope($this->eligibleBaseQuery(), 'both')->count('users.id'),
        ];

        $excludedSearchDiagnostics = $this->buildExcludedSearchDiagnostics($recipients->total());

        $campaigns = EmailCampaign::query()
            ->with('creator:id,name')
            ->withCount([
                'recipients as skipped_count' => fn (Builder $q) => $q->where('status', 'skipped'),
                'recipients as pending_count' => fn (Builder $q) => $q->where('status', 'pending'),
            ])
            ->latest()
            ->paginate(8, ['*'], 'campaignPage');

        $viewingCampaign = $this->viewingCampaignId
            ? EmailCampaign::with(['recipients' => fn ($q) => $q->orderByRaw("CASE status WHEN 'failed' THEN 1 WHEN 'pending' THEN 2 WHEN 'skipped' THEN 3 ELSE 4 END")->limit(50)])->find($this->viewingCampaignId)
            : null;

        $previewHtml = null;
        if ($this->step === 3 || $this->preview) {
            $previewHtml = $this->renderPreviewHtml();
        }

        return view('livewire.admin.campaigns.index', compact(
            'recipients',
            'selectedOnPage',
            'selectedCount',
            'selectedPreview',
            'audienceCounts',
            'excludedSearchDiagnostics',
            'campaigns',
            'viewingCampaign',
            'previewHtml'
        ))->layout('components.layouts.admin', ['title' => 'Email Campaigns']);
    }

    private function validateCampaignContent(): void
    {
        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'subject' => ['required', 'string', 'max:200'],
            'heading' => ['nullable', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:20000'],
            'buttonText' => ['nullable', 'string', 'max:50'],
            'buttonUrl' => ['nullable', 'url', 'max:2048'],
        ];

        if ($this->hasButton) {
            $rules['buttonText'] = ['required', 'string', 'max:50'];
            $rules['buttonUrl'] = ['required', 'url', 'max:2048'];
        }

        $this->validate($rules, [
            'name.required' => 'Enter an internal campaign name.',
            'subject.required' => 'Enter an email subject line.',
            'message.required' => 'Write an email message before continuing.',
            'buttonText.required' => 'Enter button text or disable the call-to-action button.',
            'buttonUrl.required' => 'Enter a destination URL or disable the call-to-action button.',
            'buttonUrl.url' => 'Enter a valid URL starting with https:// or http://.',
        ]);

        if (CampaignHtml::isEffectivelyEmpty($this->message)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'message' => 'Write an email message before continuing.',
            ]);
        }

        if (($this->hasButton || filled($this->buttonUrl)) && CampaignHtml::sanitizeHref($this->buttonUrl) === null) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'buttonUrl' => 'Destination URL must use https:// or http://.',
            ]);
        }
    }

    private function renderPreviewHtml(): string
    {
        $sampleRecipient = $this->resolvedSelectedQuery()
            ->orderBy('users.id')
            ->first(['users.id', 'users.name']);

        $useButton = $this->hasButton || filled($this->buttonUrl);

        $draft = new EmailCampaign([
            'name' => trim($this->name),
            'subject' => trim($this->subject),
            'heading' => trim($this->heading),
            'message' => CampaignHtml::clean($this->message),
            'button_text' => $useButton ? (trim($this->buttonText) ?: null) : null,
            'button_url' => $useButton ? CampaignHtml::sanitizeHref($this->buttonUrl) : null,
        ]);

        return view('emails.campaign', [
            'campaign' => $draft,
            'recipientName' => $sampleRecipient?->name ?: 'Alex Learner',
            'recipientUserId' => 0,
            'previewMode' => true,
            'previewLogoUrl' => asset('assets/logos/logo-dark.png'),
        ])->render();
    }

    private function buildExcludedSearchDiagnostics(int $eligibleMatches): array
    {
        $trimmed = trim($this->search);
        if ($trimmed === '' || $eligibleMatches > 0) {
            return [];
        }

        $query = User::query();
        $this->applySearch($query, $trimmed);

        $matches = $query->get(['id', 'role', 'email', 'email_verified_at', 'suspended_at', 'marketing_unsubscribed_at']);
        if ($matches->isEmpty()) {
            return [];
        }

        $reasons = [
            'unverified' => 0,
            'unsubscribed' => 0,
            'suspended' => 0,
            'admin' => 0,
            'other_audience' => 0,
        ];

        foreach ($matches as $user) {
            if ($user->role === 'admin') {
                $reasons['admin']++;
            } elseif ($user->suspended_at !== null) {
                $reasons['suspended']++;
            } elseif ($user->marketing_unsubscribed_at !== null) {
                $reasons['unsubscribed']++;
            } elseif ($this->verifiedOnly && $user->email_verified_at === null) {
                $reasons['unverified']++;
            } elseif (empty($user->email) || filter_var($user->email, FILTER_VALIDATE_EMAIL) === false) {
                $reasons['invalid_email'] = ($reasons['invalid_email'] ?? 0) + 1;
            } else {
                $reasons['other_audience']++;
            }
        }

        return array_filter($reasons, fn (int $count) => $count > 0);
    }

    private function resolveStoredAudience(): string
    {
        if ($this->selectAllFiltered) {
            return $this->selectAllAudience ?? $this->audience;
        }

        $roles = $this->resolvedSelectedQuery()
            ->with('creatorProfile:id,user_id')
            ->get(['users.id', 'users.role', 'users.email'])
            ->map(fn (User $u) => $u->isCreator() ? 'creator' : 'student')
            ->unique()
            ->values();

        if ($roles->count() > 1) {
            return 'both';
        }

        return $roles->first() === 'creator' ? 'creators' : ($roles->first() === 'student' ? 'students' : $this->audience);
    }

    /**
     * @return list<int>
     */
    private function normalizedIds(array $ids): array
    {
        return array_values(array_unique(array_filter(array_map('intval', $ids), fn (int $id) => $id > 0)));
    }
}
