<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Honors the `<x-save-button>` choice sent as `_after_save`: `stay` keeps the user on the
 * record's edit page and `exit` returns to the listing. Requests without the field keep the
 * controller's previous behavior through `$staysByDefault`.
 */
trait RedirectsAfterSave
{
    public const AFTER_SAVE_STAY = 'stay';

    public const AFTER_SAVE_EXIT = 'exit';

    protected function redirectAfterSave(Request $request, string $indexUrl, string $editUrl, bool $staysByDefault = false): RedirectResponse
    {
        return redirect()->to($this->staysAfterSave($request, $staysByDefault) ? $editUrl : $indexUrl);
    }

    protected function staysAfterSave(Request $request, bool $staysByDefault = false): bool
    {
        return match ($request->input('_after_save')) {
            self::AFTER_SAVE_STAY => true,
            self::AFTER_SAVE_EXIT => false,
            default => $staysByDefault,
        };
    }
}
