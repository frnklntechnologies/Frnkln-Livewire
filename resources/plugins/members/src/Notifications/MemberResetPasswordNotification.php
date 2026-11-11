<?php

namespace Plugins\Members\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Lang;

class MemberResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $token
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('member.password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        return (new MailMessage)
            ->subject(Lang::get('members::members.auth.reset_password_title'))
            ->greeting(Lang::get('members::members.portal.welcome', ['name' => $notifiable->name]))
            ->line(Lang::get('members::members.auth.forgot_password_subtitle'))
            ->action(Lang::get('members::members.auth.reset_password_button'), $url)
            ->line(Lang::get('This password reset link will expire in :count minutes.', ['count' => config('auth.passwords.members.expire', 60)]))
            ->line(Lang::get('If you did not request a password reset, no further action is required.'));
    }
}
