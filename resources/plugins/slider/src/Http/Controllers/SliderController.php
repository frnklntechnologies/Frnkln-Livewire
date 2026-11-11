<?php

namespace Plugins\Slider\Http\Controllers;

use App\Http\Controllers\Concerns\RedirectsAfterSave;
use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use App\Support\Notifications\NotificationData;
use Frnkln\Plugins\PluginManager;
use Frnkln\Support\Helpers;
use Frnkln\Support\Locks\EditLockManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Plugins\Slider\Models\Slider;
use Plugins\Slider\Tables\SlidersTable;

class SliderController extends Controller
{
    use RedirectsAfterSave;

    public function index(Request $request)
    {
        Gate::authorize('slider.view');

        return view('slider::index', [
            'table' => (new SlidersTable($request))->toArray(),
        ]);
    }

    public function create()
    {
        Gate::authorize('slider.create');

        return view('slider::create');
    }

    public function store(Request $request)
    {
        Gate::authorize('slider.create');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'key' => ['required', 'string', 'max:255', 'unique:sliders,key', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'description' => 'nullable|string',
            'status' => 'required|in:published,draft',
        ]);

        $slider = Slider::create($validated);

        try {
            $user = $request->user();
            $adminDir = Helpers::adminPrefix();
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.slider.created',
                    title: __('slider::slider.notifications.slider_created_title'),
                    message: __('slider::slider.notifications.slider_created_message', ['name' => $slider->name, 'user' => $user?->name ?? 'Usuário']),
                    icon: 'GalleryThumbnailsIcon',
                    level: 'info',
                    actionUrl: "/{$adminDir}/slider/{$slider->uuid}/edit",
                    plugin: 'slider',
                    entityType: Slider::class,
                    entityId: $slider->id,
                    data: ['slider_id' => $slider->id, 'slider_name' => $slider->name]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        return $this->redirectAfterSave($request, route('slider.index'), route('slider.edit', $slider->uuid), staysByDefault: true)->with('success', __('slider::slider.flash_created'));
    }

    public function edit(Request $request, Slider $slider, PluginManager $pluginManager)
    {
        Gate::authorize('slider.edit');

        $slider->load('items');

        $hasMediaManager = $pluginManager->isEnabled('media-manager');

        $lockResult = app(EditLockManager::class)->acquire(
            'slider.sliders',
            $slider->uuid ?: $slider->id,
            $request->user()
        );

        return view('slider::edit', [
            'slider' => $slider,
            'hasMediaManager' => $hasMediaManager,
            'lock' => $lockResult['lock'] ?? null,
        ]);
    }

    public function update(Request $request, Slider $slider)
    {
        Gate::authorize('slider.edit');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'key' => ['required', 'string', 'max:255', 'unique:sliders,key,'.$slider->id, 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'description' => 'nullable|string',
            'status' => 'required|in:published,draft',
            'items' => 'array',
            'items.*.title' => 'nullable|string|max:255',
            'items.*.description' => 'nullable|string|max:1000',
            'items.*.image' => 'required|string|max:2048',
            'items.*.url' => 'nullable|string|max:2048',
            'items.*.target' => 'nullable|string|in:_self,_blank',
        ]);

        DB::transaction(function () use ($slider, $validated) {
            $slider->update([
                'name' => $validated['name'],
                'key' => $validated['key'],
                'description' => $validated['description'],
                'status' => $validated['status'],
            ]);

            // Sync items atomically
            $slider->items()->delete();

            if (isset($validated['items'])) {
                foreach ($validated['items'] as $index => $itemData) {
                    $slider->items()->create([
                        'title' => $itemData['title'] ?? '',
                        'description' => $itemData['description'] ?? '',
                        'image' => $itemData['image'],
                        'url' => $itemData['url'] ?? null,
                        'target' => $itemData['target'] ?? '_self',
                        'order' => $index,
                    ]);
                }
            }
        });

