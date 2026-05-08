/* ═══════════════════════════════════════════════════
   NAVS Alumni — Alumnus Dashboard JS
   public/js/alumnus/dashboard.js
═══════════════════════════════════════════════════ */
'use strict';

/* ─────────────────────────────────────────────────
   TAB SWITCHING
───────────────────────────────────────────────── */
const TAB_TITLES = {
  announcements: 'Announcements',
  yearbooks:     'My Yearbooks',
  profile:       'My Profile',
  security:      'Account Security',
};

function switchTab(tab, btn) {
  document.querySelectorAll('.al-tab-pane').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.al-sb-item').forEach(b => b.classList.remove('active'));

  const pane = document.getElementById('pane-' + tab);
  if (pane) pane.classList.add('active');

  if (btn) {
    btn.classList.add('active');
  } else {
    const match = document.querySelector(`.al-sb-item[data-tab="${tab}"]`);
    if (match) match.classList.add('active');
  }

  const titleEl = document.getElementById('alPageTitle');
  if (titleEl) titleEl.textContent = TAB_TITLES[tab] || 'Dashboard';

  closeSidebar();
  history.replaceState(null, '', '#' + tab);
}

// Restore tab from URL hash on load
(function () {
  const hash = location.hash.replace('#', '');
  if (hash && TAB_TITLES[hash]) {
    const btn = document.querySelector(`.al-sb-item[data-tab="${hash}"]`);
    switchTab(hash, btn);
  }
})();

/* ─────────────────────────────────────────────────
   SIDEBAR (mobile)
───────────────────────────────────────────────── */
function toggleSidebar() {
  document.getElementById('alSidebar').classList.toggle('open');
  document.getElementById('alSbOverlay').classList.toggle('active');
}
function closeSidebar() {
  document.getElementById('alSidebar')?.classList.remove('open');
  document.getElementById('alSbOverlay')?.classList.remove('active');
}

/* ─────────────────────────────────────────────────
   PROFILE PHOTO PREVIEW
───────────────────────────────────────────────── */
document.getElementById('alPhotoInput')?.addEventListener('change', function () {
  const file = this.files[0];
  if (!file) return;
  const reader = new FileReader();
  reader.onload = e => {
    const src = e.target.result;
    const imgTag = `<img src="${src}" alt="Photo" style="width:100%;height:100%;object-fit:cover;border-radius:50%">`;
    ['alAvatarPreview', 'heroAvatar', 'sbAvatar', 'headerAvatar'].forEach(id => {
      const el = document.getElementById(id);
      if (el) el.innerHTML = imgTag;
    });
    const removeBtn = document.getElementById('alPhotoRemove');
    if (removeBtn) removeBtn.style.display = '';
    const flag = document.getElementById('alRemovePhotoFlag');
    if (flag) flag.value = '0';
  };
  reader.readAsDataURL(file);
});

function alRemovePhoto() {
  const initial = window.__INITIAL__ || 'A';
  const iconHtml = `<i class="fa fa-user" style="font-size:34px"></i>`;
  ['alAvatarPreview', 'heroAvatar', 'sbAvatar', 'headerAvatar'].forEach(id => {
    const el = document.getElementById(id);
    if (el) {
      if (id === 'alAvatarPreview') {
        el.innerHTML = iconHtml + el.querySelector('.al-completion-avatar-overlay')?.outerHTML || iconHtml;
      } else if (id === 'headerAvatar') {
        el.innerHTML = initial;
      } else {
        el.innerHTML = id === 'heroAvatar' ? `<i class="fa fa-user"></i>` : initial;
      }
    }
  });
  const photoInput = document.getElementById('alPhotoInput');
  if (photoInput) photoInput.value = '';
  const removeBtn = document.getElementById('alPhotoRemove');
  if (removeBtn) removeBtn.style.display = 'none';
  const flag = document.getElementById('alRemovePhotoFlag');
  if (flag) flag.value = '1';
}

// Animate progress bar on load
document.addEventListener('DOMContentLoaded', () => {
  setTimeout(() => {
    const bar = document.querySelector('.al-progress-bar');
    if (bar) {
      const w = bar.style.width;
      bar.style.width = '0%';
      setTimeout(() => { bar.style.width = w; }, 120);
    }
  }, 350);
});

