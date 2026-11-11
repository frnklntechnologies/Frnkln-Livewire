<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Page;
use Frnkln\Support\Locks\EditLockManager;

trait HasPageEditLock
{
    /**
     * Abort with 423 (for JSON) or redirect back with error flash (for web forms)
     * if the page has an active edit lock held by another user.
     */
    protected function ensureNotLocked(Page $page, mixed $user): void
    {
        $lockManager = app(EditLockManager::class);
        $id = $page->uuid ?: $page->id;

        $lock = $lockManager->check('pages', $id, $user)
            ?: $lockManager->check('page', $id, $user);

        if ($lock && ! ($lock['is_current_user'] ?? false)) {
            $message = __('pages.locked_by_user', [
                'user' => $lock['user_name'] ?? 'outro usuário',
            ]);

            if (request()->expectsJson() || ! request()->route()) {
                abort(423, $message);
            }

            abort(redirect()->back()->with('error', $message)->withInput());
        }
    }
}
