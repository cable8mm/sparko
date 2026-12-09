<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>판매자 대시보드 · Sparko Workbench 샘플</title>
    <link rel="stylesheet" href="{{ asset('vendor/sparko/portal.css') }}">
</head>
<body class="sparko-body">
<main class="sparko">
    <header class="sparko-header">
        <a class="sparko-back" href="{{ route('sample.index') }}">돌아가기</a>
        <h1 class="sparko-title">판매자 대시보드</h1>
        <p class="sparko-lead">구독과 결제를 조회 전용으로 보여주는 샘플 화면입니다.</p>
    </header>

    <section class="sparko-card">
        <dl class="sparko-rows">
            <div class="sparko-row">
                <dt class="sparko-row-label">활성 구독</dt>
                <dd class="sparko-row-value">{{ $stats['active_subscriptions'] }}개</dd>
            </div>
            <div class="sparko-row">
                <dt class="sparko-row-label">월 정기 매출 합계</dt>
                <dd class="sparko-row-value">{{ $formatter->currency((int) $stats['monthly_recurring']) }}</dd>
            </div>
            <div class="sparko-row">
                <dt class="sparko-row-label">완료된 결제</dt>
                <dd class="sparko-row-value">{{ $stats['paid_payments'] }}건</dd>
            </div>
            <div class="sparko-row">
                <dt class="sparko-row-label">총 결제 금액</dt>
                <dd class="sparko-row-value">{{ $formatter->currency((int) $stats['paid_total']) }}</dd>
            </div>
        </dl>
    </section>

    <section class="sparko-card">
        <h2 class="sparko-section-title">최근 구독</h2>
        @if ($subscriptions->isEmpty())
            <p class="sparko-empty-text">구독 기록이 없습니다.</p>
        @else
            <table class="sparko-table">
                <thead>
                    <tr>
                        <th>청구 주체</th>
                        <th>요금제</th>
                        <th>상태</th>
                        <th>갱신 금액</th>
                        <th>다음 결제일</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($subscriptions as $subscription)
                        <tr>
                            <td>{{ $subscription->billable_type }} #{{ $subscription->billable_id }}</td>
                            <td>{{ $subscription->plan_id }}</td>
                            <td>{{ $subscription->status }}</td>
                            <td>{{ $formatter->currency((int) $subscription->renewal_amount) }}</td>
                            <td>{{ $formatter->date($subscription->next_charge_at) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <section class="sparko-card">
        <h2 class="sparko-section-title">최근 결제</h2>
        @if ($payments->isEmpty())
            <p class="sparko-empty-text">결제 기록이 없습니다.</p>
        @else
            <table class="sparko-table">
                <thead>
                    <tr>
                        <th>주문명</th>
                        <th>금액</th>
                        <th>상태</th>
                        <th>결제일</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($payments as $payment)
                        <tr>
                            <td>{{ $payment->order_name }}</td>
                            <td>{{ $formatter->currency((int) $payment->amount) }}</td>
                            <td>{{ $payment->status }}</td>
                            <td>{{ $formatter->date($payment->paid_at) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
</main>
</body>
</html>
