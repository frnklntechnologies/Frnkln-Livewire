<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TestConnectionMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $htmlContent,
        public string $driver,
        public ?string $replyToEmail = null,
        public ?string $senderEmail = null,
        public ?string $senderName = null,
    ) {}

    public function envelope(): Envelope
    {
        $subject = 'Test Email from '.config('app.name', 'Frnkln Technologies').' ('.strtoupper($this->driver).')';

        $envelope = new Envelope(
            subject: $subject,
        );

        if ($this->senderEmail) {
            $envelope->from = new Address($this->senderEmail, $this->senderName ?: config('app.name', 'Frnkln Technologies'));
        }

        if ($this->replyToEmail) {
            $envelope->replyTo = [new Address($this->replyToEmail)];
        }

        return $envelope;
    }

    public function content(): Content
    {
        return new Content(
            htmlString: $this->htmlContent,
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
