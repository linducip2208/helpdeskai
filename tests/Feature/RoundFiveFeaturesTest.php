<?php

namespace Tests\Feature;

use App\Events\ConversationMessageSent;
use App\Events\ConversationTyping;
use App\Mail\AdminBulkMail;
use App\Models\AiFeatureConfig;
use App\Models\AiProvider;
use App\Models\AiProviderModel;
use App\Models\Conversation;
use App\Models\Department;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeCategory;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TotpService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\BypassesPairing;
use Tests\TestCase;

class RoundFiveFeaturesTest extends TestCase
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

    private function configureAiFeature(string $featureKey): void
    {
        $provider = AiProvider::create([
            'name' => 'AI Test '.$featureKey,
            'api_format' => 'openai_compatible',
            'base_url' => 'https://ai.example',
            'api_key_encrypted' => encrypt('k'),
            'is_active' => true,
            'priority' => 10,
            'timeout_seconds' => 10,
            'max_retries' => 1,
        ]);
        $model = AiProviderModel::create([
            'provider_id' => $provider->id,
            'model_id' => 'test-model',
            'display_name' => 'Test',
            'capability' => 'chat',
            'is_active' => true,
        ]);
        AiFeatureConfig::firstOrCreate(['feature_key' => $featureKey], [
            'provider_id' => $provider->id,
            'model_id' => $model->id,
            'is_enabled' => true,
        ]);
    }

    private function ticket(User $owner, array $over = []): Ticket
    {
        return Ticket::create(array_merge([
            'uid' => Ticket::generateUid(),
            'user_id' => $owner->id,
            'department_id' => Department::where('name', 'Support')->value('id'),
            'subject' => 'Round five ticket',
            'body' => 'Body',
            'priority' => 'medium',
            'status' => 'open',
            'source' => 'web',
        ], $over));
    }

    public function test_guest_chat_creates_conversation_and_messages(): void
    {
        $this->get('/chat')->assertOk()->assertSee('Live Chat');

        $this->assertDatabaseCount('conversations', 1);
        $conversation = Conversation::firstOrFail();
        $this->assertTrue($conversation->user->hasRole('customer'));

        $this->post('/chat/message', ['body' => 'Halo, saya butuh bantuan'])->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $conversation->user_id]);
        $this->assertDatabaseHas('conversation_messages', [
            'conversation_id' => $conversation->id,
            'sender_type' => 'customer',
            'body' => 'Halo, saya butuh bantuan',
        ]);

        $this->getJson('/chat/messages')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonFragment(['body' => 'Halo, saya butuh bantuan']);
    }

    public function test_conversation_can_be_converted_to_ticket_with_transcript(): void
    {
        $guest = User::factory()->create();
        $guest->assignRole('customer');
        $conversation = Conversation::create([
            'user_id' => $guest->id,
            'subject' => 'Guest chat about billing',
            'status' => 'open',
            'last_message_at' => now(),
        ]);
        $conversation->messages()->create([
            'user_id' => $guest->id,
            'body' => 'Please check my invoice.',
            'type' => 'text',
            'sender_type' => 'customer',
        ]);

        $admin = $this->staff('admin');

        $response = $this->actingAs($admin)->post("/admin/conversations/{$conversation->id}/convert");
        $response->assertRedirect();

        $conversation->refresh();
        $this->assertNotNull($conversation->converted_ticket_id);

        $ticket = Ticket::findOrFail($conversation->converted_ticket_id);
        $this->assertSame('chat', $ticket->source);
        $this->assertSame($guest->id, $ticket->user_id);
        $this->assertStringContainsString('Customer: Please check my invoice.', $ticket->body);
        $this->assertDatabaseHas('conversation_messages', [
            'conversation_id' => $conversation->id,
            'sender_type' => 'system',
        ]);

        $this->actingAs($admin)
            ->post("/admin/conversations/{$conversation->id}/convert")
            ->assertRedirect();
        $this->assertSame(1, Ticket::count());
    }

    public function test_chat_attachment_typing_broadcast_and_read_tracking(): void
    {
        Storage::fake('local');
        Event::fake([ConversationMessageSent::class, ConversationTyping::class]);

        $customer = User::factory()->create();
        $customer->assignRole('customer');
        $agent = $this->staff('agent');

        $conversation = Conversation::create([
            'user_id' => $customer->id,
            'assigned_to' => $agent->id,
            'subject' => 'Attachment chat',
            'status' => 'open',
            'last_message_at' => now(),
        ]);

        $this->actingAs($customer)
            ->post("/conversations/{$conversation->id}/message", [
                'body' => 'Here is my file',
                'attachment' => UploadedFile::fake()->create('invoice.pdf', 120, 'application/pdf'),
            ])
            ->assertRedirect();

        $message = $conversation->messages()->where('type', 'file')->firstOrFail();
        $this->assertSame('customer', $message->sender_type);
        $this->assertSame('invoice.pdf', $message->metadata['file_name']);
        Storage::disk('local')->assertExists($message->metadata['path']);
        Event::assertDispatched(ConversationMessageSent::class);

        $this->actingAs($customer)
            ->postJson("/conversations/{$conversation->id}/typing")
            ->assertNoContent();
        Event::assertDispatched(ConversationTyping::class);

        $this->actingAs($agent)
            ->get("/admin/conversations/{$conversation->id}/messages/{$message->id}/attachment")
            ->assertOk();

        $other = User::factory()->create();
        $this->actingAs($other)
            ->get("/conversations/{$conversation->id}/messages/{$message->id}/attachment")
            ->assertForbidden();

        $agentReply = $conversation->messages()->create([
            'user_id' => $agent->id,
            'body' => 'Looking into it.',
            'type' => 'text',
            'sender_type' => 'agent',
        ]);
        $this->assertNull($agentReply->read_at);

        $this->actingAs($customer)->get("/conversations/{$conversation->id}")->assertOk();
        $this->assertNotNull($agentReply->fresh()->read_at);
    }

    public function test_ai_chat_autoreply_creates_ai_message(): void
    {
        $this->configureAiFeature('chat.autoreply');

        Http::fake(['*' => Http::response([
            'choices' => [['message' => ['content' => 'Halo! Saya asisten AI, ada yang bisa dibantu?']]],
            'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 8],
        ], 200)]);

        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $conversation = Conversation::create([
            'user_id' => $customer->id,
            'subject' => 'AI chat',
            'status' => 'open',
            'last_message_at' => now(),
        ]);

        $this->actingAs($customer)
            ->post("/conversations/{$conversation->id}/message", ['body' => 'Halo, ada yang bisa bantu?'])
            ->assertRedirect();

        $this->assertDatabaseHas('conversation_messages', [
            'conversation_id' => $conversation->id,
            'sender_type' => 'ai',
            'body' => 'Halo! Saya asisten AI, ada yang bisa dibantu?',
        ]);
    }

    public function test_ai_kb_search_expands_keywords_and_falls_back(): void
    {
        $category = KnowledgeCategory::firstOrCreate(['slug' => 'guides'], ['name' => 'Guides', 'is_active' => true]);
        $author = User::factory()->create();
        KnowledgeArticle::create([
            'title' => 'Reset password akun',
            'slug' => 'reset-password-akun',
            'category_id' => $category->id,
            'user_id' => $author->id,
            'content' => 'Cara reset password lewat halaman login.',
            'status' => 'published',
            'language' => 'id',
            'visibility' => 'public',
        ]);

        $this->configureAiFeature('kb.search');

        Http::fake(['*' => Http::response([
            'choices' => [['message' => ['content' => '{"keywords":["reset","password"]}']]],
            'usage' => ['prompt_tokens' => 5, 'completion_tokens' => 5],
        ], 200)]);

        $this->getJson('/knowledge-base/ai-search?q=bagaimana+reset+password')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.keywords.0', 'reset')
            ->assertJsonFragment(['title' => 'Reset password akun']);

        Http::fake(['*' => Http::response('down', 500)]);
        $this->getJson('/knowledge-base/ai-search?q=reset+password')
            ->assertOk()
            ->assertJsonFragment(['title' => 'Reset password akun']);
    }

    public function test_kb_renders_markdown_rich_text(): void
    {
        $category = KnowledgeCategory::firstOrCreate(['slug' => 'guides'], ['name' => 'Guides', 'is_active' => true]);
        $author = User::factory()->create();
        $article = KnowledgeArticle::create([
            'title' => 'Markdown Guide',
            'slug' => 'markdown-guide',
            'category_id' => $category->id,
            'user_id' => $author->id,
            'content' => "## Steps\n\nUse **strong** text and [link](https://example.com).\n\n<script>alert(1)</script>",
            'status' => 'published',
            'language' => 'id',
            'visibility' => 'public',
        ]);

        $response = $this->get('/knowledge-base/'.$article->slug);
        $response->assertOk();
        $response->assertSee('<h2>Steps</h2>', false);
        $response->assertSee('<strong>strong</strong>', false);
        $response->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_kanban_board_and_pdf_export(): void
    {
        $admin = $this->staff('admin');
        $owner = User::factory()->create();
        $ticket = $this->ticket($owner, ['subject' => 'Kanban card ticket']);

        $this->actingAs($admin)
            ->get('/admin/tickets/kanban')
            ->assertOk()
            ->assertSee('Kanban card ticket')
            ->assertSee('In Progress');

        $this->actingAs($admin)
            ->get(route('admin.tickets.kanban', ['assigned_to' => 999]))
            ->assertOk();

        $pdf = $this->actingAs($admin)->get('/admin/tickets/'.$ticket->id.'/pdf');
        $pdf->assertOk();
        $pdf->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    public function test_admin_can_queue_bulk_email_by_role(): void
    {
        Mail::fake();

        $admin = $this->staff('admin');
        $agent = $this->staff('agent');
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $this->actingAs($admin)
            ->post('/admin/users/bulk-email', [
                'subject' => 'Maintenance window',
                'body' => 'System maintenance tonight.',
                'roles' => ['agent'],
                'active_only' => 1,
            ])
            ->assertRedirect();

        Mail::assertQueued(AdminBulkMail::class, fn (AdminBulkMail $mail) => $mail->hasTo($agent->email));
        Mail::assertNotQueued(AdminBulkMail::class, fn (AdminBulkMail $mail) => $mail->hasTo($customer->email));
    }

    public function test_local_totp_qr_svg_has_no_external_url(): void
    {
        $svg = app(TotpService::class)->qrSvg('otpauth://totp/HelpDesk%20AI:test@example.com?secret=ABCDEF');

        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringNotContainsString('qrserver', $svg);
    }
}
