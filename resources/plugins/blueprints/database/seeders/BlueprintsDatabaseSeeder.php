<?php

namespace Plugins\Blueprints\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class BlueprintsDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'blueprints.view',
            'blueprints.create',
            'blueprints.edit',
            'blueprints.delete',
            'blueprints.settings.view',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $roles = Role::whereIn('name', ['Super Admin', 'Admin'])->get();
        foreach ($roles as $role) {
            $role->givePermissionTo($permissions);
        }
    }
}
