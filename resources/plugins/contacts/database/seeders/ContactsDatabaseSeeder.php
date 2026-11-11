<?php

namespace Plugins\Contacts\Database\Seeders;

use Illuminate\Database\Seeder;
use Plugins\Contacts\Models\Contact;
use Plugins\Contacts\Models\ContactMessage;

class ContactsDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (Contact::count() === 0) {
            $contact = Contact::create([
                'name' => 'Carlos Alberto Silveira',
                'email' => 'carlos.silveira@example.com',
                'phone' => '+55 (11) 98765-4321',
                'address' => 'São Paulo, SP',
                'subject' => 'Solicitação de Proposta Comercial',
                'content' => 'Olá! Gostaria de receber uma proposta detalhada para implantação da plataforma em nossa empresa de tecnologia com 50 colaboradores.',
                'status' => 'new',
                'is_read' => false,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
            ]);

            ContactMessage::create([
                'contact_id' => $contact->id,
                'type' => ContactMessage::TYPE_INCOMING,
                'sender_type' => 'contact',
                'content' => $contact->content,
            ]);
        }
    }
}
