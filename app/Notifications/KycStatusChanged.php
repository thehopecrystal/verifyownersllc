<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class KycStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $status,
        public ?string $reason = null
    ) {}

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $isApproved = $this->status === 'verified';

        $mail = (new MailMessage)
            ->subject($isApproved ? 'KYC Verification Approved' : 'KYC Document Update')
            ->greeting("Hello {$notifiable->name},");

        if ($isApproved) {
            $mail->line('Your KYC verification has been **approved**. Your identity is now verified on VerifyOwners.')
                ->line('You now have full access to all platform features including asset transfers and certificate issuance.')
                ->action('View Profile', route('profile'));
        } else {
            $mail->line('Your KYC document has been **rejected**.');
            if ($this->reason) {
                $mail->line("Reason: {$this->reason}");
            }
            $mail->line('Please upload a clearer or valid document to complete verification.')
                ->action('Re-upload Documents', route('kyc.index'));
        }

        return $mail->line('If you have questions, please contact our support team.');
    }

    public function toDatabase($notifiable): array
    {
        $isApproved = $this->status === 'verified';

        return [
            'title' => $isApproved ? 'KYC Approved' : 'KYC Document Rejected',
            'message' => $isApproved
                ? 'Your identity has been verified successfully.'
                : 'Your KYC document was rejected.'.($this->reason ? " Reason: {$this->reason}" : ''),
            'url' => $isApproved ? route('profile') : route('kyc.index'),
            'icon' => 'kyc',
        ];
    }
}
