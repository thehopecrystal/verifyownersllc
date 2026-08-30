<?php

namespace App\Notifications;

use App\Models\StolenReport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StolenReportFiled extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public StolenReport $report) {}

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Stolen Report Filed: {$this->report->asset->title}")
            ->greeting("Hello {$notifiable->name},")
            ->line("A stolen/missing report has been filed for your asset **{$this->report->asset->title}**.")
            ->line('Our team has been notified and will investigate. You will receive updates as the case progresses.')
            ->action('View Asset', route('assets.show', $this->report->asset))
            ->line('If you have additional information, please contact our support team.');
    }

    public function toDatabase($notifiable): array
    {
        return [
            'title' => 'Stolen Report Filed',
            'message' => "A stolen report has been filed for your asset \"{$this->report->asset->title}\". Our team will investigate and follow up.",
            'url' => route('assets.show', $this->report->asset),
            'icon' => 'stolen',
        ];
    }
}
