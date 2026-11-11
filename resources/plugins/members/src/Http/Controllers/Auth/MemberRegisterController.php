<?php

namespace Plugins\Members\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Plugins\Members\Http\Controllers\Concerns\ProvidesThemeContext;
use Plugins\Members\Http\Requests\MemberRegisterRequest;
use Plugins\Members\Models\Member;

class MemberRegisterController extends Controller
{
    use ProvidesThemeContext;

    /**
     * Display the member registration view.
     */
    public function create(): View|RedirectResponse
    {
        $allowRegistration = filter_var(Setting::getValue('members.allow_registration', true), FILTER_VALIDATE_BOOLEAN);

        if (! $allowRegistration) {
            return redirect()->route('member.login')->with('error', 'O cadastro de novos membros está temporariamente desabilitado.');
        }

        return view($this->memberView('auth.register'), [
            ...$this->getThemeContext(),
        ]);
    }

    /**
     * Handle an incoming registration request.
     */
    public function store(MemberRegisterRequest $request): RedirectResponse
    {
        $allowRegistration = filter_var(Setting::getValue('members.allow_registration', true), FILTER_VALIDATE_BOOLEAN);

        if (! $allowRegistration) {
            return redirect()->route('member.login')->with('error', 'O cadastro de novos membros está desabilitado.');
        }

        $defaultActive = filter_var(Setting::getValue('members.default_active', true), FILTER_VALIDATE_BOOLEAN);

        $member = Member::create([
            'name' => $request->input('name'),
            'email' => $request->input('email'),
            'password' => $request->input('password'),
            'phone' => $request->input('phone'),
            'is_active' => $defaultActive,
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        if (! $member->is_active) {
            return redirect()->route('member.login')->with('info', 'Cadastro realizado com sucesso! Sua conta passará por aprovação.');
        }

        Auth::guard('member')->login($member);
        $request->session()->regenerate();

        try {
            AuditLog::create([
                'user_id' => null,
                'event' => 'member.registered',
                'auditable_type' => Member::class,
                'auditable_id' => $member->id,
                'url' => $request->fullUrl(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'new_values' => [
                    'email' => $member->email,
                    'name' => $member->name,
                ],
            ]);
        } catch (\Throwable) {
            // Failsafe
        }

        return redirect()->route('member.account')->with('success', __('members::members.auth.account_created'));
    }
}
