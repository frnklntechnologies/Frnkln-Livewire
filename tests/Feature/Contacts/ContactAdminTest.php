<?php

use App\Models\Setting;
use App\Models\User;
use Frnkln\Plugins\Forms\PluginSettingsForm;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Plugins\Contacts\Events\ContactPrivateNoteAdded;
use Plugins\Contacts\Events\ContactReplySent;
use Plugins\Contacts\Events\ContactStatusChanged;
use Plugins\Contacts\Models\Contact;
use Plugins\Contacts\Models\ContactMessage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);

    $permissions = [
        'contacts.view',
        'contacts.create',
        'contacts.update',
        'contacts.delete',
        'contacts.reply',
        'contacts.private_notes',
        'contacts.settings.view',
        'contacts.settings.edit',
    ];

    foreach ($permissions as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
    }
});

test('unauthenticated visitors cannot access admin contact routes', function () {
    $this->get(route('contacts.index'))->assertRedirect(route('login'));
});

test('unauthorized user without contacts.view permission is forbidden', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('contacts.index'));

    $response->assertForbidden();
});

test('user with contacts.view can access contacts index and view data', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('contacts.view');

    Contact::create([
        'name' => 'Cliente Teste',
        'email' => 'cliente@teste.com',
        'subject' => 'Dúvida',
        'content' => 'Mensagem de teste.',
        'status' => 'new',
    ]);

    $response = $this->actingAs($user)->get(route('contacts.index'));

    $response->assertOk();
});

test('viewing a contact marks it as read and displays timeline', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('contacts.view');

    $contact = Contact::create([
        'name' => 'Cliente Teste',
        'email' => 'cliente@teste.com',
        'subject' => 'Dúvida Importante',
        'content' => 'Mensagem não lida inicialmente.',
        'status' => 'new',
        'is_read' => false,
    ]);

    ContactMessage::create([
        'contact_id' => $contact->id,
        'type' => ContactMessage::TYPE_INCOMING,
        'content' => $contact->content,
    ]);

    expect($contact->fresh()->is_read)->toBeFalse();

    $response = $this->actingAs($user)->get(route('contacts.show', $contact));

    $response->assertOk();
    expect($contact->fresh()->is_read)->toBeTrue();
    expect(route('contacts.show', $contact))->toContain('/contacts/'.$contact->uuid.'/view');
});

test('accessing contact show without view suffix redirects to standard /view endpoint', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('contacts.view');

    $contact = Contact::create([
        'name' => 'Cliente Redirecionado',
        'email' => 'redirect@teste.com',
        'subject' => 'Teste Redirecionamento',
        'content' => 'Mensagem de teste.',
        'status' => 'new',
    ]);

    $adminDir = config('frnkln.admin_dir', 'dashboard');
    $response = $this->actingAs($user)->get("/{$adminDir}/contacts/{$contact->uuid}");

    $response->assertRedirect("/{$adminDir}/contacts/{$contact->uuid}/view");
});

test('admin can reply to contact via email and record email_reply message', function () {
    Mail::fake();
    Event::fake([ContactReplySent::class]);

    $admin = User::factory()->create();
    $admin->givePermissionTo('contacts.view');
    $admin->givePermissionTo('contacts.reply');

    $contact = Contact::create([
        'name' => 'Cliente Alvo',
        'email' => 'cliente.alvo@example.com',
        'subject' => 'Dúvida Comercial',
        'content' => 'Gostaria de saber sobre descontos.',
        'status' => 'new',
    ]);

    $response = $this->actingAs($admin)->post(route('contacts.reply', $contact), [
        'content' => 'Olá Cliente Alvo! Temos condições especiais este mês.',
    ]);

    $response->assertRedirect();

    $this->assertDatabaseHas('contact_messages', [
        'contact_id' => $contact->id,
        'type' => ContactMessage::TYPE_EMAIL_REPLY,
        'user_id' => $admin->id,
        'recipient_email' => 'cliente.alvo@example.com',
        'content' => 'Olá Cliente Alvo! Temos condições especiais este mês.',
        'delivery_status' => 'sent',
    ]);

    $freshContact = $contact->fresh();
    expect($freshContact->status)->toBe('replied');
    expect($freshContact->replied_by)->toBe($admin->id);
    expect($freshContact->replied_at)->not->toBeNull();

    Event::assertDispatched(ContactReplySent::class);
});

