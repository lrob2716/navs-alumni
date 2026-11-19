{{--
  Welcome splash, played once on the first page after a successful sign-in.
  The controller only sets the "login_splash" flash when the credentials were
  correct, so a failed attempt can never show it. Click or press any key to skip.
--}}
@if(session('login_splash'))
@php
  $splashUser = auth()->user();
  $splashName = explode(' ', trim($splashUser->name ?? ''))[0] ?: 'there';
  $splashRole = ($splashUser->role ?? '') === 'admin' ? 'Admin Portal' : 'Alumni Portal';
@endphp
<div id="loginSplash" class="ls" data-turbo-temporary role="status" aria-live="polite">
  <style>
    @font-face {
      font-family: 'LS Cinzel';
      src: url('{{ asset('css/Cinzel/Cinzel-VariableFont_wght.woff2') }}') format('woff2'), url('{{ asset('css/Cinzel/Cinzel-VariableFont_wght.ttf') }}') format('truetype');
      font-weight: 400 900;
      font-display: swap;
    }
    .ls {
      position: fixed; inset: 0; z-index: 2147483000;
      display: flex; align-items: center; justify-content: center;
      color: #fff; text-align: center; cursor: pointer; overflow: hidden;
      font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;
      background:
        radial-gradient(120% 90% at 0% 0%, rgba(201, 162, 39, .18) 0%, transparent 46%),
        radial-gradient(90% 80% at 100% 100%, rgba(0, 0, 0, .38) 0%, transparent 60%),
        linear-gradient(155deg, #8f1418 0%, #7b1113 42%, #4a0a0c 100%);
      animation: lsOut .7s cubic-bezier(.65, 0, .35, 1) 2.6s forwards;
    }
    .ls::before {
      content: ''; position: absolute; inset: 0; pointer-events: none;
      background-image: repeating-linear-gradient(135deg, rgba(255, 255, 255, .035) 0 1px, transparent 1px 14px);
    }
    .ls::after {
      content: ''; position: absolute; inset: 22px; pointer-events: none;
      border: 1px solid rgba(230, 207, 139, .3);
      animation: lsFade .9s ease .1s both;
    }
    .ls.is-leaving { animation: lsOut .45s cubic-bezier(.65, 0, .35, 1) forwards; }

    .ls-inner { position: relative; z-index: 1; padding: 24px; }

    .ls-seal { position: relative; width: 168px; height: 168px; margin: 0 auto 30px; }
    .ls-seal svg { position: absolute; inset: 0; width: 100%; height: 100%; transform: rotate(-90deg); }
    .ls-ring { fill: none; stroke: #e6cf8b; stroke-width: 1.5; stroke-linecap: round;
               stroke-dasharray: 503; stroke-dashoffset: 503; animation: lsDraw 1.3s cubic-bezier(.65, 0, .35, 1) .15s forwards; }
    .ls-ring-faint { fill: none; stroke: rgba(230, 207, 139, .18); stroke-width: 1.5; }
    .ls-logo {
      position: absolute; inset: 14px; border-radius: 50%; background: #fff; padding: 4px;
      box-shadow: 0 18px 40px rgba(0, 0, 0, .35);
      animation: lsPop .8s cubic-bezier(.34, 1.56, .64, 1) .35s both;
    }
    .ls-logo img { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; display: block; }
    .ls-shine {
      position: absolute; inset: 14px; border-radius: 50%; overflow: hidden; pointer-events: none;
    }
    .ls-shine::after {
      content: ''; position: absolute; top: 0; bottom: 0; width: 40%; left: -60%;
      background: linear-gradient(100deg, transparent, rgba(255, 255, 255, .55), transparent);
      transform: skewX(-18deg); animation: lsShine 1s ease 1.15s forwards;
    }

    .ls-kicker {
      font-size: 11px; font-weight: 600; letter-spacing: .3em; text-transform: uppercase; color: #e6cf8b;
      animation: lsUp .7s ease .8s both;
    }
    .ls-title {
      font-family: 'LS Cinzel', 'Times New Roman', serif; font-weight: 600;
      font-size: clamp(26px, 4vw, 40px); letter-spacing: .03em; line-height: 1.2; margin: 12px 0 6px;
      animation: lsUp .7s ease .95s both;
    }
    .ls-school {
      font-size: 13.5px; letter-spacing: .06em; color: rgba(255, 255, 255, .72);
      animation: lsUp .7s ease 1.1s both;
    }
    .ls-bar {
      width: 180px; height: 2px; margin: 30px auto 0; border-radius: 2px; overflow: hidden;
      background: rgba(255, 255, 255, .14); animation: lsFade .4s ease 1.2s both;
    }
    .ls-bar > span {
      display: block; height: 100%; width: 0; border-radius: 2px;
      background: linear-gradient(90deg, #c9a227, #e6cf8b);
      animation: lsLoad 1.3s cubic-bezier(.65, 0, .35, 1) 1.25s forwards;
    }
    .ls-skip {
      position: absolute; left: 0; right: 0; bottom: 42px; z-index: 1;
      font-size: 11.5px; letter-spacing: .08em; color: rgba(255, 255, 255, .45);
      animation: lsFade .5s ease 1.4s both;
    }

    @keyframes lsDraw  { to { stroke-dashoffset: 0; } }
    @keyframes lsPop   { from { opacity: 0; transform: scale(.6); } to { opacity: 1; transform: none; } }
    @keyframes lsShine { to { left: 130%; } }
    @keyframes lsUp    { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
    @keyframes lsFade  { from { opacity: 0; } to { opacity: 1; } }
    @keyframes lsLoad  { to { width: 100%; } }
    @keyframes lsOut   { to { opacity: 0; transform: scale(1.04); visibility: hidden; } }

    @media (prefers-reduced-motion: reduce) {
      .ls, .ls *, .ls::after { animation-duration: .01s !important; animation-delay: 0s !important; }
      .ls { animation: lsOut .3s ease 1.2s forwards !important; }
      .ls-ring { stroke-dashoffset: 0; }
    }
  </style>

  <div class="ls-inner">
    <div class="ls-seal">
      <svg viewBox="0 0 168 168" aria-hidden="true">
        <circle class="ls-ring-faint" cx="84" cy="84" r="80"/>
        <circle class="ls-ring" cx="84" cy="84" r="80"/>
      </svg>
      <div class="ls-logo"><img src="{{ asset('images/navslogo-web.png') }}" alt="Seal of Northern Antique Vocational School"/></div>
      <div class="ls-shine"></div>
    </div>
    <p class="ls-kicker">{{ $splashRole }}</p>
    <p class="ls-title">Welcome, {{ $splashName }}</p>
    <p class="ls-school">Northern Antique Vocational School &middot; Culasi, Antique</p>
    <div class="ls-bar"><span></span></div>
  </div>
  <p class="ls-skip">Click anywhere to continue</p>

  <script>
    (function () {
      var splash = document.getElementById('loginSplash');
      if (!splash) return;
      var done = false;
      function finish() {
        if (done) return;
        done = true;
        document.removeEventListener('keydown', finish);
        splash.classList.add('is-leaving');
        setTimeout(function () { splash.remove(); }, 460);
      }
      splash.addEventListener('click', finish);
      document.addEventListener('keydown', finish);
      splash.addEventListener('animationend', function (e) {
        if (e.target === splash && e.animationName === 'lsOut') { done = true; splash.remove(); }
      });
    })();
  </script>
</div>
@endif
