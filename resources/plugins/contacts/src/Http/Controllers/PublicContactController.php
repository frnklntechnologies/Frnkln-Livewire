<?php

namespace Plugins\Contacts\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Plugins\Contacts\Http\Requests\SubmitContactRequest;
use Plugins\Contacts\Services\ContactService;

class PublicContactController extends Controller
{
    public function __construct(
        protected ContactService $contactService
    ) {}

    /**
     * Handle public contact form submission.
     */
    public function submit(SubmitContactRequest $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();
        unset($validated['_hp_contact_check']);

        $contact = $this->contactService->createSubmission(
            $validated,
            $request->ip(),
            $request->userAgent()
        );

        $successMessage = Setting::getValue('contacts.success_message')
            ?: __('contacts::contacts.messages.submitted_successfully');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $successMessage,
                'contact_id' => $contact->uuid ?: $contact->id,
            ]);
        }

        return back()->with('success', $successMessage);
    }
}