test('admin can add private note that is not sent to the customer', function () {
    Mail::fake();
    Event::fake([ContactPrivateNoteAdded::class]);

    $admin = User::factory()->create();
    $admin->givePermissionTo('contacts.view');
    $admin->givePermissionTo('contacts.private_notes');

    $contact = Contact::create([
        'name' => 'Cliente Alvo',
        'email' => 'cliente.alvo@example.com',
        'subject' => 'Assunto Teste',
        'content' => 'Mensagem de contato.',
        'status' => 'new',
    ]);

    $response = $this->actingAs($admin)->post(route('contacts.note', $contact), [
        'content' => 'Esta é uma observação interna estritamente confidencial.',
    ]);

    $response->assertRedirect();

    $this->assertDatabaseHas('contact_messages', [
        'contact_id' => $contact->id,
        'type' => ContactMessage::TYPE_PRIVATE_NOTE,
        'user_id' => $admin->id,
        'content' => 'Esta é uma observação interna estritamente confidencial.',
    ]);

    // Ensure NO emails were sent to the customer
    Mail::assertNothingSent();

    Event::assertDispatched(ContactPrivateNoteAdded::class);
});

test('admin can update contact status and trigger event', function () {
    Event::fake([ContactStatusChanged::class]);

    $admin = User::factory()->create();
    $admin->givePermissionTo('contacts.view');
    $admin->givePermissionTo('contacts.update');

    $contact = Contact::create([
        'name' => 'Cliente Teste',
        'email' => 'cliente@teste.com',
        'subject' => 'Assunto',
        'content' => 'Mensagem.',
        'status' => 'new',
    ]);

    $response = $this->actingAs($admin)->patch(route('contacts.status', $contact), [
        'status' => 'in_progress',
    ]);

    $response->assertRedirect();
    expect($contact->fresh()->status)->toBe('in_progress');

    Event::assertDispatched(ContactStatusChanged::class, function ($e) use ($contact) {
        return $e->contact->id === $contact->id && $e->oldStatus === 'new' && $e->newStatus === 'in_progress';
    });
});

test('admin can delete contact and bulk destroy contacts', function () {
    $admin = User::factory()->create();
    $admin->givePermissionTo('contacts.view');
    $admin->givePermissionTo('contacts.delete');

    $c1 = Contact::create([
        'name' => 'C1',
        'email' => 'c1@teste.com',
        'subject' => 'S1',
        'content' => 'M1',
    ]);

    $c2 = Contact::create([
        'name' => 'C2',
        'email' => 'c2@teste.com',
        'subject' => 'S2',
        'content' => 'M2',
    ]);

    // Single destroy
    $this->actingAs($admin)->delete(route('contacts.destroy', $c1))->assertRedirect(route('contacts.index'));
    expect(Contact::find($c1->id))->toBeNull();
    expect(Contact::withTrashed()->find($c1->id))->not->toBeNull();

    // Bulk destroy
    $this->actingAs($admin)->delete(route('contacts.bulk_destroy'), [
        'ids' => [$c2->uuid ?: (string) $c2->id],
    ])->assertRedirect();

    expect(Contact::find($c2->id))->toBeNull();
    expect(Contact::withTrashed()->find($c2->id))->not->toBeNull();
});

test('admin with contacts.settings.view can access admin/settings/contacts', function () {
    $admin = User::factory()->create();
    $admin->givePermissionTo('contacts.settings.view');

    $response = $this->actingAs($admin)->get(route('settings.contacts'));
    $response->assertOk();
    $response->assertViewIs('dashboard::pages.plugins.settings');

    expect($response->viewData('pluginId'))->toBe('contacts');
    expect($response->viewData('title'))->toBe(__('contacts::contacts.settings.title'));
});

test('legacy route admin/plugins/contacts/settings redirects to admin/settings/contacts', function () {
    $admin = User::factory()->create();
    $admin->givePermissionTo('contacts.settings.view');

    $adminDir = config('frnkln.admin_dir', 'dashboard');
    $response = $this->actingAs($admin)->get("/{$adminDir}/plugins/contacts/settings");

    $response->assertRedirect("/{$adminDir}/settings/contacts");
});

test('admin with contacts.settings.edit can update contacts settings', function () {
    $admin = User::factory()->create();
    $admin->givePermissionTo('contacts.settings.edit');

    $payload = [
        'enabled' => false,
        'initial_status' => 'in_progress',
        'success_message' => 'Custom success message',
        'error_message' => 'Custom error message',
        'enable_email_notifications' => true,
        'notification_emails' => 'leads@empresa.com',
        'default_subject' => 'Atendimento urgente',
        'enable_honeypot' => true,
        'min_seconds_between_submissions' => 30,
    ];

    $response = $this->actingAs($admin)->put(route('settings.contacts.update'), $payload);
    $response->assertRedirect();
    $response->assertSessionHasNoErrors();

    expect(filter_var(Setting::getValue('contacts.enabled'), FILTER_VALIDATE_BOOLEAN))->toBeFalse();
    expect(Setting::getValue('contacts.initial_status'))->toBe('in_progress');
    expect(Setting::getValue('contacts.notification_emails'))->toBe('leads@empresa.com');
    expect((int) Setting::getValue('contacts.min_seconds_between_submissions'))->toBe(30);
});