/* ─────────────────────────────────────────────────
   YEARBOOK MODAL
───────────────────────────────────────────────── */
const yearbookData  = window.__YEARBOOKS__ || {};
const strandEmojis  = { ABM:'📊', STEM:'🔬', HUMSS:'📖', GAS:'⚙️', TVL:'🔧' };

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

  const strands = data.strands || {};
  if (Object.keys(strands).length === 0) {
    html += `<div class="al-empty"><div class="al-empty-icon"><i class="fa fa-users"></i></div>
      <h3>No graduate records yet</h3><p>Graduate profiles will appear here once added by admin.</p></div>`;
  } else {
    for (const [strand, grads] of Object.entries(strands)) {
      const emoji = strandEmojis[strand] || '🎓';
      html += `<div class="al-strand-section">
        <div class="al-strand-heading">
          <span style="font-size:22px">${emoji}</span>
          <h3>${strand} Strand Graduates</h3>
        </div>
        <hr class="al-strand-divider"/>
        <div class="al-graduates-grid">`;
      grads.forEach((g, i) => {
        const photoHtml = g.photo
          ? `<img src="${g.photo}" alt="${esc(g.name)}" style="width:100%;height:100%;object-fit:cover;border-radius:50%">`
          : esc(g.initials);
        html += `<div class="al-grad-card" style="animation-delay:${i * .05}s">
          <div class="al-grad-avatar">${photoHtml}</div>
          <div class="al-grad-name">${esc(g.name)}</div>
          <div class="al-grad-strand">${esc(strand)}</div>
        </div>`;
      });
      html += `</div></div>`;
    }
  }
  html += `</div>`;

  document.getElementById('ybModalContent').innerHTML = html;
  document.getElementById('ybModalOverlay').classList.add('open');
  document.body.style.overflow = 'hidden';
}

function closeYearbookModal() {
  document.getElementById('ybModalOverlay').classList.remove('open');
  document.body.style.overflow = '';
}

// Close modal on overlay click or Escape
document.getElementById('ybModalOverlay')?.addEventListener('click', function (e) {
  if (e.target === this) closeYearbookModal();
});
document.getElementById('ybModalClose')?.addEventListener('click', closeYearbookModal);
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') closeYearbookModal();
});

/* ─────────────────────────────────────────────────
   NOTIFICATION BELL
───────────────────────────────────────────────── */
const notifBtn      = document.getElementById('alNotifBtn');
const notifDropdown = document.getElementById('alNotifDropdown');

notifBtn?.addEventListener('click', e => {
  e.stopPropagation();
  notifDropdown.classList.toggle('open');
  if (notifDropdown.classList.contains('open')) loadNotifications();
});
document.addEventListener('click', () => notifDropdown?.classList.remove('open'));
notifDropdown?.addEventListener('click', e => e.stopPropagation());

function loadNotifications() {
  const list = document.getElementById('alNotifList');
  if (!list) return;
  fetch(window.__ROUTES__?.chatUnread || '')
    .then(r => r.json())
    .then(d => {
      const count = d.count || 0;
      const dot = document.getElementById('alNotifDot');
      if (dot) dot.style.display = count > 0 ? 'block' : 'none';
      if (count === 0) {
        list.innerHTML = `<div class="al-notif-empty"><i class="fa fa-bell-slash"></i><p>No new notifications</p></div>`;
      } else {
        list.innerHTML = `<div class="al-notif-item" onclick="openChatFromNotif()">
          <span class="al-notif-item-icon"><i class="fa fa-message"></i></span>
          <div><strong>${count} new message${count !== 1 ? 's' : ''}</strong><br>
          <span style="font-size:11px;color:#6b7280">from NAVS Admin Support</span></div>
        </div>`;
      }
    }).catch(() => {});
}

function openChatFromNotif() {
  notifDropdown?.classList.remove('open');
  openChat();
}

