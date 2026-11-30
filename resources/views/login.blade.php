<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Sign In · Digital Archive &amp; NAVS Alumni Communication System</title>
  <link rel="icon" href="{{ asset('favicon.ico') }}?v={{ filemtime(public_path('favicon.ico')) }}" sizes="any">
  <link rel="icon" type="image/png" href="{{ asset('images/icons/favicon-32.png') }}" sizes="32x32">
  <link rel="apple-touch-icon" href="{{ asset('images/icons/apple-touch-icon.png') }}">
  <link rel="stylesheet" href="{{ asset('css/auth.css') }}?v={{ filemtime(public_path('css/auth.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/fontawesome/css/all.min.css') }}?v={{ filemtime(public_path('css/fontawesome/css/all.min.css')) }}">
</head>
<body>
@include('partials.maintenance-banner')

<div class="auth">

  @include('partials.auth-brand', ['lede' => 'Welcome home. Stay connected with your alma mater, your batch, and the memories you made here.'])

  <main class="auth-panel">
    <div class="auth-form-wrap">
      <a href="{{ route('home') }}" class="auth-home-link"><i class="fa fa-arrow-left"></i> Back to home</a>


      <p class="auth-eyebrow">Alumni &amp; Staff</p>
      <h1 class="auth-title">Sign in</h1>
      <p class="auth-sub">Enter your account details to continue.</p>

      @if($errors->any())
        <div class="auth-alert" role="alert" id="loginAlert">
          <i class="fa {{ session('lockout_seconds') ? 'fa-lock' : 'fa-circle-exclamation' }}"></i>
          <span id="loginAlertText">{{ $errors->first() }}</span>
        </div>
      @endif

      @if(session('success'))
        <div class="auth-alert is-success" role="status">
          <i class="fa fa-circle-check"></i>
          <span>{{ session('success') }}</span>
        </div>
      @endif

      <form method="POST" action="{{ route('login') }}" id="loginForm" data-lockout="{{ (int) session('lockout_seconds') }}" novalidate>
        @csrf

        <div class="auth-field">
          <label class="auth-label" for="email">Email address</label>
          <div class="auth-control">
            <i class="fa fa-envelope"></i>
            <input type="email" id="email" name="email" class="auth-input"
                   placeholder="name@example.com" value="{{ old('email') }}"
                   autocomplete="email" data-autofocus required/>
          </div>
          <p class="auth-error" id="emailError">Please enter a valid email address.</p>
        </div>

        <div class="auth-field">
          <label class="auth-label" for="passwordInput">Password</label>
          <div class="auth-control">
            <i class="fa fa-lock"></i>
            <input type="password" id="passwordInput" name="password" class="auth-input has-toggle"
                   placeholder="Enter your password" autocomplete="current-password" required/>
            <button type="button" class="auth-toggle" data-toggle-password="passwordInput" aria-label="Show password" aria-pressed="false">
              <i class="fa fa-eye"></i>
            </button>
          </div>
          <p class="auth-error" id="passwordError">Please enter your password.</p>
        </div>

        <div class="auth-options">
          <label class="auth-check">
            <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}/>
            <span></span>
            Keep me signed in
          </label>
          <button type="button" class="auth-forgot" onclick="document.getElementById('forgotBox').hidden = !document.getElementById('forgotBox').hidden">
            Forgot password?
          </button>
        </div>

        @php $contact = \App\Models\Setting::contact(); @endphp
        <div class="auth-forgot-box" id="forgotBox" hidden>
          <i class="fa fa-key"></i>
          <div>
            <strong>The school can reset it for you.</strong>
            Ask the NAVS alumni office for a new temporary password, then change it under <em>Security</em> after signing in.
            @if($contact['email'] || $contact['phone'])
              <span class="auth-forgot-contact">
                @if($contact['email'])<a href="mailto:{{ $contact['email'] }}"><i class="fa fa-envelope"></i> {{ $contact['email'] }}</a>@endif
                @if($contact['phone'])<a href="tel:{{ preg_replace('/[^0-9+]/', '', $contact['phone']) }}"><i class="fa fa-phone"></i> {{ $contact['phone'] }}</a>@endif
              </span>
            @endif
          </div>
        </div>

        <button type="submit" class="auth-btn auth-btn-primary" id="loginBtn">
          <span>Sign In</span>
          <i class="fa fa-arrow-right"></i>
        </button>
      </form>

      <div class="auth-divider">New to the portal?</div>

      <a href="{{ route('register') }}" class="auth-btn auth-btn-ghost">
        <i class="fa fa-user-plus"></i>
        <span>Create an alumni account</span>
      </a>

      <p class="auth-foot">Having trouble signing in? Please contact the school&rsquo;s alumni office.</p>
      <p class="auth-legal"><a href="{{ route('privacy') }}">Privacy notice</a> · <a href="{{ route('terms') }}">Terms of use</a></p>

    </div>
  </main>

</div>

<script src="{{ asset('js/auth.js') }}?v={{ filemtime(public_path('js/auth.js')) }}"></script>
</body>
</html>
