<?php

namespace Workbench\Database\Seeders;

use Cable8mm\LaravelPortone\Models\BillingKey;
use Cable8mm\LaravelPortone\Models\Payment;
use Cable8mm\Sparko\Models\SparkoSubscription;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;
use Workbench\App\Models\User;
use Workbench\Database\Factories\UserFactory;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * One account per subscription state, so every portal state is
     * reachable by hand after `composer run serve` (password everywhere):
     *
     * - demo@example.com      ACTIVE pro subscription, ISSUED card, PAID history
     * - seat@example.com      ACTIVE per-seat team subscription (3 seats)
     * - trial@example.com     TRIAL basic subscription
     * - cancelled@example.com CANCELLED (resume offered) on the archived legacy plan
     * - pastdue@example.com   PAST_DUE with a FAILED payment in the history
     * - expired@example.com   EXPIRED; its card is removable (no live subscription)
     * - free@example.com      no subscription, no card, no payments
     */
    public function run(): void
    {
        $demo = $this->user('데모 사용자', 'demo@example.com');
        $this->issuedKey($demo, 'bk-demo', '데모 카드');
        $this->subscription($demo, [
            'plan_id' => 'pro',
            'renewal_amount' => 19900,
            'billing_key_issue_id' => 'bk-demo',
            'next_charge_at' => now()->addDays(19),
            'status' => 'ACTIVE',
        ]);

        foreach ([2, 1] as $monthsAgo) {
            $this->payment($demo, [
                'payment_id' => 'demo-payment-'.$monthsAgo,
                'amount' => 19900,
                'paid_amount' => 19900,
                'status' => 'PAID',
                'paid_at' => now()->subMonths($monthsAgo),
            ]);
        }

        $seat = $this->user('좌석 사용자', 'seat@example.com');
        $this->issuedKey($seat, 'bk-seat', '좌석 사용자 카드');
        $this->subscription($seat, [
            'plan_id' => 'team',
            'renewal_amount' => 14700,
            'seat_quantity' => 3,
            'billing_key_issue_id' => 'bk-seat',
            'next_charge_at' => now()->addDays(12),
            'status' => 'ACTIVE',
        ]);

        $trial = $this->user('체험 사용자', 'trial@example.com');
        $this->issuedKey($trial, 'bk-trial', '체험 사용자 카드');
        $this->subscription($trial, [
            'plan_id' => 'basic',
            'renewal_amount' => 9900,
            'billing_key_issue_id' => 'bk-trial',
            'trial_ends_at' => now()->addDays(4),
            'next_charge_at' => now()->addDays(4),
            'status' => 'TRIAL',
        ]);

        $cancelled = $this->user('해지예정 사용자', 'cancelled@example.com');
        $this->issuedKey($cancelled, 'bk-cancelled', '해지예정 사용자 카드');
        $this->subscription($cancelled, [
            'plan_id' => 'legacy',
            'renewal_amount' => 7900,
            'billing_key_issue_id' => 'bk-cancelled',
            'next_charge_at' => now()->addDays(9),
            'status' => 'CANCELLED',
        ]);

        $pastdue = $this->user('결제실패 사용자', 'pastdue@example.com');
        $this->issuedKey($pastdue, 'bk-pastdue', '결제실패 사용자 카드');
        $this->subscription($pastdue, [
            'plan_id' => 'pro',
            'renewal_amount' => 19900,
            'billing_key_issue_id' => 'bk-pastdue',
            'next_charge_at' => now()->subDay(),
            'failed_attempts' => 1,
            'status' => 'PAST_DUE',
        ]);
        $this->payment($pastdue, [
            'payment_id' => 'pastdue-payment-1',
            'amount' => 19900,
            'paid_amount' => 0,
            'status' => 'FAILED',
            'paid_at' => now()->subDays(2),
        ]);

        $expired = $this->user('만료 사용자', 'expired@example.com');
        $this->issuedKey($expired, 'bk-expired', '만료 사용자 카드');
        $this->subscription($expired, [
            'plan_id' => 'basic',
            'renewal_amount' => 9900,
            'billing_key_issue_id' => 'bk-expired',
            'next_charge_at' => now()->subMonths(2),
            'status' => 'EXPIRED',
        ]);

        // No subscription, card, or payments: the access gate and the
        // empty portal states.
        $this->user('무료 사용자', 'free@example.com');
    }

    private function user(string $name, string $email): User
    {
        /** @var User $user */
        $user = UserFactory::new()->create([
            'name' => $name,
            'email' => $email,
            'password' => 'password',
        ]);

        return $user;
    }

    /**
     * The stored card value is a stand-in: the record makes the ISSUED,
     * replacement, and blocked-removal states reachable, while actually
     * issuing or charging a card needs a real PortOne test channel
     * (see the sample index guide).
     */
    private function issuedKey(User $user, string $issueId, string $issueName): void
    {
        BillingKey::query()->create([
            'issue_id' => $issueId,
            'billable_type' => $user->getMorphClass(),
            'billable_id' => (string) $user->getKey(),
            'customer_id' => 'customer-'.$issueId,
            'issue_name' => $issueName,
            'billing_key' => Crypt::encryptString('demo-plain-key'),
            'status' => 'ISSUED',
            'issued_at' => now()->subMonths(2),
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function subscription(User $user, array $attributes): void
    {
        SparkoSubscription::query()->create([
            'billable_type' => $user->getMorphClass(),
            'billable_id' => (string) $user->getKey(),
            'billing_interval' => 'monthly',
            'seat_quantity' => 1,
            'credit_balance' => 0,
            ...$attributes,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function payment(User $user, array $attributes): void
    {
        Payment::query()->create([
            'billable_type' => $user->getMorphClass(),
            'billable_id' => (string) $user->getKey(),
            'customer_id' => 'customer-'.$user->getKey(),
            'order_name' => 'Subscription renewal',
            'for_subscription' => true,
            ...$attributes,
        ]);
    }
}
