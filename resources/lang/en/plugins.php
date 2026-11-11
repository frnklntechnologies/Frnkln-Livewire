<?php

return [
    'title' => 'Plugins',
    'description' => 'Easily manage the plugins you love.',
    'search' => 'Search plugins...',
    'search_placeholder' => 'Search plugins...',
    'no_plugins_found' => 'No plugins found.',
    'filters' => [
        'title' => 'Filter by status',
        'all' => 'All Plugins',
        'activated' => 'Activated',
        'deactivated' => 'Deactivated',
    ],
    'views' => [
        'grid' => 'Grid view',
        'list' => 'List view',
    ],
    'table' => [
        'plugin' => 'Plugin',
        'name' => 'Name',
        'version' => 'Version',
        'author' => 'Author',
        'status' => 'Status',
        'description' => 'Description',
        'actions' => 'Actions',
    ],
    'empty' => [
        'no_matching' => 'No matching plugins',
        'no_found' => 'No plugins found',
        'adjust_filters' => 'Try adjusting your search or filters.',
        'upload_hint' => 'Upload plugins to the :path directory to see them here.',
        'clear_filters' => 'Clear filters',
    ],
    'pagination' => [
        'rows_per_page' => 'Rows per page',
        'of' => 'of',
        'first' => 'Go to first page',
        'previous' => 'Go to previous page',
        'next' => 'Go to next page',
        'last' => 'Go to last page',
    ],
    'actions' => [
        'activate' => 'Activate',
        'deactivate' => 'Deactivate',
        'activating' => 'Activating...',
        'deactivating' => 'Deactivating...',
        'settings' => 'Settings',
        'remove' => 'Remove Plugin',
        'removing' => 'Removing...',
    ],
    'dialogs' => [
        'activate' => [
            'title' => 'Activate Plugin',
            'description' => 'Are you sure you want to activate the plugin :name?',
        ],
        'deactivate' => [
            'title' => 'Deactivate Plugin',
            'description' => 'Are you sure you want to deactivate the plugin :name? This may affect features relying on this plugin.',
        ],
        'delete' => [
            'title' => 'Are you sure?',
            'description' => 'This will permanently delete the plugin :name and remove all its files from the server. This action cannot be undone.',
        ],
    ],
    'status' => [
        'activated' => 'Activated',
        'deactivated' => 'Deactivated',
    ],
    'flash_not_found' => 'Plugin not found.',
    'flash_invalid_id' => 'Invalid plugin identifier.',
    'flash_settings_updated' => ':name settings updated successfully!',
    'settings_description' => 'Manage :name plugin preferences and configuration.',
    'author_unknown' => 'Unknown',
    'no_description' => 'No description available.',
];
