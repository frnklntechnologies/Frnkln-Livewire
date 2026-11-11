<?php

return [
    'title' => 'Reports',
    'description' => 'Blog analytics and statistics.',
    'metrics' => [
        'total_posts' => 'Total Posts',
        'total_views' => 'Total Views',
        'avg_views' => 'Avg. Views per Post',
        'top_category' => 'Top Category',
        'published' => ':count published',
        'drafts' => ':count drafts',
        'archived' => ':count archived',
        'views_change' => 'from last 30 days',
        'posts_count' => ':count posts',
    ],
    'charts' => [
        'posts_by_category' => [
            'title' => 'Posts by Category',
            'description' => 'Distribution of posts across different categories.',
        ],
        'views_by_category' => [
            'title' => 'Views by Category',
            'description' => 'Distribution of views across different content categories.',
        ],
        'no_data' => 'No data available',
    ],
    'top_posts' => [
        'title' => 'Top Performing Posts',
        'description' => 'The most viewed articles on your site.',
        'views_count' => ':count views',
    ],
];
