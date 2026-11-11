<?php

namespace App\Auth\Actions\Auth;

use App\Services\CaptchaService;
use Closure;
use Illuminate\Http\Request;

class CaptchaValidation
{
    public function __construct(protected CaptchaService $captchaService) {}

    public function handle(Request $request, Closure $next): mixed
    {
        $this->captchaService->ensureValid($request, 'captcha.enable_login');

        return $next($request);
    }
}
