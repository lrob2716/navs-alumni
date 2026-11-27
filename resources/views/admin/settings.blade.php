@extends('layouts.admin')

@section('title', 'System Settings')
@section('page-title', 'System Settings')

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/admin/settings.css') }}?v={{ filemtime(public_path('css/admin/settings.css')) }}">
@endpush

@section('content')

  <div class="page-header">
    <div class="page-title-wrap">
      <h1 class="page-title">System Settings</h1>
      <p class="page-subtitle">Configure system preferences and account security.</p>
    </div>
  </div>


  <form method="POST" action="{{ route('settings.update') }}" id="settingsForm">
    @csrf @method('PUT')

    <div class="set-tabs">
      @php $isAdmin = auth()->user()->isAdmin(); @endphp
      @if($isAdmin)
      <button type="button" class="set-tab {{ $startTab === 'general' ? 'active' : '' }}" data-tab="general"
              onclick="settingsSwitchTab('general')">
        <i class="fa fa-address-card"></i> School Contact
      </button>
      <button type="button" class="set-tab {{ $startTab === 'years' ? 'active' : '' }}" data-tab="years"
              onclick="settingsSwitchTab('years')">
        <i class="fa fa-calendar-days"></i> Batch years
      </button>
      @endif
      <button type="button" class="set-tab {{ $startTab === 'sections' ? 'active' : '' }}" data-tab="sections"
              onclick="settingsSwitchTab('sections')">
        <i class="fa fa-layer-group"></i> Sections
      </button>
      <button type="button" class="set-tab {{ $startTab === 'assistant' ? 'active' : '' }}" data-tab="assistant"
              onclick="settingsSwitchTab('assistant')">
        <i class="fa fa-robot"></i> AI Assistant
      </button>
      <button type="button" class="set-tab" data-tab="security"
              onclick="settingsSwitchTab('security')">
        <i class="fa fa-shield-halved"></i> Security
      </button>
      <button type="button" class="set-tab {{ $startTab === 'twofactor' ? 'active' : '' }}" data-tab="twofactor"
              onclick="settingsSwitchTab('twofactor')">
        <i class="fa fa-mobile-screen"></i> Two-step sign-in
        @unless(auth()->user()->hasTwoFactor())<span class="set-tab-dot" title="Not turned on yet"></span>@endunless
      </button>
    </div>

    @if($isAdmin)
    <div class="set-section {{ $startTab === 'general' ? 'active' : '' }}" id="tab-general">
      <div class="panel" style="--delay:.10s">
        <div class="panel-header">
          <h2 class="panel-title"><i class="fa fa-address-card"></i> School Contact</h2>
        </div>
        <div class="set-body">
          <p class="set-desc">Shown on the home page and the sign-in page, so alumni know whom to contact, for example when they forget their password.</p>
          <div class="set-row">
            <div class="set-group">
              <label class="set-label" for="adminEmail">Contact Email</label>
              <input type="email" name="admin_email" id="adminEmail" class="set-input"
                value="{{ old('admin_email', $settings['admin_email'] ?? 'admin@navs.edu.ph') }}"
                placeholder="Enter admin email"/>
            </div>
            <div class="set-group">
              <label class="set-label" for="contactNumber">Contact Number</label>
              <input type="text" name="contact_number" id="contactNumber" class="set-input"
                value="{{ old('contact_number', $settings['contact_number'] ?? '') }}"
                placeholder="+63 XXX XXX XXXX"/>
            </div>
          </div>
          <div class="set-group">
            <label class="set-label" for="schoolAddress">School Address</label>
            <textarea name="school_address" id="schoolAddress" class="set-input set-textarea"
              placeholder="Enter school address">{{ old('school_address', $settings['school_address'] ?? '') }}</textarea>
          </div>
          <div class="set-row" style="margin-top:14px">
            <div class="set-group">
              <label class="set-label" for="dpoName">Data Protection Officer</label>
              <input type="text" name="dpo_name" id="dpoName" class="set-input" maxlength="120"
                value="{{ old('dpo_name', $settings['dpo_name'] ?? '') }}" placeholder="Name designated by the school"/>
            </div>
            <div class="set-group">
              <label class="set-label" for="dpoEmail">DPO email</label>
              <input type="email" name="dpo_email" id="dpoEmail" class="set-input"
                value="{{ old('dpo_email', $settings['dpo_email'] ?? '') }}" placeholder="dpo@school.edu.ph"/>
            </div>
          </div>
          <p class="set-desc">Shown in the <a href="{{ route('privacy') }}" target="_blank" rel="noopener noreferrer">privacy notice</a> as the person alumni contact about their personal data (Data Privacy Act, RA 10173).</p>
        </div>
      </div>

      <div class="panel" style="--delay:.14s;margin-top:18px">
        <div class="panel-header"><h2 class="panel-title"><i class="fa fa-robot"></i> AI in the alumni chat</h2></div>
        <div class="set-body">
          <input type="hidden" name="alumni_ai_form" value="1">
          <label class="set-check-label">
            <input type="checkbox" name="alumni_ai_enabled" value="1" class="set-checkbox" {{ \App\Models\Setting::alumniAiEnabled() ? 'checked' : '' }}/>
            <span class="set-check-custom"></span>
            <div class="set-check-text">
              <span class="set-check-title">Answer alumni automatically with AI</span>
              <span class="set-check-sub">Alumni messages (with only their first name, strand and batch) are sent to Google Gemini, which processes them outside the Philippines. Turn off to keep every message on the school's server; alumni then get built-in answers and replies from staff.</span>
            </div>
          </label>
        </div>
      </div>

      <div class="panel" style="--delay:.18s;margin-top:18px">
        <div class="panel-header"><h2 class="panel-title"><i class="fa fa-screwdriver-wrench"></i> Scheduled maintenance notice</h2></div>
        <div class="set-body">
          <p class="set-desc">Tell everyone in advance. A banner appears on every page from 7 days before the start until the end. Leave both times empty for no notice.</p>
          <div class="set-row">
            <div class="set-group">
              <label class="set-label" for="mStart">Starts</label>
              <input type="datetime-local" name="maintenance_starts_at" id="mStart" class="set-input" value="{{ old('maintenance_starts_at', $settings['maintenance_starts_at'] ?? '') }}"/>
            </div>
            <div class="set-group">
              <label class="set-label" for="mEnd">Ends</label>
              <input type="datetime-local" name="maintenance_ends_at" id="mEnd" class="set-input" value="{{ old('maintenance_ends_at', $settings['maintenance_ends_at'] ?? '') }}"/>
            </div>
          </div>
          <div class="set-group">
            <label class="set-label" for="mMsg">Message (optional)</label>
            <input type="text" name="maintenance_message" id="mMsg" class="set-input" maxlength="300" value="{{ old('maintenance_message', $settings['maintenance_message'] ?? '') }}" placeholder="e.g. We're adding the Batch 2026 yearbook."/>
          </div>
        </div>
      </div>
    </div>
    @endif

    <div class="set-section {{ $startTab === 'assistant' ? 'active' : '' }}" id="tab-assistant">
      <div class="panel" style="--delay:.10s">
        <div class="panel-header">
          <h2 class="panel-title"><i class="fa fa-robot"></i> AI Assistant</h2>
        </div>
        <div class="set-body">
          <p class="set-desc">The NAVS AI Assistant helps you with alumni numbers, announcements and yearbook writing. This choice only affects your own account.</p>
          <input type="hidden" name="ai_assistant_form" value="1">
          <div class="set-checks">
            <label class="set-check-label">
              <input type="checkbox" name="ai_assistant_visible" value="1" class="set-checkbox" {{ $aiVisible ? 'checked' : '' }}/>
              <span class="set-check-custom"></span>
              <div class="set-check-text">
                <span class="set-check-title">Show the AI Assistant button</span>
                <span class="set-check-sub">The round robot button in the corner of every admin page. Untick to hide it.</span>
              </div>
            </label>
          </div>
          <p class="set-desc" style="margin-top:14px;">
            <i class="fa fa-comments"></i> Your conversation with the assistant is always available under
            <a href="{{ route('admin.chat.assistant') }}" style="color:var(--primary);font-weight:600;">Messages → NAVS AI Assistant</a>,
            even when the button is hidden.
          </p>
        </div>
      </div>
    </div>

    <div class="set-section {{ $startTab === 'security' ? 'active' : '' }}" id="tab-security">
      <div class="panel" style="--delay:.10s">
        <div class="panel-header">
          <h2 class="panel-title"><i class="fa fa-shield-halved"></i> Account Security</h2>
        </div>
        <div class="set-body">
          <p class="set-desc">Change your admin password. Leave blank to keep the current password.</p>
          <div class="set-row">
            <div class="set-group">
              <label class="set-label" for="curPass">Current Password</label>
              <div class="set-pass-wrap">
                <input type="password" name="current_password" id="curPass"
                  class="set-input" placeholder="Enter current password"/>
                <button type="button" class="set-eye" onclick="togglePass('curPass','eyeCur')">
                  <i class="fa fa-eye" id="eyeCur"></i>
                </button>
              </div>
            </div>
            <div class="set-group">
              <label class="set-label" for="newPass">New Password</label>
              <div class="set-pass-wrap">
                <input type="password" name="new_password" id="newPass"
                  class="set-input" placeholder="Enter new password"/>
                <button type="button" class="set-eye" onclick="togglePass('newPass','eyeNew')">
                  <i class="fa fa-eye" id="eyeNew"></i>
                </button>
              </div>
            </div>
          </div>
          <div class="set-group" style="max-width:calc(50% - 8px)">
            <label class="set-label" for="confPass">Confirm New Password</label>
            <div class="set-pass-wrap">
              <input type="password" name="new_password_confirmation" id="confPass"
                class="set-input" placeholder="Confirm new password"/>
              <button type="button" class="set-eye" onclick="togglePass('confPass','eyeConf')">
                <i class="fa fa-eye" id="eyeConf"></i>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="set-section {{ $startTab === 'sections' ? 'active' : '' }}" id="tab-sections"
         data-sections-url="{{ route('sections.index') }}"
         data-store-url="{{ route('sections.store') }}"
         data-destroy-url="{{ route('sections.destroy', '__ID__') }}">
      <div class="panel" style="--delay:.10s">
        <div class="panel-header">
          <h2 class="panel-title"><i class="fa fa-layer-group"></i> Sections</h2>
        </div>
        <div class="set-body">
          <p class="set-desc">
            Add the class sections for each strand (e.g. <strong>Biotic</strong> under ABM). Alumni pick their
            section in their profile, and these names appear as choices in the Yearbook Builder. Changes here
            save instantly &mdash; the &ldquo;Save Changes&rdquo; button below is not needed for sections.
          </p>

          <div class="set-row" style="align-items:flex-end;">
            <div class="set-group">
              <label class="set-label" for="secStrand">Strand</label>
              <select class="set-input" id="secStrand" onchange="sectionsLoad()">
                @foreach($strandCodes as $code)
                  <option value="{{ $code }}">{{ $code }}</option>
                @endforeach
              </select>
            </div>
            <div class="set-group">
              <label class="set-label" for="secName">New Section Name</label>
              <input type="text" class="set-input" id="secName" placeholder="e.g. Biotic"
                     onkeydown="if(event.key==='Enter'){event.preventDefault();sectionsAdd();}">
            </div>
            <div class="set-group" style="flex:0 0 auto;">
              <button type="button" class="set-btn set-btn-save" onclick="sectionsAdd()">
                <i class="fa fa-plus"></i> Add Section
              </button>
            </div>
          </div>

          <div id="secList" style="margin-top:18px;display:flex;flex-wrap:wrap;gap:10px;">
            <span style="color:var(--muted);font-size:13px;">Loading&hellip;</span>
          </div>
        </div>
      </div>
    </div>

    <div class="set-footer" @if(in_array($startTab, ['twofactor', 'years'], true)) hidden @endif>
      <button type="button" class="set-btn set-btn-cancel" onclick="window.location.reload()">
        <i class="fa fa-xmark"></i> Cancel
      </button>
      <button type="submit" class="set-btn set-btn-save">
        <i class="fa fa-floppy-disk"></i> Save Changes
      </button>
    </div>
  </form>

  {{-- Batch years: its own forms, outside the settings form (administrators) --}}
  @if($isAdmin)
  <div class="set-section {{ $startTab === 'years' ? 'active' : '' }}" id="tab-years">
    <div class="panel" style="--delay:.10s">
      <div class="panel-header"><h2 class="panel-title"><i class="fa fa-calendar-days"></i> Batch years</h2></div>
      <div class="set-body">
        <p class="set-desc">The years listed in the Yearbook Editor.</p>

        <form method="POST" action="{{ route('settings.years.add') }}" class="by-add">
          @csrf
          <label class="set-label" for="byYear">Year</label>
          <div class="by-add-row">
            <input type="number" name="year" id="byYear" class="set-input" inputmode="numeric"
                   min="1990" max="{{ date('Y') + 1 }}" placeholder="e.g. {{ date('Y') }}" value="{{ old('year') }}" required>
            <button type="submit" class="set-btn set-btn-save"><i class="fa fa-plus"></i> Add year</button>
          </div>
          @error('year')<p class="tf-error">{{ $message }}</p>@enderror
        </form>

        <ul class="by-list" aria-label="Batch years">
          @forelse($batchYears as $year)
            <li class="by-chip">
              <span>{{ $year }}</span>
              <form method="POST" action="{{ route('settings.years.remove', $year) }}"
                    onsubmit="return confirm('Remove {{ $year }} from the list? Its yearbook and alumni stay as they are.')">
                @csrf @method('DELETE')
                <button type="submit" class="by-remove" aria-label="Remove {{ $year }}" title="Remove {{ $year }}"><i class="fa fa-xmark" aria-hidden="true"></i></button>
              </form>
            </li>
          @empty
            <li class="by-none">No years yet.</li>
          @endforelse
        </ul>

        @if(count($enteredYears))
          <div class="by-entered">
            <span class="set-label">Entered by alumni, not on the list</span>
            <ul class="by-list">
              @foreach($enteredYears as $e)
                <li class="by-chip by-chip-muted">{{ $e->year }} <small>· {{ $e->people }} {{ $e->people == 1 ? 'alumnus' : 'alumni' }}</small></li>
              @endforeach
            </ul>
          </div>
        @endif
      </div>
    </div>
  </div>
  @endif

  {{-- Two-step sign-in: its own forms, outside the settings form --}}
  @php $me = auth()->user(); @endphp
  <div class="set-section {{ $startTab === 'twofactor' ? 'active' : '' }}" id="tab-twofactor">
    <div class="panel" style="--delay:.10s">
      <div class="panel-header"><h2 class="panel-title"><i class="fa fa-mobile-screen"></i> Two-step sign-in</h2></div>
      <div class="set-body tf-body">
        @if($me->hasTwoFactor())
          <p class="tf-status on"><i class="fa fa-circle-check"></i> <strong>On.</strong> After your password, the portal asks for a 6-digit code from your authenticator app.
            {{ count($me->two_factor_recovery_codes ?? []) }} recovery code(s) left.</p>
          <div class="tf-row">
            <form method="POST" action="{{ route('two-factor.codes') }}" class="tf-inline">
              @csrf
              <label class="sr-only" for="tfPwCodes">Current password</label>
              <input type="password" name="current_password" id="tfPwCodes" class="set-input" placeholder="Current password" required autocomplete="current-password">
              <button class="btn btn-outline"><i class="fa fa-rotate"></i> New recovery codes</button>
            </form>
            <form method="POST" action="{{ route('two-factor.disable') }}" class="tf-inline" onsubmit="return confirm('Turn off two-step sign-in? Your account will be protected by the password only.')">
              @csrf @method('DELETE')
              <label class="sr-only" for="tfPwOff">Current password</label>
              <input type="password" name="current_password" id="tfPwOff" class="set-input" placeholder="Current password" required autocomplete="current-password">
              <button class="btn btn-outline tf-danger"><i class="fa fa-power-off"></i> Turn off</button>
            </form>
          </div>
          @error('current_password')<p class="tf-error">{{ $message }}</p>@enderror
        @elseif($twoFactorQr)
          <ol class="tf-steps">
            <li>Install an authenticator app on your phone (Google Authenticator, Microsoft Authenticator or Authy).</li>
            <li>In the app, add an account and scan this code:
              <div class="tf-qr" role="img" aria-label="QR code for the authenticator app">{!! $twoFactorQr !!}</div>
              <small>Can't scan? Type this key: <code class="tf-key">{{ trim(chunk_split($me->two_factor_secret, 4, ' ')) }}</code></small>
            </li>
            <li>Type the 6-digit code the app shows:
              <form method="POST" action="{{ route('two-factor.confirm') }}" class="tf-inline">
                @csrf
                <label class="sr-only" for="tfCode">6-digit code</label>
                <input type="text" name="code" id="tfCode" class="set-input" inputmode="numeric" autocomplete="one-time-code" maxlength="8" placeholder="123456" required>
                <button class="btn btn-primary"><i class="fa fa-check"></i> Turn on</button>
              </form>
            </li>
          </ol>
        @else
          <p class="tf-status off"><i class="fa fa-triangle-exclamation"></i> <strong>Off.</strong> Staff accounts can open alumni records and publish yearbooks, so a second step is strongly recommended: even if someone learns your password, they can't sign in without your phone.</p>
          <form method="POST" action="{{ route('two-factor.enable') }}">
            @csrf
            <button class="btn btn-primary"><i class="fa fa-mobile-screen"></i> Set up two-step sign-in</button>
          </form>
        @endif
      </div>
    </div>
  </div>

@endsection

@push('scripts')
  <script src="{{ asset('js/admin/settings.js') }}?v={{ filemtime(public_path('js/admin/settings.js')) }}"></script>
@endpush