        try {
            $user = $request->user();
            $adminDir = Helpers::adminPrefix();
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.slider.updated',
                    title: __('slider::slider.notifications.slider_updated_title'),
                    message: __('slider::slider.notifications.slider_updated_message', ['name' => $slider->name, 'user' => $user?->name ?? 'Usuário']),
                    icon: 'GalleryThumbnailsIcon',
                    level: 'info',
                    actionUrl: "/{$adminDir}/slider/{$slider->uuid}/edit",
                    plugin: 'slider',
                    entityType: Slider::class,
                    entityId: $slider->id,
                    data: ['slider_id' => $slider->id, 'slider_name' => $slider->name]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        return $this->redirectAfterSave($request, route('slider.index'), route('slider.edit', $slider->uuid), staysByDefault: true)->with('success', __('slider::slider.flash_updated'));
    }

    public function destroy(Slider $slider)
    {
        Gate::authorize('slider.delete');

        $sliderName = $slider->name;
        $sliderId = $slider->id;

        DB::transaction(function () use ($slider) {
            $slider->items()->delete();
            $slider->delete();
        });

        try {
            $user = request()->user();
            $adminDir = Helpers::adminPrefix();
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.slider.deleted',
                    title: __('slider::slider.notifications.slider_deleted_title'),
                    message: __('slider::slider.notifications.slider_deleted_message', ['name' => $sliderName, 'user' => $user?->name ?? 'Usuário']),
                    icon: 'IconTrash',
                    level: 'warning',
                    actionUrl: "/{$adminDir}/slider",
                    plugin: 'slider',
                    entityType: Slider::class,
                    entityId: $sliderId,
                    data: ['slider_id' => $sliderId, 'slider_name' => $sliderName]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        return redirect()->route('slider.index')->with('success', __('slider::slider.flash_deleted'));
    }

    public function bulkDestroy(Request $request)
    {
        Gate::authorize('slider.delete');

        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required',
        ]);

        $ids = (array) $validated['ids'];
        $uuids = array_values(array_filter($ids, fn ($id) => is_string($id) && Str::isUuid($id)));
        $numericIds = array_values(array_filter($ids, 'is_numeric'));

        DB::transaction(function () use ($uuids, $numericIds) {
            $query = Slider::query();
            if (! empty($uuids) && ! empty($numericIds)) {
                $query->where(function ($q) use ($uuids, $numericIds) {
                    $q->whereIn('uuid', $uuids)->orWhereIn('id', $numericIds);
                });
            } elseif (! empty($uuids)) {
                $query->whereIn('uuid', $uuids);
            } elseif (! empty($numericIds)) {
                $query->whereIn('id', $numericIds);
            } else {
                return;
            }

            $query->get()->each(function ($slider) {
                $slider->items()->delete();
                $slider->delete();
            });
        });

        return redirect()->back()->with('success', __('slider::slider.flash_bulk_deleted'));
    }

    public function bulkStatus(Request $request)
    {
        Gate::authorize('slider.edit');

        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required',
            'status' => 'required|in:draft,published',
        ]);

        $ids = (array) $validated['ids'];
        $uuids = array_values(array_filter($ids, fn ($id) => is_string($id) && Str::isUuid($id)));
        $numericIds = array_values(array_filter($ids, 'is_numeric'));

        DB::transaction(function () use ($uuids, $numericIds, $validated) {
            $query = Slider::query();
            if (! empty($uuids) && ! empty($numericIds)) {
                $query->where(function ($q) use ($uuids, $numericIds) {
                    $q->whereIn('uuid', $uuids)->orWhereIn('id', $numericIds);
                });
            } elseif (! empty($uuids)) {
                $query->whereIn('uuid', $uuids);
            } elseif (! empty($numericIds)) {
                $query->whereIn('id', $numericIds);
            } else {
                return;
            }

            $query->get()->each(function ($slider) use ($validated) {
                $slider->update(['status' => $validated['status']]);
            });
        });

        return redirect()->back()->with('success', __('slider::slider.flash_status_updated'));
    }
}
