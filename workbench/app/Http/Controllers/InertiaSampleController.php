<?php

namespace Workbench\App\Http\Controllers;

use Cable8mm\LaravelPortone\Models\BillingKey;
use Cable8mm\LaravelPortone\Models\Payment;
use Cable8mm\Sparko\Discounts\InvalidDiscount;
use Cable8mm\Sparko\Models\SparkoSubscription;
use Cable8mm\Sparko\Plans\IneligiblePlan;
use Cable8mm\Sparko\Plans\InvalidPlanConfiguration;
use Cable8mm\Sparko\Plans\PlanCatalog;
use Cable8mm\Sparko\Presentation\KoreanFormatter;
use Cable8mm\Sparko\Subscriptions\BillingKeyRequired;
use Cable8mm\Sparko\Subscriptions\SubscriptionStarter;
use Cable8mm\Sparko\Subscriptions\TermsNotAccepted;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Workbench\App\Models\User;

/**
 * Inertia variant of the workbench sample screens. The data flow is the
 * same as the Blade variant: props come from the package catalog and the
 * package services, writes go through the same starter.
 */
class InertiaSampleController extends Controller
{
    public function plans(PlanCatalog $catalog, KoreanFormatter $formatter): Response
    {
        return Inertia::render('Sample/Plans', [
            'plans' => $this->planProps($catalog, $formatter),
            'isAuthenticated' => auth()->check(),
        ]);
    }

    public function signup(Request $request): Response
    {
        return Inertia::render('Sample/Signup', [
            'plan' => $request->query('plan'),
            'interval' => $request->query('interval'),
        ]);
    }

