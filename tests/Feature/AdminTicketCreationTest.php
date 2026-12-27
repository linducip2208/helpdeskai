<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\BypassesPairing;
use Tests\TestCase;

class AdminTicketCreationTest extends TestCase
{
    use BypassesPairing, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bypassPairing();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_admin_ticket_form_supplies_the_fields_required_by_the_store_action(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $this->actingAs($admin)
            ->get(route('admin.tickets.create'))
            ->assertOk()
            ->assertSee('name="user_id"', false)
            ->assertSee('name="description"', false);
    }

    public function test_admin_can_create_a_ticket_for_a_customer_from_the_form(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $customer = User::factory()->create();
        $customer->assignRole('customer');
        $department = Department::create(['name' => 'Support', 'is_active' => true]);
        $category = Category::create([
            'name' => 'General',
            'slug' => 'general',
            'department_id' => $department->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.tickets.store'), [
            'subject' => 'E2E admin-created ticket',
            'description' => 'Ticket submitted by an administrator for a customer.',
            'user_id' => $customer->id,
            'department_id' => $department->id,
            'category_id' => $category->id,
            'priority' => 'medium',
        ]);

        $ticket = Ticket::where('subject', 'E2E admin-created ticket')->firstOrFail();

        $response->assertRedirect(route('admin.tickets.show', $ticket));
        $this->assertSame($customer->id, $ticket->user_id);
        $this->assertSame('Ticket submitted by an administrator for a customer.', $ticket->body);
    }
}
