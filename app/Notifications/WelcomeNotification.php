<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class WelcomeNotification extends Notification
{
    use Queueable;

    /**
     * @return array<int, string>
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Welcome to :app', ['app' => config('app.name')]))
            ->greeting(__('Welcome, :name!', ['name' => $notifiable->name]))
            ->line(__('Your account is ready. We are glad to have you here.'))
            ->action(__('Go to your dashboard'), url('/dashboard'))
            ->line(__('If you did not create this account, you can safely ignore this email.'));
    }
}
