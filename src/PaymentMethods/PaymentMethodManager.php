<?php

declare(strict_types=1);

namespace Cable8mm\Sparko\PaymentMethods;

use Cable8mm\LaravelPortone\BillingKeyGateway;
use Cable8mm\LaravelPortone\BillingKeyRegistry;
use Cable8mm\LaravelPortone\Models\BillingKey;
use Cable8mm\Sparko\Contracts\BillableEntity;
use Cable8mm\Sparko\Models\SparkoSubscription;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class PaymentMethodManager
{
    private const ENDED_STATUSES = ['ENDED', 'EXPIRED'];

    public function __construct(
        private readonly BillingKeyGateway $gateway,
        private readonly BillingKeyRegistry $registry,
    ) {}

    public function replace(BillableEntity $billable, string $billingKey, string $customerId, string $issueName): BillingKey
    {
        $info = $this->gateway->billingKeyInfo($billingKey);

        if ($info->status !== 'ISSUED') {
            throw ValidationException::withMessages(['billing_key' => 'PortOne did not confirm the billing key.']);
        }

        if ($info->customerId !== null && $info->customerId !== $customerId) {
            throw ValidationException::withMessages(['customer_id' => 'The customer does not match the confirmed billing key.']);
        }

        $new = $this->registry->createPending($this->model($billable), $customerId, $issueName);
        $this->registry->markIssued($new, $billingKey, CarbonImmutable::now());

        $this->completeIssued($billable, $new);

        return $new;
    }

    /**
     * Point the non-ended subscription at a newly issued billing key and
     * delete the key it replaces. Without a subscription the issued key is
     * simply held for the next subscription start.
     */
    public function completeIssued(BillableEntity $billable, BillingKey $new): void
    {
        $model = $this->model($billable);

        $subscription = SparkoSubscription::query()
            ->where('billable_type', $model->getMorphClass())
            ->where('billable_id', (string) $model->getKey())
            ->whereNotIn('status', self::ENDED_STATUSES)
            ->first();

        if ($subscription === null) {
            return;
        }

        $previousIssueId = (string) $subscription->billing_key_issue_id;

        if ($previousIssueId !== '' && $previousIssueId !== $new->issue_id) {
            $previous = BillingKey::query()
                ->where('billable_type', $model->getMorphClass())
                ->where('billable_id', (string) $model->getKey())
                ->where('issue_id', $previousIssueId)
                ->first();

            if ($previous instanceof BillingKey && $previous->status !== 'DELETED') {
                $plain = $this->registry->plainKey($previous);

                if ($plain !== null) {
                    $this->gateway->deleteBillingKey($plain, 'replaced');
                }

                $this->registry->markDeleted($previous, CarbonImmutable::now());
            }
        }

        $subscription->update(['billing_key_issue_id' => $new->issue_id]);
    }

    public function remove(BillableEntity $billable, string $issueId): void
    {
        $billable = $this->model($billable);

        $depends = SparkoSubscription::query()
            ->where('billable_type', $billable->getMorphClass())
            ->where('billable_id', (string) $billable->getKey())
            ->where('billing_key_issue_id', $issueId)
            ->whereNotIn('status', self::ENDED_STATUSES)
            ->exists();

        if ($depends) {
            throw new BillingKeyInUse('A non-ended subscription depends on this payment method.');
        }

        $record = BillingKey::query()
            ->where('billable_type', $billable->getMorphClass())
            ->where('billable_id', (string) $billable->getKey())
            ->where('issue_id', $issueId)
            ->first();

        if ($record === null || $record->status === 'DELETED') {
            return;
        }

        $plain = $this->registry->plainKey($record);

        if ($plain !== null) {
            $this->gateway->deleteBillingKey($plain, 'removed');
        }

        $this->registry->markDeleted($record, CarbonImmutable::now());
    }

    private function model(BillableEntity $billable): Model
    {
        if (! $billable instanceof Model) {
            throw new InvalidArgumentException('A billable entity must be an Eloquent model.');
        }

        return $billable;
    }
}
