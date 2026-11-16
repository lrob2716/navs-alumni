<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Register · Digital Archive &amp; NAVS Alumni Communication System</title>
  <link rel="icon" href="{{ asset('favicon.ico') }}?v={{ filemtime(public_path('favicon.ico')) }}" sizes="any">
  <link rel="icon" type="image/png" href="{{ asset('images/icons/favicon-32.png') }}" sizes="32x32">
  <link rel="apple-touch-icon" href="{{ asset('images/icons/apple-touch-icon.png') }}">
  <link rel="stylesheet" href="{{ asset('css/auth.css') }}?v={{ filemtime(public_path('css/auth.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/fontawesome/css/all.min.css') }}?v={{ filemtime(public_path('css/fontawesome/css/all.min.css')) }}">
</head>
<body>
@include('partials.maintenance-banner')

@php
  // Reopen the step that holds the field the server rejected.
  $startStep = $errors->hasAny(['strand', 'year_graduated']) ? 2 : 1;
@endphp

<div class="auth">

  @include('partials.auth-brand', ['lede' => 'Join the alumni community. Register once to receive your batch yearbook and news from the school.'])

  <main class="auth-panel">
    <div class="auth-form-wrap is-wide">
      <a href="{{ route('home') }}" class="auth-home-link"><i class="fa fa-arrow-left"></i> Back to home</a>


      <p class="auth-eyebrow">Alumni Registration</p>
      <h1 class="auth-title">Create your account</h1>
      <p class="auth-sub">It takes about a minute.</p>

      <ol class="auth-steps" id="regSteps">
        <li data-step="1"><b>1</b> Account</li>
        <li data-step="2"><b>2</b> Education</li>
      </ol>

      @if($errors->any())
        <div class="auth-alert" role="alert">
          <i class="fa fa-circle-exclamation"></i>
          <span>{{ $errors->first() }}</span>
        </div>
      @endif

      <form method="POST" action="{{ route('register') }}" id="regForm" data-start-step="{{ $startStep }}" novalidate>
        @csrf

        <div class="auth-step" data-step="1">
          <div class="auth-row">
            <div class="auth-field">
              <label class="auth-label" for="regFirstName">First name</label>
              <div class="auth-control">
                <i class="fa fa-user"></i>
                <input type="text" name="first_name" id="regFirstName" class="auth-input" maxlength="100"
                       placeholder="Juan" value="{{ old('first_name') }}" autocomplete="given-name" required/>
              </div>
              <p class="auth-error">Please enter your first name.</p>
            </div>
            <div class="auth-field">
              <label class="auth-label" for="regLastName">Last name</label>
              <div class="auth-control">
                <i class="fa fa-user"></i>
                <input type="text" name="last_name" id="regLastName" class="auth-input" maxlength="100"
                       placeholder="Dela Cruz" value="{{ old('last_name') }}" autocomplete="family-name" required/>
              </div>
              <p class="auth-error">Please enter your last name.</p>
            </div>
          </div>

          <div class="auth-field">
            <label class="auth-label" for="regEmail">Email address</label>
            <div class="auth-control">
              <i class="fa fa-envelope"></i>
              <input type="email" name="email" id="regEmail" class="auth-input" maxlength="255"
                     placeholder="name@example.com" value="{{ old('email') }}" autocomplete="email" required/>
            </div>
            <p class="auth-error">Please enter a valid email address.</p>
          </div>

          <div class="auth-field">
            <label class="auth-label" for="regPass">Password</label>
            <div class="auth-control">
              <i class="fa fa-lock"></i>
              <input type="password" name="password" id="regPass" class="auth-input has-toggle"
                     placeholder="At least 12 characters" autocomplete="new-password" minlength="12" maxlength="128" required/>
              <button type="button" class="auth-toggle" data-toggle-password="regPass" aria-label="Show password" aria-pressed="false">
                <i class="fa fa-eye"></i>
              </button>
            </div>
            <div class="auth-strength" id="strengthWrap" hidden>
              <div class="auth-strength-bar"><span id="strengthFill"></span></div>
              <span class="auth-strength-label" id="strengthLabel"></span>
            </div>
            <p class="auth-hint">Tip: a short sentence you'll remember is easier than a complicated word.</p>
            <p class="auth-error">Your password needs at least 12 characters.</p>
          </div>

          <div class="auth-field">
            <label class="auth-label" for="regConfirm">Confirm password</label>
            <div class="auth-control">
              <i class="fa fa-lock"></i>
              <input type="password" name="password_confirmation" id="regConfirm" class="auth-input has-toggle"
                     placeholder="Re-enter your password" autocomplete="new-password" required/>
              <button type="button" class="auth-toggle" data-toggle-password="regConfirm" aria-label="Show password" aria-pressed="false">
                <i class="fa fa-eye"></i>
              </button>
            </div>
            <p class="auth-error">The two passwords do not match.</p>
          </div>

          <button type="button" class="auth-btn auth-btn-primary" id="regNext">
            <span>Continue</span>
            <i class="fa fa-arrow-right"></i>
          </button>
        </div>

        <div class="auth-step" data-step="2" hidden>
          <div class="auth-field">
            <label class="auth-label" for="regStrand">Academic strand</label>
            <div class="auth-control">
              <i class="fa fa-graduation-cap"></i>
              <select name="strand" id="regStrand" class="auth-input" required>
                <option value="" disabled {{ old('strand') ? '' : 'selected' }}>Select your strand</option>
                @foreach($strandCodes as $code)
                  <option value="{{ $code }}" {{ old('strand') === $code ? 'selected' : '' }}>{{ $code }}</option>
                @endforeach
              </select>
            </div>
            <p class="auth-error">Please choose your strand.</p>
            @if(empty($strandCodes))
              <p class="auth-hint" role="alert" style="color: var(--danger);">
                No strands have been set up yet, so accounts can't be created. Please contact the school's alumni office.
              </p>
            @endif
          </div>

          <div class="auth-field">
            <label class="auth-label" for="regYear">Year graduated</label>
            <div class="auth-control">
              <i class="fa fa-calendar"></i>
              <input type="number" name="year_graduated" id="regYear" class="auth-input"
                     placeholder="e.g. {{ date('Y') - 1 }}" min="1990" max="{{ date('Y') }}"
                     value="{{ old('year_graduated') }}" inputmode="numeric" required/>
            </div>
            <p class="auth-hint">This decides which batch yearbook you receive.</p>
            <p class="auth-error">Enter a year between 1990 and {{ date('Y') }}.</p>
          </div>

          <fieldset class="auth-age">
            <legend>Are you 18 years old or older?</legend>
            <label><input type="radio" name="age_group" value="adult" required {{ old('age_group', 'adult') === 'adult' ? 'checked' : '' }} onchange="document.getElementById('guardianBox').hidden = true"> Yes</label>
            <label><input type="radio" name="age_group" value="minor" {{ old('age_group') === 'minor' ? 'checked' : '' }} onchange="document.getElementById('guardianBox').hidden = false"> No, I'm under 18</label>
          </fieldset>
          <div class="auth-guardian" id="guardianBox" {{ old('age_group') === 'minor' ? '' : 'hidden' }}>
            <p>Because you are under 18, a parent or guardian needs to agree. Your photo will stay out of your batch's graduates list unless you turn it on later.</p>
            <label class="auth-label" for="guardianName">Parent or guardian's full name</label>
            <input type="text" id="guardianName" name="guardian_name" class="auth-input" maxlength="150" value="{{ old('guardian_name') }}" autocomplete="off">
            <label class="auth-consent">
              <input type="checkbox" name="guardian_consent" value="1" {{ old('guardian_consent') ? 'checked' : '' }}>
              <span>My parent or guardian has read the Privacy Notice and agrees to this account.</span>
            </label>
            @error('guardian_name')<p class="auth-error" style="display:block">{{ $message }}</p>@enderror
            @error('guardian_consent')<p class="auth-error" style="display:block">{{ $message }}</p>@enderror
          </div>

          <label class="auth-consent">
            <input type="checkbox" name="privacy_consent" value="1" required {{ old('privacy_consent') ? 'checked' : '' }}>
            <span>I have read the <a href="{{ route('privacy') }}" target="_blank" rel="noopener">Privacy Notice</a> and the <a href="{{ route('terms') }}" target="_blank" rel="noopener">Terms of Use</a>, and I agree that NAVS may process my information to verify me and give me access to my batch's yearbook (Data Privacy Act of 2012).</span>
          </label>
          @error('privacy_consent')<p class="auth-error" style="display:block">{{ $message }}</p>@enderror

          <div class="auth-approval-note">
            <i class="fa fa-shield-halved"></i>
            <span>If the school already has your email on record, you can sign in right away. Otherwise an admin checks your details first; this keeps classmates' yearbook and photos private.</span>
          </div>

          <div class="auth-btn-row">
            <button type="button" class="auth-btn auth-btn-ghost" id="regBack">
              <i class="fa fa-arrow-left"></i> Back
            </button>
            <button type="submit" class="auth-btn auth-btn-primary" id="regSubmit" @disabled(empty($strandCodes))>
              <span>Create Account</span>
              <i class="fa fa-user-plus"></i>
            </button>
          </div>
        </div>

      </form>

      <p class="auth-foot">Already registered? <a href="{{ route('login') }}" class="auth-link">Sign in instead</a></p>
      <p class="auth-legal"><a href="{{ route('privacy') }}">Privacy notice</a> · <a href="{{ route('terms') }}">Terms of use</a></p>

    </div>
  </main>

</div>

<script src="{{ asset('js/auth.js') }}?v={{ filemtime(public_path('js/auth.js')) }}"></script>
</body>
</html>
