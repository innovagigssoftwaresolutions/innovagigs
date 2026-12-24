<?php

namespace App\Mail;

use App\Models\Withdrawal;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent synchronously (not queued) so educators receive their 10-minute
 * withdrawal verification code immediately without waiting for a worker.
 */
class WithdrawalOtpMail extends Mailable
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
        Withdrawal $withdrawal,
        string $otp,
        string $recipientName,
        int $expiresMinutes = 10,
    ) {
        $symbol = $withdrawal->currency === 'USD' ? '$' : ($withdrawal->currency === 'NGN' ? '₦' : $withdrawal->currency . ' ');

        $this->mailSubject = 'Your Crescias withdrawal verification code';
        $this->recipientName = $recipientName;
        $this->eyebrow = 'Security Verification';
        $this->heading = 'Confirm your withdrawal request';
        $this->intro = 'Enter the one-time verification code below to confirm your withdrawal. Funds are only reserved once this code is verified.';
        $this->details = [
            'Verification code' => $otp,
            'Reference' => $withdrawal->internal_reference,
            'Amount' => $symbol . number_format((float) $withdrawal->amount, 2),
            'Fee' => $symbol . number_format((float) $withdrawal->fee, 2),
            'Total debit' => $symbol . number_format((float) $withdrawal->total_debited, 2),
            'Expires in' => $expiresMinutes . ' minutes',
        ];
        $this->outro = [
            'If you did not request this withdrawal, ignore this email and change your password immediately.',
            'Never share this code with anyone, including Crescias staff.',
        ];
        $this->preheader = "Your Crescias withdrawal code is valid for {$expiresMinutes} minutes.";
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
