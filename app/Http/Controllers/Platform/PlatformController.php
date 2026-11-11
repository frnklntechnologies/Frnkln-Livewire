<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PlatformController extends Controller
{
    /**
     * Display the platform administration hub.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $platformPermissions = [
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',
            'roles.view',
            'roles.create',
            'roles.edit',
            'roles.delete',
            'audit_logs.view',
            'audit_logs.manage',
            'maintenance.manage',
            'cronjob.manage',
            'cleanup.manage',
        ];

        $hasAccess = $user->hasAnyRole(['Super Admin', 'Admin'])
            || $user->hasAnyPermission($platformPermissions)
            || $user->getAllPermissions()->contains(fn ($p) => str_starts_with($p->name, 'users.')
                || str_starts_with($p->name, 'roles.')
                || str_starts_with($p->name, 'audit_logs.')
                || str_starts_with($p->name, 'maintenance.')
                || str_starts_with($p->name, 'cronjob.')
                || str_starts_with($p->name, 'cleanup.')
                || str_starts_with($p->name, 'platform.'));

        abort_if(! $hasAccess, 403);

        return view('dashboard::pages.platform.index');
    }
}
