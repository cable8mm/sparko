<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>구독 관리</title>
    <link rel="stylesheet" href="{{ asset('vendor/sparko/portal.css') }}">
    <script type="module" src="{{ asset('vendor/sparko/portal.js') }}"></script>
</head>
<body class="sparko-body">
    @php
        $statusLabels = [
            'ACTIVE' => '이용 중',
            'TRIAL' => '무료 체험 중',
            'CANCELLED' => '해지 예정',
            'PAST_DUE' => '결제 실패',
            'EXPIRED' => '만료',
            'ENDED' => '종료',
        ];
        $paymentLabels = [
            'PAID' => '결제 완료',
            'FAILED' => '결제 실패',
            'PENDING' => '처리 중',
            'CANCELLED' => '취소',
        ];
        $intervalLabels = [
            'monthly' => '월간',
            'yearly' => '연간',
        ];
        $currentPlan = $subscription === null ? null : collect($plans)->firstWhere('id', $currentPlanId);
    @endphp

    <main class="sparko">
        <header class="sparko-header">
            <a class="sparko-back" href="{{ $returnUrl }}" data-return>돌아가기</a>
            <h1 class="sparko-title">구독 관리</h1>
            <p class="sparko-lead">이용 중인 요금제와 결제 내역을 이 화면에서 확인합니다.</p>
        </header>

        @if (session('sparko.success'))
            <p class="sparko-status sparko-status--success" role="status">{{ session('sparko.success') }}</p>
        @endif

        @if (session('sparko.error'))
            <p class="sparko-status sparko-status--error" role="status">{{ session('sparko.error') }}</p>
        @endif

        @if ($subscription === null)
            <section class="sparko-card">
                <h2 class="sparko-section-title">현재 구독</h2>
                <p class="sparko-empty-text">이용 중인 요금제가 없습니다. 아래 요금제 안내를 확인해 주세요.</p>
            </section>
        @else
            <section class="sparko-card"
                     data-sparko-subscription
                     data-status="{{ $subscription->status }}"
                     data-plan-id="{{ $subscription->plan_id }}"
                     data-seat-quantity="{{ $subscription->seat_quantity }}"
                     data-next-payment="{{ $formatter->date($subscription->next_charge_at) }}">
                <div class="sparko-summary-head">
                    <div>
                        <p class="sparko-caption">현재 구독</p>
                        <h2 class="sparko-plan-name">{{ $currentPlan['name'] ?? $subscription->plan_id }}</h2>
                    </div>
                    <span class="sparko-badge">{{ $statusLabels[$subscription->status] ?? $subscription->status }}</span>
                </div>

                <p class="sparko-amount" data-renewal-amount>{{ $formatter->currency((int) $subscription->renewal_amount) }}</p>

                <dl class="sparko-rows">
                    <div class="sparko-row">
                        <dt class="sparko-row-label">결제 주기</dt>
                        <dd class="sparko-row-value">{{ $intervalLabels[$subscription->billing_interval] ?? $subscription->billing_interval }}</dd>
                    </div>
                    <div class="sparko-row">
                        <dt class="sparko-row-label">다음 결제일</dt>
                        <dd class="sparko-row-value">{{ $formatter->date($subscription->next_charge_at) }}</dd>
                    </div>
                    @if ((int) $subscription->seat_quantity > 1 || ($currentPlan['seat_pricing']['enabled'] ?? false))
                        <div class="sparko-row">
                            <dt class="sparko-row-label">좌석 수</dt>
                            <dd class="sparko-row-value">{{ $subscription->seat_quantity }}개</dd>
                        </div>
                    @endif
                    @if ($subscription->status === 'TRIAL' && $subscription->trial_ends_at !== null)
                        <div class="sparko-row">
                            <dt class="sparko-row-label">무료 체험 종료일</dt>
                            <dd class="sparko-row-value">{{ $formatter->date($subscription->trial_ends_at) }}</dd>
                        </div>
                    @endif
                    @if ((int) $subscription->credit_balance !== 0)
                        <div class="sparko-row">
                            <dt class="sparko-row-label">남은 크레딧</dt>
                            <dd class="sparko-row-value">{{ $formatter->currency((int) $subscription->credit_balance) }}</dd>
                        </div>
                    @endif
                </dl>

                @if (($currentPlan['seat_pricing']['enabled'] ?? false) && $subscription->status !== 'CANCELLED')
                    <form class="sparko-form sparko-seat-form" method="POST" action="{{ route('sparko.subscription.plan', $billable) }}" data-seat-change>
                        @csrf
                        <input type="hidden" name="plan_id" value="{{ $subscription->plan_id }}">
                        <label class="sparko-field-label" for="sparko-seat-quantity">좌석 수</label>
                        <input class="sparko-input sparko-seat-input" id="sparko-seat-quantity" type="number" name="seat_quantity" value="{{ $subscription->seat_quantity }}" min="1" required>
                        <button class="sparko-button" type="submit" data-change-seats>좌석 변경</button>
                    </form>
                @endif

                @if ($subscription->status === 'CANCELLED')
                    <form class="sparko-actions" method="POST" action="{{ route('sparko.subscription.resume', $billable) }}">
                        @csrf
                        <button class="sparko-button sparko-button--primary" type="submit" data-resume>구독 재개</button>
                    </form>
                @else
                    <form class="sparko-actions" method="POST" action="{{ route('sparko.subscription.cancel', $billable) }}">
                        @csrf
                        <button class="sparko-button" type="submit" data-cancel>구독 취소</button>
                    </form>
                @endif
            </section>

            <div data-sparko-history-plan
                 data-plan-id="{{ $subscription->plan_id }}"
                 data-seat-quantity="{{ $subscription->seat_quantity }}"
                 hidden></div>
        @endif

        <section class="sparko-card" data-sparko-payment-method>
            <h2 class="sparko-section-title">결제 수단</h2>

            @if ($paymentMethod === null)
                <p class="sparko-empty-text">등록된 결제 수단이 없습니다.</p>
            @else
                <dl class="sparko-rows">
                    <div class="sparko-row">
                        <dt class="sparko-row-label">등록된 카드</dt>
                        <dd class="sparko-row-value" data-registered-card>{{ $paymentMethod->issue_name }}</dd>
                    </div>
                    @if ($paymentMethod->issued_at !== null)
                        <div class="sparko-row">
                            <dt class="sparko-row-label">등록일</dt>
                            <dd class="sparko-row-value">{{ $formatter->date($paymentMethod->issued_at) }}</dd>
                        </div>
                    @endif
                </dl>
            @endif

            <p>
                <a class="sparko-link" href="{{ route('sparko.payment-method.show', $billable) }}" data-manage-payment-method>결제 수단 관리</a>
            </p>
        </section>

        <section class="sparko-section">
            <h2 class="sparko-section-title">요금제</h2>

            <div class="sparko-plans">
                @foreach ($plans as $plan)
                    <article class="sparko-plan @if ($plan['is_current']) sparko-plan--current @endif @if ($plan['archived']) sparko-plan--archived @endif"
                             data-plan-id="{{ $plan['id'] }}">
                        <header class="sparko-plan-head">
                            <h3 class="sparko-plan-name">{{ $plan['name'] }}</h3>
                            <div class="sparko-plan-tags">
                                @if ($plan['is_current'])
                                    <span class="sparko-badge sparko-badge--accent">현재 요금제</span>
                                @endif
                                @if ($plan['archived'])
                                    <span class="sparko-badge" data-archived>보관됨</span>
                                @endif
                                @if (! $plan['selectable'])
                                    <span class="sparko-badge" data-not-selectable>선택 불가</span>
                                @endif
                            </div>
                        </header>

                        <p class="sparko-plan-description">{{ $plan['description'] }}</p>

                        <p class="sparko-plan-prices">
                            @foreach ($plan['prices'] as $interval => $amount)
                                <span class="sparko-price" data-price-interval="{{ $interval }}">{{ $formatter->currency((int) $amount) }}<span class="sparko-price-interval">{{ $intervalLabels[$interval] ?? $interval }}</span></span>
                            @endforeach
                        </p>

                        @if ($plan['trial_days'] !== null)
                            <p class="sparko-plan-trial">
                                <span class="sparko-badge" data-trial-days="{{ $plan['trial_days'] }}">{{ $plan['trial_days'] }}일 무료 체험</span>
                            </p>
                        @endif

                        @if ($plan['incentive'] !== null)
                            <p class="sparko-incentive" data-incentive>{{ $plan['incentive'] }}</p>
                        @endif

                        <ul class="sparko-features">
                            @foreach ($plan['features']['included'] as $feature)
                                <li class="sparko-feature"><span data-feature-included>{{ $feature }}</span></li>
                            @endforeach
                            @foreach ($plan['features']['unavailable'] as $feature)
                                <li class="sparko-feature sparko-feature--unavailable"><span data-feature-unavailable>{{ $feature }}</span></li>
                            @endforeach
                        </ul>

                        @if ($plan['selectable'] && ! $plan['is_current'])
                            @if (! $hasPaymentMethod && ($plan['requires_payment_method'] ?? false))
                                <p class="sparko-actions">
                                    <a class="sparko-button sparko-button--primary" href="{{ route('sparko.payment-method.show', $billable) }}" data-payment-method-required>결제 수단 등록</a>
                                </p>
                            @elseif ($subscription !== null)
                                <form class="sparko-actions" method="POST" action="{{ route('sparko.subscription.plan', $billable) }}">
                                    @csrf
                                    <input type="hidden" name="plan_id" value="{{ $plan['id'] }}">
                                    @if ($plan['seat_pricing']['enabled'] ?? false)
                                        <label class="sparko-field-label" for="sparko-seat-{{ $plan['id'] }}">좌석 수</label>
                                        <input class="sparko-input sparko-seat-input" id="sparko-seat-{{ $plan['id'] }}" type="number" name="seat_quantity" value="1" min="1" required>
                                    @endif
                                    <button class="sparko-button sparko-button--primary" type="submit" data-select-plan>요금제 변경</button>
                                </form>
                            @else
                                <form class="sparko-actions" method="POST" action="{{ route('sparko.subscription.store', $billable) }}">
                                    @csrf
                                    <input type="hidden" name="plan_id" value="{{ $plan['id'] }}">
                                    @if ($plan['seat_pricing']['enabled'] ?? false)
                                        <label class="sparko-field-label" for="sparko-seat-{{ $plan['id'] }}">좌석 수</label>
                                        <input class="sparko-input sparko-seat-input" id="sparko-seat-{{ $plan['id'] }}" type="number" name="seat_quantity" value="1" min="1" required>
                                    @endif
                                    <button class="sparko-button sparko-button--primary" type="submit" data-select-plan>선택하기</button>
                                </form>
                            @endif
                        @endif
                    </article>
                @endforeach
            </div>
        </section>

        @if (config('discounts.enabled'))
            <section class="sparko-card" data-sparko-promotion>
                <h2 class="sparko-section-title">쿠폰</h2>
                <p class="sparko-muted-text">쿠폰 코드를 등록하면 다음 결제부터 할인이 적용됩니다.</p>
                <form class="sparko-form" method="POST" action="{{ route('sparko.discount.store', $billable) }}">
                    @csrf
                    <input class="sparko-input" type="text" name="code" placeholder="쿠폰 코드" autocomplete="off" data-promotion-code>
                    <button class="sparko-button sparko-button--primary" type="submit" data-apply-promotion>쿠폰 적용</button>
                </form>
            </section>
        @endif

        <section class="sparko-section" data-sparko-payments>
            <h2 class="sparko-section-title">결제 내역</h2>

            @if ($payments->isEmpty())
                <div class="sparko-card">
                    <p class="sparko-empty-text">결제 내역이 없습니다.</p>
                </div>
            @else
                <div class="sparko-payments">
                    @foreach ($payments as $payment)
                        <article class="sparko-payment" data-payment-id="{{ $payment->payment_id }}" data-status="{{ $payment->status }}">
                            <div class="sparko-payment-main">
                                <p class="sparko-payment-name" data-order-name>{{ $payment->order_name }}</p>
                                <p class="sparko-payment-date"><time>{{ $formatter->date($payment->paid_at) }}</time></p>
                            </div>
                            <div class="sparko-payment-side">
                                <span class="sparko-payment-amount" data-amount>{{ $formatter->currency((int) $payment->amount) }}</span>
                                <span class="sparko-badge">{{ $paymentLabels[$payment->status] ?? $payment->status }}</span>
                            </div>
                            <div class="sparko-payment-links">
                                @if ($payment->receipt_url)
                                    <a class="sparko-link" href="{{ $payment->receipt_url }}" data-receipt>영수증</a>
                                @endif
                                <a class="sparko-link" href="{{ route('sparko.invoice.download', [$billable, $payment]) }}" data-invoice>인보이스</a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <div id="sparko-portal" data-billable-id="{{ $billable->getKey() }}"></div>
    </main>
</body>
</html>
