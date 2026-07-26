@extends('layouts.admin')

@section('title', 'System Settings')
@section('page-title', 'System Settings')

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/admin/settings.css') }}">
@endpush

@section('content')

  <div class="page-header">
    <div class="page-title-wrap">
      <h1 class="page-title">System Settings</h1>
      <p class="page-subtitle">Configure system preferences and account security.</p>
    </div>
  </div>

  @if(session('success'))
    <div class="set-alert set-alert-success">
      <i class="fa fa-circle-check"></i> {{ session('success') }}
    </div>
  @endif
  @if(session('error'))
    <div class="set-alert set-alert-error">
      <i class="fa fa-circle-exclamation"></i> {{ session('error') }}
    </div>
  @endif

  <form method="POST" action="{{ route('settings.update') }}" id="settingsForm">
    @csrf @method('PUT')

    <div class="set-tabs">
      <button type="button" class="set-tab active" data-tab="general"
              onclick="settingsSwitchTab('general')">
        <i class="fa fa-sliders"></i> General
      </button>
      <button type="button" class="set-tab" data-tab="notifications"
              onclick="settingsSwitchTab('notifications')">
        <i class="fa fa-bell"></i> Notifications
      </button>
      <button type="button" class="set-tab" data-tab="security"
              onclick="settingsSwitchTab('security')">
        <i class="fa fa-shield-halved"></i> Security
      </button>
      <button type="button" class="set-tab" data-tab="sections"
              onclick="settingsSwitchTab('sections')">
        <i class="fa fa-layer-group"></i> Sections
      </button>
    </div>

    <div class="set-section active" id="tab-general">
      <div class="panel" style="--delay:.10s">
        <div class="panel-header">
          <h2 class="panel-title"><i class="fa fa-sliders"></i> General Settings</h2>
        </div>
        <div class="set-body">
          <div class="set-row">
            <div class="set-group">
              <label class="set-label">School Name</label>
              <input type="text" name="school_name" class="set-input"
                value="{{ old('school_name', $settings['school_name'] ?? 'Northern Antique Vocational School') }}"
                placeholder="Enter school name"/>
            </div>
            <div class="set-group">
              <label class="set-label">System Name</label>
              <input type="text" name="system_name" class="set-input"
                value="{{ old('system_name', $settings['system_name'] ?? 'NAVS Alumni System') }}"
                placeholder="Enter system name"/>
            </div>
          </div>
          <div class="set-row">
            <div class="set-group">
              <label class="set-label">Admin Email</label>
              <input type="email" name="admin_email" class="set-input"
                value="{{ old('admin_email', $settings['admin_email'] ?? 'admin@navs.edu.ph') }}"
                placeholder="Enter admin email"/>
            </div>
            <div class="set-group">
              <label class="set-label">Contact Number</label>
              <input type="text" name="contact_number" class="set-input"
                value="{{ old('contact_number', $settings['contact_number'] ?? '') }}"
                placeholder="+63 XXX XXX XXXX"/>
            </div>
          </div>
          <div class="set-group">
            <label class="set-label">School Address</label>
            <textarea name="school_address" class="set-input set-textarea"
              placeholder="Enter school address">{{ old('school_address', $settings['school_address'] ?? '') }}</textarea>
          </div>
        </div>
      </div>
    </div>

    <div class="set-section" id="tab-notifications">
      <div class="panel" style="--delay:.10s">
        <div class="panel-header">
          <h2 class="panel-title"><i class="fa fa-bell"></i> Email Notifications</h2>
        </div>
        <div class="set-body">
          <p class="set-desc">Choose which events trigger an email notification to the admin.</p>
          <div class="set-checks">
            <label class="set-check-label">
              <input type="checkbox" name="notif_new_alumni" value="1"
                class="set-checkbox"
                {{ ($settings['notif_new_alumni'] ?? false) ? 'checked' : '' }}/>
              <span class="set-check-custom"></span>
              <div class="set-check-text">
                <span class="set-check-title">New Alumni Registration</span>
                <span class="set-check-sub">Send email when a new alumni registers</span>
              </div>
            </label>
            <label class="set-check-label">
              <input type="checkbox" name="notif_pending" value="1"
                class="set-checkbox"
                {{ ($settings['notif_pending'] ?? false) ? 'checked' : '' }}/>
              <span class="set-check-custom"></span>
              <div class="set-check-text">
                <span class="set-check-title">Pending Approvals</span>
                <span class="set-check-sub">Send email for pending alumni approvals</span>
              </div>
            </label>
            <label class="set-check-label">
              <input type="checkbox" name="notif_weekly" value="1"
                class="set-checkbox"
                {{ ($settings['notif_weekly'] ?? false) ? 'checked' : '' }}/>
              <span class="set-check-custom"></span>
              <div class="set-check-text">
                <span class="set-check-title">Weekly Activity Summary</span>
                <span class="set-check-sub">Receive a weekly digest of system activity</span>
              </div>
            </label>
          </div>
        </div>
      </div>
    </div>

    <div class="set-section" id="tab-security">
      <div class="panel" style="--delay:.10s">
        <div class="panel-header">
          <h2 class="panel-title"><i class="fa fa-shield-halved"></i> Account Security</h2>
        </div>
        <div class="set-body">
          <p class="set-desc">Change your admin password. Leave blank to keep the current password.</p>
          <div class="set-row">
            <div class="set-group">
              <label class="set-label">Current Password</label>
              <div class="set-pass-wrap">
                <input type="password" name="current_password" id="curPass"
                  class="set-input" placeholder="Enter current password"/>
                <button type="button" class="set-eye" onclick="togglePass('curPass','eyeCur')">
                  <i class="fa fa-eye" id="eyeCur"></i>
                </button>
              </div>
            </div>
            <div class="set-group">
              <label class="set-label">New Password</label>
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
            <label class="set-label">Confirm New Password</label>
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

    <div class="set-section" id="tab-sections"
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
              <label class="set-label">Strand</label>
              <select class="set-input" id="secStrand" onchange="sectionsLoad()">
                <option value="STEM">STEM</option>
                <option value="ABM">ABM</option>
                <option value="HUMSS">HUMSS</option>
                <option value="GAS">GAS</option>
                <option value="TVL">TVL</option>
              </select>
            </div>
            <div class="set-group">
              <label class="set-label">New Section Name</label>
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

    <div class="set-footer">
      <button type="button" class="set-btn set-btn-cancel" onclick="window.location.reload()">
        <i class="fa fa-xmark"></i> Cancel
      </button>
      <button type="submit" class="set-btn set-btn-save">
        <i class="fa fa-floppy-disk"></i> Save Changes
      </button>
    </div>
  </form>

