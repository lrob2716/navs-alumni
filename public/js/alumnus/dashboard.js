document.addEventListener('turbo:load', function() {
/* ══════════════════════════
   TABS
══════════════════════════ */
const tabs     = document.querySelectorAll('.al-tab');
const contents = document.querySelectorAll('.al-tab-content');

tabs.forEach(tab => {
  tab.addEventListener('click', () => {
    tabs.forEach(t => t.classList.remove('active'));
    contents.forEach(c => c.classList.remove('active'));
    tab.classList.add('active');
    const target = document.getElementById('tab-' + tab.dataset.tab);
    if (target) target.classList.add('active');
    // persist across page scroll
    history.replaceState(null, '', '#' + tab.dataset.tab);
  });
});

// Restore tab from URL hash on load
(function restoreTab() {
  const hash = location.hash.replace('#', '');
  if (hash) {
    const btn = document.querySelector(`.al-tab[data-tab="${hash}"]`);
    if (btn) btn.click();
  }
})();

/* ══════════════════════════
   YEARBOOK MODAL
══════════════════════════ */
const overlay = document.getElementById('ybModalOverlay');

// yearbookData is passed from Blade via a JSON script tag or inline.
// Falls back to static demo data if not set.
const yearbookData = window.__YEARBOOKS__ || {
  2023: {
    year: 2023,
    strands: {
      ABM: [
        { initials: 'JV', name: 'Jamaica Ventura' },
        { initials: 'AB', name: 'Abegail Barrientos' },
        { initials: 'MC', name: 'Maria Cruz' },
        { initials: 'JD', name: 'Juan Dela Cruz' },
      ],
      STEM: [
        { initials: 'RP', name: 'Riza Mae Pedro' },
        { initials: 'KE', name: 'Kissya Estelloso' },
        { initials: 'EN', name: 'Everlie Narciso' },
        { initials: 'AL', name: 'Alex Lim' },
      ],
    }
  }
};

const strandEmojis = { ABM:'📊', STEM:'🔬', HUMSS:'📖', GAS:'⚙️', TVL:'🔧' };

function openYearbookModal(id, year) {
  const data = yearbookData[year];
  if (!data) return;

  let html = `
    <div class="al-modal-cover">
      <div class="al-modal-cover-year">${data.year}</div>
      <div class="al-modal-cover-title">NAVS Yearbook</div>
      <div class="al-modal-cover-sub">Northern Antique Vocational School<br>Celebrating Excellence &amp; Achievement</div>
    </div>
    <div class="al-modal-body">`;

  for (const [strand, grads] of Object.entries(data.strands)) {
    const emoji = strandEmojis[strand] || '🎓';
    html += `
      <div class="al-strand-section">
        <div class="al-strand-heading">
          <span style="font-size:22px">${emoji}</span>
          <h3>${strand} Strand Graduates</h3>
        </div>
        <hr class="al-strand-divider"/>
        <div class="al-graduates-grid">`;
    grads.forEach((g, i) => {
      html += `
          <div class="al-grad-card" style="animation-delay:${i * 0.06}s">
            <div class="al-grad-avatar">${g.initials}</div>
            <div class="al-grad-name">${g.name}</div>
            <div class="al-grad-strand">${strand}</div>
          </div>`;
    });
    html += `</div></div>`;
  }

  html += `</div>`;
  document.getElementById('ybModalContent').innerHTML = html;
  overlay.classList.add('open');
  document.body.style.overflow = 'hidden';
}

function closeYearbookModal(e) {
  if (e === null || e.target === overlay) {
    overlay.classList.remove('open');
    document.body.style.overflow = '';
  }
}

document.addEventListener('keydown', e => {
  if (e.key === 'Escape') closeYearbookModal(null);
});

/* ══════════════════════════
   PROGRESS BAR ANIMATION
══════════════════════════ */
const progressBar = document.querySelector('.al-progress-bar');
if (progressBar) {
  const target = progressBar.style.width;
  progressBar.style.width = '0%';
  setTimeout(() => { progressBar.style.width = target; }, 200);
}

/* ══════════════════════════
   FLASH AUTO-DISMISS
══════════════════════════ */
document.querySelectorAll('.al-flash').forEach(el => {
  setTimeout(() => {
    el.style.transition = 'opacity .5s ease';
    el.style.opacity    = '0';
    setTimeout(() => el.remove(), 500);
  }, 3500);
});

/* ══════════════════════════
   PASSWORD CONFIRM MATCH
══════════════════════════ */
const confPass = document.querySelector('input[name="new_password_confirmation"]');
const newPass  = document.querySelector('input[name="new_password"]');
if (confPass && newPass) {
  confPass.addEventListener('input', function () {
    this.style.boxShadow = (this.value && this.value !== newPass.value)
      ? '0 0 0 2.5px rgba(155,28,28,.55)'
      : '';
  });
}

/* ══════════════════════════
   STAGGER ANNOUNCEMENT CARDS
══════════════════════════ */
document.querySelectorAll('.al-ann-card').forEach((card, i) => {
  card.style.animationDelay = (i * 0.08) + 's';
});


/* ══════════════════════════════════════════
   ALUMNUS dashboard.js additions
   Live preview + remove for profile photo
══════════════════════════════════════════ */

document.getElementById('alPhotoInput')?.addEventListener('change', function () {
  const file = this.files[0];
  if (!file) return;

  const reader = new FileReader();
  reader.onload = e => {
    const imgTag = `<img src="${e.target.result}" alt="Preview"
      style="width:100%;height:100%;object-fit:cover;border-radius:50%">`;

    // Update profile tab avatar
    const avatarPreview = document.getElementById('alAvatarPreview');
    if (avatarPreview) avatarPreview.innerHTML = imgTag;

    // Also update the hero avatar at the top
    const heroAvatar = document.getElementById('heroAvatar');
    if (heroAvatar) heroAvatar.innerHTML = imgTag;

    document.getElementById('alPhotoRemove').style.display = 'inline-flex';
    document.getElementById('alRemovePhotoFlag').value = '0';
  };
  reader.readAsDataURL(file);
});

function alRemovePhoto() {
  const placeholder = `<i class="fa fa-user"></i>`;

  const avatarPreview = document.getElementById('alAvatarPreview');
  if (avatarPreview) avatarPreview.innerHTML = placeholder;

  const heroAvatar = document.getElementById('heroAvatar');
  if (heroAvatar) heroAvatar.innerHTML = placeholder;

  const input = document.getElementById('alPhotoInput');
  if (input) input.value = '';

  document.getElementById('alRemovePhotoFlag').value = '1';
  document.getElementById('alPhotoRemove').style.display = 'none';
}
});