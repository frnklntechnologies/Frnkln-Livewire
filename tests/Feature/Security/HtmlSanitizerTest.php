<?php

use App\Models\Page;
use App\Models\User;
use App\Services\HtmlSanitizerService;
use App\Services\PageRendererService;
use Plugins\Blog\Models\Post;
use Plugins\Contacts\Models\Contact;
use Plugins\Contacts\Models\ContactMessage;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $this->sanitizer = app(HtmlSanitizerService::class);
});

test('attack payloads are neutralized', function (string $payload, array $forbidden) {
    $clean = strtolower($this->sanitizer->sanitize($payload));

    foreach ($forbidden as $needle) {
        expect($clean)->not->toContain($needle);
    }
})->with([
    'script tag' => ['<p>ok</p><script>alert(1)</script>', ['<script', 'alert(1)']],
    'event handler' => ['<img src=x onerror="alert(1)">', ['onerror', 'alert']],
    // Browsers read this as src="x/onerror=alert(1)", an image path, not an event handler.
    'event handler with slash' => ['<img/src=x/onerror=alert(1)>', [' onerror=', '<script']],
    'javascript url' => ['<a href="javascript:alert(1)">x</a>', ['javascript:']],
    'javascript url with entity' => ['<a href="JaVaScRiPt&#58;alert(1)">x</a>', ['javascript', 'alert']],
    'data url' => ['<a href="data:text/html,<script>alert(1)</script>">x</a>', ['data:', '<script']],
    'iframe' => ['<iframe src="https://evil.test"></iframe>', ['<iframe', 'evil.test']],
    'form' => ['<form action="https://evil.test"><input name="password"></form>', ['<form', '<input']],
    'svg onload' => ['<svg onload="alert(1)"><circle/></svg>', ['<svg', 'onload']],
    'object and embed' => ['<object data="x.swf"></object><embed src="x.swf">', ['<object', '<embed']],
    'meta refresh' => ['<meta http-equiv="refresh" content="0;url=https://evil.test">', ['<meta', 'refresh']],
    'base tag' => ['<base href="https://evil.test/">', ['<base']],
    'style url' => ['<p style="background:url(javascript:alert(1))">x</p>', ['style', 'javascript']],
    'style overlay' => ['<p style="position:fixed;top:0;left:0;width:100%;height:100%">x</p>', ['position', 'style']],
    'nested tag split' => ['<<script>script>alert(1)<</script>/script>', ['<script>']],
]);

test('editor output is kept intact', function (string $html) {
    expect($this->sanitizer->sanitize($html))->toBe($html);
})->with([
    'headings and lists' => ['<h2>Título</h2><ul><li>Um</li><li><strong>Dois</strong></li></ul>'],
    'table' => ['<table><tbody><tr><th colspan="2">H</th></tr><tr><td>a</td><td>b</td></tr></tbody></table>'],
    'alignment and colors' => ['<p style="text-align: center">x</p><span style="color: #ff0000">y</span><mark style="background-color: #ffff00">z</mark>'],
    'quote and rule' => ['<blockquote>citação</blockquote><hr />'],
]);

test('links get rel noopener and keep safe urls', function () {
    $clean = $this->sanitizer->sanitize('<a href="https://ok.test/a" target="_blank">x</a><a href="/interna">y</a><a href="mailto:a@b.test">z</a>');

    expect($clean)
        ->toContain('href="https://ok.test/a"')
        ->toContain('href="/interna"')
        ->toContain('href="mailto:a&#64;b.test"')
        ->toContain('rel="noopener noreferrer"');
});

test('shortcodes survive sanitizing so they can be expanded afterwards', function () {
    expect($this->sanitizer->sanitize('<p>[slider key="home" n=3]</p><div class="ui-block-embed ck-ui-block">[contact_form]</div>'))
        ->toContain('[slider key="home" n=3]')
        ->toContain('[contact_form]');
});

test('empty and null input yield an empty string', function () {
    expect($this->sanitizer->sanitize(null))->toBe('')
        ->and($this->sanitizer->sanitize('   '))->toBe('');
});

