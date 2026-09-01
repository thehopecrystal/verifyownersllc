<?php

namespace App\Notifications;

use App\Models\NotificationPreference;
use App\Models\VerificationRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VerificationStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public VerificationRequest $verification) {}

    public function via($notifiable): array
    {
        $channels = ['database', 'mail'];

        if (NotificationPreference::wantsSms($notifiable, $this->smsType())) {
            $channels[] = 'sms';
        }

        return $channels;
    }

    public function smsType(): string
    {
        return 'verification';
    }

    public function toSms($notifiable): string
    {
        return sprintf(
            'VerifyOwners: Verification for "%s" is now %s.',
            $this->verification->asset->title,
            $this->verification->status_label,
        );
    }

    public function toMail($notifiable): MailMessage
    {
        $status = $this->verification->status_label;
        $title = $this->verification->asset->title;
        $isApproved = $this->verification->status === 'approved';
        $isRejected = $this->verification->status === 'rejected';

        $mail = (new MailMessage)
            ->subject("Verification Update: {$title}")
            ->greeting("Hello {$notifiable->name},")
            ->line("Your verification request for **{$title}** has been updated.");

        if ($isApproved) {
            $mail->line("**Status:** {$status} ✓")
                ->line('Your asset has been verified and a certificate has been issued.');
        } elseif ($isRejected) {
            $mail->line("**Status:** {$status}")
                ->line('Reason: '.($this->verification->rejection_reason ?? 'See verification details.'));
        } else {
            $mail->line("**Status:** {$status}");
        }

        return $mail
            ->action('View Verification', route('verifications.show', $this->verification))
            ->line('If you have questions, please contact our support team.');
    }

    public function toDatabase($notifiable): array
    {
        return [
            'title' => 'Verification Update',
            'message' => "Your verification for {$this->verification->asset->title} is now {$this->verification->status_label}.",
            'url' => route('verifications.show', $this->verification),
            'icon' => 'verification',
        ];
    }
}
