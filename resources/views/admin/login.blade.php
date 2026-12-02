<!doctype html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>ورود به پنل | گروه آرسام</title>
  <link rel="stylesheet" href="{{ asset('assets/fonts/vazirmatn.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/admin/admin.css') }}">
</head>
<body>
  <main class="login-layout">
    <div class="login-brand">
      <div class="brand-lockup">
        <span class="admin-mark"><x-admin-icon name="brand" /></span>
        <strong>گروه آرسام</strong>
      </div>
      <div class="login-art" aria-hidden="true"><span></span><span></span><span></span></div>
    </div>

    <section class="login" aria-labelledby="login-title">
      <h1 id="login-title">ورود به پنل ادمین</h1>

      @if (session('error'))
        <p class="message error" role="alert">{{ session('error') }}</p>
      @endif
      @error('password')
        <p class="message error" role="alert">{{ $message }}</p>
      @enderror

      <form method="post" action="{{ route('admin.login') }}">
        @csrf
        <label for="password">رمز عبور</label>
        <input id="password" name="password" type="password" autocomplete="current-password" dir="ltr" required autofocus>
        <button class="primary" type="submit">ورود</button>
      </form>

      <a class="login-public" href="{{ route('home') }}"><x-admin-icon name="public" /> مشاهدهٔ کاتالوگ</a>
    </section>
  </main>
</body>
</html>
