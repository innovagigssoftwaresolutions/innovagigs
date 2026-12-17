<?php

namespace App\Jobs;

use App\Mail\CampaignMail;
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
        if (! $campaign || ! $user || $user->marketing_unsubscribed_at !== null
            || $user->email_verified_at === null || $user->isSuspended()
        ) {
            $this->recipient->forceFill([
                'status' => 'skipped',
                'error' => 'Recipient is no longer eligible.',
            ])->save();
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
            $campaign->sent_count = $campaign->recipients()->where('status', 'sent')->count();
            $campaign->failed_count = $campaign->recipients()->where('status', 'failed')->count();
            $campaign->finished_at = $campaign->sent_count + $campaign->failed_count >= $campaign->recipient_count
                ? now()
                : null;
            $campaign->status = $campaign->finished_at ? 'completed' : 'sending';
            $campaign->save();
        }
    }

    public function failed(\Throwable $e): void
    {
        $this->recipient->forceFill([
            'status' => 'failed',
            'error' => $e::class,
        ])->save();
    }
}
