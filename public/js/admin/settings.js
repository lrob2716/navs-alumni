'use strict';

(function () {
  function secEl(){ return document.getElementById('tab-sections'); }
  function csrf(){ return document.querySelector('meta[name="csrf-token"]')?.content || ''; }

  // Several loads can overlap (opening the page, the tab, after adding or
  // deleting); only the newest one may draw the list, so an older, slower
  // answer never puts back a section that was just deleted.
  let loadTurn = 0;
  window.sectionsLoad = async function () {
    const root = secEl(); if (!root) return;
    const turn   = ++loadTurn;
    const strand = document.getElementById('secStrand')?.value || '';
    const list   = document.getElementById('secList');
    if (list && !list.querySelector('[onclick*="sectionsDelete"]')) {
      list.innerHTML = '<span style="color:var(--muted);font-size:13px;">Loading&hellip;</span>';
    }
    try {
      const url = root.dataset.sectionsUrl + '?strand=' + encodeURIComponent(strand);
      const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
      if (!res.ok) throw new Error(String(res.status));
      const data = await res.json();
      if (turn === loadTurn) renderSections(data.sections || []);
    } catch (e) {
      if (list && turn === loadTurn) list.innerHTML = '<span style="color:#9b1c1c;font-size:13px;">Failed to load sections.</span>';
    }
  };

  function renderSections(sections) {
    const list = document.getElementById('secList'); if (!list) return;
    list.dataset.loaded = '1';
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
      const data = await res.json().catch(() => ({}));
      if (res.ok && data.success) {
        if (nameEl) nameEl.value = '';
        sectionsLoad();
        window.adminNotice?.(`Section "${name}" added.`, 'success');
      } else {
        window.adminNotice?.(window.requestErrorMessage(res, data, data.message || 'The section could not be added.'), 'error');
      }
    } catch (e) {
      window.adminNotice?.('The section could not be added. Check your connection and try again.', 'error');
    }
  };

  window.sectionsDelete = async function (id, btn) {
    const root = secEl(); if (!root) return;
    if (!(window.askConfirm ? await askConfirm('Delete this section?', { okText: 'Delete' }) : confirm('Delete this section?'))) return;
    try {
      const url = root.dataset.destroyUrl.replace('__ID__', id);
      const res = await fetch(url, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' },
      });
      const data = await res.json().catch(() => ({}));
      if (res.ok && data.success) {
        sectionsLoad();
        window.adminNotice?.('Section deleted.', 'success');
      } else {
        window.adminNotice?.(window.requestErrorMessage(res, data, data.message || 'The section could not be deleted.'), 'error');
      }
    } catch (e) {
      window.adminNotice?.('The section could not be deleted. Check your connection and try again.', 'error');
    }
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
    if (name === 'sections' && !document.getElementById('secList')?.dataset.loaded) sectionsLoad();
    // Remember the tab: in the address (a refresh opens it again) and in the
    // form (saving comes back to it).
    const field = document.getElementById('settingsTab');
    if (field) field.value = name;
    try {
      const url = new URL(location.href);
      url.searchParams.set('tab', name);
      history.replaceState(history.state, '', url);
    } catch (e) { /* old browser: the tab is still remembered for saving */ }
    // The two-step and batch-year tabs have their own buttons; the settings Save bar does not apply there.
    document.querySelector('.set-footer')?.toggleAttribute('hidden', name === 'twofactor' || name === 'years');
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

  function initSections(){
    const root = secEl();
    if (!root || root._sectionsReady) return;   // once per page view
    root._sectionsReady = true;
    sectionsLoad();
  }
  if (!window.__SETTINGS_LOAD_BOUND__) {
    window.__SETTINGS_LOAD_BOUND__ = true;
    document.addEventListener('DOMContentLoaded', initSections);
    document.addEventListener('turbo:load', initSections);
  }
  // A page opened from the sidebar (Turbo) loads this script after Turbo's
  // "page ready" event has already fired, so the setup also runs right away.
  // The marker on the page element keeps it to once per page view.
  if (document.readyState !== 'loading') initSections();
})();