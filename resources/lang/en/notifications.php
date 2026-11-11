<?php

return [
    'title' => 'Notification Center',
    'description' => 'Track all events, service orders, financial alerts, and module updates.',
    'bell' => [
        'title' => 'Notifications',
        'unread' => ':count new',
        'all_caught_up' => 'All caught up',
        'mark_all_read' => 'Mark all as read',
        'empty_title' => 'No notifications',
        'empty_description' => 'You are up to date with all alerts and activities.',
        'view_all' => 'View all notifications',
        'open_action' => 'Open',
    ],
    'filters' => [
        'search_placeholder' => 'Search notifications...',
        'status' => 'Status',
        'all' => 'All',
        'unread' => 'Unread',
        'read' => 'Read',
        'module' => 'Module',
        'all_modules' => 'All modules',
        'clear_filters' => 'Clear filters',
    ],
    'actions' => [
        'mark_all_as_read' => 'Mark all as read',
        'clear_read' => 'Clear read',
        'view_details' => 'View details',
        'mark_as_read' => 'Mark as read',
        'delete' => 'Delete notification',
    ],
    'empty' => [
        'title' => 'No notifications found',
        'unread_description' => 'You have read all pending notifications.',
        'filter_description' => 'No alerts or notifications match the selected filters.',
    ],
    'dialogs' => [
        'mark_read_title' => 'Mark Notification as Read',
        'mark_read_description' => 'Are you sure you want to mark this notification as read?',
        'mark_read_confirm' => 'Yes, mark as read',
        'marking_read' => 'Marking...',
        'mark_all_read_title' => 'Mark All as Read',
        'mark_all_read_description' => 'Are you sure you want to mark all pending notifications as read?',
        'mark_all_read_confirm' => 'Yes, mark all',
        'clear_read_title' => 'Clear Read Notifications',
        'clear_read_description' => 'Are you sure you want to permanently remove all notifications that have been read? This action cannot be undone.',
        'clear_read_confirm' => 'Yes, clear read',
        'clearing_read' => 'Clearing...',
        'delete_title' => 'Delete Notification',
        'delete_description' => 'Are you sure you want to permanently delete this notification?',
        'delete_confirm' => 'Delete',
        'deleting' => 'Deleting...',
        'cancel' => 'Cancel',
    ],
    'time' => [
        'just_now' => 'Just now',
        'minute_ago' => ':count minute ago',
        'minutes_ago' => ':count minutes ago',
        'hour_ago' => ':count hour ago',
        'hours_ago' => ':count hours ago',
        'day_ago' => ':count day ago',
        'days_ago' => ':count days ago',
        'received_at' => 'Received :time',
        'read_at' => 'Read :time',
        'received_label' => 'Received',
        'read_label' => 'Read',
    ],
    'messages' => [
        'marked_as_read' => 'Notification marked as read.',
        'all_marked_as_read' => 'All notifications marked as read.',
        'cleared_read' => 'Read notifications cleared successfully.',
        'deleted' => 'Notification deleted successfully.',
    ],
    'events' => [
        'login' => [
            'title' => 'New Account Login',
            'message' => 'A new login to your account was detected at :time (IP: :ip).',
        ],
        'password_changed' => [
            'title' => 'Password Changed',
            'message' => 'Your account password has been changed successfully.',
        ],
        'password_reset' => [
            'title' => 'Password Reset',
            'message' => 'Your account password has been reset successfully.',
        ],
        '2fa_enabled' => [
            'title' => '2FA Authentication Enabled',
            'message' => 'Two-factor authentication (2FA) has been enabled for your account.',
        ],
        '2fa_disabled' => [
            'title' => '2FA Authentication Disabled',
            'message' => 'Two-factor authentication (2FA) has been disabled for your account.',
        ],
        'maintenance_activated' => [
            'title' => 'Maintenance Mode Activated',
            'message' => 'Maintenance mode was activated by :user.',
        ],
        'maintenance_deactivated' => [
            'title' => 'Maintenance Mode Deactivated',
            'message' => 'The system is back online (deactivated by :user).',
        ],
        'page_created' => [
            'title' => 'New Page Created',
            'message' => 'Page ":title" was created by :user.',
        ],
        'page_updated' => [
            'title' => 'Page Updated',
            'message' => 'Page ":title" was updated by :user.',
        ],
        'page_deleted' => [
            'title' => 'Page Deleted',
            'message' => 'Page ":title" was deleted by :user.',
        ],
        'page_bulk_deleted' => [
            'title' => 'Pages Deleted',
            'message' => ':count page(s) were deleted by :user.',
        ],
        'page_bulk_updated' => [
            'title' => 'Pages Updated',
            'message' => ':count page(s) were updated by :user.',
        ],
        'user_created' => [
            'title' => 'New User Created',
            'message' => 'User ":name" was created by :user.',
        ],
        'user_updated' => [
            'title' => 'User Updated',
            'message' => 'User ":name" was updated by :user.',
        ],
        'user_deleted' => [
            'title' => 'User Deleted',
            'message' => 'User ":name" was deleted by :user.',
        ],
        'user_bulk_deleted' => [
            'title' => 'Users Deleted',
            'message' => ':count user(s) were deleted by :user.',
        ],
        'role_created' => [
            'title' => 'New Role Created',
            'message' => 'Role ":name" was created by :user.',
        ],
        'role_updated' => [
            'title' => 'Role Updated',
            'message' => 'Role ":name" was updated by :user.',
        ],
        'role_deleted' => [
            'title' => 'Role Deleted',
            'message' => 'Role ":name" was deleted by :user.',
        ],
        'menu_created' => [
            'title' => 'New Menu Created',
            'message' => 'Menu ":name" was created by :user.',
        ],
        'menu_updated' => [
            'title' => 'Menu Updated',
            'message' => 'Menu ":name" was modified by :user.',
        ],
        'menu_deleted' => [
            'title' => 'Menu Deleted',
            'message' => 'Menu ":name" was deleted by :user.',
        ],
    ],
];
