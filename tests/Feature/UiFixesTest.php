<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\KbSearch;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Role;
use Tests\BypassesPairing;
use Tests\TestCase;

class UiFixesTest extends TestCase
{
    use BypassesPairing, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bypassPairing();
        $this->seed(RolesAndPermissionsSeeder::class);
        Department::firstOrCreate(['name' => 'Support'], ['is_active' => true]);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }

    public function test_home_and_layouts_use_working_alpine_modal_bindings(): void
    {
        $home = $this->get('/')->assertOk();
        $home->assertSee('Nanti saja');
        $home->assertSee('images/helpdesk-hero.svg');
        $home->assertSee('A HelpDesk AI dashboard preview', false);
        $home->assertSee('rel="manifest"', false);
        $home->assertSee('rel="apple-touch-icon"', false);
        $home->assertSee("navigator.serviceWorker.register('/sw.js')", false);
        $home->assertSee('id="features"', false);
        $home->assertSee(':class="{ \'show d-block\': open }"', false);

        $admin = $this->admin();
        $page = $this->actingAs($admin)->get('/admin')->assertOk();
        $page->assertSee('x-data="commandPalette()"', false);
        $page->assertDontSee('x-init="init()"', false);
    }

    public function test_admin_dashboard_renders_even_with_legacy_cached_stats(): void
    {
        Cache::put('dashboard:stats:v2', ['agent_workload' => ['stale-string']], 300);

        $owner = User::factory()->create();
        $agent = User::factory()->create();
        $agent->assignRole('agent');

        Ticket::create([
            'uid' => Ticket::generateUid(),
            'user_id' => $owner->id,
            'department_id' => Department::where('name', 'Support')->value('id'),
            'assigned_to' => $agent->id,
            'subject' => 'Dashboard ticket',
            'body' => 'Body',
            'priority' => 'medium',
            'status' => 'open',
            'source' => 'web',
        ]);

        $admin = $this->admin();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Dashboard');

        $cachedStats = Cache::get('dashboard:stats:v3');
        $this->assertIsArray($cachedStats['agent_workload'] ?? null);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee($agent->name);
    }

    public function test_roles_admin_pages_can_be_viewed_and_permissions_updated(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/roles')->assertOk()->assertSee('agent');

        $this->actingAs($admin)
            ->post('/admin/roles', ['name' => 'supervisor'])
            ->assertRedirect();

        $role = Role::where('name', 'supervisor')->firstOrFail();

        $this->actingAs($admin)
            ->get("/admin/roles/{$role->id}/edit")
            ->assertOk()
            ->assertSee('tickets.view');

        $this->actingAs($admin)
            ->put("/admin/roles/{$role->id}", ['permissions' => ['tickets.view', 'tickets.reply']])
            ->assertRedirect();

        $this->assertEqualsCanonicalizing(
            ['tickets.view', 'tickets.reply'],
            $role->fresh()->permissions->pluck('name')->all()
        );

        $coreRole = Role::where('name', 'agent')->firstOrFail();
        $this->actingAs($admin)
            ->delete("/admin/roles/{$coreRole->id}")
            ->assertRedirect();
        $this->assertNotNull($coreRole->fresh());

        $this->actingAs($admin)
            ->delete("/admin/roles/{$role->id}")
            ->assertRedirect('/admin/roles');
        $this->assertNull($role->fresh());
    }

    public function test_kb_failed_searches_page_and_customers_index_render(): void
    {
        $admin = $this->admin();
        $customer = User::factory()->create(['name' => 'Acme Customer', 'email' => 'acme@example.com']);
        $customer->assignRole('customer');

        Ticket::create([
            'uid' => Ticket::generateUid(),
            'user_id' => $customer->id,
            'department_id' => Department::where('name', 'Support')->value('id'),
            'subject' => 'Customer ticket',
            'body' => 'Body',
            'priority' => 'medium',
            'status' => 'open',
            'source' => 'web',
        ]);

        KbSearch::create(['query' => 'unknown topic', 'results_count' => 0, 'language' => 'en']);

        $this->actingAs($admin)
            ->get('/admin/kb-analytics/failed')
            ->assertOk()
            ->assertSee('unknown topic');

        $this->actingAs($admin)
            ->get('/admin/customers')
            ->assertOk()
            ->assertSee('Acme Customer')
            ->assertSee('acme@example.com');
    }

    public function test_ticket_show_page_renders_ai_and_canned_controls(): void
    {
        $admin = $this->admin();
        $customer = User::factory()->create();
        $ticket = Ticket::create([
            'uid' => Ticket::generateUid(),
            'user_id' => $customer->id,
            'department_id' => Department::where('name', 'Support')->value('id'),
            'subject' => 'Ticket with JS controls',
            'body' => 'Body',
            'priority' => 'medium',
            'status' => 'open',
            'source' => 'web',
        ]);

        $this->actingAs($admin)
            ->get("/admin/tickets/{$ticket->id}")
            ->assertOk()
            ->assertSee('id="ai-suggest-btn"', false)
            ->assertSee('id="canned-select"', false);

        $html = $this->actingAs($admin)->get("/admin/tickets/{$ticket->id}")->getContent();
        $this->assertSame(1, substr_count($html, "const body = document.getElementById('reply-body');"));
    }

    public function test_customer_can_open_creation_form_and_submit_ticket(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');
        $department = Department::where('name', 'Support')->firstOrFail();

        $this->actingAs($customer)
            ->get('/tickets/create')
            ->assertOk()
            ->assertSee('Submit Ticket')
            ->assertDontSee('Internal Server Error');

        $this->actingAs($customer)
            ->get('/tickets-fields?department_id='.$department->id)
            ->assertOk();

        $this->actingAs($customer)
            ->post('/tickets', [
                'subject' => 'Customer created ticket',
                'body' => 'Please help with my issue.',
                'department_id' => $department->id,
                'priority' => 'medium',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('tickets', [
            'user_id' => $customer->id,
            'subject' => 'Customer created ticket',
            'source' => 'web',
        ]);
    }
}
