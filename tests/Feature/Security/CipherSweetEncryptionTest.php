<?php

use App\Http\Requests\EditLockRequest;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Plugins\Contacts\Models\Contact;
use Spatie\Permission\Models\Role;

test('user sensitive fields are stored with proper hashing and casting', function () {
    $user = User::create([
        'name' => 'Dr. Carlos Eduardo',
        'email' => 'carlos.eduardo@empresa.com.br',
        'phone' => '(11) 98765-4321',
        'password' => 'secret123456',
        'bio' => 'Engenheiro de Software e DPO',
        'birthday' => '1990-05-15',
    ]);

    // Password must remain hashed
    expect(Hash::check('secret123456', $user->password))->toBeTrue();
    expect($user->password)->not->toBe('secret123456');

    // Attributes are returned cleanly
    expect($user->name)->toBe('Dr. Carlos Eduardo');
    expect($user->email)->toBe('carlos.eduardo@empresa.com.br');
    expect($user->phone)->toBe('(11) 98765-4321');
    expect($user->bio)->toBe('Engenheiro de Software e DPO');

    // Querying finds the record
    $foundByEmail = User::where('email', 'carlos.eduardo@empresa.com.br')->first();
    expect($foundByEmail)->not->toBeNull();
    expect($foundByEmail->id)->toBe($user->id);
});

test('unique rule validates email uniqueness', function () {
    User::create([
        'name' => 'Maria Silva',
        'email' => 'maria.silva@exemplo.com',
        'password' => 'secret123456',
    ]);

    // Duplicate email fails validation
    $validatorFail = Validator::make([
        'email' => 'maria.silva@exemplo.com',
    ], [
        'email' => [Rule::unique(User::class, 'email')],
    ]);
    expect($validatorFail->fails())->toBeTrue();

    // Different email passes
    $validatorPass = Validator::make([
        'email' => 'outro.email@exemplo.com',
    ], [
        'email' => [Rule::unique(User::class, 'email')],
    ]);
    expect($validatorPass->passes())->toBeTrue();
});

test('social account tokens use native encryption and accounts are queryable', function () {
    $user = User::factory()->create();

    $account = SocialAccount::create([
        'user_id' => $user->id,
        'provider_name' => 'google',
        'provider_id' => 'oauth-google-987654321',
        'token' => 'access-token-xyz',
    ]);

    expect($account->provider_id)->toBe('oauth-google-987654321');
    expect($account->token)->toBe('access-token-xyz');

    // Raw database token must be encrypted (not plaintext)
    $rawToken = DB::table('social_accounts')->where('id', $account->id)->value('token');
    expect($rawToken)->not->toBe('access-token-xyz');

    $found = SocialAccount::where('provider_name', 'google')
        ->where('provider_id', 'oauth-google-987654321')
        ->first();

    expect($found)->not->toBeNull();
    expect($found->id)->toBe($account->id);
});

test('contact confidential content uses native encrypted cast', function () {
    $contact = Contact::create([
        'name' => 'Ana Clara',
        'email' => 'ana.clara@contato.com',
        'phone' => '(21) 91234-5678',
        'address' => 'Av. Paulista, 1000 - São Paulo, SP',
        'subject' => 'Dúvida LGPD',
        'content' => 'Mensagem com dados confidenciais',
        'status' => 'new',
    ]);

    expect($contact->name)->toBe('Ana Clara');
    expect($contact->email)->toBe('ana.clara@contato.com');
    expect($contact->content)->toBe('Mensagem com dados confidenciais');

    // Raw database content must be encrypted
    $rawContent = DB::table('contacts')->where('id', $contact->id)->value('content');
    expect($rawContent)->not->toBe('Mensagem com dados confidenciais');

    $foundByEmail = Contact::where('email', 'ana.clara@contato.com')->first();
    expect($foundByEmail)->not->toBeNull();
    expect($foundByEmail->id)->toBe($contact->id);
});

test('super admin cannot self-delete account through profile destroy', function () {
    Role::findOrCreate('Super Admin');
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole('Super Admin');

    $response = $this->actingAs($superAdmin)
        ->from('/settings/profile')
        ->delete(route('profile.destroy'), [
            'password' => 'password',
        ]);

    $response->assertRedirect('/settings/profile');
    $response->assertSessionHas('error');
    expect(User::find($superAdmin->id))->not->toBeNull();
});

test('edit lock request denies unmapped types for non-admin users', function () {
    $user = User::factory()->create();

    $request = EditLockRequest::create('/api/edit-lock', 'POST', [
        'type' => 'malicious_unknown_type',
        'id' => '123',
    ]);
    $request->setUserResolver(fn () => $user);

    expect($request->authorize())->toBeFalse();
});
