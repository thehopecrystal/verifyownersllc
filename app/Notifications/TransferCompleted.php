<?php

namespace App\Notifications;

use App\Models\NotificationPreference;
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
            'VerifyOwners: Transfer of "%s" is complete. Ref: %s',
            $this->transfer->asset->title,
            $this->transfer->reference,
        );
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
