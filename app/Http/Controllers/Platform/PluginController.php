<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Concerns\LogsAuditEvents;
use App\Http\Controllers\Controller;
use Frnkln\Plugins\Exceptions\PluginException;
use Frnkln\Plugins\PluginManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PluginController extends Controller
{
    use LogsAuditEvents;

    public function __construct(
        protected readonly PluginManager $pluginManager,
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $this->authorize('plugins.view');

        $plugins = collect($this->pluginManager->all());

        $counts = [
            'all' => $plugins->count(),
            'active' => $plugins->where('enabled', true)->count(),
            'inactive' => $plugins->where('enabled', false)->count(),
        ];

        // Search
        if ($request->has('search') && $request->search) {
            $search = strtolower($request->search);
            $plugins = $plugins->filter(function ($plugin) use ($search) {
                return str_contains(strtolower($plugin['manifest']['name']), $search) ||
                       str_contains(strtolower($plugin['manifest']['description'] ?? ''), $search);
            });
        }

        // Filter
        if ($request->has('status') && $request->status !== 'all') {
            if ($request->status === 'active') {
                $plugins = $plugins->where('enabled', true);
            } elseif ($request->status === 'inactive') {
                $plugins = $plugins->where('enabled', false);
            }
        }

        // Enrich plugin metadata (settings_url)
        $plugins = $plugins->map(fn ($plugin) => $this->pluginManager->enrich($plugin));

        // Sort by name
        $plugins = $plugins->sortBy(fn ($p) => $p['manifest']['name']);

        // Pagination
        $page = (int) $request->get('page', 1);
        $perPage = (int) $request->get('per_page', 12);

        $paginatedPlugins = new LengthAwarePaginator(
            $plugins->forPage($page, $perPage)->values(), // Items for current page
            $plugins->count(), // Total items
            $perPage, // Items per page
            $page, // Current page
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('dashboard::pages.plugins.index', [
            'plugins' => $paginatedPlugins,
            'counts' => $counts,
            'filters' => $request->only(['search', 'status', 'per_page']),
        ]);
    }

    public function toggle(Request $request): RedirectResponse
    {
        $this->authorize('plugins.manage');

        $request->validate([
            'id' => 'required|string',
            'enable' => 'required|boolean',
        ]);

        $id = (string) $request->input('id');
        $enable = (bool) $request->input('enable');

        try {
            if ($enable) {
                $this->pluginManager->enableOrFail($id);
                $message = __('platform.flash_plugin_enabled');
            } else {
                $this->pluginManager->disableOrFail($id);
                $message = __('platform.flash_plugin_disabled');
            }
            $success = true;
        } catch (PluginException $e) {
            $success = false;
            $message = $e->getMessage();
        }

        if ($success) {
            $this->auditLog(
                $enable ? 'plugin_enabled' : 'plugin_disabled',
                ['plugin_id' => $id]
            );
        }

        return back()->with($success ? 'success' : 'error', $message);
    }

    public function destroy(string $id): RedirectResponse
    {
        $this->authorize('plugins.uninstall');

        abort_if(! preg_match('/^[a-z0-9][a-z0-9\-]*$/', $id), 404);

        try {
            $this->pluginManager->deleteOrFail($id);
            $success = true;
            $message = __('platform.flash_plugin_deleted');
        } catch (PluginException $e) {
            $success = false;
            $message = $e->getMessage();
        }

        if ($success) {
            $this->auditLog('plugin_uninstalled', oldValues: ['plugin_id' => $id]);
        }

        return redirect()->route('plugins.index')->with(
            $success ? 'success' : 'error',
            $message
        );
    }

    public function screenshot(string $id): BinaryFileResponse
    {
        $this->authorize('plugins.view');

        $plugin = $this->pluginManager->get($id);

        if (! $plugin) {
            abort(404);
        }

        // Resolve the real path and confirm it stays inside the plugin directory
        $path = $plugin['path'].'/screenshot.png';
        $realPath = realpath($path);
        $realPluginPath = realpath($plugin['path']);

        if ($realPath === false || $realPluginPath === false || ! str_starts_with($realPath, $realPluginPath.DIRECTORY_SEPARATOR)) {
            abort(404);
        }

        return response()->file($realPath, ['Content-Type' => 'image/png']);
    }
}