// Poll unread count every 10s when chat is closed
setInterval(() => {
  if (chatOpen) return;
  fetch(window.__ROUTES__?.chatUnread || '')
    .then(r => r.json())
    .then(d => {
      const count = d.count || 0;
      const badge = document.getElementById('alChatBadge');
      if (badge) {
        badge.textContent = count > 9 ? '9+' : count;
        badge.style.display = count > 0 ? 'grid' : 'none';
      }
      const dot = document.getElementById('alNotifDot');
      if (dot) dot.style.display = count > 0 ? 'block' : 'none';
    }).catch(() => {});
}, 10000);

/* ─────────────────────────────────────────────────
   CHAT PANEL
───────────────────────────────────────────────── */
let chatOpen    = false;
let pollTimer   = null;
let lastMsgId   = 0;

const chatFab       = document.getElementById('alChatFab');
const chatPanel     = document.getElementById('alChatPanel');
const chatClose     = document.getElementById('alChatClose');
const chatMessages  = document.getElementById('alChatMessages');
const chatInput     = document.getElementById('alChatInput');
const chatSendBtn   = document.getElementById('alChatSend');
const chatClosed    = document.getElementById('alChatClosed');
const chatInputArea = document.getElementById('alChatInputArea');
const ybReqBtn      = document.getElementById('alYbReqBtn');
const askBtn        = document.getElementById('alAskBtn');

function openChat() {
  chatOpen = true;
  chatPanel.classList.add('open');
  chatFab.classList.add('active');
  loadMessages();
  startPolling();
  clearUnreadBadge();
}

function closeChat() {
  chatOpen = false;
  chatPanel.classList.remove('open');
  chatFab.classList.remove('active');
  stopPolling();
}

chatFab?.addEventListener('click',  openChat);
chatClose?.addEventListener('click', closeChat);

// Auto-fill ask button
askBtn?.addEventListener('click', () => {
  if (chatInput) {
    chatInput.value = 'I have a question about ';
    chatInput.focus();
    chatInput.style.height = 'auto';
    chatInput.style.height = chatInput.scrollHeight + 'px';
  }
});

// Yearbook request button
ybReqBtn?.addEventListener('click', () => {
  const batchYear = window.__BATCH_YEAR__;
  if (!batchYear) {
    showToast('Cannot detect your batch year. Please update your profile first.', 'error');
    return;
  }
  fetch(window.__ROUTES__.ybRequest, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.__CSRF__ },
    body: JSON.stringify({ batch_year: batchYear }),
  })
  .then(r => r.json())
  .then(data => {
    if (data.already_exists) {
      showToast('You already have a pending yearbook request for this batch.', 'info');
    } else {
      showToast('📚 Yearbook request submitted to admin!', 'success');
      if (data.ai_reply) {
        appendMsg({ body: data.ai_reply, sender_role: 'admin', time: nowTime() });
        scrollBottom();
      }
      if (!chatOpen) openChat();
    }
  })
  .catch(() => showToast('Failed to submit. Please try again.', 'error'));
});

// Send message on Enter (not Shift+Enter)
chatInput?.addEventListener('keydown', e => {
  if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
});
chatInput?.addEventListener('input', function () {
  this.style.height = 'auto';
  this.style.height = Math.min(this.scrollHeight, 120) + 'px';
});
chatSendBtn?.addEventListener('click', sendMessage);

function sendMessage() {
  const body = chatInput?.value?.trim();
  if (!body) return;
  chatInput.value = '';
  chatInput.style.height = 'auto';

  fetch(window.__ROUTES__.chatSend, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.__CSRF__ },
    body: JSON.stringify({ body }),
  })
  .then(r => r.json())
  .then(data => {
    if (data.error) { appendChatError(data.error); return; }
    if (data.user_message) {
      appendMsg(data.user_message);
      lastMsgId = Math.max(lastMsgId, data.user_message.id || 0);
    }
    if (data.ai_message) {
      appendMsg(data.ai_message);
      lastMsgId = Math.max(lastMsgId, data.ai_message.id || 0);
    }
    if (data.yearbook_requested) {
      showToast('📚 Yearbook request submitted to admin!', 'success');
    }
    scrollBottom();
  })
  .catch(() => appendChatError('Message failed. Please try again.'));
}

