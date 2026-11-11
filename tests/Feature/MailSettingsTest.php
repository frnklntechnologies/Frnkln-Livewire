<?php

use App\Mail\AdminPasswordResetMail;
use App\Mail\TestConnectionMail;
use App\Models\EmailTemplate;
use App\Models\Setting;
use App\Models\User;
use App\Services\EmailService;
use App\Services\EmailTemplateRegistry;
use App\Services\UserService;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    Permission::firstOrCreate(['name' => 'settings.mail', 'guard_name' => 'web']);
});

test('unauthorized users cannot access mail settings', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('settings.mail'));
    $response->assertForbidden();
});

test('authorized users can view mail settings', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('settings.mail');
    $this->actingAs($user);

    Setting::updateOrCreate(['key' => 'mail.driver'], ['value' => 'smtp']);
    Setting::updateOrCreate(['key' => 'mail.smtp_host'], ['value' => 'smtp.example.com']);
    Setting::updateOrCreate(['key' => 'mail.smtp_password'], ['value' => 'secret123']);

    $response = $this->get(route('settings.mail'));
    $response->assertOk();
    $response->assertViewIs('dashboard::pages.settings.mail');
    $response->assertViewHas('config');
    $config = $response->viewData('config');
    expect($config['driver'])->toBe('smtp')
        ->and($config['smtp_host'])->toBe('smtp.example.com')
        ->and($config['has_smtp_password'])->toBeTrue()
        ->and($config['smtp_password'])->toBe('•••••t123');
});

test('authorized users can update mail settings to SMTP', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('settings.mail');
    $this->actingAs($user);

    $response = $this->put(route('settings.mail.config.update'), [
        'driver' => 'smtp',
        'sender_name' => 'Support Desk',
        'sender_email' => 'support@example.com',
        'reply_to_email' => 'contact@example.com',
        'test_email' => 'test@example.com',
        'smtp_host' => 'smtp.mailtrap.io',
        'smtp_port' => 2525,
        'smtp_encryption' => 'tls',
        'smtp_username' => 'trap_user',
        'smtp_password' => 'new_password_123',
        'smtp_local_domain' => 'example.com',
        'logo_height' => [40],
        'social_links' => [],
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    expect(Setting::getValue('mail.driver'))->toBe('smtp')
        ->and(Setting::getValue('mail.sender_name'))->toBe('Support Desk')
        ->and(Setting::getValue('mail.sender_email'))->toBe('support@example.com')
        ->and(Setting::getValue('mail.smtp_host'))->toBe('smtp.mailtrap.io')
        ->and((int) Setting::getValue('mail.smtp_port'))->toBe(2525)
        ->and(Setting::getValue('mail.smtp_password'))->toBe('new_password_123');
});

test('updating mail settings does not overwrite masked secrets', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('settings.mail');
    $this->actingAs($user);

    Setting::updateOrCreate(['key' => 'mail.driver'], ['value' => 'mailgun']);
    Setting::updateOrCreate(['key' => 'mail.mailgun_secret'], ['value' => 'original-very-secret-key']);

    // Send placeholder mask back
    $response = $this->put(route('settings.mail.config.update'), [
        'driver' => 'mailgun',
        'sender_name' => 'OficinaMotor',
        'sender_email' => 'mail@example.com',
        'mailgun_domain' => 'mg.example.com',
        'mailgun_secret' => '••••••••••-key',
        'mailgun_endpoint' => 'api.mailgun.net',
        'logo_height' => [30],
        'social_links' => [],
    ]);

    $response->assertRedirect();
    expect(Setting::getValue('mail.mailgun_secret'))->toBe('original-very-secret-key');
});

test('authorized users can update mail settings to Amazon SES and Sendmail', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('settings.mail');
    $this->actingAs($user);

    // Test SES
    $responseSes = $this->put(route('settings.mail.config.update'), [
        'driver' => 'ses',
        'sender_name' => 'OficinaMotor AWS',
        'sender_email' => 'aws@example.com',
        'ses_key' => 'AKIAIOSFODNN7EXAMPLE',
        'ses_secret' => 'wJalrXUtnFEMI/K7MDENG/bPxRfiCYEXAMPLEKEY',
        'ses_region' => 'sa-east-1',
        'logo_height' => [30],
        'social_links' => [],
    ]);

    $responseSes->assertRedirect();
    expect(Setting::getValue('mail.driver'))->toBe('ses')
        ->and(Setting::getValue('mail.ses_key'))->toBe('AKIAIOSFODNN7EXAMPLE')
        ->and(Setting::getValue('mail.ses_region'))->toBe('sa-east-1');

    // Test Sendmail
    $responseSendmail = $this->put(route('settings.mail.config.update'), [
        'driver' => 'sendmail',
        'sender_name' => 'OficinaMotor Sendmail',
        'sender_email' => 'sendmail@example.com',
        'sendmail_path' => '/usr/sbin/sendmail -bs -i',
        'logo_height' => [30],
        'social_links' => [],
    ]);

    $responseSendmail->assertRedirect();
    expect(Setting::getValue('mail.driver'))->toBe('sendmail')
        ->and(Setting::getValue('mail.sendmail_path'))->toBe('/usr/sbin/sendmail -bs -i');
});

