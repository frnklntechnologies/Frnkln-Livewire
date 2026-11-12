<?php

return [
    'title' => 'Blog',

    'dashboard' => [
        'total_posts' => 'Total Posts',
        'published' => 'Published',
        'total_categories' => 'Total Categories',
        'active' => 'Active',
    ],

    // Flash Messages
    'flash_post_created' => 'Post created successfully.',
    'flash_post_updated' => 'Post updated successfully.',
    'flash_post_deleted' => 'Post deleted successfully.',
    'flash_posts_bulk_deleted' => 'Selected posts deleted successfully.',
    'flash_posts_status_updated' => 'Post statuses updated successfully.',
    'flash_no_posts_selected' => 'No posts selected.',
    'flash_category_created' => 'Category created successfully!',
    'flash_category_updated' => 'Category updated successfully!',
    'flash_category_deleted' => 'Category deleted successfully!',
    'flash_categories_bulk_deleted' => 'Selected categories deleted successfully.',
    'flash_categories_status_updated' => 'Selected categories status updated successfully.',
    'flash_no_categories_selected' => 'No categories selected.',
    'flash_blog_settings_updated' => 'Blog settings updated successfully.',

    // Notifications Preferences
    'notifications_module_title' => 'Blog',
    'notifications_module_desc' => 'Article publications, category updates, and new reader comments.',

    // Theme widgets
    'admin_bar' => [
        'edit_post' => 'Edit post',
    ],
    'widgets' => [
        'recent_posts' => [
            'name' => 'Recent posts',
            'description' => 'Latest published posts, with their date.',
        ],
        'categories' => [
            'name' => 'Blog categories',
            'description' => 'List of the published categories.',
        ],
        'fields' => [
            'limit' => 'Number of items',
        ],
    ],
];
