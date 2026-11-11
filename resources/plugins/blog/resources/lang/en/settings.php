<?php

return [
    'nav_title' => 'Blog',
    'nav_description' => 'Configure how your blog behaves',
    'title' => 'Blog Configuration',
    'description' => 'Configure how your blog behaves.',
    'fields' => [
        'blog_page' => 'Blog Page',
        'posts_per_page' => 'Posts per page in category',
        'enable_schema' => 'Enable Schema for Blog',
        'schema_type' => 'Schema Type',
    ],
    'placeholders' => [
        'select_page' => 'Select a page',
        'select_schema' => 'Select schema type',
    ],
    'help' => [
        'blog_page' => 'Determine which page is marked as the main blog page.',
        'posts_per_page' => 'Range between 5 and 25.',
        'schema_org' => 'Learn more: ',
    ],
    'posts_count' => ':count posts',
];
