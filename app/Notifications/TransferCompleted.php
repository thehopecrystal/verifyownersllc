<?php

namespace App\Notifications;

use App\Models\OwnershipTransferRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TransferCompleted extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public OwnershipTransferRequest $transfer) {}

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Transfer Completed: {$this->transfer->asset->title}")
            ->greeting("Hello {$notifiable->name},")
            ->line("The ownership transfer of **{$this->transfer->asset->title}** has been completed and recorded on VerifyOwners.")
            ->line("Reference: `{$this->transfer->reference}`")
            ->action('View Transfer Record', route('transfers.show', $this->transfer))
            ->line('The asset ownership records have been updated accordingly.');
    }

    public function toDatabase($notifiable): array
    {
        return [
            'title' => 'Transfer Completed',
            'message' => "Ownership transfer of \"{$this->transfer->asset->title}\" has been completed successfully.",
            'url' => route('transfers.show', $this->transfer),
            'icon' => 'transfer',
        ];
    }
}
