<?php

return [
    'title' => 'Categories',
    'create' => 'Create Category',
    'edit' => 'Edit Category',
    'description' => 'Manage your blog categories here.',
    'search' => 'Search categories...',
    'fields' => [
        'id' => 'Id',
        'name' => 'Name',
        'slug' => 'Permalink',
        'description' => 'Description',
        'parent' => 'Parent Category',
        'status' => 'Status',
        'date' => 'Date',
    ],
    'placeholders' => [
        'name' => 'Category name',
        'description' => 'Category description...',
    ],
    'help' => [
        'slug' => 'This will be the URL friendly version of the name.',
    ],
    'publishing' => 'Publishing',
    'actions' => [
        'create' => 'Create Category',
        'update' => 'Update Category',
    ],
    'statuses' => [
        'draft' => 'Draft',
        'published' => 'Published',
    ],
    'posts_in_category' => 'Posts linked to this category.',
];
