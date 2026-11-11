<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MenuSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Create Menus
        $menu = DB::table('menus')->where('slug', 'main-menu')->first();

        if (! $menu) {
            $menuId = DB::table('menus')->insertGetId([
                'uuid' => (string) Str::uuid(),
                'name' => 'Main menu',
                'slug' => 'main-menu',
                'location' => 'main_navigation',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // 2. Create Menu Items
            DB::table('menu_items')->insert([
                [
                    'uuid' => (string) Str::uuid(),
                    'menu_id' => $menuId,
                    'title' => 'Página Inicial',
                    'url' => '/',
                    'target' => '_self',
                    'icon' => null,
                    'parent_id' => null,
                    'order' => 0,
                    'type' => 'custom',
                    'reference_type' => 'Page',
                    'reference_id' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'uuid' => (string) Str::uuid(),
                    'menu_id' => $menuId,
                    'title' => 'Blog',
                    'url' => '/blog',
                    'target' => '_self',
                    'icon' => null,
                    'parent_id' => null,
                    'order' => 1,
                    'type' => 'custom',
                    'reference_type' => 'Page',
                    'reference_id' => 2,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        } else {
            // Garantir que o main-menu existente possua UUID
            if (empty($menu->uuid)) {
                DB::table('menus')->where('id', $menu->id)->update([
                    'uuid' => (string) Str::uuid(),
                    'updated_at' => now(),
                ]);
            }

            // Garantir que os itens de menu existentes possuam UUID
            $itemsWithoutUuid = DB::table('menu_items')
                ->where('menu_id', $menu->id)
                ->whereNull('uuid')
                ->get();

            foreach ($itemsWithoutUuid as $item) {
                DB::table('menu_items')->where('id', $item->id)->update([
                    'uuid' => (string) Str::uuid(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
