<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sparko Workbench 샘플</title>
    <link rel="stylesheet" href="{{ asset('vendor/sparko/portal.css') }}">
</head>
<body class="sparko-body">
<main class="sparko">
    <header class="sparko-header">
        <h1 class="sparko-title">Sparko Workbench 샘플</h1>
        <p class="sparko-lead">판매와 구매 흐름을 Blade와 Inertia 두 가지 템플릿으로 보여줍니다. 패키지 화면은 구독 포털, 결제 수단, 결제 내역을 그대로 사용합니다.</p>
    </header>

    <section class="sparko-card">
        <h2 class="sparko-section-title">판매 흐름</h2>
        <ul class="sparko-sample-links">
            <li><a class="sparko-link" href="{{ route('sample.plans') }}">공개 요금제 페이지 (Blade)</a></li>
            <li><a class="sparko-link" href="{{ route('inertia.plans') }}">공개 요금제 페이지 (Inertia)</a></li>
            <li><a class="sparko-link" href="{{ route('sample.admin') }}">판매자 대시보드 (Blade)</a></li>
            <li><a class="sparko-link" href="{{ route('inertia.admin') }}">판매자 대시보드 (Inertia)</a></li>
        </ul>
    </section>

    <section class="sparko-card">
        <h2 class="sparko-section-title">구매 흐름</h2>
        <ul class="sparko-sample-links">
            @guest
                <li><a class="sparko-link" href="{{ route('sample.signup') }}">회원가입 (Blade)</a></li>
                <li><a class="sparko-link" href="{{ route('inertia.signup') }}">회원가입 (Inertia)</a></li>
                <li><a class="sparko-link" href="{{ route('login') }}">로그인</a></li>
            @endguest
            @auth
                <li><a class="sparko-link" href="{{ route('sparko.portal', auth()->user()) }}">구독 관리 포털 (패키지)</a></li>
                <li><a class="sparko-link" href="{{ route('sparko.payment-method.show', auth()->user()) }}">결제 수단 등록 (패키지)</a></li>
                <li><a class="sparko-link" href="{{ route('sample.checkout', ['plan' => 'pro', 'interval' => 'monthly']) }}">주문 확인 (Blade)</a></li>
                <li><a class="sparko-link" href="{{ route('inertia.checkout', ['plan' => 'pro', 'interval' => 'monthly']) }}">주문 확인 (Inertia)</a></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="sparko-link sparko-sample-logout" type="submit">로그아웃</button>
                    </form>
                </li>
            @endauth
        </ul>
    </section>

    <section class="sparko-card">
        <h2 class="sparko-section-title">수동 테스트 가이드</h2>
        <p class="sparko-muted-text">시드 계정(비밀번호 모두 password)과 상태는 아래와 같습니다. 각 계정으로 로그인해 포털에서 해당 상태를 확인할 수 있습니다.</p>
        <table class="sparko-table">
            <thead>
                <tr><th>계정</th><th>구독 상태</th><th>확인할 화면</th></tr>
            </thead>
            <tbody>
                <tr><td>demo@example.com</td><td>이용 중 (프로, 카드 등록, 결제 완료 내역)</td><td>구독 요약, 결제 내역, PDF 인보이스, 카드 제거 차단</td></tr>
                <tr><td>seat@example.com</td><td>이용 중 (팀 요금제, 좌석 3개)</td><td>좌석 수 변경과 크레딧</td></tr>
                <tr><td>trial@example.com</td><td>무료 체험 중 (베이직)</td><td>체험 종료일, 첫 결제 예정</td></tr>
                <tr><td>cancelled@example.com</td><td>해지 예정 (보관된 레거시 요금제)</td><td>구독 재개, 보관 요금제의 현재 요금제 표시</td></tr>
                <tr><td>pastdue@example.com</td><td>결제 실패 (프로)</td><td>결제 실패 배지, 실패한 결제 내역</td></tr>
                <tr><td>expired@example.com</td><td>만료 (베이직)</td><td>만료 배지, 카드 제거 시도</td></tr>
                <tr><td>free@example.com</td><td>구독 없음, 카드 없음</td><td>빈 포털, 요금제 선택, 접근 게이트 차단</td></tr>
            </tbody>
        </table>

        <h3 class="sparko-section-title">기능별 절차</h3>
        <ul class="sparko-sample-links">
            <li>구독 시작: free 계정으로 로그인해 포털에서 요금제를 선택하거나 주문 확인(Blade·Inertia)으로 이동합니다. 무료 체험이 있는 요금제는 카드 없이 체험 구독이 시작되고, 체험이 없는 요금제는 결제 수단 화면으로 안내됩니다.</li>
            <li>주문 확인: 공개 요금제 페이지에서 요금제를 고르면 결제 주기, 약관 동의(SPARKO_REQUIRE_TERMS=true일 때만 표시), 쿠폰 코드, 좌석 수(팀 요금제)를 확인하는 주문 확인 화면으로 이동합니다.</li>
            <li>쿠폰: WELCOME10 (10% 할인, 3회 청구), SPARKO5000 (프로 요금제 전용 5,000원, 1회)을 주문 확인 또는 포털 쿠폰 칸에 입력합니다. 잘못된 코드는 구독 상태가 바뀌지 않고 오류가 표시됩니다.</li>
            <li>좌석 변경: seat 계정의 포털에서 좌석 수를 줄이면 정산 금액이 다음 인보이스 크레딧으로 남습니다. 좌석을 늘리거나 요금제를 바꾸는 정산 청구는 실제 카드 결제가 필요하므로, 시드의 가짜 카드에서는 기존 요금제와 좌석 수가 유지되고 오류가 표시되는 것을 확인합니다.</li>
            <li>보관된 요금제: 레거시 요금제는 신규 선택이 불가능하고 선택 불가로 표시됩니다. cancelled 계정에서는 현재 요금제로 표시되는 것을 확인합니다.</li>
            <li>구독 취소와 재개: demo 계정 포털에서 구독 취소를 누르면 해지 예정으로 바뀌고 재개 버튼이 나타납니다. cancelled 계정은 재개 버튼이 처음부터 표시됩니다.</li>
            <li>결제 수단: 데모 계정의 카드는 구독 중이라 제거가 차단됩니다. expired 계정은 차단 문구가 없지만, 시드 카드가 가짜 키라 실제 삭제는 PortOne 오류로 표시됩니다. 카드 등록·교체·실제 제거는 <code>.env</code>에 PORTONE_STORE_ID와 PORTONE_BILLING_CHANNEL_KEY(테스트 채널)를 설정했을 때만 발급까지 진행됩니다.</li>
            <li>청구 정보: 결제 수단 화면의 청구 정보 폼에서 이름·이메일·주소·인보이스 이메일을 저장하고 다시 열면 저장된 값이 표시됩니다.</li>
            <li>인보이스: demo 또는 pastdue 계정의 결제 내역에서 인보이스 링크를 누르면 PDF가 다운로드됩니다. 영수증 링크는 PortOne이 영수증 URL을 제공한 결제에서만 표시됩니다.</li>
            <li>접근 게이트: <a class="sparko-link" href="{{ route('member') }}">/member</a>는 demo·trial 계정에는 열리고, free·expired 계정에서는 포털로 리다이렉트됩니다. 예를 들면 <code>curl -H "Accept: application/json"</code> 요청은 402를 받습니다.</li>
            <li>엔타이틀먼트: 로그인 후 <a class="sparko-link" href="{{ auth()->check() ? route('sparko.entitlements', auth()->user()) : '#' }}">/billing/{user}/entitlements</a>에서 활성 요금제의 기계 판독 옵션을 확인할 수 있습니다.</li>
            <li>갱신 청구와 메일: 구독의 다음 결제일을 앞당긴 뒤 <code>vendor/bin/testbench sparko:charge-renewals</code>를 실행합니다(실제 청구는 PortOne 테스트 채널 필요). SPARKO_EMAIL_INVOICES=true 또는 SPARKO_NOTIFY_FAILED_RENEWAL=true로 서빙하면 메일이 <code>storage/logs/laravel.log</code>에 기록됩니다.</li>
            <li>설치 명령: <code>sparko:install</code>은 호스트 앱에 설정·마이그레이션·뷰·포털 에셋을 발행합니다. 워크벤치 자체에는 직접 실행하지 말고, 패키지 테스트가 설치 결과를 검증합니다.</li>
        </ul>

        <h3 class="sparko-section-title">구현 참조</h3>
        <p class="sparko-muted-text">호스트 앱에서 이 패키지를 쓸 때의 기준 구현은 워크벤치에 그대로 있습니다.</p>
        <ul class="sparko-sample-links">
            <li>Billable 모델: <code>workbench/app/Models/User.php</code>의 <code>BillableEntity</code> 구현과 <code>workbench/app/Providers/WorkbenchServiceProvider.php</code>의 설정 등록을 참조합니다.</li>
            <li>설정: <code>config/sparko.php</code>(경로·약관·메일), <code>config/plans.php</code>(요금제·좌석·체험), <code>config/discounts.php</code>(쿠폰)를 호스트 앱에 맞게 바꿉니다.</li>
            <li>주문 확인 템플릿: <code>workbench/app/Http/Controllers/SampleController.php</code>(Blade)와 <code>InertiaSampleController.php</code>(Inertia)가 패키지 서비스(<code>SubscriptionStarter</code>)를 호출하는 방식을 보여줍니다.</li>
            <li>접근 게이트: <code>workbench/routes/web.php</code>의 <code>/member</code>처럼 보호할 라우트에 <code>EnsureActiveSubscription</code> 미들웨어를 적용합니다.</li>
            <li>기능 게이팅: 활성 구독의 기계 판독 옵션은 <code>EntitlementService</code>와 <code>/billing/{billable}/entitlements</code> 엔드포인트로 확인합니다.</li>
        </ul>
    </section>
</main>
</body>
</html>
