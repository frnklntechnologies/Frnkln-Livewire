<?php

return [
    [
        'id' => 'blog',
        'title' => 'blog.title',
        'icon' => 'NewsIcon',
        'href' => '#',
        'permission' => 'blog.view',
        'items' => [
            [
                'title' => 'blog.posts.title',
                'icon' => 'FileEditIcon',
                'route' => 'blog.posts.index',
                'permission' => 'blog.posts.view',
            ],
            [
                'title' => 'blog.categories.title',
                'icon' => 'Folder01Icon',
                'route' => 'blog.categories.index',
                'permission' => 'blog.categories.view',
            ],
            [
                'title' => 'blog.reports.title',
                'icon' => 'BarChartIcon',
                'route' => 'blog.reports.index',
                'permission' => 'blog.reports.view',
            ],
        ],
    ],
];
