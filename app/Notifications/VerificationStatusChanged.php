<?php

namespace App\Notifications;

use App\Models\VerificationRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class VerificationStatusChanged extends Notification
{
    use Queueable;

    public function __construct(public VerificationRequest $verification) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        return [
            'title'   => 'Verification Update',
            'message' => "Your verification for {$this->verification->asset->title} is now {$this->verification->status_label}.",
            'url'     => route('verifications.show', $this->verification),
            'icon'    => 'verification',
        ];
    }
}
