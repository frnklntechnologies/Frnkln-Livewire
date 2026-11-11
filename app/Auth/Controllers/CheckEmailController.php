<?php

namespace App\Auth\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Registration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CheckEmailController extends Controller
{
    /**
     * Check if email is valid and available for new registration.
     */
    public function __invoke(Request $request): JsonResponse
    {
        // Only the sign-up form needs this; while sign-up is closed it would just enumerate accounts.
        abort_unless(Registration::isOpen(), 404);

        $validator = Validator::make($request->all(), [
            'email' => ['required', 'string', 'email:rfc', 'max:255', Rule::unique(User::class, 'email')],
        ], [
            'email.required' => 'O e-mail é obrigatório.',
            'email.email' => 'Informe um e-mail válido.',
            'email.unique' => 'Este e-mail já está cadastrado em nossa plataforma.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'available' => false,
                'message' => $validator->errors()->first('email'),
            ], 422);
        }

        return response()->json([
            'available' => true,
        ]);
    }
}
