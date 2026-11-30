<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>@yield('title') · NAVS Alumni</title>
  <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
  <script>try { var t = localStorage.getItem('navs_theme'); if (t === 'dark' || t === 'light') document.documentElement.classList.add(t); } catch (e) {}</script>
  <style>
    :root { --primary: #9b1c1c; --gold: #a16207; --bg: #f6f3ef; --surface: #fff; --text: #1f2430; --muted: #5f6676; --border: #e7e1d8; }
    /* Dark: the portal's moon button decides; without a choice, the device setting does */
    @media (prefers-color-scheme: dark) { :root:not(.light) { --gold: #e6b84a; --bg: #15171c; --surface: #1d2027; --text: #eef0f4; --muted: #a8afbf; --border: #2c303a; } }
    html.dark { --gold: #e6b84a; --bg: #15171c; --surface: #1d2027; --text: #eef0f4; --muted: #a8afbf; --border: #2c303a; }
    * { box-sizing: border-box; }
    body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px 16px; background: var(--bg); color: var(--text); font-family: Inter, system-ui, -apple-system, "Segoe UI", sans-serif; }
    .card { width: 100%; max-width: 480px; background: var(--surface); border: 1px solid var(--border); border-radius: 20px; padding: 36px 28px 30px; text-align: center; box-shadow: 0 20px 50px rgba(16, 24, 40, .08); border-top: 4px solid var(--primary); }
    .logo { width: 64px; height: 64px; }
    .code { margin: 14px 0 2px; font-size: 13px; font-weight: 700; letter-spacing: .12em; color: var(--gold); }
    h1 { margin: 0 0 10px; font-size: 22px; line-height: 1.3; }
    p { margin: 0 auto; max-width: 380px; font-size: 14.5px; line-height: 1.6; color: var(--muted); }
    .actions { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; margin-top: 24px; }
    a.btn, button.btn { display: inline-flex; align-items: center; gap: 8px; height: 42px; padding: 0 18px; border-radius: 11px; font: 600 14px/1 inherit; text-decoration: none; cursor: pointer; border: 1px solid var(--border); background: var(--surface); color: var(--text); }
    a.btn.primary, button.btn.primary { background: var(--primary); border-color: var(--primary); color: #fff; }
    a.btn:focus-visible, button.btn:focus-visible { outline: 3px solid var(--gold); outline-offset: 2px; }
    .foot { margin-top: 22px; font-size: 12px; color: var(--muted); }
  </style>
</head>
<body>
  <main class="card" role="main">
    <img class="logo" src="{{ asset('images/navslogo-web.png') }}" alt="Northern Antique Vocational School seal">
    <div class="code">ERROR @yield('code')</div>
    <h1>@yield('heading')</h1>
    <p>@yield('message')</p>
    <div class="actions">
      @hasSection('actions')
        @yield('actions')
      @else
        <button type="button" class="btn" onclick="history.length > 1 ? history.back() : location.assign('{{ url('/') }}')">Go back</button>
        @auth
          <a class="btn primary" href="{{ auth()->user()->isStaff() ? route('dashboard') : route('alumnus.dashboard') }}">Go to my dashboard</a>
        @else
          <a class="btn primary" href="{{ url('/') }}">Go to the home page</a>
        @endauth
      @endif
    </div>
    <div class="foot">Digital Archive &amp; NAVS Alumni Communication System</div>
  </main>
</body>
</html>
