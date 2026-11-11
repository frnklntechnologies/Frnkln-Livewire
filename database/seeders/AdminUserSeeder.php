<?php

namespace Database\Seeders;

use App\Models\User;
use Carbon\Carbon;
use Frnkln\Plugins\PluginManager;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Create and Sync all permissions
        $this->command->info('Syncing permissions from plugins and core...');
        $pluginManager = app(PluginManager::class);
        $pluginManager->syncPermissions(); // This method creates/syncs missing permissions in the DB

        // 2. Create Roles
        $this->command->info('Creating roles...');
        $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $userRole = Role::firstOrCreate(['name' => 'Moderator', 'guard_name' => 'web']);

        // 3. Assign all permissions to Admin role
        $permissions = Permission::all();
        $adminRole->syncPermissions($permissions);
        $this->command->info("Assigned {$permissions->count()} permissions to Admin role.");

        // 4. Create Admin User
        $this->command->info('Creating admin user...');
        $user = User::firstOrNew(['email' => 'andre@frnkln.com.br']);
        $user->name = 'Andre Franklin';
        $user->password = '12345678';
        $user->is_active = true;
        $user->birthday = $user->birthday ?? Carbon::parse('1990-07-10');
        $user->urls = $user->urls ?? [];
        $user->bio = $user->bio ?? 'I\'m CEO of Frnkln Technologies.';
        $user->save();

        // 5. Assign Admin role to user
        if (! $user->hasRole('Admin')) {
            $user->assignRole($adminRole);
            $this->command->info('Admin role assigned to user.');
        }

        $this->command->info('Admin user seeder completed successfully!');
    }
}
