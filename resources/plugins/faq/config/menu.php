<?php

return [
    [
        'id' => 'faq',
        'title' => 'faq.title',
        'name' => 'FAQ',
        'icon' => 'HelpCircleIcon',
        'route' => 'faq.items.index',
        'permission' => 'faq.items.view',
        'order' => 55,
        'items' => [
            [
                'id' => 'faq_items',
                'title' => 'faq.items.title',
                'name' => 'Questions',
                'icon' => 'HelpCircleIcon',
                'route' => 'faq.items.index',
                'permission' => 'faq.items.view',
            ],
            [
                'id' => 'faq_categories',
                'title' => 'faq.categories.title',
                'name' => 'Categories',
                'icon' => 'Folder01Icon',
                'route' => 'faq.categories.index',
                'permission' => 'faq.categories.view',
            ],
        ],
    ],
];
