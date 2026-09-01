<?php

namespace App\Notifications;

use App\Models\NotificationPreference;
use App\Models\OwnershipTransferRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TransferRequestReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public OwnershipTransferRequest $transfer) {}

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
        return 'transfer';
    }

    public function toSms($notifiable): string
    {
        return sprintf(
            'VerifyOwners: %s requested to transfer "%s" to you. Review it within 72 hours.',
            $this->transfer->currentOwner->name,
            $this->transfer->asset->title,
        );
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Ownership Transfer Request: {$this->transfer->asset->title}")
            ->greeting("Hello {$notifiable->name},")
            ->line("{$this->transfer->currentOwner->name} has initiated an ownership transfer of **{$this->transfer->asset->title}** to you.")
            ->line('Please review the transfer details and confirm or reject it.')
            ->action('Review Transfer', route('transfers.show', $this->transfer))
            ->line('This transfer request will expire if not actioned within 72 hours.');
    }

    public function toDatabase($notifiable): array
    {
        return [
            'title' => 'Transfer Request Received',
            'message' => "{$this->transfer->currentOwner->name} has initiated an ownership transfer of \"{$this->transfer->asset->title}\" to you. Please review and confirm.",
            'url' => route('transfers.show', $this->transfer),
            'icon' => 'transfer',
        ];
    }
}
