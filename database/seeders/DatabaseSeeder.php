<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        // Creates the admin/user roles & permissions registration and
        // route middleware rely on, and promotes the first user above
        // to admin. Must run via `php artisan migrate --seed` / `db:seed`.
        $this->call(RolePermissionSeeder::class);
        $this->call(WorkspaceDemoSeeder::class);

    }
}