test('send test email sends HTML email with active driver settings', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('settings.mail');
    $this->actingAs($user);

    Setting::updateOrCreate(['key' => 'mail.driver'], ['value' => 'smtp']);
    Setting::updateOrCreate(['key' => 'mail.sender_email'], ['value' => 'sender@example.com']);
    Setting::updateOrCreate(['key' => 'mail.sender_name'], ['value' => 'OficinaMotor Sender']);
    Setting::updateOrCreate(['key' => 'mail.smtp_host'], ['value' => 'smtp.test.com']);
    Setting::updateOrCreate(['key' => 'mail.smtp_port'], ['value' => '587']);

    Mail::fake();

    $response = $this->post(route('settings.mail.test'), [
        'test_email' => 'recipient@example.com',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    Mail::assertSent(TestConnectionMail::class, function ($mail) {
        return $mail->hasTo('recipient@example.com') && $mail->driver === 'smtp';
    });
});

test('send test email works with mailgun driver', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('settings.mail');
    $this->actingAs($user);

    Setting::updateOrCreate(['key' => 'mail.driver'], ['value' => 'mailgun']);
    Setting::updateOrCreate(['key' => 'mail.sender_email'], ['value' => 'sender@example.com']);
    Setting::updateOrCreate(['key' => 'mail.mailgun_domain'], ['value' => 'mg.example.com']);
    Setting::updateOrCreate(['key' => 'mail.mailgun_secret'], ['value' => 'key-mailgun-secret']);

    Mail::fake();

    $response = $this->post(route('settings.mail.test'), [
        'test_email' => 'recipient@example.com',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    Mail::assertSent(TestConnectionMail::class, function ($mail) {
        return $mail->hasTo('recipient@example.com') && $mail->driver === 'mailgun';
    });
});

test('send test email works with resend driver', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('settings.mail');
    $this->actingAs($user);

    Setting::updateOrCreate(['key' => 'mail.driver'], ['value' => 'resend']);
    Setting::updateOrCreate(['key' => 'mail.sender_email'], ['value' => 'sender@example.com']);
    Setting::updateOrCreate(['key' => 'mail.resend_api_key'], ['value' => 're_123456789']);

    Mail::fake();

    $response = $this->post(route('settings.mail.test'), [
        'test_email' => 'recipient@example.com',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    Mail::assertSent(TestConnectionMail::class, function ($mail) {
        return $mail->hasTo('recipient@example.com') && $mail->driver === 'resend';
    });
});

test('send test email works with ses driver', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('settings.mail');
    $this->actingAs($user);

    Setting::updateOrCreate(['key' => 'mail.driver'], ['value' => 'ses']);
    Setting::updateOrCreate(['key' => 'mail.sender_email'], ['value' => 'sender@example.com']);
    Setting::updateOrCreate(['key' => 'mail.ses_key'], ['value' => 'AKIAIOSFODNN7EXAMPLE']);
    Setting::updateOrCreate(['key' => 'mail.ses_secret'], ['value' => 'wJalrXUtnFEMI/K7MDENG']);
    Setting::updateOrCreate(['key' => 'mail.ses_region'], ['value' => 'us-east-1']);

    Mail::fake();

    $response = $this->post(route('settings.mail.test'), [
        'test_email' => 'recipient@example.com',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    Mail::assertSent(TestConnectionMail::class, function ($mail) {
        return $mail->hasTo('recipient@example.com') && $mail->driver === 'ses';
    });
});

test('authorized users can view edit email template page with variables and snippets', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('settings.mail');
    $this->actingAs($user);

    $template = EmailTemplate::create([
        'name' => 'Forgot Password',
        'slug' => 'forgot-password',
        'description' => 'Password reset template',
        'category' => 'System',
        'content' => '<h2>Reset</h2><a href="{{ action_url }}">Link</a>',
    ]);

    $response = $this->get(route('settings.mail.templates.edit', $template->id));
    $response->assertOk();
    $response->assertViewIs('dashboard::pages.settings.mail.edit-template');
    $response->assertViewHas('template');
    $response->assertViewHas('templateVariables');
    $response->assertViewHas('globalVariables');
    $response->assertViewHas('snippets');
    $response->assertViewHas('initialPreviewHtml');
    expect($response->viewData('template')->name)->toBe('Forgot Password');
});

test('authorized users can update email template', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('settings.mail');
    $this->actingAs($user);

    $template = EmailTemplate::create([
        'name' => 'Original Name',
        'slug' => 'forgot-password',
        'description' => 'Password reset template',
        'category' => 'System',
        'content' => '<p>Original Content</p>',
    ]);

    $response = $this->put(route('settings.mail.templates.update', $template->id), [
        'name' => 'Updated Template Name',
        'content' => '<h2>New Content: {{ site_name }}</h2>',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $template->refresh();
    expect($template->name)->toBe('Updated Template Name')
        ->and($template->content)->toBe('<h2>New Content: {{ site_name }}</h2>');
});

test('authorized users can preview email template in real-time with sample data', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('settings.mail');
    $this->actingAs($user);

    $template = EmailTemplate::create([
        'name' => 'Forgot Password',
        'slug' => 'forgot-password',
        'description' => 'Password reset template',
        'category' => 'System',
        'content' => '<p>Hello {{ name }}, click <a href="{{ action_url }}">here</a></p>',
    ]);

    $response = $this->postJson(route('settings.mail.templates.preview', $template->id), [
        'content' => '<p>Live Draft for {{ name }}: <a href="{{ action_url }}">Reset</a></p>',
    ]);

    $response->assertOk();
    $response->assertJsonStructure(['html']);
    expect($response->json('html'))
        ->toContain('Live Draft for João Silva')
        ->toContain('reset-password/sample-token-12345');
});

test('authorized users can reset email template back to default', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('settings.mail');
    $this->actingAs($user);

    $template = EmailTemplate::create([
        'name' => 'Custom Modified Name',
        'slug' => 'forgot-password',
        'description' => 'Modified description',
        'category' => 'System',
        'content' => '<p>Custom broken html</p>',
    ]);

    $response = $this->post(route('settings.mail.templates.reset', $template->id));
    $response->assertRedirect();
    $response->assertSessionHas('success');

    $template->refresh();
    expect($template->name)->toBe('Forgot Password')
        ->and($template->content)->toContain('{{ action_url }}');
});

test('email service interpolates variables with flexible whitespace, single braces, and dot notation', function () {
    $emailService = app(EmailService::class);

    $raw = 'Hello {{ name }}, your code is { code }, company: {{  company  }}, role: {{ user.role }}!';
    $interpolated = $emailService->interpolateVariables($raw, [
        'name' => 'Carlos',
        'code' => '123456',
        'company' => 'Acme Corp',
        'user' => ['role' => 'Developer'],
    ]);

    expect($interpolated)->toBe('Hello Carlos, your code is 123456, company: Acme Corp, role: Developer!');
});

test('email template registry find resolves by slug and by human readable name', function () {
    $bySlug = EmailTemplateRegistry::find('forgot-password');
    $byName = EmailTemplateRegistry::find('Forgot Password');

    expect($bySlug)->not->toBeNull()
        ->and($byName)->not->toBeNull()
        ->and($bySlug['slug'])->toBe('forgot-password')
        ->and($byName['slug'])->toBe('forgot-password');
});

test('user service reset password sends email using configured Laravel Mail', function () {
    Mail::fake();

    $user = User::factory()->create([
        'name' => 'John Developer',
        'email' => 'john.dev@example.com',
    ]);

    $userService = app(UserService::class);
    $userService->resetPassword($user);

    Mail::assertSent(AdminPasswordResetMail::class, function ($mail) {
        return $mail->hasTo('john.dev@example.com')
            && str_contains($mail->htmlContent, 'Password Reset');
    });
});

test('visiting mail settings page auto-synchronizes any missing registered templates to database', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('settings.mail');
    $this->actingAs($user);

    EmailTemplate::where('slug', 'forgot-password')->delete();
    expect(EmailTemplate::where('slug', 'forgot-password')->exists())->toBeFalse();

    $response = $this->get(route('settings.mail'));
    $response->assertOk();

    expect(EmailTemplate::where('slug', 'forgot-password')->exists())->toBeTrue();
});

test('authorized users can update mail settings to Brevo', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('settings.mail');
    $this->actingAs($user);

    $response = $this->put(route('settings.mail.config.update'), [
        'driver' => 'brevo',
        'sender_name' => 'Frnkln Brevo',
        'sender_email' => 'contato@empresa.com',
        'brevo_key' => 'xsmtpsib-1234567890abcdef',
        'brevo_login' => 'login@empresa.com',
        'logo_height' => [30],
        'social_links' => [],
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    expect(Setting::getValue('mail.driver'))->toBe('brevo')
        ->and(Setting::getValue('mail.sender_name'))->toBe('Frnkln Brevo')
        ->and(Setting::getValue('mail.sender_email'))->toBe('contato@empresa.com')
        ->and(Setting::getValue('mail.brevo_key'))->toBe('xsmtpsib-1234567890abcdef')
        ->and(Setting::getValue('mail.brevo_login'))->toBe('login@empresa.com');
});

test('authorized users can send test email using Brevo driver', function () {
    Mail::fake();

    $user = User::factory()->create();
    $user->givePermissionTo('settings.mail');
    $this->actingAs($user);

    Setting::updateOrCreate(['key' => 'mail.driver'], ['value' => 'brevo']);
    Setting::updateOrCreate(['key' => 'mail.sender_email'], ['value' => 'brevo-sender@example.com']);
    Setting::updateOrCreate(['key' => 'mail.brevo_key'], ['value' => 'xsmtpsib-test-key']);

    $response = $this->post(route('settings.mail.test'), [
        'test_email' => 'destination@example.com',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    Mail::assertSent(TestConnectionMail::class, function ($mail) {
        return $mail->hasTo('destination@example.com')
            && $mail->driver === 'brevo';
    });
});

test('authorized users can update mail settings to SendGrid', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('settings.mail');
    $this->actingAs($user);

    $response = $this->put(route('settings.mail.config.update'), [
        'driver' => 'sendgrid',
        'sender_name' => 'Frnkln SendGrid',
        'sender_email' => 'sendgrid@empresa.com',
        'sendgrid_api_key' => 'SG.1234567890abcdef',
        'logo_height' => [30],
        'social_links' => [],
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    expect(Setting::getValue('mail.driver'))->toBe('sendgrid')
        ->and(Setting::getValue('mail.sender_name'))->toBe('Frnkln SendGrid')
        ->and(Setting::getValue('mail.sender_email'))->toBe('sendgrid@empresa.com')
        ->and(Setting::getValue('mail.sendgrid_api_key'))->toBe('SG.1234567890abcdef');
});

test('authorized users can send test email using SendGrid driver', function () {
    Mail::fake();

    $user = User::factory()->create();
    $user->givePermissionTo('settings.mail');
    $this->actingAs($user);

    Setting::updateOrCreate(['key' => 'mail.driver'], ['value' => 'sendgrid']);
    Setting::updateOrCreate(['key' => 'mail.sender_email'], ['value' => 'sendgrid-sender@example.com']);
    Setting::updateOrCreate(['key' => 'mail.sendgrid_api_key'], ['value' => 'SG.test-api-key']);

    $response = $this->post(route('settings.mail.test'), [
        'test_email' => 'destination@example.com',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    Mail::assertSent(TestConnectionMail::class, function ($mail) {
        return $mail->hasTo('destination@example.com')
            && $mail->driver === 'sendgrid';
    });
});

test('mail settings delivers default logo when no logo has been uploaded', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('settings.mail');
    $this->actingAs($user);

    Setting::where('key', 'mail.logo')->delete();
    Setting::where('key', 'theme.site_logo')->delete();
    Setting::where('key', 'theme.logo')->delete();

    $response = $this->get(route('settings.mail'));
    $response->assertOk();
    $response->assertViewIs('dashboard::pages.settings.mail');
    $config = $response->viewData('config');
    expect($config['logo'])->toBe('https://cdn.jsdelivr.net/gh/glincker/thesvg@main/public/icons/frnkln-technologies/default.svg');
});

test('email service uses default frnkln technologies logo when no logo is configured', function () {
    Setting::where('key', 'mail.logo')->delete();
    Setting::where('key', 'theme.site_logo')->delete();
    Setting::where('key', 'theme.logo')->delete();

    $emailService = app(EmailService::class);
    $data = $emailService->getGlobalData();

    expect($data['logo'])->toBe('https://cdn.jsdelivr.net/gh/glincker/thesvg@main/public/icons/frnkln-technologies/default.svg');
});

test('mail settings rejects malicious sendmail_path command injection payloads', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('settings.mail');
    $this->actingAs($user);

    $response = $this->put(route('settings.mail.config.update'), [
        'driver' => 'sendmail',
        'sender_name' => 'OficinaMotor Sendmail',
        'sender_email' => 'sendmail@example.com',
        'sendmail_path' => '/usr/sbin/sendmail; id > /tmp/pwn',
        'logo_height' => [30],
        'social_links' => [],
    ]);

    $response->assertSessionHasErrors('sendmail_path');
});
