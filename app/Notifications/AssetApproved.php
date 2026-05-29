<?php

namespace App\Notifications;

use App\Models\Asset;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AssetApproved extends Notification
{
    use Queueable;

    public function __construct(public Asset $asset) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        return [
            'title'   => 'Asset Approved',
            'message' => "Your asset \"{$this->asset->title}\" has been approved and verified successfully.",
            'url'     => route('assets.show', $this->asset),
            'icon'    => 'asset',
        ];
    }
}
