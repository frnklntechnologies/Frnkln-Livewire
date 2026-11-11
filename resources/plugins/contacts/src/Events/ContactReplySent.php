<?php

namespace Plugins\Contacts\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Plugins\Contacts\Models\Contact;
use Plugins\Contacts\Models\ContactMessage;

class ContactReplySent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Contact $contact,
        public ContactMessage $message
    ) {}
}
