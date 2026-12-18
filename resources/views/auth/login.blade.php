<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title>{{ __('messages.login') }} — {{ optional($business)->company_name ?? __('messages.app_name') }}</title>
  @include('partials.favicon')
  <link rel="stylesheet" href="{{ asset('css/style.css').'?v='.filemtime(public_path('css/style.css')) }}">
  @if(optional($business)->primary_color ?? null)
  <style>:root { --mt-accent: {{ $business->primary_color }}; --mt-gold: {{ $business->accent_color }}; }</style>
  @endif
</head>
<body class="signin-page">
  <main class="signin-card">
    <div class="signin-scene">
      <h1>{{ __('messages.invoice_system') }}</h1>
      <p><bdi>{{ optional($business)->company_name ?? __('messages.app_name') }}</bdi></p>
      <img src="{{ asset('login-flight.svg') }}" alt="" width="460" height="430">
    </div>
    <div class="signin-panel">
      <div class="signin-brand">
        @if(optional($business)->login_logo_url)
          <img src="{{ $business->login_logo_url }}" alt="{{ optional($business)->company_name ?? __('messages.app_name') }}">
        @else
          <span class="signin-monogram">MT</span>
        @endif
        <div class="signin-languages" dir="ltr">
          @foreach(['en' => 'EN', 'ar' => 'العربية'] as $code => $label)
            <a href="{{ route('locale.switch', $code) }}" lang="{{ $code }}" hreflang="{{ $code }}"
               @if(app()->getLocale() === $code) aria-current="true" @endif>{{ $label }}</a>
          @endforeach
        </div>
      </div>
      <h2>{{ __('messages.welcome_back') }}</h2>
      <form method="post" action="{{ route('login') }}" class="login-form">
        @csrf
        @if(request()->boolean('expired'))
          <div class="alert alert-error" role="alert">
            {{ app()->getLocale() === 'ar'
                ? 'انتهت صلاحية صفحة الدخول. حاول تسجيل الدخول مجدداً. إذا تكررت المشكلة، تأكد من السماح بملفات تعريف الارتباط لهذا الموقع.'
                : 'This sign-in page expired. Please sign in again. If this repeats, check that cookies are allowed for this site.' }}
          </div>
        @elseif($errors->any())
          <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
        @endif
        <div class="form-group">
          <label for="username">{{ __('messages.username') }}</label>
          <div class="signin-field">
            <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/></svg>
            <input type="text" id="username" name="username" value="{{ old('username') }}" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus>
          </div>
        </div>
        <div class="form-group">
          <label for="password">{{ __('messages.password') }}</label>
          <div class="signin-field">
            <svg aria-hidden="true" viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="3"/><path d="M7 10V7a5 5 0 0 1 10 0v3M12 14v3"/></svg>
            <input type="password" id="password" name="password" autocomplete="current-password" required>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-block">
          {{ __('messages.sign_in') }}
          <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 12h16m-6-6 6 6-6 6"/></svg>
        </button>
      </form>
    </div>
  </main>
  <script>
    if (window.fetch && window.AbortController) {
      const form = document.querySelector('.login-form');
      const button = form.querySelector('button[type="submit"]');
      window.addEventListener('pageshow', () => { button.disabled = false; });

      form.addEventListener('submit', async event => {
        event.preventDefault();
        if (button.disabled) return;
        button.disabled = true;

        // Another tab or an idle session may have changed the token.
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 5000);
        try {
          const response = await fetch(form.action, {
            mode: 'same-origin',
            cache: 'no-store',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            signal: controller.signal
          });
          if (response.ok) {
            const { token } = await response.json();
            if (typeof token === 'string' && token) form.elements._token.value = token;
          }
        } catch {
          // Keep the original token and let the server validate it.
        } finally {
          clearTimeout(timeout);
        }
        if (form.reportValidity()) form.submit();
        else button.disabled = false;
      });
    }
  </script>
</body>
</html>
