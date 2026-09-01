<?php

namespace App\Channels;

use App\Models\NotificationPreference;
use App\Services\SmsService;
use Illuminate\Notifications\Notification;

/**
 * Laravel notification channel that delivers a text message through the
 * configured SMS provider. A notification opts in by implementing toSms()
 * returning the message body (or null to skip).
 *
 * The user's per-type preference (NotificationPreference.sms_enabled) and a
 * phone number on the account are both required before anything is sent.
 */
class SmsChannel
{
    public function __construct(private SmsService $sms) {}

    public function send($notifiable, Notification $notification): void
    {
        $message = $notification->toSms($notifiable);

        if (! $message || empty($notifiable->phone)) {
            return;
        }

        if (! NotificationPreference::wantsSms($notifiable, $notification->smsType())) {
            return;
        }

        $this->sms->send($notifiable->phone, $message);
    }
}
