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
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function plan(string $id, string $name, int $price): array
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
            'archived' => false,
            'seat_pricing' => ['enabled' => false],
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
            ->has('plans', 2)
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

    private function issueKey(User $user): BillingKey
    {
        $registry = app(BillingKeyRegistry::class);
        $record = $registry->createPending($user, 'customer-1', '카드 등록');
        $registry->markIssued($record, 'plain-sample-key', CarbonImmutable::now());

        return $record->fresh();
    }
}
