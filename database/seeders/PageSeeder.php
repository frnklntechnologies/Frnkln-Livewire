<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $pages = [
            [
                'title' => 'Página Inicial',
                'slug' => null,
                'template' => 'default',
                'status' => 'published',
            ],
            [
                'title' => 'Blog',
                'slug' => 'blog',
                'template' => 'default',
                'status' => 'published',
            ],
        ];

        foreach ($pages as $page) {
            Page::updateOrCreate(['slug' => $page['slug']], $page);
        }
    }
}
