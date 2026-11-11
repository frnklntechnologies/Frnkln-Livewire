<?php

namespace App\Http\Controllers;

use App\Http\Requests\EditLockRequest;
use Frnkln\Support\Locks\EditLockManager;
use Illuminate\Http\JsonResponse;

class EditLockController extends Controller
{
    public function __construct(
        protected EditLockManager $lockManager
    ) {}

    /**
     * Heartbeat / Acquire endpoint to keep the edit lock active.
     */
    public function heartbeat(EditLockRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $result = $this->lockManager->refresh(
            $validated['type'],
            $validated['id'],
            $request->user()
        );

        return response()->json($result);
    }

    /**
     * Release endpoint called when the user leaves or closes the edit form.
     */
    public function release(EditLockRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $released = $this->lockManager->release(
            $validated['type'],
            $validated['id'],
            $request->user()
        );

        return response()->json(['released' => $released]);
    }

    /**
     * Take over an edit lock held by another user.
     */
    public function takeover(EditLockRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $result = $this->lockManager->forceTakeover(
            $validated['type'],
            $validated['id'],
            $request->user()
        );

        return response()->json($result);
    }
}
