<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WelcomeUser extends Notification
{
    /** @return list<string> */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Welcome to '.config('app.name'))
            ->greeting('Welcome, '.$notifiable->name.'!')
            ->line('Your '.config('app.name').' account is ready.')
            ->line('To choose your own password, request a secure link using this email address.')
            ->action('Request a password link', rtrim(config('app.url'), '/').route('password.request', absolute: false))
            ->line('If you were not expecting this account, please contact our team.');
    }
}
