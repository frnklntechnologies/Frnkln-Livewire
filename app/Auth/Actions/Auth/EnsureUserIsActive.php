<?php

namespace App\Auth\Actions\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Fortify;

class EnsureUserIsActive
{
    public function handle(Request $request, $next)
    {
        $user = User::where('email', (string) $request->email)->first();

        if ($user && ! $user->is_active) {
            throw ValidationException::withMessages([
                Fortify::username() => ['This account is inactive. Please contact authentication support.'],
            ]);
        }

        return $next($request);
    }
}
