<?php

use App\Models\EmailTemplate;
use App\Models\User;
use App\Services\EmailService;
use App\Services\EmailTemplateRegistry;
use Frnkln\Plugins\Facades\Hook;
use Frnkln\Plugins\PluginManager;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $this->pluginManager = app(PluginManager::class);
    $this->emailService = app(EmailService::class);
    Permission::firstOrCreate(['name' => 'settings.mail', 'guard_name' => 'web']);
});

test('plugin manager discovers email templates from enabled plugins', function () {
    $templates = $this->pluginManager->getEmailTemplates();

    expect($templates)->toBeArray();
    expect($templates)->toHaveKey('blog-new-comment');
    expect($templates['blog-new-comment']['name'])->toBe('Novo Comentário no Post');
    expect($templates['blog-new-comment']['category'])->toBe('Blog');
    expect($templates['blog-new-comment']['variables'])->toBeArray();
});

test('email template registry includes plugin templates alongside core templates', function () {
    $all = EmailTemplateRegistry::all();

    expect($all)->toHaveKey('global-header');
    expect($all)->toHaveKey('forgot-password');
    expect($all)->toHaveKey('blog-new-comment');

    $blogDef = EmailTemplateRegistry::find('blog-new-comment');
    expect($blogDef)->not->toBeNull();
    expect($blogDef['slug'])->toBe('blog-new-comment');
    expect($blogDef['default_content'])->toContain('Novo Comentário no Post');
});

test('syncEmailTemplates syncs plugin templates into database', function () {
    EmailTemplate::where('slug', 'blog-new-comment')->delete();
    expect(EmailTemplate::where('slug', 'blog-new-comment')->exists())->toBeFalse();

    $this->pluginManager->syncEmailTemplates('blog');

    $record = EmailTemplate::where('slug', 'blog-new-comment')->first();
    expect($record)->not->toBeNull();
    expect($record->name)->toBe('Novo Comentário no Post');
    expect($record->category)->toBe('Blog');
    expect($record->content)->toContain('Novo Comentário no Post');
});

test('syncEmailTemplates preserves customized user content in database', function () {
    $customContent = '<h2>Custom content from user</h2>';
    EmailTemplate::updateOrCreate(
        ['slug' => 'blog-new-comment'],
        [
            'name' => 'Customized Name',
            'category' => 'Blog',
            'content' => $customContent,
        ]
    );

    $this->pluginManager->syncEmailTemplates('blog');

    $record = EmailTemplate::where('slug', 'blog-new-comment')->first();
    expect($record->content)->toBe($customContent);
});

test('email service renders live preview for plugin templates with sample data', function () {
    $html = $this->emailService->renderPreview('blog-new-comment');

    expect($html)->toContain('Novo Comentário no Post');
    expect($html)->toContain('Carlos Silva');
    expect($html)->toContain('Novidades do Ecossistema Laravel 12');
    expect($html)->toContain('Mariana Souza');
});

test('plugins.email_templates hook allows filtering and registering templates programmatically', function () {
    Hook::addFilter('plugins.email_templates', function ($templates) {
        $templates['custom-injected-template'] = [
            'name' => 'Custom Injected Template',
            'slug' => 'custom-injected-template',
            'description' => 'Injected dynamically via Hook filter',
            'category' => 'Custom',
            'default_content' => '<p>Injected content: {{ foo }}</p>',
            'variables' => [
                ['key' => '{{ foo }}', 'label' => 'Foo', 'description' => 'Foo bar variable'],
            ],
            'sample_data' => [
                'foo' => 'Bar value',
            ],
        ];

        return $templates;
    });

    $this->pluginManager->reset();
    $templates = $this->pluginManager->getEmailTemplates();

    expect($templates)->toHaveKey('custom-injected-template');

    $registryDef = EmailTemplateRegistry::find('custom-injected-template');
    expect($registryDef)->not->toBeNull();
    expect($registryDef['name'])->toBe('Custom Injected Template');

    $preview = $this->emailService->renderPreview('custom-injected-template');
    expect($preview)->toContain('Injected content: Bar value');
});

test('resetting a plugin email template restores default content', function () {
    $record = EmailTemplate::updateOrCreate(
        ['slug' => 'blog-new-comment'],
        [
            'name' => 'Modified Name',
            'category' => 'Blog',
            'content' => 'Corrupted or modified content',
        ]
    );

    $this->emailService->resetToDefault($record);
    $record->refresh();

    expect($record->content)->toContain('Novo Comentário no Post');
    expect($record->content)->not->toBe('Corrupted or modified content');
});

test('authorized users can view and edit plugin email templates in dashboard', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('settings.mail');
    $this->actingAs($user);

    $this->pluginManager->syncEmailTemplates('blog');
    $record = EmailTemplate::where('slug', 'blog-new-comment')->firstOrFail();

    $response = $this->get(route('settings.mail.templates.edit', $record->id));
    $response->assertOk();
    $response->assertViewIs('dashboard::pages.settings.mail.edit-template');
    $response->assertViewHas('template');
    $response->assertViewHas('templateVariables');
    $response->assertViewHas('initialPreviewHtml');
    expect($response->viewData('template')->slug)->toBe('blog-new-comment');
});
