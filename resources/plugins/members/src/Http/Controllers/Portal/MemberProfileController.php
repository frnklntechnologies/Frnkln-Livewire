<?php

namespace Plugins\Members\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Plugins\Members\Http\Controllers\Concerns\ProvidesThemeContext;
use Plugins\Members\Http\Requests\MemberPasswordUpdateRequest;
use Plugins\Members\Http\Requests\MemberProfileUpdateRequest;
use Plugins\Members\Models\Member;

class MemberProfileController extends Controller
{
    use ProvidesThemeContext;

    /**
     * Display the member profile settings page.
     */
    public function edit(Request $request): View
    {
        /** @var Member $member */
        $member = Auth::guard('member')->user();

        return view($this->memberView('portal.profile'), [
            'member' => [
                'id' => $member->id,
                'uuid' => $member->uuid,
                'name' => $member->name,
                'email' => $member->email,
                'phone' => $member->phone,
                'avatar' => $member->avatar,
                'bio' => $member->bio,
                'birthday' => $member->birthday ? $member->birthday->format('Y-m-d') : null,
                'is_active' => (bool) $member->is_active,
                'created_at' => $member->created_at?->toISOString(),
                'last_login_at' => $member->last_login_at?->toISOString(),
            ],
            ...$this->getThemeContext(),
        ]);
    }

    /**
     * Update the member's profile information.
     */
    public function update(MemberProfileUpdateRequest $request): RedirectResponse
    {
        /** @var Member $member */
        $member = Auth::guard('member')->user();

        $oldValues = $member->only(['name', 'email', 'phone', 'avatar', 'bio', 'birthday']);
        $member->fill($request->validated());

        // A new address has not been verified yet.
        if ($member->isDirty('email')) {
            $member->email_verified_at = null;
        }

        $member->save();

        try {
            AuditLog::create([
                'user_id' => null,
                'event' => 'member.updated',
                'auditable_type' => Member::class,
                'auditable_id' => $member->id,
                'url' => $request->fullUrl(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'old_values' => $oldValues,
                'new_values' => $member->only(['name', 'email', 'phone', 'avatar', 'bio', 'birthday']),
            ]);
        } catch (\Throwable) {
            // Failsafe
        }

        return back()->with('success', __('members::members.portal.profile_updated'));
    }

    /**
     * Update the member's password.
     */
    public function updatePassword(MemberPasswordUpdateRequest $request): RedirectResponse
    {
        /** @var Member $member */
        $member = Auth::guard('member')->user();

        $member->update([
            'password' => Hash::make($request->input('password')),
        ]);

        try {
            AuditLog::create([
                'user_id' => null,
                'event' => 'member.password_updated',
                'auditable_type' => Member::class,
                'auditable_id' => $member->id,
                'url' => $request->fullUrl(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        } catch (\Throwable) {
            // Failsafe
        }

        return back()->with('success', __('members::members.portal.password_updated'));
    }
}
