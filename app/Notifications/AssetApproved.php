<?php

namespace App\Notifications;

use App\Models\Asset;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AssetApproved extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Asset $asset) {}

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Asset Approved: {$this->asset->title}")
            ->greeting("Hello {$notifiable->name},")
            ->line("Great news! Your asset **{$this->asset->title}** has been approved and verified on VerifyOwners.")
            ->line('A certificate of ownership has been issued for this asset.')
            ->action('View Asset', route('assets.show', $this->asset))
            ->line('You can now use your verified certificate for any ownership-related purposes.');
    }

    public function toDatabase($notifiable): array
    {
        return [
            'title' => 'Asset Approved',
            'message' => "Your asset \"{$this->asset->title}\" has been approved and verified successfully.",
            'url' => route('assets.show', $this->asset),
            'icon' => 'asset',
        ];
    }
}
