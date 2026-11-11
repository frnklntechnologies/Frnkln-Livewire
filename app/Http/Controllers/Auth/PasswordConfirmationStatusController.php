<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PasswordConfirmationStatusController extends Controller
{
    /**
     * Handle the incoming request to check if user password was recently confirmed.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $timeout = (int) config('auth.password_timeout', 10800);
        $confirmed = (time() - (int) $request->session()->get('auth.password_confirmed_at', 0)) < $timeout;

        return response()->json(['confirmed' => $confirmed]);
    }
}
