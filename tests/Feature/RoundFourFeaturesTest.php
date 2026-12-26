<?php

namespace Tests\Feature;

use App\Jobs\SendChannelMessage;
use App\Models\Department;
use App\Models\FeedbackPost;
use App\Models\Ticket;
use App\Models\TicketApproval;
use App\Models\TicketReply;
use App\Models\User;
use App\Services\Channels\ChannelManager;
use App\Services\Channels\SmsChannel;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\BypassesPairing;
use Tests\TestCase;

class RoundFourFeaturesTest extends TestCase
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
        return Ticket::create(array_merge([
            'uid' => Ticket::generateUid(),
            'user_id' => $owner->id,
            'department_id' => Department::where('name', 'Support')->value('id'),
            'subject' => 'Approval ticket',
            'body' => 'Body',
            'priority' => 'medium',
            'status' => 'open',
            'source' => 'web',
        ], $over));
    }

    public function test_ticket_approval_request_and_decision_workflow(): void
    {
        $agent = $this->staff('agent');
        $admin = $this->staff('admin');
        $owner = User::factory()->create();
        $ticket = $this->ticket($owner);

        $this->actingAs($agent)
            ->post("/admin/tickets/{$ticket->id}/approvals", ['reason' => 'Refund Rp100.000'])
            ->assertRedirect();

        $approval = TicketApproval::where('ticket_id', $ticket->id)->firstOrFail();
        $this->assertSame('pending', $approval->status);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $admin->id,
            'type' => 'ticket.approval_requested',
        ]);

        $this->actingAs($admin)
            ->post("/admin/tickets/{$ticket->id}/approvals/{$approval->id}/decide", [
                'decision' => 'approved',
                'note' => 'Disetujui supervisor.',
            ])
            ->assertRedirect();

        $approval->refresh();
        $this->assertSame('approved', $approval->status);
        $this->assertSame($admin->id, $approval->reviewer_id);
        $this->assertNotNull($approval->decided_at);
        $this->assertDatabaseHas('ticket_replies', [
            'ticket_id' => $ticket->id,
            'is_internal' => true,
            'user_id' => $admin->id,
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $agent->id,
            'type' => 'ticket.approval_approved',
        ]);

        $this->actingAs($admin)
            ->post("/admin/tickets/{$ticket->id}/approvals/{$approval->id}/decide", [
                'decision' => 'rejected',
            ])
            ->assertStatus(422);
    }

    public function test_requester_cannot_decide_own_approval_request(): void
    {
        $admin = $this->staff('admin');
        $owner = User::factory()->create();
        $ticket = $this->ticket($owner);

        $this->actingAs($admin)
            ->post("/admin/tickets/{$ticket->id}/approvals", ['reason' => 'Self request'])
            ->assertRedirect();

        $approval = TicketApproval::where('ticket_id', $ticket->id)->firstOrFail();

        $this->actingAs($admin)
            ->post("/admin/tickets/{$ticket->id}/approvals/{$approval->id}/decide", ['decision' => 'approved'])
            ->assertForbidden();

        $this->assertSame('pending', $approval->fresh()->status);
    }

    public function test_feedback_board_submit_vote_and_admin_moderation(): void
    {
        $user = User::factory()->create();
        $admin = $this->staff('admin');

        $this->actingAs($user)
            ->post('/feedback', [
                'title' => 'Add dark mode to portal',
                'body' => 'Please add a dark theme for the customer portal.',
            ])
            ->assertRedirect();

        $post = FeedbackPost::firstOrFail();
        $this->assertSame('open', $post->status);

        $this->get('/feedback')->assertOk()->assertSee('Add dark mode to portal');
        $this->get('/feedback/'.$post->id)->assertOk()->assertSee('Add dark mode to portal');

        $this->actingAs($user)
            ->postJson('/feedback/'.$post->id.'/vote')
            ->assertOk()
            ->assertJsonPath('data.voted', true)
            ->assertJsonPath('data.votes_count', 1);

        $this->actingAs($user)
            ->postJson('/feedback/'.$post->id.'/vote')
            ->assertOk()
            ->assertJsonPath('data.voted', false)
            ->assertJsonPath('data.votes_count', 0);

        $this->actingAs($admin)
            ->put('/admin/feedback/'.$post->id, ['status' => 'planned', 'is_pinned' => 1])
            ->assertRedirect();

        $post->refresh();
        $this->assertSame('planned', $post->status);
        $this->assertTrue($post->is_pinned);

        $this->actingAs($admin)->get('/admin/feedback')->assertOk();
    }

    public function test_sms_webhook_and_outbound_gateway(): void
    {
        config([
            'services.sms.base_url' => 'https://sms-gateway.test/send',
            'services.sms.api_key' => 'sms-key',
            'services.sms.from' => 'HELPDESK',
            'services.sms.webhook_secret' => 'sms-secret',
        ]);

        $this->postJson('/webhooks/sms', ['from' => '628111', 'text' => 'Halo'])
            ->assertForbidden();

        $this->postJson('/webhooks/sms', [
            'from' => '628111',
            'name' => 'Budi',
            'text' => 'Butuh bantuan via SMS',
            'id' => 'sms-1',
        ], ['X-SMS-Webhook-Secret' => 'sms-secret'])
            ->assertOk()
            ->assertJsonPath('data.ingested', 1);

        $this->assertDatabaseHas('users', ['phone' => '628111']);
        $this->assertDatabaseHas('tickets', ['subject' => 'Butuh bantuan via SMS']);

        Http::fake(['https://sms-gateway.test/send' => Http::response(['id' => 'gw-1'], 200)]);

        $driver = app(SmsChannel::class);
        $this->assertTrue($driver->enabled());
        $this->assertSame('gw-1', $driver->send('628111', 'Balasan agent'));

        Http::assertSent(fn ($request) => $request->url() === 'https://sms-gateway.test/send'
            && $request['to'] === '628111'
            && $request['from'] === 'HELPDESK'
            && $request->hasHeader('Authorization', 'Bearer sms-key'));

        $owner = User::factory()->create(['phone' => '628999']);
        $agent = $this->staff('agent');
        $ticket = $this->ticket($owner, ['assigned_to' => $agent->id]);
        $reply = TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $agent->id,
            'body' => 'Sudah kami cek ya.',
            'is_internal' => false,
            'source' => 'web',
        ]);

        (new SendChannelMessage($ticket->id, $reply->id))->handle(app(ChannelManager::class));

        Http::assertSent(fn ($request) => $request->url() === 'https://sms-gateway.test/send'
            && $request['to'] === '628999'
            && str_contains((string) $request['message'], 'Sudah kami cek ya.'));
    }

    public function test_metrics_endpoint_is_token_protected(): void
    {
        config(['services.metrics.token' => null]);
        $this->get('/metrics')->assertNotFound();

        config(['services.metrics.token' => 'metrics-secret']);

        $this->get('/metrics')->assertForbidden();
        $this->get('/metrics', ['Authorization' => 'Bearer wrong'])->assertForbidden();

        $owner = User::factory()->create();
        $this->ticket($owner);

        $response = $this->get('/metrics', ['Authorization' => 'Bearer metrics-secret']);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/plain; version=0.0.4; charset=utf-8');
        $body = $response->getContent();
        $this->assertStringContainsString('helpdesk_tickets_open 1', $body);
        $this->assertStringContainsString('helpdesk_tickets_by_status{status="open"} 1', $body);
        $this->assertStringContainsString('helpdesk_queue_failed', $body);
        $this->assertStringContainsString('helpdesk_ai_calls_today', $body);
    }
}
