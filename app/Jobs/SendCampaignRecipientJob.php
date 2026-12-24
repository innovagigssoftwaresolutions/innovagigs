<?php

namespace App\Jobs;

use App\Mail\CampaignMail;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendCampaignRecipientJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;

    public function __construct(public EmailCampaignRecipient $recipient) {}

    public function handle(): void
    {
        if ($this->recipient->status === 'sent') {
            return;
        }

        $campaign = $this->recipient->campaign;
        $user = $this->recipient->user()->first();

        $hasValidEmail = filter_var($this->recipient->email, FILTER_VALIDATE_EMAIL) !== false;

        if (! $campaign
            || ! $user
            || ! $hasValidEmail
            || $user->isAdmin()
            || $user->marketing_unsubscribed_at !== null
            || $user->isSuspended()
        ) {
            $this->recipient->forceFill([
                'status' => 'skipped',
                'error' => 'Recipient is no longer eligible.',
            ])->save();

            if ($campaign) {
                $this->syncCampaignCounts($campaign);
            }

            return;
        }

        try {
            Mail::to($this->recipient->email)->send(
                new CampaignMail($campaign, $this->recipient->name, (int) $this->recipient->user_id)
            );
            $this->recipient->forceFill([
                'status' => 'sent',
                'sent_at' => now(),
                'error' => null,
            ])->save();
        } catch (\Throwable $e) {
            $this->recipient->forceFill([
                'status' => 'failed',
                'error' => $e::class,
            ])->save();
            throw $e;
        } finally {
            $this->syncCampaignCounts($campaign);
        }
    }

    public function failed(\Throwable $e): void
    {
        $this->recipient->forceFill([
            'status' => 'failed',
            'error' => $e::class,
        ])->save();

        if ($campaign = $this->recipient->campaign()->first()) {
            $this->syncCampaignCounts($campaign);
        }
    }

    private function syncCampaignCounts(EmailCampaign $campaign): void
    {
        $sentCount = $campaign->recipients()->where('status', 'sent')->count();
        $failedCount = $campaign->recipients()->where('status', 'failed')->count();
        $skippedCount = $campaign->recipients()->where('status', 'skipped')->count();

        $isDone = ($sentCount + $failedCount + $skippedCount) >= $campaign->recipient_count;

        $campaign->forceFill([
            'sent_count' => $sentCount,
            'failed_count' => $failedCount,
            'finished_at' => $isDone ? now() : null,
            'status' => $isDone ? 'completed' : 'sending',
        ])->save();
    }
}
