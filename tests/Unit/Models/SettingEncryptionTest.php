<?php

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('media storage secrets are encrypted at rest', function (string $key) {
    expect(Setting::isSensitiveKey($key))->toBeTrue();

    Setting::setValue($key, 'plain-secret');

    expect(DB::table('settings')->where('key', $key)->value('value'))->not->toBe('plain-secret')
        ->and(Setting::getValue($key))->toBe('plain-secret');
})->with(['media.s3_secret', 'media.wasabi_secret', 'media.r2_secret', 'media.do_spaces_secret', 'media.bunny_secret']);

test('group returns decrypted values for a prefix only', function () {
    Setting::setValue('media.s3_secret', 'plain-secret');
    Setting::setValue('media.driver', 's3');
    Setting::setValue('blog.posts_per_page', '10');

    $group = Setting::group('media');

    expect($group->all())->toMatchArray([
        'media.s3_secret' => 'plain-secret',
        'media.driver' => 's3',
    ])->and($group->has('blog.posts_per_page'))->toBeFalse();
});

test('legacy plaintext secrets are still readable', function () {
    DB::table('settings')->insert(['key' => 'media.r2_secret', 'value' => 'legacy-plain', 'created_at' => now(), 'updated_at' => now()]);
    Setting::clearRuntimeCache();

    expect(Setting::getValue('media.r2_secret'))->toBe('legacy-plain')
        ->and(Setting::group('media')->get('media.r2_secret'))->toBe('legacy-plain');
});
