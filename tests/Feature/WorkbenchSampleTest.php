<?php

declare(strict_types=1);

namespace Tests\Feature;

use Cable8mm\LaravelPortone\BillingKeyRegistry;
use Cable8mm\LaravelPortone\Models\BillingKey;
use Cable8mm\LaravelPortone\Models\Payment;
use Cable8mm\Sparko\Models\SparkoSubscription;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
use Workbench\App\Models\User;
use Workbench\Database\Seeders\DatabaseSeeder;

class WorkbenchSampleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config()->set('plans.plans', [
            $this->plan('basic', '베이직', 9900),
            $this->plan('pro', '프로', 19900),
            $this->teamPlan(),
            $this->plan('legacy', '레거시', 7900, archived: true),
        ]);
        config()->set('discounts.enabled', true);
        config()->set('discounts.codes', [[
            'code' => 'WELCOME10',
            'type' => 'percentage',
            'value' => 10,
            'duration' => 'charges',
            'charges' => 3,
            'eligibility' => [],
            'active_from' => null,
            'active_until' => null,
        ]]);
    }

    /**
     * @return array<string, mixed>
     */
    private function plan(string $id, string $name, int $price, bool $archived = false): array
    {
        return [
            'id' => $id,
            'name' => $name,
            'description' => $name.' 요금제입니다.',
            'prices' => ['monthly' => $price, 'yearly' => $price * 10],
            'trial_days' => 0,
            'trial_requires_payment_method' => true,
            'features' => ['included' => ['리포트'], 'unavailable' => []],
            'options' => [],
            'eligibility' => [],
            'incentive' => null,
            'archived' => $archived,
            'seat_pricing' => ['enabled' => false],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function teamPlan(): array
    {
        return [
            ...$this->plan('team', '팀', 4900),
            'seat_pricing' => ['enabled' => true, 'unit_price' => 4900],
        ];
    }

    public function test_the_index_links_both_variants_of_both_flows(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('판매 흐름')
            ->assertSee('구매 흐름')
            ->assertSee('공개 요금제 페이지 (Inertia)')
            ->assertSee('판매자 대시보드 (Blade)');
    }

    public function test_the_blade_plans_page_lists_the_configured_plans(): void
    {
        $this->get('/plans')
            ->assertOk()
            ->assertSee('베이직')
            ->assertSee('프로')
            ->assertSee('₩9,900');
    }

    public function test_the_inertia_plans_page_renders_the_same_plans(): void
    {
        $this->get('/inertia/plans')->assertInertia(fn (Assert $page) => $page
            ->component('Sample/Plans')
            ->has('plans', 3)
            ->where('plans.0.name', '베이직')
            ->where('isAuthenticated', false)
            ->etc());
    }

    public function test_the_inertia_plans_page_knows_a_signed_in_visitor(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/inertia/plans')->assertInertia(fn (Assert $page) => $page
            ->component('Sample/Plans')
            ->where('isAuthenticated', true)
            ->etc());
    }

    public function test_signup_creates_the_user_and_continues_to_checkout(): void
    {
        $this->post('/signup', [
            'name' => '홍길동',
            'email' => 'hong@example.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'plan' => 'pro',
            'interval' => 'monthly',
        ])->assertRedirect(route('sample.checkout', ['plan' => 'pro', 'interval' => 'monthly']));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'hong@example.test']);
    }

    public function test_inertia_signup_creates_the_user(): void
    {
        $this->post('/inertia/signup', [
            'name' => '홍길동',
            'email' => 'hong2@example.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'plan' => 'pro',
            'interval' => 'monthly',
        ])->assertRedirect(route('inertia.checkout', ['plan' => 'pro', 'interval' => 'monthly']));

        $this->assertAuthenticated();
    }

    public function test_checkout_without_a_payment_method_goes_to_registration(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/checkout', [
            'plan_id' => 'pro',
            'interval' => 'monthly',
        ])->assertRedirect(route('sparko.payment-method.show', $user));
    }

    public function test_checkout_with_a_registered_card_starts_the_subscription(): void
    {
        $user = User::factory()->create();
        $this->issueKey($user);

        $this->actingAs($user)->post('/checkout', [
            'plan_id' => 'pro',
            'interval' => 'monthly',
        ])->assertRedirect(route('sparko.portal', $user));

        $this->assertDatabaseHas('sparko_subscriptions', [
            'billable_id' => (string) $user->getKey(),
            'plan_id' => 'pro',
        ]);
    }

    public function test_inertia_checkout_with_a_registered_card_starts_the_subscription(): void
    {
        $user = User::factory()->create();
        $this->issueKey($user);

        $this->actingAs($user)->post('/inertia/checkout', [
            'plan_id' => 'pro',
            'interval' => 'monthly',
        ])->assertRedirect(route('sparko.portal', $user));

        $this->assertDatabaseHas('sparko_subscriptions', ['plan_id' => 'pro']);
    }

    public function test_the_seller_dashboard_shows_subscription_and_payment_totals(): void
    {
        $user = User::factory()->create();
        $key = $this->issueKey($user);

        SparkoSubscription::query()->create([
            'billable_type' => $user->getMorphClass(),
            'billable_id' => (string) $user->getKey(),
            'plan_id' => 'pro',
            'billing_interval' => 'monthly',
            'renewal_amount' => 19900,
            'seat_quantity' => 1,
            'credit_balance' => 0,
            'billing_key_issue_id' => $key->issue_id,
            'next_charge_at' => CarbonImmutable::now()->addDays(19),
            'status' => 'ACTIVE',
        ]);

        Payment::query()->create([
            'payment_id' => 'sample-payment-1',
            'billable_type' => $user->getMorphClass(),
            'billable_id' => (string) $user->getKey(),
            'customer_id' => 'customer-1',
            'order_name' => 'Subscription renewal',
            'amount' => 19900,
            'paid_amount' => 19900,
            'status' => 'PAID',
            'paid_at' => CarbonImmutable::now()->subMonth(),
        ]);

        $this->actingAs($user)->get('/admin')
            ->assertOk()
            ->assertSee('판매자 대시보드')
            ->assertSee('₩19,900');
    }

    public function test_the_inertia_seller_dashboard_renders_the_same_stats(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/inertia/admin')->assertInertia(fn (Assert $page) => $page
            ->component('Sample/Admin')
            ->has('stats')
            ->has('subscriptions')
            ->has('payments')
            ->etc());
    }

    public function test_the_seller_dashboard_requires_sign_in(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_the_seat_plan_checkout_applies_the_seat_quantity(): void
    {
        $user = User::factory()->create();
        $this->issueKey($user);

        $this->actingAs($user)->post('/checkout', [
            'plan_id' => 'team',
            'interval' => 'monthly',
            'seat_quantity' => 3,
        ])->assertRedirect(route('sparko.portal', $user));

        $subscription = SparkoSubscription::query()->sole();
        $this->assertSame(3, (int) $subscription->seat_quantity);
        $this->assertSame(14700, (int) $subscription->renewal_amount);
    }

    public function test_the_inertia_checkout_shows_the_seat_plan_with_seat_pricing(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/inertia/checkout/team?interval=monthly')->assertInertia(fn (Assert $page) => $page
            ->component('Sample/Checkout')
            ->where('plan.name', '팀')
            ->where('plan.seat_pricing.enabled', true)
            ->where('plan.seat_pricing.unit_price', 4900)
            ->etc());
    }

    public function test_the_inertia_seat_plan_checkout_applies_the_seat_quantity(): void
    {
        $user = User::factory()->create();
        $this->issueKey($user);

        $this->actingAs($user)->post('/inertia/checkout', [
            'plan_id' => 'team',
            'interval' => 'monthly',
            'seat_quantity' => 2,
        ])->assertRedirect(route('sparko.portal', $user));

        $subscription = SparkoSubscription::query()->sole();
        $this->assertSame(2, (int) $subscription->seat_quantity);
        $this->assertSame(9800, (int) $subscription->renewal_amount);
    }

    public function test_the_member_gate_passes_for_a_subscriber(): void
    {
        $user = User::factory()->create();
        $key = $this->issueKey($user);

        SparkoSubscription::query()->create([
            'billable_type' => $user->getMorphClass(),
            'billable_id' => (string) $user->getKey(),
            'plan_id' => 'pro',
            'billing_interval' => 'monthly',
            'renewal_amount' => 19900,
            'seat_quantity' => 1,
            'credit_balance' => 0,
            'billing_key_issue_id' => $key->issue_id,
            'next_charge_at' => CarbonImmutable::now()->addDays(19),
            'status' => 'ACTIVE',
        ]);

        $this->actingAs($user)->get('/member')->assertOk()->assertSee('member');
    }

    public function test_the_member_gate_redirects_without_a_subscription(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/member')
            ->assertRedirect(route('sparko.portal', $user));

        $this->actingAs($user)->getJson('/member')->assertStatus(402);
    }

    public function test_the_portal_offers_seat_change_for_a_seat_plan(): void
    {
        $user = User::factory()->create();
        $key = $this->issueKey($user);

        SparkoSubscription::query()->create([
            'billable_type' => $user->getMorphClass(),
            'billable_id' => (string) $user->getKey(),
            'plan_id' => 'team',
            'billing_interval' => 'monthly',
            'renewal_amount' => 14700,
            'seat_quantity' => 3,
            'credit_balance' => 0,
            'billing_key_issue_id' => $key->issue_id,
            'next_charge_at' => CarbonImmutable::now()->addDays(19),
            'status' => 'ACTIVE',
        ]);

        $this->actingAs($user)->get(route('sparko.portal', $user))
            ->assertOk()
            ->assertSee('좌석 변경')
            ->assertSee('3개');
    }

    public function test_the_seeder_prepares_the_manual_testing_accounts(): void
    {
        $this->seed(DatabaseSeeder::class);

        $demo = User::query()->where('email', 'demo@example.com')->firstOrFail();
        $free = User::query()->where('email', 'free@example.com')->firstOrFail();

        $key = BillingKey::query()
            ->where('billable_type', $demo->getMorphClass())
            ->where('billable_id', (string) $demo->getKey())
            ->where('status', 'ISSUED')
            ->first();

        $this->assertNotNull($key);
        $this->assertSame('bk-demo', $key->issue_id);

        $subscription = SparkoSubscription::query()
            ->where('billable_id', (string) $demo->getKey())
            ->first();

        $this->assertNotNull($subscription);
        $this->assertSame('bk-demo', $subscription->billing_key_issue_id);

        $this->assertDatabaseMissing('sparko_subscriptions', [
            'billable_id' => (string) $free->getKey(),
        ]);
    }

    private function issueKey(User $user): BillingKey
    {
        $registry = app(BillingKeyRegistry::class);
        $record = $registry->createPending($user, 'customer-1', '카드 등록');
        $registry->markIssued($record, 'plain-sample-key', CarbonImmutable::now());

        return $record->fresh();
    }
}
