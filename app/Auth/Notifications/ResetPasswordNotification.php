<?php

namespace App\Auth\Notifications;

use App\Services\EmailService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(public $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): Mailable
    {
        $actionUrl = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        $html = app(EmailService::class)->render('Forgot Password', [
            'action_url' => $actionUrl,
        ]);

        return (new Mailable)
            ->to($notifiable->getEmailForPasswordReset())
            ->subject('Reset Password')
            ->html($html);
    }

    public function toArray(object $notifiable): array
    {
        return [];
    }
}