test('contacts settings schema translates sections and fields based on locale', function () {
    app()->setLocale('pt_BR');
    $formPt = new PluginSettingsForm('contacts');
    expect($formPt->getSchemaTitle())->toBe('Configurações de Contato');
    $sectionsPt = $formPt->sections();
    expect($sectionsPt[0]->getTitle())->toBe('Geral e Exibição');

    app()->setLocale('en');
    $formEn = new PluginSettingsForm('contacts');
    expect($formEn->getSchemaTitle())->toBe('Contact Settings');
    $sectionsEn = $formEn->sections();
    expect($sectionsEn[0]->getTitle())->toBe('General & Display');
});

test('user with contacts.view can fetch unread contacts and count via json endpoint', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('contacts.view');

    Contact::create([
        'name' => 'Lead Não Lido',
        'email' => 'lead@teste.com',
        'subject' => 'Orçamento',
        'content' => 'Mensagem de solicitação.',
        'status' => 'new',
        'is_read' => false,
    ]);

    Contact::create([
        'name' => 'Lead Já Lido',
        'email' => 'leado@teste.com',
        'subject' => 'Dúvida',
        'content' => 'Mensagem já aberta.',
        'status' => 'in_progress',
        'is_read' => true,
    ]);

    $response = $this->actingAs($user)->getJson(route('contacts.unread'));

    $response->assertOk()
        ->assertJsonStructure([
            'unread_count',
            'recent',
        ]);

    expect($response->json('unread_count'))->toBe(1)
        ->and($response->json('recent'))->toHaveCount(2);
});

test('user with contacts.update can mark all unread contacts as read', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('contacts.update');

    Contact::create([
        'name' => 'Contato 1',
        'email' => 'c1@teste.com',
        'content' => 'Mensagem 1',
        'status' => 'new',
        'is_read' => false,
    ]);
    Contact::create([
        'name' => 'Contato 2',
        'email' => 'c2@teste.com',
        'content' => 'Mensagem 2',
        'status' => 'new',
        'is_read' => false,
    ]);

    expect(Contact::unread()->count())->toBe(2);

    $response = $this->actingAs($user)->postJson(route('contacts.mark_all_read'));

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'unread_count' => 0,
        ]);

    expect(Contact::unread()->count())->toBe(0);
});

test('user with contacts.update can mark a specific contact as read', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('contacts.update');

    $contact = Contact::create([
        'name' => 'Contato Específico',
        'email' => 'ce@teste.com',
        'content' => 'Mensagem específica',
        'status' => 'new',
        'is_read' => false,
    ]);

    $response = $this->actingAs($user)->patchJson(route('contacts.read', $contact));

    $response->assertOk()
        ->assertJson([
            'success' => true,
        ]);

    expect($contact->fresh()->is_read)->toBeTrue();
});

test('contacts table shows an open or closed mail icon for the read status', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('contacts.view');

    $unread = Contact::create([
        'name' => 'Lead Não Lido', 'email' => 'lead@teste.com', 'subject' => 'Orçamento',
        'content' => 'Mensagem.', 'status' => 'new', 'is_read' => false,
    ]);
    $read = Contact::create([
        'name' => 'Lead Lido', 'email' => 'lido@teste.com', 'subject' => 'Dúvida',
        'content' => 'Mensagem.', 'status' => 'new', 'is_read' => true,
    ]);

    $rows = collect($this->actingAs($user)->get(route('contacts.index'))->assertOk()->viewData('table')['rows'])->keyBy('uuid');

    expect($rows[$unread->uuid]['is_read'])
        ->toContain(svg('hugeicons-mail-01', 'h-4 w-4 text-primary')->toHtml())
        ->toContain('data-tooltip="'.e(__('contacts::contacts.fields.unread')).'"')
        ->and($rows[$read->uuid]['is_read'])
        ->toContain(svg('hugeicons-mail-open-01', 'h-4 w-4 text-muted-foreground')->toHtml())
        ->toContain('data-tooltip="'.e(__('contacts::contacts.fields.read')).'"');
});