test('pages and posts are sanitized when saved, by any write path', function () {
    $page = Page::create(['title' => 'P', 'slug' => 'p', 'template' => 'default', 'status' => 'published', 'content' => '<p>ok</p><script>alert(1)</script><img src=x onerror=alert(1)>']);
    $post = Post::create(['title' => 'T', 'slug' => 't', 'status' => 'published', 'author_id' => User::factory()->create()->id, 'content' => '<p>ok</p><iframe src="https://evil.test"></iframe>']);

    expect($page->fresh()->content)->toContain('<p>ok</p>')->not->toContain('script')->not->toContain('onerror')
        ->and($post->fresh()->content)->toContain('<p>ok</p>')->not->toContain('iframe');

    $page->update(['content' => '<a href="javascript:alert(1)">x</a>']);
    expect($page->fresh()->content)->not->toContain('javascript');
});

test('the contact thread renders stored messages sanitized, including legacy rows', function () {
    $user = User::factory()->create();
    Permission::firstOrCreate(['name' => 'contacts.view', 'guard_name' => 'web']);
    $user->givePermissionTo('contacts.view');

    $contact = Contact::create(['name' => 'C', 'email' => 'c@t.test', 'subject' => 'S', 'content' => 'Oi', 'status' => 'new', 'is_read' => false]);
    // Written straight to the table to mimic content stored before sanitizing existed.
    ContactMessage::query()->insert([
        'contact_id' => $contact->id, 'type' => ContactMessage::TYPE_EMAIL_REPLY, 'sender_type' => 'user',
        'user_id' => $user->id, 'content' => '<p>Olá</p><img src=x onerror="alert(1)"><script>alert(2)</script>',
        'delivery_status' => 'sent', 'created_at' => now(), 'updated_at' => now(),
    ]);

    $html = $this->actingAs($user)->get(route('contacts.show', $contact))->assertOk()->getContent();

    expect($html)->toContain('<p>Olá</p>')->not->toContain('onerror')->not->toContain('alert(2)');
});

test('builder html blocks are sanitized when rendered', function () {
    $html = app(PageRendererService::class)->renderBlock([
        'type' => 'core/html',
        'props' => ['code' => '<div>ok</div><script>alert(1)</script><img src=x onerror=alert(1)>'],
    ]);

    expect($html)->toContain('<div>ok</div>')->not->toContain('<script')->not->toContain('onerror');
});

test('video embed placeholders from the editor become an allow-listed player iframe', function (string $provider, string $id, string $expectedSrc) {
    $html = app(HtmlSanitizerService::class)->sanitize(
        '<p>a</p><div class="video-embed" data-video-provider="'.$provider.'" data-video-id="'.$id.'"><iframe src="https://evil.test"></iframe></div>'
    );

    expect($html)->toContain('<iframe src="'.$expectedSrc.'"')->not->toContain('evil.test');
})->with([
    'youtube' => ['youtube', 'dQw4w9WgXcQ', 'https://www.youtube.com/embed/dQw4w9WgXcQ'],
    'vimeo' => ['vimeo', '76979871', 'https://player.vimeo.com/video/76979871'],
    'dailymotion' => ['dailymotion', 'x8abc12', 'https://www.dailymotion.com/embed/video/x8abc12'],
]);

test('video embeds with an unknown provider or malformed id are dropped', function (string $provider, string $id) {
    $html = app(HtmlSanitizerService::class)->sanitize(
        '<p>ok</p><div data-video-provider="'.$provider.'" data-video-id="'.$id.'"></div>'
    );

    expect($html)->toContain('<p>ok</p>')->not->toContain('<iframe')->not->toContain('data-video');
})->with([
    'unknown provider' => ['evil', 'abcdefgh'],
    'injected id' => ['youtube', 'abc"onload="x'],
    'non numeric vimeo id' => ['vimeo', 'abcdefgh'],
]);

test('video embed sanitizing is idempotent', function () {
    $service = app(HtmlSanitizerService::class);
    $once = $service->sanitize('<div data-video-provider="youtube" data-video-id="dQw4w9WgXcQ"></div>');

    expect($service->sanitize($once))->toBe($once);
});
