<?php

declare(strict_types=1);

namespace Tests\Feature;

use Cable8mm\LaravelPortone\BillingKeyGateway;
use Cable8mm\LaravelPortone\Models\BillingKey;
use Cable8mm\Sparko\Models\SparkoBillingDetails;
use Cable8mm\Sparko\Models\SparkoSubscription;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeBillingKeyGateway;
use Tests\TestCase;
use Workbench\App\Models\User;

class PaymentMethodScreenTest extends TestCase
{
    use RefreshDatabase;

    private FakeBillingKeyGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->gateway = new FakeBillingKeyGateway;
        $this->app->instance(BillingKeyGateway::class, $this->gateway);
        config()->set('portone.store_id', 'store-test');
        config()->set('portone.billing_channel_key', 'channel-test');
        config()->set('plans.plans', [[
            'id' => 'pro',
            'name' => '프로',
            'description' => 'Pro plan',
            'prices' => ['monthly' => 10000],
            'trial_days' => 0,
            'trial_requires_payment_method' => true,
            'features' => ['included' => [], 'unavailable' => []],
            'options' => [],
            'eligibility' => [],
            'incentive' => null,
            'archived' => false,
            'seat_pricing' => ['enabled' => false],
        ]]);
    }

    public function test_a_guest_is_redirected_to_sign_in(): void
    {
        $user = User::factory()->create();

        $this->get(route('sparko.payment-method.show', $user))->assertRedirect('/login');
    }

    public function test_the_screen_offers_registration_when_no_card_is_registered(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('sparko.payment-method.show', $user))
            ->assertOk()
            ->assertSee('등록된 결제 수단이 없습니다.')
            ->assertSee('카드 등록')
            ->assertSee('청구 정보');
    }

    public function test_another_user_cannot_open_the_screen(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($other)->get(route('sparko.payment-method.show', $owner))->assertForbidden();
    }

    public function test_prepare_returns_the_browser_issuance_parameters(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(route('sparko.payment-method.prepare', $user), ['purpose' => 'enroll']);

        $response->assertOk()
            ->assertJsonPath('storeId', 'store-test')
            ->assertJsonPath('channelKey', 'channel-test')
            ->assertJsonPath('billingKeyMethod', 'CARD')
            ->assertJsonPath('forceRedirect', true);

        $record = BillingKey::query()->sole();
        $this->assertSame('PENDING', $record->status);
        $this->assertStringContainsString('/payment-method/completed/'.$record->issue_id, (string) $response->json('redirectUrl'));
    }

    public function test_prepare_fails_without_portone_browser_configuration(): void
    {
        config()->set('portone.billing_channel_key', '');
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('sparko.payment-method.prepare', $user), ['purpose' => 'enroll'])
            ->assertUnprocessable();
    }

    public function test_completed_registration_confirms_the_key_and_returns_to_the_portal(): void
    {
        $user = User::factory()->create();
        $record = $this->prepare($user);
        $this->gateway->customerId = $record->customer_id;

        $this->actingAs($user)
            ->get(route('sparko.payment-method.completed', [$user, $record->issue_id]).'?billingKey=plain-card-key')
            ->assertRedirect(route('sparko.portal', $user));

        $this->assertSame('ISSUED', $record->fresh()->status);

        $this->actingAs($user)->get(route('sparko.payment-method.show', $user))
            ->assertOk()
            ->assertSee('카드 교체')
            ->assertSee('카드 제거');
    }

    public function test_a_failed_issuance_return_leaves_the_record_untouched(): void
    {
        $user = User::factory()->create();
        $record = $this->prepare($user);

        $this->actingAs($user)
            ->get(route('sparko.payment-method.completed', [$user, $record->issue_id]).'?code=USER_CANCEL&billingKey=never-issued')
            ->assertRedirect(route('sparko.payment-method.show', $user));

        $this->assertSame('PENDING', $record->fresh()->status);
    }

    public function test_replacement_completion_swaps_the_key_used_by_the_subscription(): void
    {
        $user = User::factory()->create();
        $first = $this->issue($user, 'first-plain-key');

        SparkoSubscription::query()->create([
            'billable_type' => $user->getMorphClass(),
            'billable_id' => (string) $user->getKey(),
            'plan_id' => 'pro',
            'billing_interval' => 'monthly',
            'renewal_amount' => 10000,
            'seat_quantity' => 1,
            'credit_balance' => 0,
            'billing_key_issue_id' => $first->issue_id,
            'next_charge_at' => CarbonImmutable::parse('2026-12-26 00:00:00'),
            'status' => 'ACTIVE',
        ]);

        $second = $this->prepare($user);
        $this->gateway->customerId = $second->customer_id;

        $this->actingAs($user)
            ->get(route('sparko.payment-method.completed', [$user, $second->issue_id]).'?billingKey=second-plain-key')
            ->assertRedirect(route('sparko.portal', $user));

        $this->assertSame($second->issue_id, SparkoSubscription::query()->sole()->billing_key_issue_id);
        $this->assertSame('DELETED', $first->fresh()->status);
        $this->assertContains('first-plain-key', $this->gateway->deleted);
    }

    public function test_the_screen_shows_the_blocked_state_when_the_card_is_in_use(): void
    {
        $user = User::factory()->create();
        $issued = $this->issue($user, 'in-use-plain-key');

        SparkoSubscription::query()->create([
            'billable_type' => $user->getMorphClass(),
            'billable_id' => (string) $user->getKey(),
            'plan_id' => 'pro',
            'billing_interval' => 'monthly',
            'renewal_amount' => 10000,
            'seat_quantity' => 1,
            'credit_balance' => 0,
            'billing_key_issue_id' => $issued->issue_id,
            'next_charge_at' => CarbonImmutable::parse('2026-12-26 00:00:00'),
            'status' => 'ACTIVE',
        ]);

        $this->actingAs($user)->get(route('sparko.payment-method.show', $user))
            ->assertOk()
            ->assertSee('이 카드는 현재 구독에서 사용 중이라 제거할 수 없습니다.')
            ->assertSee('data-payment-method-blocked', false);
    }

    public function test_billing_details_are_saved_and_resolve_the_mail_recipients(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('sparko.billing-details.store', $user), [
            'billing_name' => '홍길동',
            'billing_email' => 'billing@example.test',
            'billing_address' => '서울특별시',
            'invoice_email' => 'invoice@example.test',
        ])->assertRedirect(route('sparko.payment-method.show', $user));

        $this->assertSame('billing@example.test', SparkoBillingDetails::resolveBillingEmail($user));
        $this->assertSame('invoice@example.test', SparkoBillingDetails::resolveInvoiceEmail($user));
    }

    public function test_billing_details_require_a_valid_billing_email(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('sparko.billing-details.store', $user), [
            'billing_name' => '홍길동',
            'billing_email' => 'not-an-email',
        ])->assertSessionHasErrors('billing_email');
    }

    public function test_the_portal_links_plan_selection_to_the_screen_without_a_card(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('sparko.portal', $user))
            ->assertOk()
            ->assertSee('결제 수단 등록')
            ->assertSee('data-payment-method-required', false);
    }

    public function test_the_portal_shows_plan_selection_with_a_registered_card(): void
    {
        $user = User::factory()->create();
        $this->issue($user, 'portal-plain-key');

        $this->actingAs($user)->get(route('sparko.portal', $user))
            ->assertOk()
            ->assertSee('선택하기')
            ->assertDontSee('data-payment-method-required', false);
    }

    private function prepare(User $user): BillingKey
    {
        $this->actingAs($user)->postJson(route('sparko.payment-method.prepare', $user), ['purpose' => 'enroll'])->assertOk();

        $record = BillingKey::query()->latest('id')->first();

        $this->assertInstanceOf(BillingKey::class, $record);

        return $record;
    }

    private function issue(User $user, string $plainKey): BillingKey
    {
        $record = $this->prepare($user);
        $this->gateway->customerId = $record->customer_id;

        $this->actingAs($user)
            ->get(route('sparko.payment-method.completed', [$user, $record->issue_id]).'?billingKey='.$plainKey)
            ->assertRedirect(route('sparko.portal', $user));

        return $record->fresh();
    }
}
