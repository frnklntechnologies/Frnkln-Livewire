<?php

namespace Plugins\Contacts\Listeners;

use App\Mail\AppNotificationMail;
use App\Models\Setting;
use App\Models\User;
use App\Services\EmailService;
use App\Services\NotificationService;
use App\Support\Notifications\NotificationData;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Plugins\Contacts\Events\ContactSubmitted;
use Throwable;

class SendContactNotificationListener
{
    public function __construct(
        protected EmailService $emailService,
        protected NotificationService $notificationService
    ) {}

    public function handle(ContactSubmitted $event): void
    {
        $contact = $event->contact;

        // 1. In-App Platform Notification to authorized administrators
        try {
            $adminUsers = User::permission('contacts.view')->get();
            if ($adminUsers->isEmpty()) {
                $adminUsers = User::role(['Super Admin', 'Admin'])->get();
            }

            foreach ($adminUsers as $admin) {
                $this->notificationService->send(
                    new NotificationData(
                        userId: $admin->id,
                        type: 'content.contact.created',
                        title: __('contacts::contacts.notifications.new_contact_title', ['name' => $contact->name]),
                        message: $contact->subject,
                        level: 'info',
                        actionUrl: route('contacts.show', $contact->uuid ?: $contact->id),
                        plugin: 'contacts',
                        icon: 'mail-receive-01'
                    )
                );
            }
        } catch (Throwable $e) {
            Log::warning('Contacts: Failed to send in-app notification: '.$e->getMessage(), [
                'contact_id' => $contact->id,
            ]);
        }

        // 2. Email Notification to configured addresses
        $emailsEnabled = filter_var(Setting::getValue('contacts.enable_email_notifications', true), FILTER_VALIDATE_BOOLEAN);
        if (! $emailsEnabled) {
            return;
        }

        try {
            $configuredEmails = Setting::getValue('contacts.notification_emails');
            $recipients = [];

            if ($configuredEmails && is_string($configuredEmails)) {
                $rawList = preg_split('/[,;]+/', $configuredEmails);
                foreach ($rawList as $rawEmail) {
                    $clean = trim($rawEmail);
                    if (filter_var($clean, FILTER_VALIDATE_EMAIL)) {
                        $recipients[] = $clean;
                    }
                }
            }

            // Fallback to Super Admin emails if no specific addresses are configured
            if (empty($recipients)) {
                $fallbackUsers = User::role('Super Admin')->get();
                foreach ($fallbackUsers as $user) {
                    if ($user->email) {
                        $recipients[] = $user->email;
                    }
                }
            }

            if (empty($recipients)) {
                return;
            }

            $emailData = [
                'contact_name' => $contact->name,
                'contact_email' => $contact->email,
                'contact_phone' => $contact->phone ?: '—',
                'contact_address' => $contact->address ?: '—',
                'contact_subject' => $contact->subject,
                'contact_message' => $contact->content,
                'view_url' => route('contacts.show', $contact->uuid ?: $contact->id),
                'date' => $contact->created_at ? $contact->created_at->format('d/m/Y H:i') : now()->format('d/m/Y H:i'),
                'ip_address' => $contact->ip_address ?: '127.0.0.1',
            ];

            $renderedHtml = $this->emailService->render('contact-received', $emailData);
            $subject = Setting::getValue('contacts.default_subject') ?: __('contacts::contacts.notifications.email_subject', ['subject' => $contact->subject]);

            $senderEmail = Setting::getValue('mail.sender_email') ?: config('mail.from.address');
            $senderName = Setting::getValue('mail.sender_name') ?: config('mail.from.name', config('app.name', 'System'));

            foreach ($recipients as $recipient) {
                Mail::to($recipient)->send(
                    new AppNotificationMail(
                        htmlContent: $renderedHtml,
                        emailSubject: $subject,
                        senderEmail: $senderEmail,
                        senderName: $senderName
                    )
                );
            }
        } catch (Throwable $e) {
            Log::error('Contacts: Failed to send email notification: '.$e->getMessage(), [
                'contact_id' => $contact->id,
                'error' => $e->getTraceAsString(),
            ]);
        }
    }
}
