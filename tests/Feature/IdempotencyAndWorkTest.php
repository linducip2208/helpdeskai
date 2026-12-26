<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Ticket;
use App\Models\Todo;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\BypassesPairing;
use Tests\TestCase;

class IdempotencyAndWorkTest extends TestCase
{
    use BypassesPairing, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bypassPairing();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_repeated_api_ticket_create_returns_stored_response(): void
    {
        $department = Department::create(['name' => 'Support', 'is_active' => true]);
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $payload = [
            'subject' => 'Idempotent ticket',
            'body' => 'Body',
            'department_id' => $department->id,
            'priority' => 'medium',
        ];

        $first = $this->actingAs($customer, 'sanctum')
            ->withHeader('Idempotency-Key', 'test-key-12345')
            ->postJson('/api/tickets', $payload);
        $first->assertCreated();

        $second = $this->actingAs($customer, 'sanctum')
            ->withHeader('Idempotency-Key', 'test-key-12345')
            ->postJson('/api/tickets', $payload);
        $second->assertCreated()->assertJsonPath('idempotent_replay', true);

        $this->assertEquals(
            $first->json('data.uid'),
            $second->json('data.uid')
        );
        $this->assertEquals(1, Ticket::where('subject', 'Idempotent ticket')->count());
        $this->assertDatabaseHas('idempotency_keys', ['key' => 'test-key-12345', 'response_code' => 201]);
    }

    public function test_my_work_page_renders_for_agent(): void
    {
        $agent = User::factory()->create();
        $agent->assignRole('agent');

        $this->actingAs($agent)->get('/admin/my-work')
            ->assertOk()
            ->assertSee('My Tickets')
            ->assertSee('My To-do');
    }

    public function test_agents_can_manage_only_their_own_todos(): void
    {
        $agent = User::factory()->create();
        $agent->assignRole('agent');
        $otherAgent = User::factory()->create();
        $otherAgent->assignRole('agent');

        $this->actingAs($agent)
            ->post(route('admin.my-work.todos.store'), [
                'title' => 'Follow up with customer',
                'description' => 'Send the requested update',
                'due_at' => now()->addDay()->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect();

        $todo = Todo::where('user_id', $agent->id)->firstOrFail();
        $this->assertSame('pending', $todo->status);

        $this->actingAs($agent)
            ->patch(route('admin.my-work.todos.update', $todo), [
                'title' => $todo->title,
                'description' => $todo->description,
                'due_at' => $todo->due_at?->format('Y-m-d\TH:i'),
                'status' => 'in_progress',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('todos', [
            'id' => $todo->id,
            'user_id' => $agent->id,
            'status' => 'in_progress',
            'completed_at' => null,
        ]);

        $this->actingAs($otherAgent)
            ->patch(route('admin.my-work.todos.update', $todo), [
                'title' => $todo->title,
                'status' => 'done',
            ])
            ->assertNotFound();

        $this->actingAs($agent)
            ->patch(route('admin.my-work.todos.update', $todo), [
                'title' => $todo->title,
                'description' => $todo->description,
                'due_at' => $todo->due_at?->format('Y-m-d\TH:i'),
                'status' => 'done',
            ])
            ->assertRedirect();

        $this->assertNotNull($todo->fresh()->completed_at);

        $this->actingAs($otherAgent)
            ->delete(route('admin.my-work.todos.destroy', $todo))
            ->assertNotFound();

        $this->assertDatabaseHas('todos', ['id' => $todo->id]);

        $this->actingAs($agent)
            ->delete(route('admin.my-work.todos.destroy', $todo))
            ->assertRedirect();

        $this->assertDatabaseMissing('todos', ['id' => $todo->id]);
    }

    public function test_dashboard_shows_sla_sections(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('SLA At Risk')
            ->assertSee('SLA Breached');
    }
}
