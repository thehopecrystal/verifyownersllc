<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WelcomeNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Welcome to VerifyOwners!')
            ->greeting("Welcome, {$notifiable->name}!")
            ->line('Your account has been created successfully on VerifyOwners — Nigeria\'s trusted asset ownership verification platform.')
            ->line('You can now register your assets, verify ownership, and protect what belongs to you.')
            ->action('Go to Dashboard', route('dashboard'))
            ->line('Need help getting started? Visit our How It Works page or contact our support team.');
    }
}
