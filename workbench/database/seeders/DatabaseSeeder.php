<?php

namespace Workbench\Database\Seeders;

use Cable8mm\LaravelPortone\Models\Payment;
use Cable8mm\Sparko\Models\SparkoSubscription;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Workbench\Database\Factories\UserFactory;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $user = UserFactory::new()->create([
            'name' => '데모 사용자',
            'email' => 'demo@example.com',
            'password' => 'password',
        ]);

        SparkoSubscription::query()->create([
            'billable_type' => $user->getMorphClass(),
            'billable_id' => (string) $user->getKey(),
            'plan_id' => 'pro',
            'billing_interval' => 'monthly',
            'renewal_amount' => 19900,
            'seat_quantity' => 1,
            'credit_balance' => 0,
            'billing_key_issue_id' => 'bk-demo',
            'next_charge_at' => now()->addDays(19),
            'status' => 'ACTIVE',
        ]);

        foreach ([2, 1] as $monthsAgo) {
            Payment::query()->create([
                'payment_id' => 'demo-payment-'.$monthsAgo,
                'billable_type' => $user->getMorphClass(),
                'billable_id' => (string) $user->getKey(),
                'customer_id' => 'demo-customer',
                'order_name' => 'Subscription renewal',
                'amount' => 19900,
                'paid_amount' => 19900,
                'status' => 'PAID',
                'paid_at' => now()->subMonths($monthsAgo),
                'for_subscription' => true,
            ]);
        }
    }
}
