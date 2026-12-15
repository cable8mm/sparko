<?php

declare(strict_types=1);

namespace Cable8mm\Sparko\Subscriptions;

use Cable8mm\LaravelPortone\Models\BillingKey;
use Cable8mm\Sparko\Contracts\BillableEntity;
use Cable8mm\Sparko\Discounts\DiscountService;
use Cable8mm\Sparko\Models\SparkoSubscription;
use Cable8mm\Sparko\Plans\PlanCatalog;
use Cable8mm\Sparko\Plans\PlanPricing;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class SubscriptionStarter
{
    public function __construct(
        private readonly TrialManager $trials,
        private readonly PlanPricing $pricing,
        private readonly DiscountService $discounts,
    ) {}

    public function start(
        BillableEntity $billable,
        PlanCatalog $catalog,
        string $planId,
        bool $termsAccepted,
        ?string $billingKeyIssueId,
        ?string $promotionCode = null,
        ?int $seatQuantity = null,
    ): SparkoSubscription {
        if (! $billable instanceof Model) {
            throw new InvalidArgumentException('A billable entity must be an Eloquent model.');
        }

        $plan = $catalog->assertSelectable($planId, $billable);

        if (config('sparko.require_terms') === true && ! $termsAccepted) {
            throw new TermsNotAccepted('The configured terms must be accepted before starting a subscription.');
        }

        $trialEndsAt = $this->trials->endsAt($billable, $plan);
        $requiresKey = $trialEndsAt === null || $this->trials->requiresPaymentMethod($plan);

        if ($requiresKey && ($billingKeyIssueId === null || $billingKeyIssueId === '')) {
            throw new BillingKeyRequired('A confirmed billing key is required before the subscription can start.');
        }

        if ($billingKeyIssueId !== null && $billingKeyIssueId !== '') {
            $key = BillingKey::query()
                ->where('billable_type', $billable->getMorphClass())
                ->where('billable_id', (string) $billable->getKey())
                ->where('issue_id', $billingKeyIssueId)
                ->where('status', 'ISSUED')
                ->first();

            if ($key === null) {
                throw new BillingKeyRequired('The billing key is not confirmed for this billable entity.');
            }
        }

        $seatPricing = $plan['seat_pricing'] ?? [];
        $seats = is_array($seatPricing) && ($seatPricing['enabled'] ?? false) === true
            ? max(1, $seatQuantity ?? 1)
            : 1;

        $subscription = SparkoSubscription::query()->create([
            'billable_type' => $billable->getMorphClass(),
            'billable_id' => (string) $billable->getKey(),
            'plan_id' => $planId,
            'billing_interval' => $this->pricing->interval($plan),
            'renewal_amount' => $this->pricing->amount($plan, $seats),
            'seat_quantity' => $seats,
            'credit_balance' => 0,
            'billing_key_issue_id' => $billingKeyIssueId,
            'trial_ends_at' => $trialEndsAt,
            'next_charge_at' => $trialEndsAt,
            'terms_accepted_at' => $termsAccepted ? CarbonImmutable::now() : null,
            'status' => $trialEndsAt === null ? 'ACTIVE' : 'TRIAL',
        ]);

        if ($promotionCode !== null && $promotionCode !== '') {
            $this->discounts->apply($billable, $promotionCode);
        }

        return $subscription->fresh();
    }
}
