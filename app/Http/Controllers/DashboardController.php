<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    public function __construct(
        protected DashboardService $dashboard,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $canCustomize = $user ? $user->can('settings.dashboard_customize') : false;

        return view('dashboard::pages.dashboard', [
            'pluginCards' => $this->dashboard->getLayout($user),
            'pluginData' => $this->dashboard->pluginData($user),
            'canCustomize' => $canCustomize,
        ]);
    }

    public function updateLayout(Request $request): RedirectResponse
    {
        Gate::authorize('settings.dashboard_customize');

        $user = $request->user();

        $validated = $request->validate([
            'layout' => 'required|array',
            'layout.*.id' => 'required|string',
            'layout.*.visible' => 'boolean',
            'layout.*.size' => 'required|string|in:12,8,6,4',
            'layout.*.order' => 'required|integer',
            'layout.*.internal_cards' => 'nullable|array',
            'layout.*.internal_cards.*.id' => 'required|string',
            'layout.*.internal_cards.*.visible' => 'boolean',
            'layout.*.internal_cards.*.size' => 'nullable|string|in:12,8,6,4',
            'layout.*.internal_cards.*.order' => 'required|integer',
        ]);

        $this->dashboard->saveLayout($user, $validated['layout']);

        return back()->with('success', __('dashboard.customizer.saved_success'));
    }

    public function resetLayout(Request $request): RedirectResponse
    {
        Gate::authorize('settings.dashboard_customize');

        $user = $request->user();

        $this->dashboard->resetLayout($user);

        return back()->with('success', __('dashboard.customizer.reset_success'));
    }
}
