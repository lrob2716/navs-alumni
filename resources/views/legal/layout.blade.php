<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title') · NAVS Alumni</title>
  <meta name="description" content="@yield('description')">
  <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
  <style>
    :root { --primary: #9b1c1c; --gold: #c8960c; --bg: #f6f3ef; --surface: #fff; --text: #1f2430; --muted: #5a6171; --border: #e7e1d8; }
    @media (prefers-color-scheme: dark) { :root { --bg: #15171c; --surface: #1d2027; --text: #eef0f4; --muted: #b0b6c4; --border: #2c303a; } }
    * { box-sizing: border-box; }
    body { margin: 0; background: var(--bg); color: var(--text); font-family: Inter, system-ui, -apple-system, "Segoe UI", sans-serif; line-height: 1.7; }
    .skip { position: absolute; left: -999px; top: 8px; background: var(--primary); color: #fff; padding: 8px 14px; border-radius: 8px; z-index: 10; }
    .skip:focus { left: 12px; }
    header { background: var(--primary); color: #fff; }
    header .wrap { display: flex; align-items: center; gap: 12px; padding: 14px 16px; }
    header img { width: 40px; height: 40px; }
    header a { color: #fff; text-decoration: none; font-weight: 700; }
    .wrap { max-width: 820px; margin: 0 auto; }
    main { padding: 28px 16px 48px; }
    article { background: var(--surface); border: 1px solid var(--border); border-radius: 18px; padding: 28px clamp(18px, 4vw, 40px); }
    h1 { margin: 0 0 4px; font-size: clamp(22px, 4vw, 28px); line-height: 1.25; }
    .updated { color: var(--muted); font-size: 13px; margin: 0 0 18px; }
    h2 { font-size: 17px; margin: 28px 0 8px; color: var(--primary); }
    p, li { font-size: 15px; color: var(--text); }
    ul { padding-left: 20px; }
    .box { background: rgba(200, 150, 12, .09); border: 1px solid rgba(200, 150, 12, .3); border-radius: 12px; padding: 12px 16px; font-size: 14px; }
    a { color: var(--primary); }
    a:focus-visible { outline: 3px solid var(--gold); outline-offset: 2px; border-radius: 3px; }
    footer { text-align: center; font-size: 12.5px; color: var(--muted); padding: 0 16px 32px; }
    footer a { margin: 0 6px; }
  </style>
</head>
<body>
  <a class="skip" href="#main">Skip to content</a>
  <header><div class="wrap">
    <img src="{{ asset('images/navslogo-web.png') }}" alt="">
    <a href="{{ url('/') }}">Digital Archive &amp; NAVS Alumni Communication System</a>
  </div></header>
  <main id="main" class="wrap">
    <article>
      @yield('content')
    </article>
  </main>
  <footer>
    <a href="{{ route('privacy') }}">Privacy notice</a> · <a href="{{ route('terms') }}">Terms of use</a> · <a href="{{ url('/') }}">Home</a>
  </footer>
</body>
</html>
