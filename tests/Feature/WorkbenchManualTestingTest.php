<?php

declare(strict_types=1);

namespace Tests\Feature;

use Cable8mm\LaravelPortone\Models\Payment;
use Cable8mm\Sparko\Models\SparkoSubscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Workbench\App\Models\User;
use Workbench\Database\Seeders\DatabaseSeeder;

class WorkbenchManualTestingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_the_seeder_creates_one_account_per_subscription_state(): void
    {
        $this->assertSame('ACTIVE', $this->subscription('demo@example.com')->status);
        $this->assertSame('TRIAL', $this->subscription('trial@example.com')->status);
        $this->assertSame('CANCELLED', $this->subscription('cancelled@example.com')->status);
        $this->assertSame('PAST_DUE', $this->subscription('pastdue@example.com')->status);
        $this->assertSame('EXPIRED', $this->subscription('expired@example.com')->status);
        $this->assertNull($this->subscription('free@example.com'));

        $seat = $this->subscription('seat@example.com');
        $this->assertSame('team', $seat->plan_id);
        $this->assertSame(3, (int) $seat->seat_quantity);
        $this->assertSame(14700, (int) $seat->renewal_amount);

        $demo = User::query()->where('email', 'demo@example.com')->first();
        $this->assertNotNull($demo);
        $this->assertDatabaseHas('portone_billing_keys', [
            'billable_id' => (string) $demo->getKey(),
            'issue_id' => 'bk-demo',
            'status' => 'ISSUED',
        ]);

        $pastdue = User::query()->where('email', 'pastdue@example.com')->first();
        $this->assertNotNull($pastdue);
        $this->assertTrue(Payment::query()
            ->where('billable_id', (string) $pastdue->getKey())
            ->where('status', 'FAILED')
            ->exists());
    }

    public function test_the_seeded_seat_user_reaches_the_seat_change_form(): void
    {
        config()->set('plans.plans', [$this->plan('team', true, false)]);

        $seat = User::query()->where('email', 'seat@example.com')->first();
        $this->assertNotNull($seat);

        $this->actingAs($seat)
            ->get(route('sparko.portal', $seat))
            ->assertOk()
            ->assertSee('좌석 변경')
            ->assertSee('3개');
    }

    public function test_the_member_gate_passes_subscribers_and_blocks_others(): void
    {
        $demo = User::query()->where('email', 'demo@example.com')->first();
        $free = User::query()->where('email', 'free@example.com')->first();
        $this->assertNotNull($demo);
        $this->assertNotNull($free);

        $this->actingAs($demo)->get('/member')->assertOk()->assertSee('member');
        $this->actingAs($free)->get('/member')->assertRedirect(route('sparko.portal', $free));
        $this->actingAs($free)->getJson('/member')->assertStatus(402);
    }

    public function test_the_sample_index_documents_every_manual_testing_account(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('수동 테스트 가이드')
            ->assertSee('trial@example.com')
            ->assertSee('pastdue@example.com')
            ->assertSee('구현 참조')
            ->assertSee('EnsureActiveSubscription');
    }

    private function subscription(string $email): ?SparkoSubscription
    {
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            return null;
        }

        return SparkoSubscription::query()
            ->where('billable_type', $user->getMorphClass())
            ->where('billable_id', (string) $user->getKey())
            ->first();
    }

    /**
     * @return array<string, mixed>
     */
    private function plan(string $id, bool $seatPricing, bool $archived): array
    {
        return [
            'id' => $id,
            'name' => '팀',
            'description' => '좌석 단위 요금제입니다.',
            'prices' => ['monthly' => 4900, 'yearly' => 49000],
            'trial_days' => 7,
            'features' => ['included' => ['프로젝트 무제한'], 'unavailable' => []],
            'options' => ['projects' => -1],
            'eligibility' => [],
            'incentive' => null,
            'archived' => $archived,
            'seat_pricing' => $seatPricing ? ['enabled' => true, 'unit_price' => 4900] : ['enabled' => false],
        ];
    }
}
