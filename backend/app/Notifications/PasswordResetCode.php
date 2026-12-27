<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\HtmlString;

/** The 6-digit "Forgot password" code. An SMS channel can be added here once there is an SMS account. */
class PasswordResetCode extends Notification
{
    public function __construct(public readonly string $code, private readonly int $minutes) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your password reset code')
            ->greeting("Hello {$notifiable->name},")
            ->line('Use this code to set a new password for your '.config('app.name').' account:')
            ->line(new HtmlString('<strong style="font-size: 30px; letter-spacing: 6px;">'.$this->code.'</strong>'))
            ->line("The code works for {$this->minutes} minutes. Do not share it with anyone; we will never ask you for it.")
            ->line('If you did not ask for this, ignore this email. Your password stays the same.')
            ->salutation(config('app.name'));
    }
}
