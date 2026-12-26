<?php

namespace Tests\Feature;

use App\Mail\DailyDigestMail;
use App\Models\AiFeatureConfig;
use App\Models\AiProvider;
use App\Models\AiProviderModel;
use App\Models\Department;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeCategory;
use App\Models\Ticket;
use App\Models\User;
use App\Services\KnowledgeRagService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\BypassesPairing;
use Tests\TestCase;

class PhaseTwoFeaturesTest extends TestCase
{
    use BypassesPairing, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bypassPairing();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function staff(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function category(): KnowledgeCategory
    {
        return KnowledgeCategory::firstOrCreate(
            ['slug' => 'guides'],
            ['name' => 'Guides', 'is_active' => true]
        );
    }

    private function article(string $title, array $over = []): KnowledgeArticle
    {
        $author = User::factory()->create();

        return KnowledgeArticle::create(array_merge([
            'title' => $title,
            'slug' => Str::slug($title).'-'.uniqid(),
            'category_id' => $this->category()->id,
            'user_id' => $author->id,
            'content' => 'Content about '.$title,
            'status' => 'published',
            'language' => 'id',
            'visibility' => 'public',
        ], $over));
    }

    public function test_internal_kb_articles_hidden_from_public_portal_and_rag(): void
    {
        $public = $this->article('Public reset password guide', ['is_featured' => true]);
        $internal = $this->article('Internal only runbook', [
            'visibility' => 'internal',
            'content' => 'zzyzxinternalrunbook secret steps',
        ]);

        $this->get('/knowledge-base')
            ->assertOk()
            ->assertSee($public->title)
            ->assertDontSee($internal->title);

        $this->get('/knowledge-base/'.$internal->slug)->assertNotFound();
        $this->get('/knowledge-base/'.$public->slug)->assertOk();

        $hits = app(KnowledgeRagService::class)->retrieve('zzyzxinternalrunbook');
        $this->assertSame([], $hits);
    }

    public function test_kb_admin_can_set_language_and_visibility(): void
    {
        $admin = $this->staff('admin');
        $article = $this->article('Editable article');

        $this->actingAs($admin)
            ->put('/admin/knowledge/'.$article->id, [
                'title' => 'Editable article',
                'category_id' => $this->category()->id,
                'content' => 'Updated content',
                'status' => 'published',
                'language' => 'en',
                'visibility' => 'internal',
                'tags' => 'security, internal',
            ])
            ->assertRedirect();

        $article->refresh();
        $this->assertSame('en', $article->language);
        $this->assertSame('internal', $article->visibility);

        $this->actingAs($admin)
            ->post('/admin/knowledge', [
                'title' => 'Fresh English Article',
                'category_id' => $this->category()->id,
                'content' => 'Body',
                'status' => 'published',
                'language' => 'en',
                'visibility' => 'public',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('knowledge_articles', [
            'title' => 'Fresh English Article',
            'language' => 'en',
            'visibility' => 'public',
        ]);
    }

    public function test_ai_translate_and_rewrite_endpoints(): void
    {
        $provider = AiProvider::create([
            'name' => 'AI Test',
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
        foreach (['ticket.translate', 'ticket.rewrite'] as $feature) {
            AiFeatureConfig::firstOrCreate(['feature_key' => $feature], [
                'provider_id' => $provider->id,
                'model_id' => $model->id,
                'is_enabled' => true,
            ]);
        }

        Http::fake(['*' => Http::response([
            'choices' => [['message' => ['content' => 'Translated/rewritten reply']]],
            'usage' => ['prompt_tokens' => 5, 'completion_tokens' => 5],
        ], 200)]);

        $admin = $this->staff('admin');
        $owner = User::factory()->create();
        $department = Department::create(['name' => 'Support', 'is_active' => true]);
        $ticket = Ticket::create([
            'uid' => Ticket::generateUid(),
            'user_id' => $owner->id,
            'department_id' => $department->id,
            'subject' => 'AI Assist',
            'body' => 'Body',
            'priority' => 'medium',
            'status' => 'open',
            'source' => 'web',
        ]);

        $this->actingAs($admin)
            ->postJson('/admin/tickets/'.$ticket->id.'/ai-translate', [
                'text' => 'Halo, bagaimana status tiket saya?',
                'target' => 'en',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.raw', 'Translated/rewritten reply');

        $this->actingAs($admin)
            ->postJson('/admin/tickets/'.$ticket->id.'/ai-rewrite', [
                'text' => 'please fix it now',
                'tone' => 'empathetic',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.raw', 'Translated/rewritten reply');

        $this->actingAs($admin)
            ->postJson('/admin/tickets/'.$ticket->id.'/ai-rewrite', [
                'text' => 'hello',
                'tone' => 'invalid-tone',
            ])
            ->assertUnprocessable();
    }

    public function test_daily_digest_command_queues_mail_to_admins(): void
    {
        Mail::fake();

        $admin = $this->staff('admin');

        $this->artisan('reports:digest', ['--date' => '2026-12-25'])->assertSuccessful();

        Mail::assertQueued(DailyDigestMail::class, function (DailyDigestMail $mail) use ($admin) {
            return $mail->hasTo($admin->email) && $mail->date === '2026-12-25';
        });
    }
}
