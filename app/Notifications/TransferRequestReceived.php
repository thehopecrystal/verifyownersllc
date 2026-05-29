<?php

namespace App\Notifications;

use App\Models\OwnershipTransferRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TransferRequestReceived extends Notification
{
    use Queueable;

    public function __construct(public OwnershipTransferRequest $transfer) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        return [
            'title'   => 'Transfer Request Received',
            'message' => "{$this->transfer->currentOwner->name} has initiated an ownership transfer of \"{$this->transfer->asset->title}\" to you. Please review and confirm.",
            'url'     => route('transfers.show', $this->transfer),
            'icon'    => 'transfer',
        ];
    }
}
