@extends('layouts.alumnus')

@section('page-title', 'My Profile')

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/alumnus/profile.css') }}?v={{ filemtime(public_path('css/alumnus/profile.css')) }}">
@endpush

@section('content')

  @php
    $pct = count(array_filter($checks)) > 0
      ? round((count(array_filter($checks)) / count($checks)) * 100)
      : 0;
  @endphp

  <section class="al-hero-banner">
    <div class="al-hero-inner">
      <div class="al-hero-left">
        <div class="al-hero-avatar" id="heroAvatar">
          @if($profile?->photo)
            <img src="{{ asset('storage/'.$profile->photo) }}" alt="Photo"/>
          @else
            <i class="fa fa-user"></i>
          @endif
        </div>
        <div>
          <div class="al-hero-name">{{ $alumni->name ?? 'Guest Alumni' }}</div>
          <div class="al-hero-tags">
            <span class="al-hero-tag"><i class="fa fa-graduation-cap"></i> {{ $alumni->strand ?? '—' }}</span>
            <span class="al-hero-tag"><i class="fa fa-calendar"></i> Class of {{ $alumni->year_graduated ?? '—' }}</span>
            <span class="al-hero-tag"><i class="fa fa-envelope"></i> {{ $alumni->email ?? '—' }}</span>
          </div>
        </div>
      </div>
      <div class="al-hero-stats">
        <div class="al-hero-stat">
          <span class="al-hero-stat-val">{{ $alumni->year_graduated ?? '—' }}</span>
          <span class="al-hero-stat-lbl">Grad Year</span>
        </div>
        <div class="al-hero-stat">
          <span class="al-hero-stat-val">{{ $alumni->strand ?? '—' }}</span>
          <span class="al-hero-stat-lbl">Strand</span>
        </div>
        <div class="al-hero-stat">
          <span class="al-hero-stat-val">{{ $pct }}%</span>
          <span class="al-hero-stat-lbl">Complete</span>
        </div>
      </div>
    </div>
  </section>

  <main class="al-content" id="main-content" tabindex="-1">

    @include('alumnus.partials.flash')

    <div class="al-section-hd">
      <div class="al-section-title"><i class="fa fa-circle-user"></i> My Profile</div>
    </div>

    <div class="al-profile-grid">

      <div>
        <div class="al-completion-card">
          <div class="al-completion-top">
            <label for="alPhotoInput" style="cursor:pointer">
              <div class="al-completion-avatar" id="alAvatarPreview">
                @if($profile?->photo)
                  <img src="{{ asset('storage/'.$profile->photo) }}" alt="Photo"/>
                @else
                  <i class="fa fa-user" style="font-size:34px"></i>
                @endif
                <div class="al-completion-avatar-overlay"><i class="fa fa-camera"></i></div>
              </div>
            </label>
            <div class="al-completion-name">{{ $alumni->name ?? 'Guest Alumni' }}</div>
            <div class="al-completion-strand">
              <i class="fa fa-graduation-cap"></i>
              {{ $alumni->strand ?? '—' }} · {{ $alumni->year_graduated ?? '—' }}
            </div>
          </div>
          <div class="al-completion-body">
            <div class="al-completion-label">Profile Completion</div>
            <div class="al-progress-bar-wrap">
              <div class="al-progress-bar" style="width:{{ $pct }}%"></div>
            </div>
            <div class="al-progress-pct">{{ $pct }}%</div>
            <div class="al-checks">
              @foreach($checks as $label => $done)
              <div class="al-check-item {{ $done ? 'done' : '' }}">
                <i class="fa {{ $done ? 'fa-circle-check' : 'fa-circle' }}"></i> {{ $label }}
              </div>
              @endforeach
            </div>
            <div class="al-photo-actions">
              <label class="al-photo-btn" for="alPhotoInput">
                <i class="fa fa-camera"></i> Change Photo
              </label>
              <button type="button" class="al-photo-remove" id="alPhotoRemove"
                style="{{ $profile?->photo ? '' : 'display:none' }}"
                onclick="alRemovePhoto()">
                <i class="fa fa-trash"></i>
              </button>
            </div>
          </div>
        </div>
      </div>

      <div class="al-form-panels">
        <form method="POST" action="{{ route('alumnus.profile.update') }}"
              id="profileForm" enctype="multipart/form-data">
          @csrf @method('PUT')
          <input type="file" name="photo" id="alPhotoInput"
                 accept="image/jpeg,image/png,image/webp" style="display:none"/>
          <input type="hidden" name="remove_photo" id="alRemovePhotoFlag" value="0"/>

          <div class="al-form-card">
            <div class="al-form-card-hd">
              <div class="al-form-card-hd-icon"><i class="fa fa-user"></i></div>
              <div>
                <div class="al-form-card-title">Personal Information</div>
                <div class="al-form-card-sub">Your basic personal details</div>
              </div>
            </div>
            <div class="al-form-card-body">
              <div class="al-form-grid-2">
                <div class="al-fg">
                  <label class="al-label" for="firstName">First Name</label>
                  <input type="text" name="first_name" id="firstName" class="al-input" autocomplete="given-name"
                    value="{{ old('first_name', $profile?->first_name ?? '') }}" placeholder="First name"/>
                </div>
                <div class="al-fg">
                  <label class="al-label" for="lastName">Last Name</label>
                  <input type="text" name="last_name" id="lastName" class="al-input" autocomplete="family-name"
                    value="{{ old('last_name', $profile?->last_name ?? '') }}" placeholder="Last name"/>
                </div>
              </div>
              <div class="al-form-grid-2">
                <div class="al-fg">
                  <label class="al-label" for="dob">Date of Birth</label>
                  <input type="date" name="date_of_birth" id="dob" class="al-input" autocomplete="off"
                    value="{{ old('date_of_birth', optional($alumni->birthdate)->format('Y-m-d') ?? '') }}"/>
                </div>
                <div class="al-fg">
                  <label class="al-label" for="gender">Gender</label>
                  <select name="gender" id="gender" class="al-input">
                    @foreach(['Male','Female','Other'] as $g)
                      <option value="{{ $g }}" {{ ($profile?->gender ?? '') === $g ? 'selected' : '' }}>{{ $g }}</option>
                    @endforeach
                  </select>
                </div>
              </div>
              <div class="al-fg">
                <label class="al-label" for="motto">Yearbook Quote</label>
                <textarea name="motto" id="motto" class="al-input" rows="2" maxlength="200"
                  placeholder="A quote or motto to appear next to your yearbook photo">{{ old('motto', $alumni->motto ?? '') }}</textarea>
              </div>
              <div class="al-form-grid-2">
                <div class="al-fg">
                  <label class="al-label" for="parentGuardian">Parent / Guardian</label>
                  <input type="text" name="parent_guardian" id="parentGuardian" class="al-input" autocomplete="off"
                    value="{{ old('parent_guardian', $alumni->parent_guardian ?? '') }}" placeholder="Parent or guardian's name"/>
                </div>
                <div class="al-fg">
                  <label class="al-label" for="ambition">Ambition</label>
                  <input type="text" name="ambition" id="ambition" class="al-input" autocomplete="off"
                    value="{{ old('ambition', $alumni->ambition ?? '') }}" placeholder="Your dream career or goal"/>
                </div>
              </div>
            </div>
          </div>

          <div class="al-form-card">
            <div class="al-form-card-hd">
              <div class="al-form-card-hd-icon"><i class="fa fa-graduation-cap"></i></div>
              <div>
                <div class="al-form-card-title">Education Details</div>
                <div class="al-form-card-sub">Your academic information at NAVS</div>
              </div>
            </div>
            <div class="al-form-card-body">
              {{-- Strand & year are admin-controlled; submit them so the profile saves --}}
              <input type="hidden" name="strand" value="{{ $alumni->strand }}"/>
              <input type="hidden" name="year_graduated" value="{{ $alumni->year_graduated }}"/>

              <div class="al-form-grid-2">
                <div class="al-fg">
                  <label class="al-label" for="strandDisplay">Strand</label>
                  <input type="text" id="strandDisplay" class="al-input" value="{{ $alumni->strand ?? '—' }}" readonly autocomplete="off"
                         style="background:var(--surface3);cursor:not-allowed;opacity:.7"/>
                </div>
                <div class="al-fg">
                  <label class="al-label" for="yearGradDisplay">Year Graduated</label>
                  <input type="text" id="yearGradDisplay" class="al-input" value="{{ $alumni->year_graduated ?? '—' }}" readonly autocomplete="off"
                         style="background:var(--surface3);cursor:not-allowed;opacity:.7"/>
                </div>
              </div>
              <p class="al-locked-hint">
                <i class="fa fa-lock"></i>
                Strand and year decide which yearbook you can open, so only the school can change them.
                Wrong? <button type="button" class="al-link-btn" onclick="document.getElementById('alChatFab')?.click()">Tell us in Chat</button> and the admin will fix it.
              </p>

              <div class="al-form-grid-3" style="margin-top:14px;">
                <div class="al-fg">
                  <label class="al-label" for="section">Section</label>
                  <select name="section" id="section" class="al-input">
                    <option value="">— Select section —</option>
                    @foreach(($sectionsByStrand[$alumni->strand] ?? []) as $sec)
                      <option value="{{ $sec }}" {{ ($mySection ?? '') === $sec ? 'selected' : '' }}>{{ $sec }}</option>
                    @endforeach
                    @if(($mySection ?? '') && !in_array($mySection, $sectionsByStrand[$alumni->strand] ?? []))
                      <option value="{{ $mySection }}" selected>{{ $mySection }}</option>
                    @endif
                  </select>
                </div>
              </div>
              @if(empty($sectionsByStrand[$alumni->strand] ?? []))
                <p class="al-form-card-sub" style="margin-top:8px;">
                  No sections have been set up for {{ $alumni->strand ?? 'your strand' }} yet. Please check back later.
                </p>
              @endif
            </div>
          </div>

          <div class="al-form-card">
            <div class="al-form-card-hd">
              <div class="al-form-card-hd-icon"><i class="fa fa-address-book"></i></div>
              <div>
                <div class="al-form-card-title">Contact Information</div>
                <div class="al-form-card-sub">How alumni office can reach you</div>
              </div>
            </div>
            <div class="al-form-card-body">
              <div class="al-fg">
                <label class="al-label" for="emailDisplay">Email Address</label>
                <input type="email" id="emailDisplay" class="al-input" value="{{ $alumni->email ?? '—' }}" readonly autocomplete="off"
                       style="background:var(--surface3);cursor:not-allowed;opacity:.7"/>
                <p class="al-locked-hint"><i class="fa fa-lock"></i> This is also your sign-in email. To change it, message the admin in Chat.</p>
              </div>
              <div class="al-fg" style="margin-top:14px">
                <input type="hidden" name="show_photo_to_batch" value="0">
                <label class="al-privacy-toggle">
                  <input type="checkbox" name="show_photo_to_batch" value="1" @checked($alumni->show_photo_to_batch)>
                  <span><strong>Show my photo in my batch's graduates list</strong><br>
                  <small>Only approved batchmates can see the list. Your photo still appears in the printed yearbook.</small></span>
                </label>
              </div>
              <div class="al-form-grid-2">
                <div class="al-fg">
                  <label class="al-label" for="mobile">Mobile Number</label>
                  <input type="text" name="mobile" id="mobile" class="al-input" autocomplete="tel"
                    value="{{ old('mobile', $profile?->mobile ?? '') }}" placeholder="09xxxxxxxxx"/>
                </div>
                <div class="al-fg">
                  <label class="al-label" for="mobile2">Secondary Mobile</label>
                  <input type="text" name="mobile2" id="mobile2" class="al-input" autocomplete="tel"
                    value="{{ old('mobile2', $profile?->mobile2 ?? '') }}" placeholder="Optional"/>
                </div>
              </div>
              <div class="al-fg">
                <label class="al-label" for="address">Current Address</label>
                <input type="text" name="address" id="address" class="al-input" autocomplete="street-address"
                  value="{{ old('address', $alumni->address ?? $profile?->address ?? '') }}" placeholder="Street, Barangay, City"/>
              </div>
            </div>
          </div>

          <div class="al-form-card">
            <div class="al-form-card-hd">
              <div class="al-form-card-hd-icon"><i class="fa fa-briefcase"></i></div>
              <div>
                <div class="al-form-card-title">Career Information</div>
                <div class="al-form-card-sub">Your current employment status</div>
              </div>
            </div>
            <div class="al-form-card-body">
              <div class="al-fg">
                <label class="al-label" for="employmentStatus">Employment Status</label>
                <select name="employment_status" id="employmentStatus" class="al-input">
                  @foreach(['Employed','Self-Employed','Unemployed','Student','Freelancer'] as $es)
                    <option value="{{ $es }}" {{ ($profile?->employment_status ?? '') === $es ? 'selected' : '' }}>{{ $es }}</option>
                  @endforeach
                </select>
              </div>
              <div class="al-form-grid-2">
                <div class="al-fg">
                  <label class="al-label" for="company">Company / School</label>
                  <input type="text" name="company" id="company" class="al-input" autocomplete="organization"
                    value="{{ old('company', $profile?->company ?? '') }}" placeholder="Company name"/>
                </div>
                <div class="al-fg">
                  <label class="al-label" for="position">Position / Course</label>
                  <input type="text" name="position" id="position" class="al-input" autocomplete="off"
                    value="{{ old('position', $profile?->position ?? '') }}" placeholder="Job title or course"/>
                </div>
              </div>
            </div>
          </div>

          <div class="al-form-actions">
            <button type="reset" class="al-btn-reset"><i class="fa fa-rotate-left"></i> Reset</button>
            <button type="submit" class="al-btn-save"><i class="fa fa-floppy-disk"></i> Save Changes</button>
          </div>
        </form>
      </div>
    </div>

  </main>

@endsection

@push('scripts')
  <script src="{{ asset('js/alumnus/profile.js') }}?v={{ filemtime(public_path('js/alumnus/profile.js')) }}"></script>
@endpush