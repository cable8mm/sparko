<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>주문 확인 · Sparko Workbench 샘플</title>
    <link rel="stylesheet" href="{{ asset('vendor/sparko/portal.css') }}">
</head>
<body class="sparko-body">
<main class="sparko">
    <header class="sparko-header">
        <a class="sparko-back" href="{{ route('sample.plans') }}">돌아가기</a>
        <h1 class="sparko-title">주문 확인</h1>
        <p class="sparko-lead">선택한 요금제를 확인하고 구독을 시작합니다.</p>
    </header>

    @if (session('sparko.error'))
        <p class="sparko-status sparko-status--error" role="status">{{ session('sparko.error') }}</p>
    @endif

    <section class="sparko-card">
        <dl class="sparko-rows">
            <div class="sparko-row">
                <dt class="sparko-row-label">요금제</dt>
                <dd class="sparko-row-value">{{ $plan['name'] }}</dd>
            </div>
            <div class="sparko-row">
                <dt class="sparko-row-label">결제 주기</dt>
                <dd class="sparko-row-value">{{ $interval === 'yearly' ? '연간' : '월간' }}</dd>
            </div>
            <div class="sparko-row">
                <dt class="sparko-row-label">금액</dt>
                <dd class="sparko-row-value">
                    {{ $formatter->currency((int) $amount) }}
                    @if ($plan['seat_pricing']['enabled'] ?? false)
                        <span class="sparko-muted-text">(좌석당 {{ $formatter->currency((int) $plan['seat_pricing']['unit_price']) }})</span>
                    @endif
                </dd>
            </div>
            <div class="sparko-row">
                <dt class="sparko-row-label">결제 수단</dt>
                <dd class="sparko-row-value">
                    @if ($hasPaymentMethod)
                        등록됨
                    @else
                        <a class="sparko-link" href="{{ route('sparko.payment-method.show', auth()->user()) }}">결제 수단 등록하기</a>
                    @endif
                </dd>
            </div>
        </dl>

        <form method="POST" action="{{ route('sample.checkout.store') }}">
            @csrf
            <input type="hidden" name="plan_id" value="{{ $plan['id'] }}">
            <input type="hidden" name="interval" value="{{ $interval }}">

            @if ($plan['seat_pricing']['enabled'] ?? false)
                <div class="sparko-field">
                    <label class="sparko-field-label" for="seat-quantity">좌석 수</label>
                    <input class="sparko-input" id="seat-quantity" type="number" name="seat_quantity" value="{{ old('seat_quantity', 1) }}" min="1" required>
                    @error('seat_quantity')
                        <p class="sparko-status sparko-status--error">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            <div class="sparko-field">
                <label class="sparko-field-label" for="promotion-code">쿠폰 코드 (선택)</label>
                <input class="sparko-input" id="promotion-code" type="text" name="promotion_code" value="{{ old('promotion_code') }}" autocomplete="off">
                @error('promotion_code')
                    <p class="sparko-status sparko-status--error">{{ $message }}</p>
                @enderror
            </div>

            @if ($requireTerms)
                <div class="sparko-field">
                    <label>
                        <input type="checkbox" name="terms_accepted" value="1" @checked(old('terms_accepted'))>
                        이용약관에 동의합니다.
                    </label>
                    @error('terms_accepted')
                        <p class="sparko-status sparko-status--error">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            <p class="sparko-actions">
                <button class="sparko-button sparko-button--primary" type="submit">구독 시작하기</button>
            </p>
        </form>
    </section>
</main>
</body>
</html>
