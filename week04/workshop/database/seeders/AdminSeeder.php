<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@example.com')->first();

        if (! $admin) {
            $password = config('app.admin_seed_password');

            if (app()->isProduction() && (! $password || $password === 'Admin@123')) {
                throw new RuntimeException('Set a unique ADMIN_SEED_PASSWORD before seeding an administrator in production.');
            }

            $admin = User::unguarded(fn () => User::firstOrCreate(
                ['email' => 'admin@example.com'],
                [
                    'name' => 'Admin',
                    'password' => $password ?: 'Admin@123',
                    'role' => 'admin',
                ],
            ));
        }

        if ($admin->role !== 'admin') {
            throw new RuntimeException('admin@example.com already belongs to a non-admin user; resolve this explicitly before seeding.');
        }
    }
}
