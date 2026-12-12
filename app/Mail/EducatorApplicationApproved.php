<?php

namespace App\Mail;

use App\Models\EducatorApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EducatorApplicationApproved extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(
        public EducatorApplication $application,
        public ?string $temporaryPassword = null,
        public bool $usedExistingPassword = false,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Crescias Educator Application Has Been Approved',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.educator.approved',
            text: 'emails.educator.approved-text',
        );
    }
}
