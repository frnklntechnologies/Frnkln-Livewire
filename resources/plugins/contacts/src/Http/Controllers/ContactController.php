<?php

namespace Plugins\Contacts\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Plugins\Contacts\Http\Requests\PrivateNoteRequest;
use Plugins\Contacts\Http\Requests\ReplyContactRequest;
use Plugins\Contacts\Models\Contact;
use Plugins\Contacts\Services\ContactService;
use Plugins\Contacts\Tables\ContactsTable;

class ContactController extends Controller
{
    public function __construct(
        protected ContactService $contactService
    ) {}

    /**
     * Get unread count and latest contacts for header popover.
     */
    public function unread(Request $request): JsonResponse
    {
        Gate::authorize('contacts.view');

        $unreadCount = Contact::unread()->count();
        $recent = Contact::latest('created_at')
            ->take(7)
            ->get(['id', 'uuid', 'name', 'email', 'subject', 'content', 'status', 'is_read', 'created_at']);

        return response()->json([
            'unread_count' => $unreadCount,
            'recent' => $recent,
        ]);
    }

    /**
     * Mark an individual contact as read.
     */
    public function markAsRead(Request $request, Contact $contact): JsonResponse|RedirectResponse
    {
        Gate::authorize('contacts.update');

        $contact->update(['is_read' => true]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'unread_count' => Contact::unread()->count(),
            ]);
        }

        return back();
    }

    /**
     * Mark all contacts as read.
     */
    public function markAllRead(Request $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('contacts.update');

        Contact::unread()->update(['is_read' => true]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'unread_count' => 0,
            ]);
        }

        return back();
    }

    /**
     * Display a listing of contacts.
     */
    public function index(Request $request): View
    {
        Gate::authorize('contacts.view');

        $stats = [
            'total' => Contact::count(),
            'unread' => Contact::unread()->count(),
            'new' => Contact::where('status', 'new')->count(),
            'in_progress' => Contact::where('status', 'in_progress')->count(),
            'replied' => Contact::where('status', 'replied')->count(),
            'archived' => Contact::where('status', 'archived')->count(),
        ];

        return view('contacts::index', [
            'table' => (new ContactsTable($request))->toArray(),
            'stats' => $stats,
        ]);
    }

    /**
     * Display a specific contact and its conversation history.
     */
    public function show(Contact $contact): View
    {
        Gate::authorize('contacts.view');

        // Mark as read when an administrator opens it
        if (! $contact->is_read) {
            $contact->update(['is_read' => true]);
        }

        $contact->load([
            'messages.author:id,name,email,avatar',
            'responder:id,name,email,avatar',
        ]);

        return view('contacts::show', [
            'contact' => $contact,
        ]);
    }

    /**
     * Send an email reply to the contact.
     */
    public function reply(ReplyContactRequest $request, Contact $contact): RedirectResponse
    {
        Gate::authorize('contacts.reply');

        $validated = $request->validated();
        $this->contactService->sendReply($contact, $request->user(), $validated['content']);

        return back()->with('success', __('contacts::contacts.messages.reply_sent'));
    }

    /**
     * Add a private internal note to the contact.
     */
    public function addNote(PrivateNoteRequest $request, Contact $contact): RedirectResponse
    {
        Gate::authorize('contacts.private_notes');

        $validated = $request->validated();
        $this->contactService->addPrivateNote($contact, $request->user(), $validated['content']);

        return back()->with('success', __('contacts::contacts.messages.note_added'));
    }

    /**
     * Update the contact's status.
     */
    public function updateStatus(Request $request, Contact $contact): RedirectResponse
    {
        Gate::authorize('contacts.update');

        $validated = $request->validate([
            'status' => 'required|string|in:new,in_progress,replied,archived',
        ]);

        $this->contactService->updateStatus($contact, $validated['status']);

        return back()->with('success', __('contacts::contacts.messages.status_updated'));
    }

    /**
     * Delete the specified contact.
     */
    public function destroy(Contact $contact): RedirectResponse
    {
        Gate::authorize('contacts.delete');

        $contact->delete();

        return redirect()
            ->route('contacts.index')
            ->with('success', __('contacts::contacts.messages.deleted'));
    }

    /**
     * Bulk delete contacts.
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        Gate::authorize('contacts.delete');

        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'string',
        ]);

        Contact::byIdentifiers($validated['ids'])->delete();

        return back()->with('success', __('contacts::contacts.messages.bulk_deleted'));
    }

    /**
     * Bulk update contacts status.
     */
    public function bulkStatus(Request $request): RedirectResponse
    {
        Gate::authorize('contacts.update');

        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'string',
            'status' => 'required|string|in:new,in_progress,replied,archived',
        ]);

        Contact::byIdentifiers($validated['ids'])->update([
            'status' => $validated['status'],
        ]);

        return back()->with('success', __('contacts::contacts.messages.bulk_status_updated'));
    }
}
