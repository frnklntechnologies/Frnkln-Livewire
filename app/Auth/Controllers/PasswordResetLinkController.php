<?php

namespace App\Auth\Controllers;

use App\Services\CaptchaService;
use Illuminate\Contracts\Support\Responsable;
use Laravel\Fortify\Http\Controllers\PasswordResetLinkController as BaseController;
use Laravel\Fortify\Http\Requests\SendPasswordResetLinkRequest;

/**
 * Enforces the "captcha on forgot password" setting before Fortify sends the reset link.
 * Bound over Fortify's controller in FortifyServiceProvider.
 */
class PasswordResetLinkController extends BaseController
{
    public function store(SendPasswordResetLinkRequest $request): Responsable
    {
        app(CaptchaService::class)->ensureValid($request, 'captcha.enable_forgot_password');

        return parent::store($request);
    }
}
