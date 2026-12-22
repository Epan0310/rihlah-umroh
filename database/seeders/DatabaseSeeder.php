<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        if (app()->environment('local', 'testing')) {
            $adminRole = Role::where('slug', 'admin')->first();

            User::firstOrCreate(
                ['email' => 'admin@rihlah.local'],
                [
                    'role_id' => $adminRole?->id,
                    'name' => 'Admin Rihlah (Local)',
                    'preferred_locale' => 'id',
                    'is_active' => true,
                    'password' => env('DEV_ADMIN_PASSWORD', 'RihlahDev#2026'),
                ]
            );
        }

        $this->call(DomainSeeder::class);
    }
}