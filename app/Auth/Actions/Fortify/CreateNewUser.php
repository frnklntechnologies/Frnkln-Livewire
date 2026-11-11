<?php

namespace App\Auth\Actions\Fortify;

use App\Models\User;
use App\Services\CaptchaService;
use App\Support\Concerns\PasswordValidationRules;
use App\Support\Concerns\ProfileValidationRules;
use App\Support\Registration;
use Frnkln\Plugins\Facades\Hook;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Spatie\Permission\Models\Role;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /** Roles that self sign-up must never grant. */
    public const ADMIN_ROLES = ['Super Admin', 'Admin'];

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        // The register view is hidden when closed; also refuse direct POSTs.
        abort_unless(Registration::isOpen(), 404);

        app(CaptchaService::class)->ensureValid(request(), 'captcha.enable_register');

        $rules = Hook::filter('auth.register.rules', [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'phone' => ['required', 'string', 'max:50'],
        ]);

        Validator::make($input, $rules)->validate();

        // 1. Create the User
        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'phone' => $input['phone'],
            'password' => $input['password'],
        ]);

        // 2. Assign default owner role to the user (never an administrative role, even if marked as default)
        $ownerRole = Role::whereNotIn('name', self::ADMIN_ROLES)->where(function ($query) {
            $query->where('is_default', true)->orWhereIn('name', ['Proprietário', 'Owner']);
        })->orderByDesc('is_default')->first();
        if ($ownerRole) {
            $user->assignRole($ownerRole);
        }

        // 3. Emit hook for plugins
        Hook::action('user.registered', $user, $input);

        return $user;
    }
}
