<?php

namespace App\Services;

use App\Mail\AdminPasswordResetMail;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class UserService
{
    public function __construct(
        private readonly EmailService $emailService,
        private readonly SettingsService $settings,
    ) {}

    /**
     * Generate a new random password for the user, persist it, and send a
     * "Reset Password" email via configured mail driver.
     *
     * @throws \Throwable
     */
    public function resetPassword(User $user): void
    {
        $password = Str::random(12);

        $user->update(['password' => Hash::make($password)]);

        $senderEmail = $this->settings->get('mail.sender_email') ?: config('mail.from.address');
        $senderName = $this->settings->get('mail.sender_name') ?: config('mail.from.name', config('app.name', 'System'));

        try {
            $html = $this->emailService->render('reset-password', [
                'temp_password' => $password,
                'name' => $user->name,
            ]);

            Mail::to($user->email)->send(
                new AdminPasswordResetMail(
                    htmlContent: $html,
                    senderEmail: $senderEmail,
                    senderName: $senderName,
                )
            );
        } catch (\Throwable $e) {
            Log::error('Password reset email failed: '.$e->getMessage());
        }
    }

    /**
     * Whether the user holds an administrator role (Super Admin or Admin) and is therefore
     * protected from modification by non-administrators.
     */
    public function isAdministrator(User $user): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Admin']);
    }
}