function loadMessages() {
  fetch(window.__ROUTES__.chatGet)
    .then(r => r.json())
    .then(data => {
      if (data.error) return;
      const msgs = data.messages || [];
      chatMessages.innerHTML = '';

      if (msgs.length === 0) {
        chatMessages.innerHTML = `<div class="al-chat-empty">
          <i class="fa fa-headset"></i>
          <p>No messages yet.<br>Use the buttons above to get started!</p>
        </div>`;
      } else {
        msgs.forEach(m => appendMsg(m, false));
        lastMsgId = msgs[msgs.length - 1]?.id || 0;
      }

      const closed = data.status === 'closed';
      if (chatClosed)    chatClosed.style.display    = closed ? 'flex' : 'none';
      if (chatInputArea) chatInputArea.style.display  = closed ? 'none' : 'flex';
      if (ybReqBtn)      ybReqBtn.parentElement.style.display = closed ? 'none' : 'flex';

      scrollBottom();
    });
}

function startPolling() {
  stopPolling();
  pollTimer = setInterval(() => {
    fetch(window.__ROUTES__.chatPoll)
      .then(r => r.json())
      .then(msgs => {
        if (!Array.isArray(msgs)) return;
        const newMsgs = msgs.filter(m => m.id > lastMsgId);
        if (newMsgs.length > 0) {
          newMsgs.forEach(m => appendMsg(m));
          lastMsgId = msgs[msgs.length - 1]?.id || lastMsgId;
          scrollBottom();
        }
      });
  }, 4500);
}

function stopPolling() {
  if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
}

function appendMsg(msg, animate = true) {
  chatMessages.querySelector('.al-chat-empty')?.remove();
  const isMine = msg.sender_role === 'alumnus';
  const div = document.createElement('div');
  div.className = 'al-chat-msg ' + (isMine ? 'al-chat-mine' : 'al-chat-theirs');
  if (!animate) div.style.animation = 'none';

  const avatarClass = isMine ? 'al-chat-avatar-me' : 'al-chat-avatar-admin';
  const avatarContent = isMine
    ? (window.__INITIAL__ || 'A')
    : '<i class="fa fa-robot"></i>';

  div.innerHTML = `
    ${!isMine ? `<div class="al-chat-avatar ${avatarClass}">${avatarContent}</div>` : ''}
    <div class="al-chat-bubble-wrap">
      ${!isMine ? `<span class="al-chat-label">NAVS AI · Support</span>` : ''}
      <div class="al-chat-bubble">${escHtml(msg.body)}</div>
      <span class="al-chat-time">${msg.time || ''}</span>
    </div>
    ${isMine ? `<div class="al-chat-avatar ${avatarClass}">${avatarContent}</div>` : ''}
  `;
  chatMessages.appendChild(div);
}

function scrollBottom() {
  if (chatMessages) chatMessages.scrollTop = chatMessages.scrollHeight;
}

function clearUnreadBadge() {
  const badge = document.getElementById('alChatBadge');
  if (badge) badge.style.display = 'none';
  const dot = document.getElementById('alNotifDot');
  if (dot) dot.style.display = 'none';
}

function appendChatError(msg) {
  const el = document.createElement('div');
  el.className = 'al-chat-error';
  el.textContent = msg;
  chatMessages.appendChild(el);
  scrollBottom();
  setTimeout(() => el.remove(), 3500);
}

/* ─────────────────────────────────────────────────
   TOAST
───────────────────────────────────────────────── */
function showToast(msg, type = 'info') {
  const t = document.createElement('div');
  t.className = `al-toast al-toast-${type}`;
  t.textContent = msg;
  document.body.appendChild(t);
  requestAnimationFrame(() => {
    requestAnimationFrame(() => t.classList.add('show'));
  });
  setTimeout(() => {
    t.classList.remove('show');
    setTimeout(() => t.remove(), 350);
  }, 3200);
}

/* ─────────────────────────────────────────────────
   UTILS
───────────────────────────────────────────────── */
function escHtml(s) {
  return String(s)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/\n/g, '<br>');
}
function esc(s) { return escHtml(String(s || '')); }
function nowTime() {
  return new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
}