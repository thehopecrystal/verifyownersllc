<?php

namespace App\Notifications;

use App\Models\StolenReport;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class StolenReportFiled extends Notification
{
    use Queueable;

    public function __construct(public StolenReport $report) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        return [
            'title'   => 'Stolen Report Filed',
            'message' => "A stolen report has been filed for your asset \"{$this->report->asset->title}\". Our team will investigate and follow up.",
            'url'     => route('assets.show', $this->report->asset),
            'icon'    => 'stolen',
        ];
    }
}