    public function signupStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'plan' => ['nullable', 'string'],
            'interval' => ['nullable', 'string'],
        ]);

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        if (is_string($data['plan'] ?? null) && $data['plan'] !== '') {
            return redirect()->route('inertia.checkout', [
                'plan' => $data['plan'],
                'interval' => $data['interval'] ?? 'monthly',
            ]);
        }

        return redirect()->route('sparko.portal', $user);
    }

    public function checkout(Request $request, string $plan, PlanCatalog $catalog, KoreanFormatter $formatter): Response
    {
        $entry = $this->planEntry($catalog, $plan);
        $interval = $this->interval($entry, $request->query('interval'));

        $user = $request->user();
        \assert($user instanceof User);

        $planProps = $this->planProps($catalog, $formatter, $entry);

        return Inertia::render('Sample/Checkout', [
            'plan' => $planProps[0],
            'interval' => $interval,
            'amount' => $formatter->currency((int) $entry['prices'][$interval]),
            'hasPaymentMethod' => $this->currentKey($user) !== null,
            'requireTerms' => config('sparko.require_terms') === true,
            'paymentMethodUrl' => route('sparko.payment-method.show', $user),
        ]);
    }

    public function checkoutStore(Request $request, SubscriptionStarter $starter, PlanCatalog $catalog): RedirectResponse
    {
        $data = $request->validate([
            'plan_id' => ['required', 'string'],
            'interval' => ['required', 'string'],
            'terms_accepted' => ['sometimes', 'boolean'],
            'promotion_code' => ['nullable', 'string', 'max:255'],
            'seat_quantity' => ['sometimes', 'integer', 'min:1'],
        ]);

        $user = $request->user();
        \assert($user instanceof User);

        $entry = $this->planEntry($catalog, $data['plan_id']);
        $prices = is_array($entry['prices'] ?? null) ? $entry['prices'] : [];

        if (! isset($prices[$data['interval']])) {
            throw ValidationException::withMessages(['interval' => '지원하지 않는 결제 주기입니다.']);
        }

        $key = $this->currentKey($user);

        if ($key === null && $this->requiresPaymentMethod($entry)) {
            return redirect()->route('sparko.payment-method.show', $user)
                ->with('sparko.error', '결제 수단을 먼저 등록해 주세요.');
        }

        try {
            $starter->start(
                $user,
                $catalog,
                $data['plan_id'],
                (bool) ($data['terms_accepted'] ?? false),
                $key?->issue_id,
                ($data['promotion_code'] ?? '') !== '' ? $data['promotion_code'] : null,
                isset($data['seat_quantity']) ? (int) $data['seat_quantity'] : null,
            );
        } catch (BillingKeyRequired) {
            return redirect()->route('sparko.payment-method.show', $user)
                ->with('sparko.error', '결제 수단을 먼저 등록해 주세요.');
        } catch (TermsNotAccepted) {
            throw ValidationException::withMessages(['terms_accepted' => '약관에 동의해 주세요.']);
        } catch (InvalidDiscount $exception) {
            throw ValidationException::withMessages(['promotion_code' => $exception->getMessage()]);
        } catch (IneligiblePlan|InvalidPlanConfiguration $exception) {
            throw ValidationException::withMessages(['plan_id' => $exception->getMessage()]);
        }

        return redirect()->route('sparko.portal', $user)
            ->with('sparko.success', '구독이 시작되었습니다.');
    }

    public function admin(KoreanFormatter $formatter): Response
    {
        return Inertia::render('Sample/Admin', [
            'stats' => $this->adminStats($formatter),
            'subscriptions' => SparkoSubscription::query()->latest()->limit(10)->get()->map(fn (SparkoSubscription $subscription): array => [
                'id' => $subscription->id,
                'plan_id' => $subscription->plan_id,
                'status' => $subscription->status,
                'renewal_amount' => $formatter->currency((int) $subscription->renewal_amount),
                'next_charge_at' => $formatter->date($subscription->next_charge_at),
                'billable' => $subscription->billable_type.' #'.$subscription->billable_id,
            ])->all(),
            'payments' => Payment::query()->latest()->limit(10)->get()->map(fn (Payment $payment): array => [
                'id' => $payment->id,
                'order_name' => $payment->order_name,
                'amount' => $formatter->currency((int) $payment->amount),
                'status' => $payment->status,
                'paid_at' => $formatter->date($payment->paid_at),
            ])->all(),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function planProps(PlanCatalog $catalog, KoreanFormatter $formatter, ?array $only = null): array
    {
        // Archived plans are not sold on the public page; they stay visible
        // inside the portal to their current subscribers.
        $plans = $only !== null
            ? [$only]
            : array_values(array_filter($catalog->all(), fn (array $plan): bool => ($plan['archived'] ?? false) !== true));

        return array_map(function (array $plan) use ($formatter): array {
            $prices = [];

            foreach ((array) ($plan['prices'] ?? []) as $interval => $amount) {
                $prices[] = [
                    'interval' => $interval,
                    'amount' => (int) $amount,
                    'formatted' => $formatter->currency((int) $amount),
                ];
            }

            return [
                'id' => $plan['id'],
                'name' => $plan['name'],
                'description' => $plan['description'],
                'prices' => $prices,
                'trial_days' => $plan['trial_days'] ?? null,
                'incentive' => $plan['incentive'] ?? null,
                'features' => $plan['features'] ?? ['included' => [], 'unavailable' => []],
                'seat_pricing' => $plan['seat_pricing'] ?? ['enabled' => false],
            ];
        }, $plans);
    }

    /**
     * @return array{active_subscriptions: int, monthly_recurring: string, paid_payments: int, paid_total: string}
     */
    private function adminStats(KoreanFormatter $formatter): array
    {
        $active = SparkoSubscription::query()->whereIn('status', ['ACTIVE', 'TRIAL']);
        $paid = Payment::query()->where('status', 'PAID');

        return [
            'active_subscriptions' => (clone $active)->count(),
            'monthly_recurring' => $formatter->currency((int) (clone $active)->sum('renewal_amount')),
            'paid_payments' => (clone $paid)->count(),
            'paid_total' => $formatter->currency((int) (clone $paid)->sum('amount')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function planEntry(PlanCatalog $catalog, string $planId): array
    {
        $plans = $catalog->all();

        if (! isset($plans[$planId])) {
            abort(404);
        }

        return $plans[$planId];
    }

    /**
     * @param  array<string, mixed>  $entry
     */
    private function interval(array $entry, mixed $requested): string
    {
        $prices = is_array($entry['prices'] ?? null) ? $entry['prices'] : [];

        if (is_string($requested) && $requested !== '' && isset($prices[$requested])) {
            return $requested;
        }

        $first = array_key_first($prices);

        return is_string($first) ? $first : 'monthly';
    }

    /**
     * @param  array<string, mixed>  $entry
     */
    private function requiresPaymentMethod(array $entry): bool
    {
        $days = $entry['trial_days'] ?? config('plans.default_trial_days');
        $hasTrial = is_int($days) && $days > 0;
        $trialRequires = $entry['trial_requires_payment_method'] ?? config('plans.trial_requires_payment_method');

        return ! $hasTrial || $trialRequires === true;
    }

    private function currentKey(User $user): ?BillingKey
    {
        $key = BillingKey::query()
            ->where('billable_type', $user->getMorphClass())
            ->where('billable_id', (string) $user->getKey())
            ->where('status', 'ISSUED')
            ->latest('issued_at')
            ->first();

        return $key instanceof BillingKey ? $key : null;
    }
}
