<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>결제 수단 · 구독 관리</title>
    <link rel="stylesheet" href="{{ asset('vendor/sparko/portal.css') }}">
    <script type="module" src="{{ asset('vendor/sparko/portal.js') }}"></script>
</head>
<body class="sparko-body">
<main class="sparko">
    <header class="sparko-header">
        <a class="sparko-back" href="{{ route('sparko.portal', $billable) }}" data-back>돌아가기</a>
        <h1 class="sparko-title">결제 수단</h1>
        <p class="sparko-lead">카드를 등록하고 청구 정보를 이 화면에서 관리합니다.</p>
    </header>

    @if (session('sparko.success'))
        <p class="sparko-status sparko-status--success" role="status">{{ session('sparko.success') }}</p>
    @endif

    @if (session('sparko.error'))
        <p class="sparko-status sparko-status--error" role="status">{{ session('sparko.error') }}</p>
    @endif

    <section class="sparko-card" data-sparko-payment-method-screen>
        <h2 class="sparko-section-title">등록된 카드</h2>

        @if ($paymentMethod === null)
            <p class="sparko-empty-text">등록된 결제 수단이 없습니다. 카드를 등록하면 구독 결제에 사용됩니다.</p>
        @else
            <dl class="sparko-rows">
                <div class="sparko-row">
                    <dt class="sparko-row-label">카드 이름</dt>
                    <dd class="sparko-row-value" data-registered-card>{{ $paymentMethod->issue_name }}</dd>
                </div>
                @if ($paymentMethod->issued_at !== null)
                    <div class="sparko-row">
                        <dt class="sparko-row-label">등록일</dt>
                        <dd class="sparko-row-value">{{ $formatter->date($paymentMethod->issued_at) }}</dd>
                    </div>
                @endif
                <div class="sparko-row">
                    <dt class="sparko-row-label">상태</dt>
                    <dd class="sparko-row-value">등록됨</dd>
                </div>
            </dl>
        @endif

        @if ($missingConfiguration)
            <p class="sparko-status sparko-status--error" data-payment-method-config-error>결제 설정이 필요합니다. 관리자에게 문의해 주세요.</p>
        @endif

        @if ($inUse)
            <p class="sparko-muted-text" data-payment-method-blocked>이 카드는 현재 구독에서 사용 중이라 제거할 수 없습니다.</p>
        @endif

        <div id="sparko-payment-method"
             data-prepare-url="{{ route('sparko.payment-method.prepare', $billable) }}"
             data-remove-url="{{ route('sparko.payment-method.destroy', $billable) }}"
             data-csrf-token="{{ csrf_token() }}"
             data-issue-id="{{ $paymentMethod?->issue_id }}"
             data-configured="{{ $missingConfiguration ? 'false' : 'true' }}">
            <div class="sparko-actions sparko-payment-method-actions">
                @if ($paymentMethod === null)
                    <button class="sparko-button sparko-button--primary" type="button" data-register-payment-method @disabled($missingConfiguration)>카드 등록</button>
                @else
                    <button class="sparko-button" type="button" data-remove-payment-method data-issue-id="{{ $paymentMethod->issue_id }}" @disabled($inUse)>카드 제거</button>
                    <button class="sparko-button sparko-button--primary" type="button" data-replace-payment-method @disabled($missingConfiguration)>카드 교체</button>
                @endif
            </div>
            <p class="sparko-status" role="status" data-payment-method-status></p>
        </div>
    </section>

    <section class="sparko-card" data-sparko-billing-details>
        <h2 class="sparko-section-title">청구 정보</h2>
        <p class="sparko-muted-text">인보이스와 결제 실패 안내가 이 정보로 발송됩니다.</p>

        <form method="POST" action="{{ route('sparko.billing-details.store', $billable) }}">
            @csrf

            <div class="sparko-field">
                <label class="sparko-field-label" for="billing-name">청구 이름</label>
                <input class="sparko-input" id="billing-name" type="text" name="billing_name" value="{{ old('billing_name', $details?->billing_name ?? data_get($billable, 'name') ?? '') }}" required>
                @error('billing_name')
                    <p class="sparko-status sparko-status--error">{{ $message }}</p>
                @enderror
            </div>

            <div class="sparko-field">
                <label class="sparko-field-label" for="billing-email">청구 이메일</label>
                <input class="sparko-input" id="billing-email" type="email" name="billing_email" value="{{ old('billing_email', $details?->billing_email ?? data_get($billable, 'email') ?? '') }}" required>
                @error('billing_email')
                    <p class="sparko-status sparko-status--error">{{ $message }}</p>
                @enderror
            </div>

            <div class="sparko-field">
                <label class="sparko-field-label" for="billing-address">청구 주소 (선택)</label>
                <input class="sparko-input" id="billing-address" type="text" name="billing_address" value="{{ old('billing_address', $details?->billing_address ?? '') }}">
                @error('billing_address')
                    <p class="sparko-status sparko-status--error">{{ $message }}</p>
                @enderror
            </div>

            <div class="sparko-field">
                <label class="sparko-field-label" for="invoice-email">인보이스 이메일 (선택)</label>
                <input class="sparko-input" id="invoice-email" type="email" name="invoice_email" value="{{ old('invoice_email', $details?->invoice_email ?? '') }}" placeholder="청구 이메일과 다르게 받을 때만 입력합니다">
                @error('invoice_email')
                    <p class="sparko-status sparko-status--error">{{ $message }}</p>
                @enderror
            </div>

            <p class="sparko-actions">
                <button class="sparko-button sparko-button--primary" type="submit" data-save-billing-details>저장하기</button>
            </p>
        </form>
    </section>
</main>
</body>
</html>
