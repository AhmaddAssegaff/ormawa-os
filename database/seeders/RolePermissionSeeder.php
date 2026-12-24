<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $viewDashboard = Permission::firstOrCreate(['name' => 'view dashboard', 'guard_name' => 'web']);
        $manageUsers   = Permission::firstOrCreate(['name' => 'manage users', 'guard_name' => 'web']);

        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $adminRole->syncPermissions([$viewDashboard, $manageUsers]);

        $userRole = Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']);
        $userRole->syncPermissions([$viewDashboard]);

        if ($user = User::first()) {
            $user->assignRole('admin');
        }
    }
}
