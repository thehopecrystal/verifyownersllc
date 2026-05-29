<?php

namespace App\Notifications;

use App\Models\OwnershipTransferRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TransferCompleted extends Notification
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
            'title'   => 'Transfer Completed',
            'message' => "Ownership transfer of \"{$this->transfer->asset->title}\" has been completed successfully.",
            'url'     => route('transfers.show', $this->transfer),
            'icon'    => 'transfer',
        ];
    }
}
