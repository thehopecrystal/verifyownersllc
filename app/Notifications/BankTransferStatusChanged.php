<?php

namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BankTransferStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Payment $payment,
        public string $status  // 'approved' | 'rejected'
    ) {}

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $amount = '₦'.number_format($this->payment->amount, 2);
        $isApproved = $this->status === 'approved';

        $mail = (new MailMessage)
            ->subject($isApproved ? "Wallet Top-Up Confirmed: {$amount}" : "Bank Transfer Not Verified: {$amount}")
            ->greeting("Hello {$notifiable->name},");

        if ($isApproved) {
            $mail->line("Your bank transfer of **{$amount}** has been verified and credited to your wallet.")
                ->line("Reference: `{$this->payment->reference}`")
                ->action('View Wallet', route('wallet.index'));
        } else {
            $reason = $this->payment->gateway_response['rejection_reason'] ?? 'Could not verify payment.';
            $mail->line("Your bank transfer of **{$amount}** could not be verified.")
                ->line("Reason: {$reason}")
                ->line("Reference: `{$this->payment->reference}`")
                ->action('Contact Support', route('contact'));
        }

        return $mail->line('If you have questions about this transaction, please contact our support team.');
    }

    public function toDatabase($notifiable): array
    {
        $amount = '₦'.number_format($this->payment->amount, 2);
        $isApproved = $this->status === 'approved';

        return [
            'title' => $isApproved ? 'Wallet Top-Up Confirmed' : 'Bank Transfer Not Verified',
            'message' => $isApproved
                ? "Your bank transfer of {$amount} has been verified and added to your wallet."
                : "Your bank transfer of {$amount} could not be verified. Please contact support.",
            'url' => route('wallet.index'),
            'icon' => 'wallet',
        ];
    }
}
