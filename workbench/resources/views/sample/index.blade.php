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
</main>
</body>
</html>
