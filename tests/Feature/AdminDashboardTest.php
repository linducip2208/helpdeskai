<?php

namespace Tests\Feature;

use App\Models\AiProvider;
use App\Models\AiProviderModel;
use App\Models\AiUsageLog;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\BypassesPairing;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use BypassesPairing, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bypassPairing();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_dashboard_renders_its_responsive_overview_and_empty_states(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('class="admin-dashboard"', false)
            ->assertSee('aria-label="Key support metrics"', false)
            ->assertSee('Ticket distribution')
            ->assertSee('No ticket activity yet')
            ->assertSee('SLA At Risk')
            ->assertSee('SLA Breached');
    }

    public function test_ai_monthly_cost_excludes_same_month_from_previous_years(): void
    {
        Carbon::setTestNow('2026-03-15 12:00:00');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $provider = AiProvider::create([
            'name' => 'Dashboard test provider',
            'api_format' => 'openai_compatible',
            'base_url' => 'https://example.test/v1',
            'api_key_encrypted' => 'test-key',
        ]);
        $model = AiProviderModel::create([
            'provider_id' => $provider->id,
            'model_id' => 'dashboard-test',
            'display_name' => 'Dashboard test model',
            'capability' => 'chat',
        ]);

        $currentMonth = now()->startOfMonth()->addDays(2);
        $previousYear = $currentMonth->copy()->subYear();

        foreach ([
            [$currentMonth, 1.2345],
            [$previousYear, 50.0000],
        ] as [$createdAt, $cost]) {
            AiUsageLog::create([
                'provider_id' => $provider->id,
                'model_id' => $model->id,
                'feature_key' => 'dashboard_test',
                'cost_estimated' => $cost,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }

        Cache::flush();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('<strong>1.2345</strong>', false)
            ->assertDontSee('51.2345');
    }

    public function test_sla_attention_lists_prioritize_the_earliest_due_date(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $department = Department::create(['name' => 'Support', 'is_active' => true]);

        $this->createSlaTicket($admin, $department, 'RISK-LATE', now()->addHours(5), false);
        $this->createSlaTicket($admin, $department, 'RISK-EARLY', now()->addHour(), false);
        $this->createSlaTicket($admin, $department, 'BREACHED-RECENT', now()->subHours(2), true);
        $this->createSlaTicket($admin, $department, 'BREACHED-OLDEST', now()->subDay(), true);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertOk();

        $html = $response->getContent();
        $riskStart = strpos($html, 'id="dashboard-sla-risk-title"');
        $breachedStart = strpos($html, 'id="dashboard-sla-breached-title"');
        $usersStart = strpos($html, 'id="dashboard-recent-users-title"');

        $this->assertNotFalse($riskStart);
        $this->assertNotFalse($breachedStart);
        $this->assertNotFalse($usersStart);

        $riskSection = substr($html, $riskStart, $breachedStart - $riskStart);
        $breachedSection = substr($html, $breachedStart, $usersStart - $breachedStart);
        $riskEarly = strpos($riskSection, 'RISK-EARLY');
        $riskLate = strpos($riskSection, 'RISK-LATE');
        $breachedOldest = strpos($breachedSection, 'BREACHED-OLDEST');
        $breachedRecent = strpos($breachedSection, 'BREACHED-RECENT');

        $this->assertNotFalse($riskEarly);
        $this->assertNotFalse($riskLate);
        $this->assertNotFalse($breachedOldest);
        $this->assertNotFalse($breachedRecent);
        $this->assertLessThan($riskLate, $riskEarly);
        $this->assertLessThan($breachedRecent, $breachedOldest);
    }

    private function createSlaTicket(
        User $owner,
        Department $department,
        string $uid,
        Carbon $dueAt,
        bool $breached,
    ): Ticket {
        return Ticket::create([
            'uid' => $uid,
            'user_id' => $owner->id,
            'department_id' => $department->id,
            'subject' => 'Dashboard SLA '.$uid,
            'body' => 'SLA ordering test',
            'priority' => 'medium',
            'status' => 'open',
            'source' => 'web',
            'sla_due_at' => $dueAt,
            'sla_warned_at' => now()->subMinutes(5),
            'sla_breached' => $breached,
        ]);
    }
}
