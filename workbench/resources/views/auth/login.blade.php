<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>로그인 · Sparko Workbench</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 32px 20px; background: #f2f4f6; color: #191f28; font-family: -apple-system, BlinkMacSystemFont, "Apple SD Gothic Neo", "Malgun Gothic", sans-serif; line-height: 1.6; }
        main { width: 100%; max-width: 420px; background: #fff; border: 1px solid #e5e8eb; border-radius: 20px; padding: 40px 32px; }
        h1 { margin: 0 0 24px; font-size: 22px; }
        label { display: block; margin-bottom: 6px; font-size: 14px; color: #6b7684; }
        input { width: 100%; box-sizing: border-box; margin-bottom: 18px; padding: 12px 14px; border: 1px solid #e5e8eb; border-radius: 12px; font-size: 15px; }
        button { width: 100%; padding: 14px 18px; border: 0; border-radius: 12px; background: #3182f6; color: #fff; font-size: 15px; font-weight: 600; cursor: pointer; }
        .error { margin: 0 0 18px; color: #d92d20; font-size: 14px; }
        .hint { margin: 20px 0 0; color: #6b7684; font-size: 13px; }
    </style>
</head>
<body>
<main>
    <h1>로그인</h1>

    @if ($errors->any())
        <p class="error">{{ $errors->first() }}</p>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf
        <label for="email">이메일</label>
        <input id="email" type="email" name="email" value="{{ old('email', 'demo@example.com') }}" required autofocus>

        <label for="password">비밀번호</label>
        <input id="password" type="password" name="password" required>

        <button type="submit">로그인</button>
    </form>

    <p class="hint">데모 계정은 demo@example.com / password 입니다.</p>
</main>
</body>
</html>
