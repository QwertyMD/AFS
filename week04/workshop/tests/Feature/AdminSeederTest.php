<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_is_created_once_without_resetting_the_password(): void
    {
        $this->seed(AdminSeeder::class);
        $admin = User::where('email', 'admin@example.com')->firstOrFail();

        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check('Admin@123', $admin->password));

        $admin->update(['password' => 'changed-password']);
        $this->seed(AdminSeeder::class);

        $this->assertSame(1, User::where('email', 'admin@example.com')->count());
        $this->assertTrue(Hash::check('changed-password', $admin->fresh()->password));
    }

    public function test_seeder_does_not_promote_an_existing_user(): void
    {
        $user = User::factory()->create(['email' => 'admin@example.com']);

        try {
            $this->seed(AdminSeeder::class);
            $this->fail('Seeding should reject an existing non-admin account.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('non-admin', $exception->getMessage());
        }

        $this->assertSame('user', $user->fresh()->role);
    }

    public function test_production_seeding_requires_a_unique_password(): void
    {
        $this->app['env'] = 'production';
        config(['app.admin_seed_password' => null]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('ADMIN_SEED_PASSWORD');

        app(AdminSeeder::class)->run();
    }
}
