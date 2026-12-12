<?php

namespace App\Mail;

use App\Models\EducatorApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EducatorApplicationRejected extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public EducatorApplication $application) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'An update on your Crescias educator application',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.educator.rejected',
            text: 'emails.educator.rejected-text',
        );
    }
}
