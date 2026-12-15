<?php

declare(strict_types=1);

namespace Cable8mm\Sparko\Http\Controllers;

use Cable8mm\LaravelPortone\BillingKeyGateway;
use Cable8mm\LaravelPortone\BillingKeyRegistry;
use Cable8mm\LaravelPortone\Exceptions\BillingKeyNotFoundException;
use Cable8mm\LaravelPortone\Exceptions\BillingKeyNotIssuedException;
use Cable8mm\LaravelPortone\Models\BillingKey;
use Cable8mm\LaravelPortone\Models\Payment;
use Cable8mm\LaravelPortone\PaymentOperations;
use Cable8mm\PortonePhp\Browser\BillingKeyRedirectResult;
use Cable8mm\PortonePhp\Browser\BrowserBillingKeyRequest;
use Cable8mm\Sparko\Contracts\BillableEntity;
use Cable8mm\Sparko\Discounts\DiscountService;
use Cable8mm\Sparko\Discounts\InvalidDiscount;
use Cable8mm\Sparko\Documents\InvoiceGenerator;
use Cable8mm\Sparko\Models\SparkoBillingDetails;
use Cable8mm\Sparko\Models\SparkoSubscription;
use Cable8mm\Sparko\PaymentMethods\BillingKeyInUse;
use Cable8mm\Sparko\PaymentMethods\PaymentMethodManager;
use Cable8mm\Sparko\Plans\EntitlementService;
use Cable8mm\Sparko\Plans\PlanCatalog;
use Cable8mm\Sparko\Presentation\KoreanFormatter;
use Cable8mm\Sparko\Subscriptions\PlanSwitchService;
use Cable8mm\Sparko\Subscriptions\SubscriptionCancellation;
use Cable8mm\Sparko\Subscriptions\SubscriptionStarter;
use Cable8mm\Sparko\Subscriptions\TrialManager;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class PortalController extends Controller
{
    public function show(mixed $billable, PlanCatalog $catalog, KoreanFormatter $formatter, TrialManager $trials): View
    {
        $billable = $this->billable($billable);

        $subscription = SparkoSubscription::query()
            ->where('billable_type', $billable->getMorphClass())
            ->where('billable_id', (string) $billable->getKey())
            ->whereNotIn('status', ['ENDED', 'EXPIRED'])
            ->first();

        $currentPlanId = $subscription === null ? null : (string) $subscription->plan_id;

        $plans = array_map(function (array $plan) use ($trials): array {
            $days = $plan['trial_days'] ?? config('plans.default_trial_days');
            $hasTrial = is_int($days) && $days > 0;
            $plan['requires_payment_method'] = ! $hasTrial || $trials->requiresPaymentMethod($plan);

            return $plan;
        }, $catalog->forPortal($billable, $currentPlanId));

        $paymentMethod = $this->currentBillingKey($billable);

        return view('sparko::portal', [
            'billable' => $billable,
            'plans' => $plans,
            'currentPlanId' => $currentPlanId,
            'subscription' => $subscription,
            'formatter' => $formatter,
            'returnUrl' => (string) config('sparko.return_url'),
            'paymentMethod' => $paymentMethod,
            'hasPaymentMethod' => $paymentMethod !== null,
            'payments' => Payment::query()
                ->where('billable_type', $billable->getMorphClass())
                ->where('billable_id', (string) $billable->getKey())
                ->latest()
                ->get(),
        ]);
    }

    public function paymentMethod(mixed $billable, KoreanFormatter $formatter): View
    {
        $billable = $this->billable($billable);

        $paymentMethod = $this->currentBillingKey($billable);

        $inUse = $paymentMethod !== null && SparkoSubscription::query()
            ->where('billable_type', $billable->getMorphClass())
            ->where('billable_id', (string) $billable->getKey())
            ->where('billing_key_issue_id', $paymentMethod->issue_id)
            ->whereNotIn('status', ['ENDED', 'EXPIRED'])
            ->exists();

        return view('sparko::payment-method', [
            'billable' => $billable,
            'paymentMethod' => $paymentMethod,
            'inUse' => $inUse,
            'details' => SparkoBillingDetails::forBillable($billable),
            'missingConfiguration' => blank(config('portone.store_id')) || blank(config('portone.billing_channel_key')),
            'formatter' => $formatter,
        ]);
    }

    public function preparePaymentMethod(Request $request, mixed $billable, PaymentOperations $operations): JsonResponse
    {
        $billable = $this->billable($billable);

        $request->validate([
            'purpose' => ['nullable', 'in:enroll,replace'],
        ]);

        $storeId = config('portone.store_id');
        $channelKey = config('portone.billing_channel_key');

        if (blank($storeId) || blank($channelKey)) {
            return response()->json(['message' => '결제 설정이 필요합니다.'], 422);
        }

        $record = $operations->prepareBillingKey($billable, '카드 등록');

        $browser = new BrowserBillingKeyRequest(
            storeId: (string) $storeId,
            channelKey: (string) $channelKey,
            billingKeyMethod: 'CARD',
            issueId: $record->issue_id,
            issueName: $record->issue_name,
            redirectUrl: route('sparko.payment-method.completed', [$billable, $record->issue_id]),
            customerId: $record->customer_id,
            forceRedirect: true,
        );

        return response()->json($browser->toArray());
    }

    public function completePaymentMethod(Request $request, mixed $billable, string $issueId, PaymentOperations $operations, PaymentMethodManager $manager): RedirectResponse
    {
        $billable = $this->billable($billable);

        $failed = redirect()->route('sparko.payment-method.show', $billable)
            ->with('sparko.error', '카드 등록이 완료되지 않았습니다.');

        try {
            $redirect = BillingKeyRedirectResult::fromQuery($request->query());
        } catch (InvalidArgumentException) {
            return $failed;
        }

        if ($redirect->isFailure() || $redirect->billingKey === null) {
            return $failed;
        }

        try {
            $record = $operations->completeBillingKey($billable, $issueId, $redirect->billingKey);
        } catch (BillingKeyNotFoundException|BillingKeyNotIssuedException) {
            return $failed;
        } catch (Throwable) {
            return $failed;
        }

        $manager->completeIssued($billable, $record);

        return redirect()->route('sparko.portal', $billable)
            ->with('sparko.success', '카드가 등록되었습니다.');
    }

    public function saveBillingDetails(Request $request, mixed $billable): RedirectResponse
    {
        $billable = $this->billable($billable);

        $data = $request->validate([
            'billing_name' => ['required', 'string', 'max:255'],
            'billing_email' => ['required', 'email', 'max:255'],
            'billing_address' => ['nullable', 'string', 'max:500'],
            'invoice_email' => ['nullable', 'email', 'max:255'],
        ]);

        SparkoBillingDetails::query()->updateOrCreate([
            'billable_type' => $billable->getMorphClass(),
            'billable_id' => (string) $billable->getKey(),
        ], $data);

        return redirect()->route('sparko.payment-method.show', $billable)
            ->with('sparko.success', '청구 정보가 저장되었습니다.');
    }

    public function downloadInvoice(mixed $billable, Payment $payment, InvoiceGenerator $invoices): Response
    {
        $billable = $this->billable($billable);

        if ($payment->billable_type !== $billable->getMorphClass()
            || (string) $payment->billable_id !== (string) $billable->getKey()) {
            abort(404);
        }

        return response($invoices->pdf($payment), 200, ['Content-Type' => 'application/pdf']);
    }

    public function enrollPaymentMethod(
        Request $request,
        mixed $billable,
        BillingKeyGateway $gateway,
        BillingKeyRegistry $registry,
    ): JsonResponse {
        $billable = $this->billable($billable);

        $data = $request->validate([
            'billing_key' => ['required', 'string'],
            'customer_id' => ['required', 'string'],
            'issue_name' => ['required', 'string'],
        ]);

        $info = $gateway->billingKeyInfo($data['billing_key']);

        if ($info->status !== 'ISSUED') {
            throw ValidationException::withMessages(['billing_key' => 'PortOne did not confirm the billing key.']);
        }

        if ($info->customerId !== null && $info->customerId !== $data['customer_id']) {
            throw ValidationException::withMessages(['customer_id' => 'The customer does not match the confirmed billing key.']);
        }

        $record = $registry->createPending($billable, $data['customer_id'], $data['issue_name']);
        $registry->markIssued($record, $data['billing_key'], CarbonImmutable::now());

        return response()->json([
            'issue_id' => $record->issue_id,
            'customer_id' => $record->customer_id,
            'issue_name' => $record->issue_name,
            'status' => 'ISSUED',
        ], 201);
    }

    public function replacePaymentMethod(Request $request, mixed $billable, PaymentMethodManager $manager): JsonResponse
    {
        $billable = $this->billable($billable);

        $data = $request->validate([
            'billing_key' => ['required', 'string'],
            'customer_id' => ['required', 'string'],
            'issue_name' => ['required', 'string'],
        ]);

        $record = $manager->replace(
            $billable,
            $data['billing_key'],
            $data['customer_id'],
            $data['issue_name'],
        );

        return response()->json([
            'issue_id' => $record->issue_id,
            'customer_id' => $record->customer_id,
            'issue_name' => $record->issue_name,
            'status' => 'ISSUED',
        ]);
    }

    public function removePaymentMethod(Request $request, mixed $billable, PaymentMethodManager $manager): JsonResponse
    {
        $billable = $this->billable($billable);

        $data = $request->validate([
            'issue_id' => ['required', 'string'],
        ]);

        try {
            $manager->remove($billable, $data['issue_id']);
        } catch (BillingKeyInUse $exception) {
            throw ValidationException::withMessages(['issue_id' => $exception->getMessage()]);
        }

        return response()->json(['status' => 'DELETED']);
    }

    public function entitlements(mixed $billable, EntitlementService $service): JsonResponse
    {
        $billable = $this->billable($billable);

        return response()->json(['options' => $service->optionsFor($billable)]);
    }

    public function applyDiscount(Request $request, mixed $billable, DiscountService $discounts): JsonResponse
    {
        $billable = $this->billable($billable);

        $data = $request->validate([
            'code' => ['required', 'string'],
        ]);

        try {
            $subscription = $discounts->apply($billable, $data['code']);
        } catch (InvalidDiscount $exception) {
            throw ValidationException::withMessages(['code' => $exception->getMessage()]);
        }

        return response()->json([
            'code' => $subscription->discount_code,
            'type' => $subscription->discount_type,
            'value' => $subscription->discount_value,
            'duration' => $subscription->discount_duration,
        ]);
    }

    public function cancelSubscription(mixed $billable, SubscriptionCancellation $cancellation): JsonResponse
    {
        $billable = $this->billable($billable);

        try {
            $subscription = $cancellation->cancel($billable);
        } catch (DomainException $exception) {
            throw ValidationException::withMessages(['subscription' => $exception->getMessage()]);
        }

        return response()->json([
            'status' => $subscription->status,
            'plan_id' => $subscription->plan_id,
            'refund' => 0,
        ]);
    }

    public function resumeSubscription(mixed $billable, SubscriptionCancellation $cancellation): JsonResponse
    {
        $billable = $this->billable($billable);

        try {
            $subscription = $cancellation->resume($billable);
        } catch (DomainException $exception) {
            throw ValidationException::withMessages(['subscription' => $exception->getMessage()]);
        }

        return response()->json([
            'status' => $subscription->status,
            'plan_id' => $subscription->plan_id,
        ]);
    }

    public function switchPlan(Request $request, mixed $billable, PlanSwitchService $service): JsonResponse
    {
        $billable = $this->billable($billable);

        $data = $request->validate([
            'plan_id' => ['required', 'string'],
            'seat_quantity' => ['sometimes', 'integer', 'min:1'],
        ]);

        $subscription = $service->switch(
            $billable,
            $data['plan_id'],
            isset($data['seat_quantity']) ? (int) $data['seat_quantity'] : null,
        );

        return response()->json([
            'plan_id' => $subscription->plan_id,
            'status' => $subscription->status,
            'seat_quantity' => $subscription->seat_quantity,
            'renewal_amount' => $subscription->renewal_amount,
            'credit_balance' => $subscription->credit_balance,
        ]);
    }

    public function startSubscription(
        Request $request,
        mixed $billable,
        PlanCatalog $catalog,
        SubscriptionStarter $starter,
    ): JsonResponse {
        $billable = $this->billable($billable);

        $data = $request->validate([
            'plan_id' => ['required', 'string'],
            'terms_accepted' => ['sometimes', 'boolean'],
            'billing_key_issue_id' => ['nullable', 'string'],
            'promotion_code' => ['nullable', 'string'],
            'seat_quantity' => ['sometimes', 'integer', 'min:1'],
        ]);

        $subscription = $starter->start(
            $billable,
            $catalog,
            $data['plan_id'],
            (bool) ($data['terms_accepted'] ?? false),
            $data['billing_key_issue_id'] ?? null,
            $data['promotion_code'] ?? null,
            isset($data['seat_quantity']) ? (int) $data['seat_quantity'] : null,
        );

        $trialEndsAt = $subscription->getRawOriginal('trial_ends_at');

        return response()->json([
            'id' => $subscription->id,
            'plan_id' => $subscription->plan_id,
            'status' => $subscription->status,
            'trial_ends_at' => is_string($trialEndsAt) ? CarbonImmutable::parse($trialEndsAt)->toIso8601String() : null,
        ], 201);
    }

    private function billable(mixed $billable): Model&BillableEntity
    {
        if (! $billable instanceof Model || ! $billable instanceof BillableEntity) {
            throw new InvalidArgumentException('The resolved billable must be an Eloquent model implementing BillableEntity.');
        }

        return $billable;
    }

    private function currentBillingKey(Model $billable): ?BillingKey
    {
        $key = BillingKey::query()
            ->where('billable_type', $billable->getMorphClass())
            ->where('billable_id', (string) $billable->getKey())
            ->where('status', 'ISSUED')
            ->latest('issued_at')
            ->first();

        return $key instanceof BillingKey ? $key : null;
    }
}
