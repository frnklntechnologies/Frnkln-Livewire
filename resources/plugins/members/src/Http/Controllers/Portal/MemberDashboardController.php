<?php

namespace Plugins\Members\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Plugins\Members\Http\Controllers\Concerns\ProvidesThemeContext;
use Plugins\Members\Models\Member;

class MemberDashboardController extends Controller
{
    use ProvidesThemeContext;

    /**
     * Display the member portal dashboard.
     */
    public function index(Request $request): View
    {
        /** @var Member $member */
        $member = Auth::guard('member')->user();

        return view($this->memberView('portal.dashboard'), [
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
                'last_login_ip' => $member->last_login_ip,
            ],
            ...$this->getThemeContext(),
        ]);
    }
}
