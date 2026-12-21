<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    /** .env er ADMIN_EMAIL / ADMIN_PASSWORD theke prothom super admin banay. */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (! $email || ! $password) {
            throw new RuntimeException('ADMIN_EMAIL ar ADMIN_PASSWORD .env e set korun.');
        }

        Admin::firstOrCreate(
            ['email' => $email],
            [
                'name' => env('ADMIN_NAME', 'Admin'),
                'password' => $password,
                'role' => Admin::ROLE_SUPER_ADMIN,
                'is_active' => true,
            ],
        );
    }
}
