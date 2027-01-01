<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WelcomeUser extends Notification
{
    public function __construct(private bool $selfRegistered = false) {}

    /** @return list<string> */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject('Welcome to '.config('app.name'))
            ->greeting('Welcome, '.$notifiable->name.'!')
            ->line('Your '.config('app.name').' account is ready.');

        if ($this->selfRegistered) {
            return $message
                ->line('You can book your next ride on our website. Staff access requires administrator approval.')
                ->action('Book a ride', rtrim(config('app.url'), '/').'/#book');
        }

        return $message
            ->line('To choose your own password, request a secure link using this email address.')
            ->action('Request a password link', rtrim(config('app.url'), '/').route('password.request', absolute: false))
            ->line('If you were not expecting this account, please contact our team.');
    }
}
