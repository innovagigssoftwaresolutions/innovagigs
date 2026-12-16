<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * One reusable, branded transactional email. Every event supplies its own
 * subject, heading, details and optional CTA; the header/footer design and
 * plain-text alternative stay consistent across the platform.
 */
class CresciasMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** Retry transient SMTP failures without duplicating on success. */
    public int $tries = 3;

    public int $backoff = 60;

    /**
     * @param array<string, string> $details
     * @param array<int, string> $outro
     */
    public function __construct(
        public string $mailSubject,
        public string $recipientName,
        public string $heading,
        public string $intro,
        public array $details = [],
        public ?string $actionText = null,
        public ?string $actionUrl = null,
        public array $outro = [],
        public string $preheader = '',
        public ?string $eyebrow = null,
    ) {}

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
