<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\SettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SmartTableSettingsController extends Controller
{
    public function __construct(
        protected SettingsService $settings
    ) {}

    public function edit(): View
    {
        Gate::authorize('settings.general');

        return view('dashboard::pages.settings.smart-tables', [
            'settings' => [
                'pagination_type' => (string) $this->settings->get('tables.pagination_type', 'simple'),
                'show_column_visibility' => filter_var($this->settings->get('tables.show_column_visibility', true), FILTER_VALIDATE_BOOLEAN),
                'show_export_button' => filter_var($this->settings->get('tables.show_export_button', true), FILTER_VALIDATE_BOOLEAN),
                'enable_edit_lock' => filter_var($this->settings->get('tables.enable_edit_lock', true), FILTER_VALIDATE_BOOLEAN),
            ],
            'paginationTypes' => [
                ['value' => 'simple', 'label' => 'settings.pagination_simple'],
                ['value' => 'numbers', 'label' => 'settings.pagination_numbers'],
                ['value' => 'compact', 'label' => 'settings.pagination_compact'],
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('settings.general');

        $validated = $request->validate([
            'pagination_type' => 'required|string|in:simple,numbers,compact',
            'show_column_visibility' => 'required|boolean',
            'show_export_button' => 'required|boolean',
            'enable_edit_lock' => 'nullable|boolean',
        ]);

        $fields = [
            'pagination_type' => $validated['pagination_type'],
            'show_column_visibility' => $validated['show_column_visibility'],
            'show_export_button' => $validated['show_export_button'],
        ];

        if (array_key_exists('enable_edit_lock', $validated)) {
            $fields['enable_edit_lock'] = $validated['enable_edit_lock'] ?? true;
        }

        foreach ($fields as $key => $value) {
            Setting::setValue("tables.{$key}", $value);
        }

        Setting::clearRuntimeCache();

        return back()->with('success', __('settings.flash_smart_tables_updated'));
    }
}
