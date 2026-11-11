<?php

namespace Plugins\Contacts\Services;

use App\Mail\AppNotificationMail;
use App\Models\Setting;
use App\Models\User;
use App\Services\EmailService;
use App\Services\HtmlSanitizerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Plugins\Contacts\Events\ContactPrivateNoteAdded;
use Plugins\Contacts\Events\ContactReplySent;
use Plugins\Contacts\Events\ContactStatusChanged;
use Plugins\Contacts\Events\ContactSubmitted;
use Plugins\Contacts\Models\Contact;
use Plugins\Contacts\Models\ContactMessage;
use Throwable;

class ContactService
{
    public function __construct(
        protected EmailService $emailService,
        protected HtmlSanitizerService $htmlSanitizer,
    ) {}

    /**
     * Store a new contact submission from public form or API.
     *
     * @param  array<string, mixed>  $data
     */
    public function createSubmission(array $data, ?string $ip = null, ?string $userAgent = null): Contact
    {
        return DB::transaction(function () use ($data, $ip, $userAgent) {
            $initialStatus = (string) Setting::getValue('contacts.initial_status', 'new');
            if (! in_array($initialStatus, ['new', 'in_progress'], true)) {
                $initialStatus = 'new';
            }

            $contact = Contact::create([
                'name' => strip_tags(trim((string) ($data['name'] ?? ''))),
                'email' => strtolower(trim((string) ($data['email'] ?? ''))),
                'phone' => ! empty($data['phone']) ? strip_tags(trim((string) $data['phone'])) : null,
                'address' => ! empty($data['address']) ? strip_tags(trim((string) $data['address'])) : null,
                'subject' => strip_tags(trim((string) ($data['subject'] ?? ''))),
                'content' => strip_tags(trim((string) ($data['content'] ?? ''))),
                'status' => $initialStatus,
                'is_read' => false,
                'ip_address' => $ip,
                'user_agent' => $userAgent,
                'custom_fields' => $data['custom_fields'] ?? null,
            ]);

            $message = ContactMessage::create([
                'contact_id' => $contact->id,
                'type' => ContactMessage::TYPE_INCOMING,
                'sender_type' => 'contact',
                'recipient_email' => null,
                'content' => $contact->content,
                'delivery_status' => null,
            ]);

            event(new ContactSubmitted($contact, $message));

            return $contact;
        });
    }

    /**
     * Send an email reply to the contact and record it in the timeline.
     */
    public function sendReply(Contact $contact, User $admin, string $replyContent): ContactMessage
    {
        $message = ContactMessage::create([
            'contact_id' => $contact->id,
            'type' => ContactMessage::TYPE_EMAIL_REPLY,
            'sender_type' => 'user',
            'user_id' => $admin->id,
            'recipient_email' => $contact->email,
            'content' => $this->htmlSanitizer->sanitize(trim($replyContent)),
            'delivery_status' => 'pending',
        ]);

        try {
            $emailData = [
                'contact_name' => $contact->name,
                'contact_subject' => $contact->subject,
                'reply_content' => $message->content,
                'original_message' => $contact->content,
                'admin_name' => $admin->name,
                'site_name' => Setting::getValue('mail.sender_name') ?: config('app.name', 'Frnkln'),
                'site_url' => config('app.url', 'http://localhost'),
            ];

            $renderedHtml = $this->emailService->render('contact-reply', $emailData);
            $subject = 'Re: '.$contact->subject;

            $senderEmail = Setting::getValue('mail.sender_email') ?: config('mail.from.address');
            $senderName = Setting::getValue('mail.sender_name') ?: config('mail.from.name', config('app.name', 'System'));

            Mail::to($contact->email)->send(
                new AppNotificationMail(
                    htmlContent: $renderedHtml,
                    emailSubject: $subject,
                    senderEmail: $senderEmail,
                    senderName: $senderName
                )
            );

            $message->update([
                'delivery_status' => 'sent',
                'delivery_error' => null,
            ]);
        } catch (Throwable $e) {
            Log::error('Contacts: Failed to deliver reply email: '.$e->getMessage(), [
                'contact_id' => $contact->id,
                'message_id' => $message->id,
            ]);

            $message->update([
                'delivery_status' => 'failed',
                'delivery_error' => $e->getMessage(),
            ]);
        }

        // Update contact state
        $contact->update([
            'status' => 'replied',
            'replied_at' => now(),
            'replied_by' => $admin->id,
            'is_read' => true,
        ]);

        event(new ContactReplySent($contact, $message));

        return $message;
    }

    /**
     * Add a private internal note to the contact's timeline.
     */
    public function addPrivateNote(Contact $contact, User $admin, string $noteContent): ContactMessage
    {
        $message = ContactMessage::create([
            'contact_id' => $contact->id,
            'type' => ContactMessage::TYPE_PRIVATE_NOTE,
            'sender_type' => 'user',
            'user_id' => $admin->id,
            'content' => $this->htmlSanitizer->sanitize(trim($noteContent)),
            'delivery_status' => null,
        ]);

        event(new ContactPrivateNoteAdded($contact, $message));

        return $message;
    }

    /**
     * Update the contact's status.
     */
    public function updateStatus(Contact $contact, string $newStatus): bool
    {
        if ($contact->status === $newStatus) {
            return true;
        }

        $oldStatus = $contact->status;
        $contact->status = $newStatus;
        $saved = $contact->save();

        if ($saved) {
            event(new ContactStatusChanged($contact, $oldStatus, $newStatus));
        }

        return $saved;
    }
}
