<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>회원가입 · Sparko Workbench 샘플</title>
    <link rel="stylesheet" href="{{ asset('vendor/sparko/portal.css') }}">
</head>
<body class="sparko-body">
<main class="sparko">
    <header class="sparko-header">
        <a class="sparko-back" href="{{ route('sample.index') }}">돌아가기</a>
        <h1 class="sparko-title">회원가입</h1>
        <p class="sparko-lead">구매 흐름의 시작점입니다. 가입 방식은 호스트 애플리케이션이 소유합니다.</p>
    </header>

    <section class="sparko-card">
        <form method="POST" action="{{ route('sample.signup.store') }}">
            @csrf
            @if ($plan)
                <input type="hidden" name="plan" value="{{ $plan }}">
                <input type="hidden" name="interval" value="{{ $interval ?? 'monthly' }}">
            @endif

            <div class="sparko-field">
                <label class="sparko-field-label" for="name">이름</label>
                <input class="sparko-input" id="name" type="text" name="name" value="{{ old('name') }}" required autofocus>
                @error('name')
                    <p class="sparko-status sparko-status--error">{{ $message }}</p>
                @enderror
            </div>

            <div class="sparko-field">
                <label class="sparko-field-label" for="email">이메일</label>
                <input class="sparko-input" id="email" type="email" name="email" value="{{ old('email') }}" required>
                @error('email')
                    <p class="sparko-status sparko-status--error">{{ $message }}</p>
                @enderror
            </div>

            <div class="sparko-field">
                <label class="sparko-field-label" for="password">비밀번호</label>
                <input class="sparko-input" id="password" type="password" name="password" required>
                @error('password')
                    <p class="sparko-status sparko-status--error">{{ $message }}</p>
                @enderror
            </div>

            <div class="sparko-field">
                <label class="sparko-field-label" for="password-confirmation">비밀번호 확인</label>
                <input class="sparko-input" id="password-confirmation" type="password" name="password_confirmation" required>
            </div>

            <p class="sparko-actions">
                <button class="sparko-button sparko-button--primary" type="submit">가입하기</button>
            </p>
        </form>
    </section>
</main>
</body>
</html>