@endsection

@push('scripts')
  <script src="{{ asset('js/admin/settings.js') }}"></script>
@endpush
@push('scripts')
<script>
(function () {
  'use strict';
  function secEl(){ return document.getElementById('tab-sections'); }
  function csrf(){ return document.querySelector('meta[name="csrf-token"]')?.content || ''; }

  window.sectionsLoad = async function () {
    const root = secEl(); if (!root) return;
    const strand = document.getElementById('secStrand')?.value || '';
    const list   = document.getElementById('secList');
    if (list) list.innerHTML = '<span style="color:var(--muted);font-size:13px;">Loading&hellip;</span>';
    try {
      const url = root.dataset.sectionsUrl + '?strand=' + encodeURIComponent(strand);
      const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
      const data = await res.json();
      renderSections(data.sections || []);
    } catch (e) {
      if (list) list.innerHTML = '<span style="color:#9b1c1c;font-size:13px;">Failed to load sections.</span>';
    }
  };

  function renderSections(sections) {
    const list = document.getElementById('secList'); if (!list) return;
    if (!sections.length) {
      list.innerHTML = '<span style="color:var(--muted);font-size:13px;">No sections yet for this strand. Add one above.</span>';
      return;
    }
    list.innerHTML = sections.map(s =>
      `<span style="display:inline-flex;align-items:center;gap:8px;padding:8px 12px;border-radius:999px;
        background:var(--surface2);border:1px solid var(--border);font-size:13px;font-weight:600;color:var(--text);">
        <i class="fa fa-layer-group" style="color:var(--muted);"></i> ${escapeHtml(s.name)}
        <button type="button" title="Delete section" onclick="sectionsDelete(${s.id}, this)"
          style="border:0;background:none;cursor:pointer;color:#9b1c1c;font-size:13px;line-height:1;padding:0;">
          <i class="fa fa-xmark"></i>
        </button>
      </span>`).join('');
  }

  window.sectionsAdd = async function () {
    const root = secEl(); if (!root) return;
    const strand = document.getElementById('secStrand')?.value || '';
    const nameEl = document.getElementById('secName');
    const name   = (nameEl?.value || '').trim();
    if (!name) { nameEl?.focus(); return; }
    try {
      const res = await fetch(root.dataset.storeUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' },
        body: JSON.stringify({ strand, name }),
      });
      const data = await res.json();
      if (data.success) { if (nameEl) nameEl.value = ''; sectionsLoad(); }
    } catch (e) { /* ignore */ }
  };

  window.sectionsDelete = async function (id, btn) {
    const root = secEl(); if (!root) return;
    if (!confirm('Delete this section?')) return;
    try {
      const url = root.dataset.destroyUrl.replace('__ID__', id);
      const res = await fetch(url, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' },
      });
      const data = await res.json();
      if (data.success) sectionsLoad();
    } catch (e) { /* ignore */ }
  };

  function escapeHtml(str){ const d=document.createElement('div'); d.textContent=str==null?'':String(str); return d.innerHTML; }

  // Tab switching for the Settings page (General / Notifications / Security / Sections)
  window.settingsSwitchTab = function (name) {
    document.querySelectorAll('.set-tab').forEach(function (t) {
      t.classList.toggle('active', t.dataset.tab === name);
    });
    document.querySelectorAll('.set-section').forEach(function (s) {
      s.classList.toggle('active', s.id === 'tab-' + name);
    });
    if (name === 'sections') sectionsLoad();
  };

  // Show/hide password fields on the Security tab
  window.togglePass = function (inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon  = document.getElementById(iconId);
    if (!input) return;
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    if (icon) { icon.classList.toggle('fa-eye', !show); icon.classList.toggle('fa-eye-slash', show); }
  };

  function initSections(){ if (secEl()) sectionsLoad(); }
  document.addEventListener('DOMContentLoaded', initSections);
  document.addEventListener('turbo:load', initSections);
})();
</script>
@endpush