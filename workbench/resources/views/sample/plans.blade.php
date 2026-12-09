<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>요금제 · Sparko Workbench 샘플</title>
    <link rel="stylesheet" href="{{ asset('vendor/sparko/portal.css') }}">
</head>
<body class="sparko-body">
<main class="sparko">
    <header class="sparko-header">
        <a class="sparko-back" href="{{ route('sample.index') }}">돌아가기</a>
        <h1 class="sparko-title">요금제</h1>
        <p class="sparko-lead">공개 요금제 페이지입니다. 패키지 요금제 설정(`config/plans.php`)을 그대로 표시합니다.</p>
    </header>

    <section class="sparko-section">
        <div class="sparko-plans">
            @foreach ($plans as $plan)
                <article class="sparko-plan" data-plan-id="{{ $plan['id'] }}">
                    <header class="sparko-plan-head">
                        <h3 class="sparko-plan-name">{{ $plan['name'] }}</h3>
                    </header>

                    <p class="sparko-plan-description">{{ $plan['description'] }}</p>

                    <p class="sparko-plan-prices">
                        @foreach ($plan['prices'] as $interval => $amount)
                            <span class="sparko-price">{{ $formatter->currency((int) $amount) }}<span class="sparko-price-interval">{{ $interval === 'yearly' ? '연간' : '월간' }}</span></span>
                        @endforeach
                    </p>

                    @if (($plan['trial_days'] ?? null) !== null && (int) $plan['trial_days'] > 0)
                        <p class="sparko-plan-trial">
                            <span class="sparko-badge">{{ $plan['trial_days'] }}일 무료 체험</span>
                        </p>
                    @endif

                    @if (($plan['incentive'] ?? null) !== null)
                        <p class="sparko-incentive" data-incentive>{{ $plan['incentive'] }}</p>
                    @endif

                    <ul class="sparko-features">
                        @foreach ($plan['features']['included'] ?? [] as $feature)
                            <li class="sparko-feature"><span data-feature-included>{{ $feature }}</span></li>
                        @endforeach
                        @foreach ($plan['features']['unavailable'] ?? [] as $feature)
                            <li class="sparko-feature sparko-feature--unavailable"><span data-feature-unavailable>{{ $feature }}</span></li>
                        @endforeach
                    </ul>

                    <p class="sparko-actions">
                        @foreach ($plan['prices'] as $interval => $amount)
                            @auth
                                <a class="sparko-button sparko-button--primary" href="{{ route('sample.checkout', ['plan' => $plan['id'], 'interval' => $interval]) }}">{{ $interval === 'yearly' ? '연간으로 시작하기' : '월간으로 시작하기' }}</a>
                            @else
                                <a class="sparko-button" href="{{ route('sample.signup', ['plan' => $plan['id'], 'interval' => $interval]) }}">{{ $interval === 'yearly' ? '연간으로 시작하기' : '월간으로 시작하기' }}</a>
                            @endauth
                        @endforeach
                    </p>
                </article>
            @endforeach
        </div>
    </section>
</main>
</body>
</html>
