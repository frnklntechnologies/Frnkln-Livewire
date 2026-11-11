<?php

namespace Plugins\Members\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\RedirectsAfterSave;
use App\Http\Controllers\Controller;
use Frnkln\Plugins\Facades\Hook;
use Frnkln\Support\Locks\EditLockManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Plugins\Members\Http\Requests\AdminMemberStoreRequest;
use Plugins\Members\Http\Requests\AdminMemberUpdateRequest;
use Plugins\Members\Models\Member;
use Plugins\Members\Tables\MembersTable;

class MemberController extends Controller
{
    use RedirectsAfterSave;

    /**
     * Display a listing of members.
     */
    public function index(Request $request): View
    {
        Gate::authorize('members.view');

        return view('members::admin.index', [
            'table' => (new MembersTable($request))->toArray(),
        ]);
    }

    /**
     * Show the form for creating a new member.
     */
    public function create(): View
    {
        Gate::authorize('members.create');

        $extraProps = Hook::filter('entity.form.props', [], null, 'member');

        return view('members::admin.create', array_merge([], $extraProps));
    }

    /**
     * Store a newly created member.
     */
    public function store(AdminMemberStoreRequest $request): RedirectResponse
    {
        Gate::authorize('members.create');

        $member = Member::create([
            'name' => $request->input('name'),
            'email' => $request->input('email'),
            'password' => $request->input('password'),
            'phone' => $request->input('phone'),
            'avatar' => $request->input('avatar'),
            'bio' => $request->input('bio'),
            'birthday' => $request->input('birthday'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        Hook::action('entity.form.saved', $member, $request);

        return $this->redirectAfterSave($request, route('members.index'), route('members.edit', $member))->with('success', __('members::members.flash.created'));
    }

    /**
     * Show the form for editing the specified member.
     */
    public function edit(Request $request, Member $member): View
    {
        Gate::authorize('members.edit');

        $lockResult = app(EditLockManager::class)->acquire(
            'members',
            $member->uuid ?: $member->id,
            $request->user()
        );

        $extraProps = Hook::filter('entity.form.props', [], $member, 'member');

        return view('members::admin.edit', array_merge([
            'member' => [
                'id' => $member->uuid ?: $member->id,
                'uuid' => $member->uuid,
                'name' => $member->name,
                'email' => $member->email,
                'phone' => $member->phone,
                'avatar' => $member->avatar,
                'bio' => $member->bio,
                'birthday' => $member->birthday ? $member->birthday->format('Y-m-d') : null,
                'is_active' => (bool) $member->is_active,
                'last_login_at' => $member->last_login_at?->toISOString(),
                'created_at' => $member->created_at?->toISOString(),
            ],
            'lock' => $lockResult['lock'] ?? null,
        ], $extraProps));
    }

    /**
     * Update the specified member.
     */
    public function update(AdminMemberUpdateRequest $request, Member $member): RedirectResponse
    {
        Gate::authorize('members.edit');

        $data = [
            'name' => $request->input('name'),
            'email' => $request->input('email'),
            'phone' => $request->input('phone'),
            'avatar' => $request->input('avatar'),
            'bio' => $request->input('bio'),
            'birthday' => $request->input('birthday'),
            'is_active' => $request->boolean('is_active', true),
        ];

        if ($request->filled('password')) {
            $data['password'] = $request->input('password');
        }

        $member->update($data);

        Hook::action('entity.form.saved', $member, $request);

        app(EditLockManager::class)->release('members', $member->uuid ?: $member->id, $request->user());

        return $this->redirectAfterSave($request, route('members.index'), route('members.edit', $member))->with('success', __('members::members.flash.updated'));
    }

    /**
     * Remove the specified member.
     */
    public function destroy(Member $member): RedirectResponse
    {
        Gate::authorize('members.delete');

        $member->delete();

        return redirect()->route('members.index')->with('success', __('members::members.flash.deleted'));
    }

    /**
     * Remove multiple members.
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        Gate::authorize('members.delete');

        $ids = (array) $request->input('ids', []);
        $uuids = array_values(array_filter($ids, fn ($id) => is_string($id) && Str::isUuid($id)));
        $numericIds = array_values(array_filter($ids, 'is_numeric'));

        $query = Member::query();
        if (! empty($uuids) && ! empty($numericIds)) {
            $query->where(function ($q) use ($uuids, $numericIds) {
                $q->whereIn('uuid', $uuids)->orWhereIn('id', $numericIds);
            });
        } elseif (! empty($uuids)) {
            $query->whereIn('uuid', $uuids);
        } elseif (! empty($numericIds)) {
            $query->whereIn('id', $numericIds);
        } else {
            return redirect()->back()->with('error', 'Nenhum membro selecionado.');
        }

        $query->get()->each->delete();

        return redirect()->back()->with('success', __('members::members.flash.bulk_deleted'));
    }

    /**
     * Update status in bulk.
     */
    public function bulkStatus(Request $request): RedirectResponse
    {
        Gate::authorize('members.edit');

        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required',
            'is_active' => 'required|boolean',
        ]);

        $ids = (array) $validated['ids'];
        $uuids = array_values(array_filter($ids, fn ($id) => is_string($id) && Str::isUuid($id)));
        $numericIds = array_values(array_filter($ids, 'is_numeric'));

        $query = Member::query();
        if (! empty($uuids) && ! empty($numericIds)) {
            $query->where(function ($q) use ($uuids, $numericIds) {
                $q->whereIn('uuid', $uuids)->orWhereIn('id', $numericIds);
            });
        } elseif (! empty($uuids)) {
            $query->whereIn('uuid', $uuids);
        } elseif (! empty($numericIds)) {
            $query->whereIn('id', $numericIds);
        } else {
            return redirect()->back()->with('error', 'Nenhum membro selecionado.');
        }

        $query->get()->each(function ($member) use ($validated) {
            $member->update(['is_active' => $validated['is_active']]);
        });

        return redirect()->back()->with('success', __('members::members.flash.status_updated'));
    }
}
