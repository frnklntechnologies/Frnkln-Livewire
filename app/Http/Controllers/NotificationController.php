<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\IconService;
use App\Services\NotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(
        protected NotificationService $notificationService,
    ) {}

    /**
     * Display the full notifications center page.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user->wantsNotifications()) {
            return redirect()->route('account.notifications.edit')
                ->with('info', __('profile.notifications_disabled_notice'));
        }

        $rawFilters = $request->only(['status', 'plugin', 'level', 'search']);
        $filters = [
            'status' => (! empty($rawFilters['status']) && $rawFilters['status'] !== 'all') ? $rawFilters['status'] : null,
            'plugin' => (! empty($rawFilters['plugin']) && $rawFilters['plugin'] !== 'all') ? $rawFilters['plugin'] : null,
            'level' => (! empty($rawFilters['level']) && $rawFilters['level'] !== 'all') ? $rawFilters['level'] : null,
            'search' => ! empty($rawFilters['search']) ? trim($rawFilters['search']) : null,
        ];

        $query = Notification::forUser($user)
            ->filter($filters)
            ->latest('created_at');

        $notifications = $query->paginate(15)->withQueryString();

        $unreadCount = $this->notificationService->getUnreadCount($user);

        $availablePlugins = Notification::forUser($user)
            ->whereNotNull('plugin')
            ->select('plugin')
            ->distinct()
            ->pluck('plugin');

        return view('dashboard::pages.notifications.index', [
            'notifications' => $notifications,
            'filters' => [
                'status' => $filters['status'] ?? 'all',
                'plugin' => $filters['plugin'] ?? 'all',
                'level' => $filters['level'] ?? '',
                'search' => $filters['search'] ?? '',
            ],
            'unreadCount' => $unreadCount,
            'availablePlugins' => $availablePlugins,
        ]);
    }

    /**
     * Get unread count and latest notifications for header dropdown/popover.
     */
    public function unread(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->wantsNotifications()) {
            return response()->json([
                'unread_count' => 0,
                'recent' => [],
            ]);
        }

        $unreadCount = $this->notificationService->getUnreadCount($user);
        $recent = $this->notificationService->getLatest($user, 7)->map(function (Notification $item): array {
            $resolvedIcon = IconService::resolveNotificationIcon(
                $item->type,
                $item->icon,
                $item->level ?? 'info',
                $item->plugin,
            );

            return array_merge($item->toArray(), [
                'resolved_icon' => $resolvedIcon,
                'icon_svg' => IconService::render($resolvedIcon, 16, 1.75, 'class="h-4 w-4 shrink-0"'),
            ]);
        });

        return response()->json([
            'unread_count' => $unreadCount,
            'recent' => $recent,
        ]);
    }

    /**
     * Mark an individual notification as read.
     */
    public function markAsRead(Request $request, Notification $notification): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $notification);

        $notification->markAsRead();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('notifications.messages.marked_as_read'),
                'unread_count' => $this->notificationService->getUnreadCount($request->user()),
            ]);
        }

        return back()->with('success', __('notifications.messages.marked_as_read'));
    }

    /**
     * Mark all notifications as read for current user.
     */
    public function markAllAsRead(Request $request): JsonResponse|RedirectResponse
    {
        $updatedCount = $this->notificationService->markAllAsRead($request->user());

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('notifications.messages.all_marked_as_read'),
                'updated_count' => $updatedCount,
                'unread_count' => 0,
            ]);
        }

        return back()->with('success', __('notifications.messages.all_marked_as_read'));
    }

    /**
     * Delete an individual notification.
     */
    public function destroy(Request $request, Notification $notification): JsonResponse|RedirectResponse
    {
        $this->authorize('delete', $notification);

        $notification->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('notifications.messages.deleted'),
                'unread_count' => $this->notificationService->getUnreadCount($request->user()),
            ]);
        }

        return back()->with('success', __('notifications.messages.deleted'));
    }

    /**
     * Delete all read notifications for current user.
     */
    public function clearRead(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        $deletedCount = Notification::forUser($user)->read()->delete();
        Notification::flushUnreadCounts();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('notifications.messages.cleared_read'),
                'deleted_count' => $deletedCount,
            ]);
        }

        return back()->with('success', __('notifications.messages.cleared_read'));
    }
}
