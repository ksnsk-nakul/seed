<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class PasswordChangedNotification extends Notification
{
    use Queueable;

    /**
     * @param  string  $source  Where the change came from: "reset" or "settings".
     */
    public function __construct(public string $source = 'settings') {}

    /**
     * @return array<int, string>
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject(__('Your password was changed'))
            ->greeting(__('Hello, :name', ['name' => $notifiable->name]));

        $message->line(
            $this->source === 'reset'
                ? __('Your password was reset using the forgot-password flow.')
                : __('Your password was changed from your account settings.'),
        );

        return $message
            ->action(__('Review account security'), url('/settings/security'))
            ->line(__('If you did not make this change, reset your password immediately.'));
    }
}
