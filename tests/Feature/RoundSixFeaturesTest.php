<?php

namespace Tests\Feature;

use App\Jobs\PredictTicketSla;
use App\Models\AiFeatureConfig;
use App\Models\AiProvider;
use App\Models\AiProviderModel;
use App\Models\Department;
use App\Models\KbGapSuggestion;
use App\Models\KbSearch;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeCategory;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\BypassesPairing;
use Tests\TestCase;

class RoundSixFeaturesTest extends TestCase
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

    public function test_predictive_sla_job_sets_due_date_and_manual_endpoint_works(): void
    {
        $this->configureAiFeature('ticket.predict');

        Http::fake(['*' => Http::response([
            'choices' => [['message' => ['content' => '{"resolution_minutes":180,"confidence":0.9,"reason":"Medium complexity billing issue"}']]],
            'usage' => ['prompt_tokens' => 20, 'completion_tokens' => 15],
        ], 200)]);
        $owner = User::factory()->create();
        $ticket = app(TicketService::class)->createTicket([
            'user_id' => $owner->id,
            'department_id' => Department::where('name', 'Support')->value('id'),
            'subject' => 'Billing question',
            'body' => 'Please explain my invoice.',
        ]);

        $ticket->refresh();
        $this->assertSame(180, $ticket->ai_sla_prediction['resolution_minutes']);
        $this->assertEquals(0.9, $ticket->ai_sla_prediction['confidence']);
        $this->assertTrue($ticket->ai_sla_prediction['applied']);
        $this->assertNotNull($ticket->sla_due_at);
        $this->assertEquals(
            $ticket->created_at->copy()->addMinutes(180)->timestamp,
            $ticket->sla_due_at->timestamp
        );
    }

    public function test_manual_predict_sla_endpoint_updates_prediction(): void
    {
        $this->configureAiFeature('ticket.predict');

        Http::fake(['*' => Http::response([
            'choices' => [['message' => ['content' => '{"resolution_minutes":45,"confidence":0.8,"reason":"Simple"}']]],
            'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 8],
        ], 200)]);

        $owner = User::factory()->create();
        $department = Department::where('name', 'Support')->first();
        $ticket = Ticket::create([
            'uid' => Ticket::generateUid(),
            'user_id' => $owner->id,
            'department_id' => $department->id,
            'subject' => 'Manual predict ticket',
            'body' => 'Body',
            'priority' => 'medium',
            'status' => 'open',
            'source' => 'web',
        ]);

        $admin = $this->staff('admin');

        $this->actingAs($admin)
            ->postJson("/admin/tickets/{$ticket->id}/ai-predict-sla")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.prediction.resolution_minutes', 45);

        $ticket->refresh();
        $this->assertSame(45, $ticket->ai_sla_prediction['resolution_minutes']);
        $this->assertEquals(
            $ticket->created_at->copy()->addMinutes(45)->timestamp,
            $ticket->sla_due_at->timestamp
        );
    }

    public function test_predictive_sla_rejects_invalid_prediction_and_keeps_existing_sla(): void
    {
        $this->configureAiFeature('ticket.predict');
        $owner = User::factory()->create();
        $department = Department::where('name', 'Support')->first();

        $existingDue = now()->addHours(8);

        Http::fake(['*' => Http::response([
            'choices' => [['message' => ['content' => 'not json']]],
            'usage' => ['prompt_tokens' => 5, 'completion_tokens' => 2],
        ], 200)]);

        $ticket = Ticket::create([
            'uid' => Ticket::generateUid(),
            'user_id' => $owner->id,
            'department_id' => $department->id,
            'subject' => 'Invalid prediction ticket',
            'body' => 'Body',
            'priority' => 'medium',
            'status' => 'open',
            'source' => 'web',
            'sla_due_at' => $existingDue,
        ]);

        PredictTicketSla::dispatchSync($ticket->id);

        $ticket->refresh();
        $this->assertNull($ticket->ai_sla_prediction);
        $this->assertEquals($existingDue->timestamp, $ticket->sla_due_at->timestamp);
    }

    public function test_kb_gap_detection_command_and_admin_flow(): void
    {
        $this->configureAiFeature('kb.gap');

        KnowledgeCategory::create(['name' => 'Guides', 'slug' => 'guides', 'is_active' => true]);
        $owner = User::factory()->create();
        $ticket = Ticket::create([
            'uid' => Ticket::generateUid(),
            'user_id' => $owner->id,
            'department_id' => Department::where('name', 'Support')->value('id'),
            'subject' => 'How do I get a refund?',
            'body' => 'Refund body',
            'priority' => 'medium',
            'status' => 'resolved',
            'source' => 'web',
        ]);
        KbSearch::create([
            'query' => 'refund policy',
            'results_count' => 0,
            'language' => 'en',
        ]);

        Http::fake(['*' => Http::response([
            'choices' => [['message' => ['content' => '{"gaps":[{"topic":"Refunds","reason":"Many resolved tickets ask about refunds and KB search fails","suggested_title":"How to request a refund","priority":"high"}]}']]],
            'usage' => ['prompt_tokens' => 30, 'completion_tokens' => 25],
        ], 200)]);

        $this->artisan('kb:gaps')->assertSuccessful();

        $this->assertDatabaseHas('kb_gap_suggestions', [
            'suggested_title' => 'How to request a refund',
            'topic' => 'Refunds',
            'priority' => 'high',
            'status' => 'open',
        ]);

        $admin = $this->staff('admin');

        $this->actingAs($admin)
            ->get('/admin/kb-gaps')
            ->assertOk()
            ->assertSee('How to request a refund');

        $gap = KbGapSuggestion::firstOrFail();

        $this->actingAs($admin)
            ->post("/admin/kb-gaps/{$gap->id}/create-article")
            ->assertRedirect();

        $article = KnowledgeArticle::where('title', 'How to request a refund')->firstOrFail();
        $this->assertSame('draft', $article->status);
        $this->assertSame('converted', $gap->fresh()->status);
    }

    public function test_whitelabel_branding_settings_apply_to_public_and_admin_ui(): void
    {
        $admin = $this->staff('admin');

        $this->actingAs($admin)
            ->put('/admin/settings', [
                'site_name' => 'Acme Support',
                'site_description' => 'Acme help center',
                'support_email' => 'help@acme.test',
                'brand_tagline' => 'Fast help for Acme customers',
                'brand_logo_url' => 'https://cdn.acme.test/logo.png',
                'brand_primary_color' => '#ff5500',
                'brand_footer_text' => 'Acme Footer',
            ])
            ->assertRedirect();

        $this->assertSame('Acme Support', Setting::get('site_name'));
        $this->assertSame('#ff5500', Setting::get('brand_primary_color'));

        $this->get('/')->assertOk()->assertSee('Acme Support')->assertSee('#ff5500');
        $this->post('/logout');
        $this->get('/login')->assertOk()->assertSee('Acme Support')->assertSee('Fast help for Acme customers');
        $this->get('/knowledge-base')->assertOk()->assertSee('Acme Support');

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Acme Support');

        // Invalid color is sanitized back to the safe default.
        $this->actingAs($admin)
            ->put('/admin/settings', ['brand_primary_color' => 'not-a-color'])
            ->assertRedirect();

        $this->assertSame('#066fd1', Setting::get('brand_primary_color'));
    }
}
