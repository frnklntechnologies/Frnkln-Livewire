<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Language of the dashboard (language switcher of the panel, including its sign-in screens).
 * Panel-only: the public site and its themes have no language switcher.
 */
class LocaleController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', Rule::in(array_keys((array) config('frnkln.locales', [])))],
        ]);

        $request->session()->put('locale', $validated['locale']);

        return redirect()->back();
    }
}
