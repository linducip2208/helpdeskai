<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class ProductionSeedSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_seed_requires_explicit_first_admin_credentials(): void
    {
        $this->app['env'] = 'production';
        config([
            'helpdesk.bootstrap_admin.email' => null,
            'helpdesk.bootstrap_admin.password' => null,
        ]);

        try {
            Model::unguarded(fn () => app(DatabaseSeeder::class)->run());
            $this->fail('Production seeding without bootstrap credentials should fail.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('HELPDESK_ADMIN_EMAIL', $exception->getMessage());
        }
    }

    public function test_production_seed_uses_custom_admin_and_skips_demo_accounts_and_tickets(): void
    {
        $this->app['env'] = 'production';
        config([
            'helpdesk.bootstrap_admin.email' => 'owner@example.test',
            'helpdesk.bootstrap_admin.password' => 'a-unique-production-password-2026',
        ]);

        Model::unguarded(fn () => app(DatabaseSeeder::class)->run());

        $admin = User::where('email', 'owner@example.test')->firstOrFail();

        $this->assertTrue($admin->hasRole('admin'));
        $this->assertTrue(Hash::check('a-unique-production-password-2026', $admin->password));
        $this->assertDatabaseMissing('users', ['email' => 'admin@helpdesk.test']);
        $this->assertDatabaseMissing('users', ['email' => 'manager@helpdesk.test']);
        $this->assertDatabaseMissing('users', ['email' => 'agent@helpdesk.test']);
        $this->assertDatabaseMissing('users', ['email' => 'customer@helpdesk.test']);
        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_production_seed_rejects_a_bootstrap_password_shorter_than_sixteen_characters(): void
    {
        $this->app['env'] = 'production';
        config([
            'helpdesk.bootstrap_admin.email' => 'owner@example.test',
            'helpdesk.bootstrap_admin.password' => str_repeat('🔥', 8),
        ]);

        try {
            Model::unguarded(fn () => app(DatabaseSeeder::class)->run());
            $this->fail('A short bootstrap password must be rejected.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('at least 16 characters', $exception->getMessage());
        }
    }

    public function test_reseeding_after_bootstrap_does_not_require_or_replace_the_admin_password(): void
    {
        $this->app['env'] = 'production';
        config([
            'helpdesk.bootstrap_admin.email' => 'owner@example.test',
            'helpdesk.bootstrap_admin.password' => 'a-unique-production-password-2026',
        ]);

        Model::unguarded(fn () => app(DatabaseSeeder::class)->run());

        config([
            'helpdesk.bootstrap_admin.email' => null,
            'helpdesk.bootstrap_admin.password' => null,
        ]);
        Model::unguarded(fn () => app(DatabaseSeeder::class)->run());

        $admin = User::where('email', 'owner@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('a-unique-production-password-2026', $admin->password));
        $this->assertDatabaseCount('users', 1);
    }

    public function test_production_bootstrap_admin_is_verified_without_disabling_mass_assignment_protection(): void
    {
        $this->app['env'] = 'production';
        config([
            'helpdesk.bootstrap_admin.email' => 'owner@example.test',
            'helpdesk.bootstrap_admin.password' => 'a-unique-production-password-2026',
        ]);
        app(RolesAndPermissionsSeeder::class)->run();

        app(AdminUserSeeder::class)->run();

        $admin = User::where('email', 'owner@example.test')->firstOrFail();
        $this->assertTrue($admin->hasRole('admin'));
        $this->assertNotNull($admin->email_verified_at);
    }
}
