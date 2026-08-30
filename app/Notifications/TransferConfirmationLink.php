<?php

namespace App\Notifications;

use App\Models\OwnershipTransferRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TransferConfirmationLink extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public OwnershipTransferRequest $transfer) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $confirmUrl = route('transfers.confirm', $this->transfer->confirmation_token);

        return (new MailMessage)
            ->subject("Action Required: Confirm Ownership Transfer of {$this->transfer->asset->title}")
            ->greeting("Hello {$this->transfer->new_owner_name},")
            ->line("{$this->transfer->currentOwner->name} has initiated an ownership transfer of the following asset to you:")
            ->line("**{$this->transfer->asset->title}** ({$this->transfer->asset->asset_number})")
            ->line('Transfer type: '.ucfirst(str_replace('_', ' ', $this->transfer->transfer_type)))
            ->line('You must be signed in to your VerifyOwners account to confirm this transfer.')
            ->action('Review & Confirm Transfer', $confirmUrl)
            ->line('This link expires in **72 hours**. If you did not expect this transfer, you can safely ignore this email or contact our support team.');
    }
}
