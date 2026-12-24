<?php

namespace App\Mail;

use App\Models\EducatorPayoutProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Security alert sent immediately when a new payout destination is registered
 * on an educator's account so unauthorized bank changes are caught quickly.
 */
class PayoutDestinationAddedMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $mailSubject;
    public string $recipientName;
    public string $heading;
    public string $intro;
    /** @var array<string, string> */
    public array $details;
    public ?string $actionText = null;
    public ?string $actionUrl = null;
    /** @var array<int, string> */
    public array $outro;
    public string $preheader;
    public ?string $eyebrow;

    public function __construct(
        EducatorPayoutProfile $profile,
        string $recipientName,
        int $coolingHours = 0,
    ) {
        $last4 = $profile->destination_metadata['last4'] ?? null;
        $bank = $profile->destination_metadata['bank_name'] ?? 'Bank account';

        $this->mailSubject = 'New payout destination added to your Crescias account';
        $this->recipientName = $recipientName;
        $this->eyebrow = 'Account Security Alert';
        $this->heading = 'A new payout destination was added';
        $this->intro = 'A payout bank destination was just registered on your Crescias educator account.';
        $this->details = array_filter([
            'Currency' => $profile->currency,
            'Bank' => $bank,
            'Account ending in' => $last4 ? '••••'.$last4 : null,
            'Status' => strtoupper($profile->status),
            'Security hold' => $coolingHours > 0
                ? "New destinations cannot receive withdrawals for {$coolingHours} hours."
                : null,
        ]);
        $this->outro = [
            'If you did not add this payout destination, change your Crescias password immediately and contact support.',
        ];
        $this->preheader = 'Security alert: a new payout destination was added to your Crescias account.';
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->mailSubject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.branded',
            text: 'emails.branded-text',
        );
    }
}
