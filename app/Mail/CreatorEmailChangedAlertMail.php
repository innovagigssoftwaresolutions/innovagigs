<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CreatorEmailChangedAlertMail extends Mailable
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
        string $recipientName,
        string $oldEmail,
        string $newEmail,
    ) {
        $this->mailSubject = 'Your Crescias email address was changed';
        $this->recipientName = $recipientName;
        $this->eyebrow = 'Account Security Alert';
        $this->heading = 'Your email address has been updated';
        $this->intro = 'The email address on your Crescias educator account was just changed.';
        $this->details = [
            'Previous email' => $oldEmail,
            'New email' => $newEmail,
            'Changed at' => now()->format('M j, Y H:i').' UTC',
        ];
        $this->outro = [
            'If you did not make this change, contact Crescias support immediately to secure your account.',
        ];
        $this->preheader = 'Security notice: your Crescias email address was updated.';
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->mailSubject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.branded',
            text: 'emails.branded-text',
        );
    }
}
