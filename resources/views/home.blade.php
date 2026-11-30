<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <link rel="icon" href="{{ asset('favicon.ico') }}?v={{ filemtime(public_path('favicon.ico')) }}" sizes="any">
  <link rel="icon" type="image/png" href="{{ asset('images/icons/favicon-32.png') }}" sizes="32x32">
  <link rel="apple-touch-icon" href="{{ asset('images/icons/apple-touch-icon.png') }}">
  <title>Digital Archive &amp; NAVS Alumni Communication System</title>
  <meta name="description" content="Yearbooks, school events and alumni news of Northern Antique Vocational School, Culasi, Antique.">
  <link rel="stylesheet" href="{{ asset('css/fontawesome/css/all.min.css') }}?v={{ filemtime(public_path('css/fontawesome/css/all.min.css')) }}">
  <style>
    @font-face { font-family: 'Inter'; src: url('{{ asset('css/Inter/Inter-VariableFont_opsz,wght.woff2') }}') format('woff2'), url('{{ asset('css/Inter/Inter-VariableFont_opsz,wght.ttf') }}') format('truetype'); font-weight: 100 900; font-display: swap; }
    @font-face { font-family: 'Inter'; src: url('{{ asset('css/Inter/Inter-Latin.woff2') }}') format('woff2'); font-weight: 100 900; font-display: swap; unicode-range: U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0300-0301, U+0303, U+2000-206F, U+20AC, U+20B1, U+2122, U+2190-2193, U+2212, U+2215, U+2713, U+FEFF, U+FFFD; }
    @font-face { font-family: 'Cinzel'; src: url('{{ asset('css/Cinzel/Cinzel-VariableFont_wght.woff2') }}') format('woff2'), url('{{ asset('css/Cinzel/Cinzel-VariableFont_wght.ttf') }}') format('truetype'); font-weight: 400 900; font-display: swap; }

    :root {
      --primary: #9b1c1c; --primary-dark: #7a1414; --deep: #520d10; --gold: #c8960c; --gold2: #f5c842;
      --bg: #f4f5f8; --surface: #fff; --border: #e5e7ec; --text: #1b1f2a; --text2: #4b5263; --muted: #5f6676;
      --radius: 12px;
    }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Inter', 'Segoe UI', system-ui, sans-serif; background: var(--bg); color: var(--text); -webkit-font-smoothing: antialiased; }
    a { color: inherit; }
    .wrap { width: min(1160px, 100% - 32px); margin: 0 auto; }

    /* Header */
    .hd { background: var(--surface); border-bottom: 1px solid var(--border); position: sticky; top: 0; z-index: 10; }
    .hd .wrap { display: flex; align-items: center; gap: 20px; height: 66px; }
    .brand { display: flex; align-items: center; gap: 11px; text-decoration: none; min-width: 0; }
    .brand img { width: 40px; height: 40px; border-radius: 50%; border: 2px solid rgba(200, 150, 12, .5); flex-shrink: 0; }
    .brand strong { display: block; font-size: 13.5px; font-weight: 700; color: var(--text); line-height: 1.2; }
    .brand small { display: block; font-size: 11px; color: var(--muted); }
    .nav { margin-left: auto; display: flex; align-items: center; gap: 4px; }
    .nav a { font-size: 13.5px; font-weight: 500; color: var(--text2); text-decoration: none; padding: 8px 12px; border-radius: 8px; }
    .nav a:hover { color: var(--primary); background: rgba(155, 28, 28, .06); }
    .btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; border-radius: 8px; font: inherit; font-size: 13.5px; font-weight: 600; text-decoration: none; border: 1px solid transparent; cursor: pointer; white-space: nowrap; }
    .btn-primary { background: var(--primary); color: #fff !important; }
    .btn-primary:hover { background: var(--primary-dark) !important; }
    .btn-light { background: #fff; color: var(--primary) !important; }
    .btn-ghost { border-color: rgba(255, 255, 255, .45); color: #fff !important; }
    .btn-ghost:hover { background: rgba(255, 255, 255, .1); }

    /* Hero */
    .hero { position: relative; overflow: hidden; color: #fff;
      background: radial-gradient(110% 90% at 0% 0%, rgba(200, 150, 12, .22) 0%, transparent 50%), linear-gradient(140deg, var(--primary) 0%, var(--primary-dark) 45%, var(--deep) 100%); }
    .hero::before { content: ''; position: absolute; inset: 0; background-image: repeating-linear-gradient(135deg, rgba(255, 255, 255, .03) 0 1px, transparent 1px 16px); pointer-events: none; }
    .hero .wrap { position: relative; display: grid; grid-template-columns: minmax(0, 1fr) 300px; gap: 48px; align-items: center; padding: 64px 0 72px; }
    .kicker { font-size: 12px; letter-spacing: .2em; text-transform: uppercase; color: var(--gold2); font-weight: 600; }
    .hero h1 { font-family: 'Cinzel', Georgia, serif; font-size: clamp(34px, 5vw, 54px); line-height: 1.1; margin: 14px 0 14px; font-weight: 700; }
    .hero p { font-size: 16px; line-height: 1.6; color: rgba(255, 255, 255, .85); max-width: 540px; }
    .search { display: flex; margin-top: 26px; max-width: 520px; background: #fff; border-radius: 10px; padding: 5px; box-shadow: 0 10px 30px rgba(0, 0, 0, .25); }
    .search input { flex: 1; border: none; outline: none; font: inherit; font-size: 14px; padding: 10px 12px; color: var(--text); min-width: 0; background: transparent; }
    .search button { border: none; background: var(--primary); color: #fff; border-radius: 7px; width: 46px; cursor: pointer; font-size: 15px; }
    .hero-actions { display: flex; gap: 10px; margin-top: 22px; flex-wrap: wrap; }
    .book { justify-self: center; width: 240px; aspect-ratio: 3 / 4; border-radius: 4px 10px 10px 4px; overflow: hidden; transform: perspective(900px) rotateY(-14deg) rotateX(3deg);
      box-shadow: -10px 0 0 -2px #2b0708 inset, 24px 30px 50px rgba(0, 0, 0, .45); position: relative; }
    .book picture { display: block; width: 100%; height: 100%; }
    .book img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .book::after { content: ''; position: absolute; inset: 0; background: linear-gradient(90deg, rgba(0, 0, 0, .35) 0, rgba(255, 255, 255, .12) 4%, transparent 9%); }

    /* Features */
    .features { margin-top: -36px; position: relative; z-index: 2; display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; }
    .feature { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 22px 20px; text-decoration: none; box-shadow: 0 6px 20px rgba(16, 24, 40, .07); transition: transform .2s, box-shadow .2s; }
    .feature:hover { transform: translateY(-3px); box-shadow: 0 12px 30px rgba(16, 24, 40, .12); }
    .feature i { width: 44px; height: 44px; border-radius: 12px; display: grid; place-items: center; font-size: 19px; background: rgba(155, 28, 28, .09); color: var(--primary); margin-bottom: 14px; }
    .feature h3 { font-size: 15px; font-weight: 700; margin-bottom: 5px; }
    .feature p { font-size: 13px; color: var(--muted); line-height: 1.5; }

    /* Sections */
    section.block { padding: 48px 0 8px; }
    .block-hd { display: flex; align-items: flex-end; justify-content: space-between; gap: 12px; margin-bottom: 18px; }
    .block-hd h2 { font-size: 20px; font-weight: 700; }
    .block-hd p { font-size: 13.5px; color: var(--muted); margin-top: 3px; }
    .link { font-size: 13px; font-weight: 600; color: var(--primary); text-decoration: none; white-space: nowrap; }
    .link:hover { text-decoration: underline; }
    .cards { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; }
    .yb { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 14px; text-decoration: none; display: flex; flex-direction: column; gap: 10px; }
    .yb-cover { aspect-ratio: 4 / 3; border-radius: 8px; background: linear-gradient(150deg, var(--primary), var(--deep)); color: #fff; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px; position: relative; overflow: hidden; }
    .yb-cover::after { content: ''; position: absolute; inset: 8px; border: 1px solid rgba(245, 200, 66, .4); border-radius: 4px; }
    .yb-cover i { color: var(--gold2); font-size: 22px; }
    .yb-cover b { font-family: 'Cinzel', serif; font-size: 26px; letter-spacing: .04em; }
    .yb-cover small { font-size: 10px; letter-spacing: .18em; text-transform: uppercase; opacity: .75; }
    .yb strong { font-size: 13.5px; font-weight: 600; }
    .yb-meta { font-size: 12px; color: var(--muted); display: flex; align-items: center; gap: 6px; }
    .events { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden; }
    .ev { display: flex; align-items: center; gap: 16px; padding: 14px 18px; border-bottom: 1px solid var(--border); }
    .ev:last-child { border-bottom: none; }
    .ev-date { width: 52px; text-align: center; border-radius: 8px; background: rgba(155, 28, 28, .08); color: var(--primary); padding: 6px 0; flex-shrink: 0; }
    .ev-date b { display: block; font-size: 18px; line-height: 1.1; }
    .ev-date small { font-size: 10px; text-transform: uppercase; letter-spacing: .08em; font-weight: 600; }
    .ev h3 { font-size: 14px; font-weight: 600; }
    .ev p { font-size: 12.5px; color: var(--muted); margin-top: 2px; }
    .tag { margin-left: auto; font-size: 11.5px; font-weight: 600; padding: 3px 10px; border-radius: 20px; background: #eef0f4; color: var(--text2); white-space: nowrap; }
    .empty { padding: 28px; text-align: center; color: var(--muted); font-size: 13.5px; background: var(--surface); border: 1px dashed var(--border); border-radius: var(--radius); }
    .result-note { font-size: 13.5px; color: var(--text2); margin-bottom: 14px; }

    /* Stats band + footer */
    .band { margin: 56px 0 0; background: var(--surface); border-top: 1px solid var(--border); border-bottom: 1px solid var(--border); }
    .band .wrap { display: grid; grid-template-columns: repeat(3, 1fr) auto; gap: 20px; align-items: start; padding: 30px 0; }
    .band b { display: block; font-size: 28px; font-weight: 700; color: var(--primary); }
    .band span { font-size: 13px; color: var(--muted); }
    footer { padding: 26px 0 34px; font-size: 12.5px; color: var(--muted); }
    footer .wrap { display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; }

    @media (max-width: 900px) {
      .hero .wrap { grid-template-columns: 1fr; padding: 44px 0 64px; }
      .book { display: none; }
      .features, .cards { grid-template-columns: repeat(2, 1fr); }
      .nav a:not(.btn) { display: none; }
      .band .wrap { grid-template-columns: repeat(3, 1fr); }
      .band .btn { grid-column: 1 / -1; justify-self: start; }
    }
    @media (max-width: 520px) {
      .brand small { display: none; }
      .brand strong { font-size: 12.5px; }
      .features { grid-template-columns: 1fr 1fr; gap: 10px; }
      .feature { padding: 16px 14px; }
      .feature p { display: none; }
      .cards { grid-template-columns: 1fr 1fr; gap: 12px; }
      .tag { display: none; }
      .band b { font-size: 22px; }
      .band .wrap { gap: 14px 10px; }
      /* The two buttons under the search: same width, one under the other */
      .hero-actions { flex-direction: column; }
      .hero-actions .btn { justify-content: center; }
      .search input { font-size: 13.5px; padding: 10px 8px; }
    }
    @media (max-width: 360px) {
      .band b { font-size: 20px; }
      .band span { font-size: 12px; }
      .brand strong { font-size: 11.5px; }
    }
  </style>
</head>
<body>
@include('partials.maintenance-banner')

<header class="hd">
  <div class="wrap">
    <a href="{{ route('home') }}" class="brand">
      <img src="{{ asset('images/navslogo-web.png') }}" alt="NAVS logo">
      <span>
        <strong>Digital Archive &amp; NAVS Alumni Communication System</strong>
        <small>Preserving Memories · Connecting Alumni · Building the Future</small>
      </span>
    </a>
    <nav class="nav" aria-label="Main">
      <a href="#yearbooks">Yearbooks</a>
      <a href="#events">Events</a>
      <a href="#about">About</a>
      <a href="{{ route('login') }}" class="btn btn-primary"><i class="fa fa-right-to-bracket"></i> Sign In</a>
    </nav>
  </div>
</header>

<section class="hero">
  <div class="wrap">
    <div>
      <div class="kicker">Northern Antique Vocational School · Culasi, Antique</div>
      <h1>Our Story Lives On</h1>
      <p>Explore our yearbooks, school events and treasured memories. Alumni sign in to open their batch yearbook and the events album of their school year.</p>
      <form class="search" method="GET" action="{{ route('home') }}#results" role="search">
        <input type="search" name="q" value="{{ $q }}" placeholder="Search yearbooks or events…" aria-label="Search yearbooks and events">
        <button type="submit" aria-label="Search"><i class="fa fa-magnifying-glass"></i></button>
      </form>
      <div class="hero-actions">
        <a href="{{ route('login') }}" class="btn btn-light"><i class="fa fa-right-to-bracket"></i> Alumni &amp; Staff Sign In</a>
        <a href="{{ route('register') }}" class="btn btn-ghost"><i class="fa fa-user-plus"></i> Create an alumni account</a>
      </div>
    </div>
    <div class="book" aria-hidden="true"><picture><source srcset="{{ asset('images/front-page.webp') }}" type="image/webp"><img src="{{ asset('images/front-page.png') }}" alt="" width="760" height="1013" decoding="async" fetchpriority="high"></picture></div>
  </div>
</section>

<div class="wrap">
  <div class="features">
    <a href="#yearbooks" class="feature"><i class="fa fa-book"></i><h3>Yearbooks</h3><p>Browse and relive our school memories, batch by batch.</p></a>
    <a href="#events" class="feature"><i class="fa fa-calendar-days"></i><h3>Events</h3><p>See the highlights of every school year.</p></a>
    <a href="{{ route('login') }}" class="feature"><i class="fa fa-box-archive"></i><h3>Archives</h3><p>Explore our digital collection of photographs and documents.</p></a>
    <a href="{{ route('register') }}" class="feature"><i class="fa fa-user-group"></i><h3>Alumni</h3><p>Stay connected with your batchmates and the school.</p></a>
  </div>

  @if($q !== '')
    <section class="block" id="results">
      <div class="block-hd"><div><h2>Search results</h2></div><a href="{{ route('home') }}" class="link">Clear search</a></div>
      <p class="result-note">{{ $yearbooks->count() + $events->count() }} result{{ $yearbooks->count() + $events->count() === 1 ? '' : 's' }} for “{{ $q }}”.</p>
    </section>
  @endif

  <section class="block" id="yearbooks">
    <div class="block-hd">
      <div><h2>{{ $q !== '' ? 'Yearbooks' : 'Latest Yearbooks' }}</h2><p>Sign in with your alumni account to open your batch yearbook.</p></div>
      <a href="{{ route('login') }}" class="link">View All</a>
    </div>
    @if($yearbooks->isEmpty())
      <div class="empty">{{ $q !== '' ? 'No yearbooks match your search.' : 'No yearbooks have been published yet.' }}</div>
    @else
      <div class="cards">
        @foreach($yearbooks as $yb)
          <a href="{{ route('login') }}" class="yb" title="Sign in to open">
            <span class="yb-cover"><i class="fa fa-book-open"></i><small>Yearbook</small><b>{{ $yb->batch_year }}</b></span>
            <strong>Class of {{ $yb->batch_year }}</strong>
            <span class="yb-meta"><i class="fa fa-lock"></i> Sign in to view</span>
          </a>
        @endforeach
      </div>
    @endif
  </section>

  <section class="block" id="events">
    <div class="block-hd">
      <div><h2>{{ $q !== '' ? 'Events' : 'Recent School Events' }}</h2><p>Every school year has an events album with the pictures of all its events.</p></div>
    </div>
    @if($events->isEmpty())
      <div class="empty">{{ $q !== '' ? 'No events match your search.' : 'No events have been published yet.' }}</div>
    @else
      <div class="events">
        @foreach($events as $ev)
          <div class="ev">
            <div class="ev-date">
              @if($ev->event_date)
                <b>{{ $ev->event_date->format('d') }}</b><small>{{ $ev->event_date->format('M') }}</small>
              @else
                <b><i class="fa fa-calendar" style="font-size:15px"></i></b><small>{{ $ev->batch_year }}</small>
              @endif
            </div>
            <div>
              <h3>{{ $ev->title }}</h3>
              <p>School year {{ $ev->batch_year }}{{ $ev->event_date ? ' · ' . $ev->event_date->format('F d, Y') : '' }}</p>
            </div>
            @if($ev->category)<span class="tag">{{ $ev->category_label }}</span>@endif
          </div>
        @endforeach
      </div>
    @endif
  </section>
</div>

<div class="band" id="about">
  <div class="wrap">
    <div><b>{{ $counts['yearbooks'] }}</b><span>Batch yearbooks</span></div>
    <div><b>{{ $counts['events'] }}</b><span>Archived school events</span></div>
    <div><b>{{ number_format($counts['alumni']) }}</b><span>Alumni records</span></div>
    <a href="{{ route('register') }}" class="btn btn-primary"><i class="fa fa-user-plus"></i> Join the alumni portal</a>
  </div>
</div>

<footer>
  <div class="wrap">
    <span>&copy; {{ date('Y') }} Digital Archive &amp; NAVS Alumni Communication System · <a href="{{ route('privacy') }}" style="color:inherit">Privacy</a> · <a href="{{ route('terms') }}" style="color:inherit">Terms</a></span>
    @php $contact = \App\Models\Setting::contact(); @endphp
    <span>
      {{ $contact['address'] ?: 'Northern Antique Vocational School · Culasi, Antique, Philippines' }}
      @if($contact['email']) · <a href="mailto:{{ $contact['email'] }}" style="color:inherit">{{ $contact['email'] }}</a>@endif
      @if($contact['phone']) · {{ $contact['phone'] }}@endif
    </span>
  </div>
</footer>

</body>
</html>
