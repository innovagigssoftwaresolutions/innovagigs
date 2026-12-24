<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent synchronously so educators immediately receive their time-limited
 * KYC email confirmation code before proceeding to Bachs onboarding.
 */
class KycEmailOtpMail extends Mailable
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
        string $otp,
        string $recipientName,
        int $expiresMinutes = 10,
    ) {
        $this->mailSubject = 'Confirm your email for Crescias identity verification';
        $this->recipientName = $recipientName;
        $this->eyebrow = 'Educator Verification';
        $this->heading = 'Confirm your personal email address';
        $this->intro = 'Enter the one-time verification code below on Crescias to confirm ownership of your email address before continuing to Bachs identity verification.';
        $this->details = [
            'Verification code' => $otp,
            'Expires in' => $expiresMinutes . ' minutes',
        ];
        $this->outro = [
            'Confirming your email is separate from Bachs identity verification and does not by itself approve withdrawals.',
            'If you did not request this code, ignore this email and keep your account secure.',
            'Never share this code with anyone, including Crescias staff.',
        ];
        $this->preheader = "Your Crescias verification code is valid for {$expiresMinutes} minutes.";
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
