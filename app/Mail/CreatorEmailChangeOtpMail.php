<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CreatorEmailChangeOtpMail extends Mailable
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
        string $stage, // 'old' | 'new'
        string $otp,
        string $recipientName,
        string $newEmail,
        int $expiresMinutes = 10,
    ) {
        $this->recipientName = $recipientName;
        $this->eyebrow = 'Account Security';

        if ($stage === 'old') {
            $this->mailSubject = 'Authorize your Crescias email address change';
            $this->heading = 'Confirm your email change request';
            $this->intro = 'Because your educator account is KYC-verified, enter this code on Crescias to authorize changing your email address.';
            $this->details = [
                'Authorization code' => $otp,
                'Requested new email' => $newEmail,
                'Expires in' => $expiresMinutes . ' minutes',
            ];
            $this->outro = [
                'If you did not request this email change, ignore this message and change your password immediately.',
            ];
        } else {
            $this->mailSubject = 'Verify your new Crescias email address';
            $this->heading = 'Confirm your new email address';
            $this->intro = 'Enter the 6-digit verification code below on Crescias to complete updating your educator email address.';
            $this->details = [
                'Verification code' => $otp,
                'New email address' => $newEmail,
                'Expires in' => $expiresMinutes . ' minutes',
            ];
            $this->outro = [
                'If you did not request this change, you can safely ignore this email.',
            ];
        }

        $this->preheader = "Your Crescias security code is valid for {$expiresMinutes} minutes.";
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
