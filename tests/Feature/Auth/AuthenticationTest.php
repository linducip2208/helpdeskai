<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_local_login_lists_only_active_allowlisted_demo_accounts(): void
    {
        config(['app.env' => 'local', 'app.debug' => true]);

        $admin = User::factory()->create(['email' => 'admin@helpdesk.test']);
        $admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));

        $inactiveAgent = User::factory()->create([
            'email' => 'agent@helpdesk.test',
            'is_active' => false,
        ]);
        $inactiveAgent->assignRole(Role::firstOrCreate(['name' => 'agent', 'guard_name' => 'web']));

        User::factory()->create(['email' => 'private.user@example.test']);

        $this->get('/login')
            ->assertOk()
            ->assertSee('admin@helpdesk.test')
            ->assertSee('data-demo-password="password"', false)
            ->assertDontSee('agent@helpdesk.test')
            ->assertDontSee('private.user@example.test');
    }

    public function test_demo_accounts_are_hidden_outside_local_debug_mode(): void
    {
        config(['app.env' => 'production', 'app.debug' => false]);
        User::factory()->create(['email' => 'admin@helpdesk.test']);

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('data-demo-account', false)
            ->assertDontSee('admin@helpdesk.test');
    }

    public function test_demo_accounts_are_hidden_when_local_debug_is_disabled(): void
    {
        config(['app.env' => 'local', 'app.debug' => false]);
        User::factory()->create(['email' => 'admin@helpdesk.test']);

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('data-demo-account', false)
            ->assertDontSee('admin@helpdesk.test');
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
