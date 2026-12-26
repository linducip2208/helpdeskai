<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketAssignmentService;
use App\Services\TicketService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\BypassesPairing;
use Tests\TestCase;

class InboxOperationsTest extends TestCase
{
    use BypassesPairing, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bypassPairing();
        $this->seed(RolesAndPermissionsSeeder::class);
        Department::firstOrCreate(['name' => 'Support'], ['is_active' => true]);
    }

    private function staff(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function ticket(User $owner, array $over = []): Ticket
    {
        $department = Department::firstOrCreate(['name' => 'Support'], ['is_active' => true]);

        return Ticket::create(array_merge([
            'uid' => Ticket::generateUid(),
            'user_id' => $owner->id,
            'department_id' => $department->id,
            'subject' => 'Inbox ops ticket',
            'body' => 'Body',
            'priority' => 'medium',
            'status' => 'open',
            'source' => 'web',
        ], $over));
    }

    public function test_email_webhook_requires_configuration_and_valid_secret(): void
    {
        config(['helpdesk.inbound.secret' => null]);

        $this->postJson('/api/email/webhook', ['from' => 'a@example.com', 'subject' => 'Hi'])
            ->assertStatus(503);

        config(['helpdesk.inbound.secret' => 'whsec-test']);

        $this->postJson('/api/email/webhook', ['from' => 'a@example.com', 'subject' => 'Hi'])
            ->assertStatus(403);

        $this->withHeader('X-Email-Webhook-Secret', 'whsec-test')
            ->postJson('/api/email/webhook', [
                'from' => 'webhook-user@example.com',
                'from_name' => 'Webhook User',
                'subject' => 'Need help via webhook',
                'text' => 'Hello from the email provider.',
                'message_id' => 'webhook-msg-1',
            ])
            ->assertCreated()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('tickets', ['source' => 'email', 'subject' => 'Need help via webhook']);
        $this->assertDatabaseHas('email_logs', ['message_id' => 'webhook-msg-1', 'status' => 'parsed']);
    }

    public function test_email_webhook_routes_mailbox_to_department(): void
    {
        Department::create(['name' => 'Billing', 'is_active' => true]);
        Department::create(['name' => 'Technical', 'is_active' => true]);

        config([
            'helpdesk.inbound.secret' => 'whsec-test',
            'helpdesk.inbound.mailboxes' => ['billing@example.com' => 'Billing'],
        ]);

        $billing = Department::where('name', 'Billing')->first();

        $response = $this->withHeader('X-Email-Webhook-Secret', 'whsec-test')
            ->postJson('/api/email/webhook', [
                'from' => 'routed@example.com',
                'to' => 'Billing <billing@example.com>',
                'subject' => 'Invoice question',
                'text' => 'Please check my invoice.',
            ]);

        $response->assertCreated();

        $ticket = Ticket::where('subject', 'Invoice question')->firstOrFail();
        $this->assertSame($billing->id, $ticket->department_id);
    }

    public function test_email_parse_command_creates_ticket_from_json_file(): void
    {
        Department::create(['name' => 'Support', 'is_active' => true]);

        $path = tempnam(sys_get_temp_dir(), 'emailparse');
        file_put_contents($path, json_encode([
            'from' => 'cli-user@example.com',
            'subject' => 'Parsed from CLI',
            'text' => 'Piped through email:parse.',
        ]));

        try {
            $this->artisan('email:parse', ['--file' => $path])->assertSuccessful();
        } finally {
            @unlink($path);
        }

        $this->assertDatabaseHas('tickets', ['source' => 'email', 'subject' => 'Parsed from CLI']);
    }

    public function test_ticket_snooze_sets_deadline_and_wakes_with_notification(): void
    {
        $admin = $this->staff('admin');
        $agent = $this->staff('agent');
        $owner = User::factory()->create();
        $ticket = $this->ticket($owner, ['assigned_to' => $agent->id]);

        $this->actingAs($admin)
            ->post("/admin/tickets/{$ticket->id}/snooze", ['hours' => 2])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertNotNull($ticket->snoozed_until);
        $this->assertTrue($ticket->snoozed_until->isFuture());

        $this->travel(3)->hours();

        $this->artisan('tickets:snooze')->assertSuccessful();

        $this->assertNull($ticket->fresh()->snoozed_until);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $agent->id,
            'type' => 'ticket.snoozed_due',
        ]);
    }

    public function test_customer_reply_clears_snooze(): void
    {
        $owner = User::factory()->create();
        $ticket = $this->ticket($owner, ['snoozed_until' => now()->addDay()]);

        app(TicketService::class)->addReply($ticket, $owner->id, 'Customer follow-up', false);

        $this->assertNull($ticket->fresh()->snoozed_until);
    }

    public function test_skill_based_assignment_matches_tags_and_respects_capacity(): void
    {
        Setting::set('assignment.strategy', 'skills');

        $billingAgent = $this->staff('agent');
        $billingAgent->update(['skills' => ['billing'], 'max_open_tickets' => 5]);

        $technicalAgent = $this->staff('agent');
        $technicalAgent->update(['skills' => ['technical'], 'max_open_tickets' => 1]);

        $owner = User::factory()->create();

        $billingTag = Tag::firstOrCreate(['name' => 'billing'], ['color' => 'blue']);
        $technicalTag = Tag::firstOrCreate(['name' => 'technical'], ['color' => 'green']);

        $billingTicket = $this->ticket($owner);
        $billingTicket->tags()->attach($billingTag->id);

        $this->assertSame($billingAgent->id, app(TicketAssignmentService::class)->autoAssign($billingTicket));

        $fullTechnicalTicket = $this->ticket($owner, ['assigned_to' => $technicalAgent->id, 'status' => 'open']);
        $technicalTicket = $this->ticket($owner);
        $technicalTicket->tags()->attach($technicalTag->id);

        // Technical agent is at capacity (1/1), so the skilled fallback picks the available billing agent.
        $this->assertSame($billingAgent->id, app(TicketAssignmentService::class)->autoAssign($technicalTicket));
    }

    public function test_chatops_mirrors_events_to_slack_webhook(): void
    {
        config(['services.chatops.slack_webhook' => 'https://hooks.slack.test/services/T/B/X']);
        Http::fake();

        $owner = User::factory()->create();

        $ticket = app(TicketService::class)->createTicket([
            'user_id' => $owner->id,
            'department_id' => Department::where('name', 'Support')->value('id'),
            'subject' => 'ChatOps ticket',
            'body' => 'Notify Slack.',
        ]);

        Http::assertSent(fn ($request) => $request->url() === 'https://hooks.slack.test/services/T/B/X'
            && str_contains((string) $request['text'], $ticket->uid));
    }
}
