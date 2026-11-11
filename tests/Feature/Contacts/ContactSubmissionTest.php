<?php

use App\Models\Setting;
use Frnkln\Facades\Shortcode;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Plugins\Contacts\Events\ContactSubmitted;
use Plugins\Contacts\Models\Contact;
use Plugins\Contacts\Models\ContactMessage;

beforeEach(function () {
    Setting::setValue('contacts.enabled', true);
    Setting::setValue('contacts.min_seconds_between_submissions', 0);
    Cache::flush();
});

test('public visitor can successfully submit contact form', function () {
    Event::fake([ContactSubmitted::class]);

    $payload = [
        'name' => 'Maria Silva',
        'email' => 'maria.silva@example.com',
        'phone' => '+55 (11) 91234-5678',
        'address' => 'São Paulo, SP',
        'subject' => 'Dúvida sobre planos',
        'content' => 'Gostaria de saber mais sobre as funcionalidades disponíveis.',
    ];

    $response = $this->postJson(route('contacts.public.submit'), $payload);

    $response->assertOk()
        ->assertJson([
            'success' => true,
        ]);

    $this->assertDatabaseHas('contacts', [
        'name' => 'Maria Silva',
        'email' => 'maria.silva@example.com',
        'subject' => 'Dúvida sobre planos',
        'status' => 'new',
        'is_read' => false,
    ]);

    $contact = Contact::where('email', 'maria.silva@example.com')->first();
    expect($contact)->not->toBeNull();

    $this->assertDatabaseHas('contact_messages', [
        'contact_id' => $contact->id,
        'type' => ContactMessage::TYPE_INCOMING,
        'sender_type' => 'contact',
        'content' => 'Gostaria de saber mais sobre as funcionalidades disponíveis.',
    ]);

    Event::assertDispatched(ContactSubmitted::class, function ($event) use ($contact) {
        return $event->contact->id === $contact->id;
    });
});

test('public submission fails when required fields are missing', function () {
    $response = $this->postJson(route('contacts.public.submit'), [
        'phone' => '123456',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['name', 'email', 'subject', 'content']);
});

test('public submission fails when email format is invalid', function () {
    $response = $this->postJson(route('contacts.public.submit'), [
        'name' => 'Teste',
        'email' => 'not-an-email',
        'subject' => 'Assunto Teste',
        'content' => 'Conteúdo de teste com tamanho adequado.',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
});

test('honeypot traps and blocks automated spam bots', function () {
    $response = $this->postJson(route('contacts.public.submit'), [
        'name' => 'Bot Spammer',
        'email' => 'bot@spammer.com',
        'subject' => 'Viagra Discount',
        'content' => 'Buy cheap pills now at example.com',
        '_hp_contact_check' => 'I am a malicious bot filling hidden fields',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['_hp_contact_check']);

    $this->assertDatabaseMissing('contacts', [
        'email' => 'bot@spammer.com',
    ]);
});

test('contact submission is blocked when form is disabled in settings', function () {
    Setting::setValue('contacts.enabled', false);

    $response = $this->postJson(route('contacts.public.submit'), [
        'name' => 'Maria Silva',
        'email' => 'maria.silva@example.com',
        'subject' => 'Dúvida',
        'content' => 'Conteúdo da mensagem de teste.',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['form']);
});

test('rate limiting interval blocks rapid successive submissions from same IP', function () {
    Setting::setValue('contacts.min_seconds_between_submissions', 30);

    $payload = [
        'name' => 'João Silva',
        'email' => 'joao@example.com',
        'subject' => 'Mensagem 1',
        'content' => 'Primeira mensagem enviada pelo usuário.',
    ];

    $res1 = $this->postJson(route('contacts.public.submit'), $payload);
    $res1->assertOk();

    // Second immediate submission should be throttled
    $res2 = $this->postJson(route('contacts.public.submit'), [
        'name' => 'João Silva',
        'email' => 'joao@example.com',
        'subject' => 'Mensagem 2',
        'content' => 'Segunda mensagem rápida demais.',
    ]);

    $res2->assertStatus(422)
        ->assertJsonValidationErrors(['rate_limit']);
});

test('shortcode contacts compiles into html contact form', function () {
    $html = Shortcode::compile('[contacts title="Fale Conosco" subtitle="Envie sua mensagem"]');

    expect($html)
        ->toContain('Fale Conosco')
        ->toContain('Envie sua mensagem')
        ->toContain('name="name"')
        ->toContain('name="email"')
        ->toContain('name="subject"')
        ->toContain('name="content"')
        ->toContain('name="_hp_contact_check"');
});
