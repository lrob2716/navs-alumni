'use strict';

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

(function () {
  const hash = location.hash.replace('#', '');
  if (hash && TAB_TITLES[hash]) {
    const btn = document.querySelector(`.al-sb-item[data-tab="${hash}"]`);
    switchTab(hash, btn);
  }
})();

function toggleSidebar() {
  document.getElementById('alSidebar').classList.toggle('open');
  document.getElementById('alSbOverlay').classList.toggle('active');
}

function closeSidebar() {
  document.getElementById('alSidebar')?.classList.remove('open');
  document.getElementById('alSbOverlay')?.classList.remove('active');
}

document.getElementById('alPhotoInput')?.addEventListener('change', function () {
  const file = this.files[0];
  if (!file) return;
  const reader = new FileReader();
  reader.onload = e => {
    const src = e.target.result;
    document.querySelectorAll('.al-profile-avatar img, #alAvatarPreview').forEach(el => {
      el.src = src;
    });
  };
  reader.readAsDataURL(file);
});

window.alRemovePhoto = function () {
  const flag = document.getElementById('alRemovePhotoFlag');
  if (flag) flag.value = '1';
  document.querySelectorAll('#alAvatarPreview, #headerAvatar, #heroAvatar, #sbAvatar').forEach(el => {
    el.innerHTML = '<i class="fa fa-user"></i>';
  });
  document.getElementById('alPhotoRemove')?.style.setProperty('display', 'none');
};

const ROUTES = window.__ROUTES__ || {};

function getCsrf() {
  return document.querySelector('meta[name="csrf-token"]')?.content
      || window.__CSRF__
      || '';
}

// ─── Notification dropdown ──────────────────────────────────────────────────
const notifBtn  = document.getElementById('alNotifBtn');
const notifDrop = document.getElementById('alNotifDropdown');
if (notifBtn && notifDrop) {
  notifBtn.addEventListener('click', function (e) {
    e.stopPropagation();
    notifDrop.classList.toggle('open');
  });
  notifDrop.addEventListener('click', e => e.stopPropagation());
  document.addEventListener('click', () => notifDrop.classList.remove('open'));
}

// ─── Yearbook View / Browse Graduates ───────────────────────────────────────
window.openPdfPreview = function (viewUrl, downloadUrl) {
  const overlay = document.getElementById('alPdfModalOverlay');
  const frame   = document.getElementById('alPdfFrame');
  const dlLink  = document.getElementById('alPdfDownloadLink');
  if (!overlay || !frame) return;
  frame.src = viewUrl;
  if (dlLink) dlLink.href = downloadUrl;
  overlay.classList.add('open');
};

window.closePdfPreview = function () {
  const overlay = document.getElementById('alPdfModalOverlay');
  const frame   = document.getElementById('alPdfFrame');
  if (overlay) overlay.classList.remove('open');
  if (frame) frame.src = 'about:blank'; // stop the PDF loading in the background
};

window.openYearbookModal = function (year) {
  const overlay = document.getElementById('ybModalOverlay');
  const content = document.getElementById('ybModalContent');
  if (!overlay || !content) return;

  const data = (window.__YEARBOOKS__ || {})[year];
  if (!data) {
    content.innerHTML = `<div class="al-modal-body"><p>No graduate records found for Batch ${year}.</p></div>`;
    overlay.classList.add('open');
    return;
  }

  let html = `
    <div class="al-modal-cover">
      <div class="al-modal-cover-year">${data.year}</div>
      <div class="al-modal-cover-title">Graduates Directory</div>
      <div class="al-modal-cover-sub">Browse your batch, grouped by strand</div>
    </div>
    <div class="al-modal-body">`;

  const strands = data.strands || {};
  Object.keys(strands).forEach(strand => {
    const members = strands[strand] || [];
    html += `
      <div class="al-strand-section">
        <div class="al-strand-heading"><h3>${strand} (${members.length})</h3></div>
        <hr class="al-strand-divider">
        <div class="al-graduates-grid">`;
    members.forEach(m => {
      html += `
          <div class="al-grad-card">
            ${m.photo
              ? `<img src="${m.photo}" alt="${m.name}" style="width:52px;height:52px;border-radius:50%;object-fit:cover;margin:0 auto 8px;display:block;">`
              : `<div style="width:52px;height:52px;border-radius:50%;background:var(--primary-lt);color:var(--primary);display:grid;place-items:center;font-weight:800;margin:0 auto 8px;">${m.initials || '?'}</div>`
            }
            <div style="font-size:12.5px;font-weight:600;color:var(--text);">${m.name}</div>
          </div>`;
    });
    html += `</div></div>`;
  });

  html += `</div>`;
  content.innerHTML = html;
  overlay.classList.add('open');
};

document.getElementById('ybModalClose')?.addEventListener('click', () => {
  document.getElementById('ybModalOverlay')?.classList.remove('open');
});
document.getElementById('ybModalOverlay')?.addEventListener('click', function (e) {
  if (e.target === this) this.classList.remove('open');
});

// ─── Chat widget ─────────────────────────────────────────────────────────────
const chatFab        = document.getElementById('alChatFab');
const chatPanel       = document.getElementById('alChatPanel');
const chatClose       = document.getElementById('alChatClose');
const chatMessages    = document.getElementById('alChatMessages');
const chatInput       = document.getElementById('alChatInput');
const chatSend        = document.getElementById('alChatSend');
const chatClosedNote  = document.getElementById('alChatClosed');
const chatInputArea   = document.getElementById('alChatInputArea');
const chatBadge       = document.getElementById('alChatBadge');
const ybReqBtn        = document.getElementById('alYbReqBtn');
const askBtn          = document.getElementById('alAskBtn');

let lastMessageId = 0;
let pollTimer     = null;

function openChat() {
  chatPanel?.classList.add('open');
  loadChatHistory();
  startPolling();
  if (chatBadge) { chatBadge.style.display = 'none'; chatBadge.textContent = '0'; }
}

function closeChat() {
  chatPanel?.classList.remove('open');
  stopPolling();
}

chatFab?.addEventListener('click', () => {
  if (chatPanel?.classList.contains('open')) closeChat();
  else openChat();
});
chatClose?.addEventListener('click', closeChat);

async function loadChatHistory() {
  try {
    const res  = await fetch(ROUTES.chatGet, { headers: { 'Accept': 'application/json' } });
    const data = await res.json();
    const messages = data.messages || [];
    if (messages.length) {
      chatMessages.querySelector('.al-chat-empty')?.remove();
      chatMessages.innerHTML = '';
      messages.forEach(m => { appendMsg(m, false); lastMessageId = Math.max(lastMessageId, m.id); });
      scrollBottom();
    }
    setChatClosedState(data.status === 'closed');
  } catch (e) { /* silent — chat is a convenience, not critical path */ }
}

function setChatClosedState(isClosed) {
  if (chatClosedNote)  chatClosedNote.style.display  = isClosed ? 'block' : 'none';
  if (chatInputArea)   chatInputArea.style.display   = isClosed ? 'none'  : 'flex';
}

function startPolling() {
  stopPolling();
  pollTimer = setInterval(async () => {
    try {
      const res  = await fetch(`${ROUTES.chatPoll}?after=${lastMessageId}`, { headers: { 'Accept': 'application/json' } });
      const msgs = await res.json();
      msgs.forEach(m => { appendMsg(m); lastMessageId = Math.max(lastMessageId, m.id); });
      if (msgs.length) scrollBottom();
    } catch (e) { /* silent */ }
  }, 4000);
}

function stopPolling() {
  if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
}

async function sendChatMessage(body) {
  if (!body.trim()) return;
  try {
    const res  = await fetch(ROUTES.chatSend, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': getCsrf(), 'Accept': 'application/json' },
      body: JSON.stringify({ body }),
    });
    const data = await res.json();
    if (data.error) { appendChatError(data.error); return; }
    appendMsg(data.user_message);
    lastMessageId = Math.max(lastMessageId, data.user_message.id);
    if (data.ai_message) {
      appendMsg(data.ai_message);
      lastMessageId = Math.max(lastMessageId, data.ai_message.id);
    }
    scrollBottom();
  } catch (e) {
    appendChatError('Failed to send message. Please try again.');
  }
}

chatSend?.addEventListener('click', () => {
  const body = chatInput.value;
  chatInput.value = '';
  sendChatMessage(body);
});
chatInput?.addEventListener('keydown', e => {
  if (e.key === 'Enter' && !e.shiftKey) {
    e.preventDefault();
    const body = chatInput.value;
    chatInput.value = '';
    sendChatMessage(body);
  }
});

askBtn?.addEventListener('click', () => chatInput?.focus());

window.requestYearbookAndOpen = function (event) {
  event?.preventDefault();
  openChat();
  requestYearbook();
};

ybReqBtn?.addEventListener('click', requestYearbook);

async function requestYearbook() {
  try {
    const res  = await fetch(ROUTES.ybRequest, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': getCsrf(), 'Accept': 'application/json' },
      body: JSON.stringify({ batch_year: window.__BATCH_YEAR__ }),
    });
    const data = await res.json();
    showToast(data.message || 'Request submitted.', 'success');
    loadChatHistory();
  } catch (e) {
    showToast('Failed to submit request. Please try again.', 'error');
  }
}

// Periodically check for unread admin/AI replies even while the chat panel is closed.
setInterval(() => {
  fetch(ROUTES.chatUnread, { headers: { 'Accept': 'application/json' } })
    .then(res => res.json())
    .then(data => {
      const count = data.count || 0;
      if (!chatBadge) return;
      chatBadge.textContent = count > 9 ? '9+' : count;
      chatBadge.style.display = count > 0 ? 'flex' : 'none';
    }).catch(() => {});
}, 8000);

function appendMsg(msg, animate = true) {
  chatMessages.querySelector('.al-chat-empty')?.remove();

  const isMine = msg.sender_role === 'alumnus';
  const div    = document.createElement('div');
  div.className = 'al-chat-msg ' + (isMine ? 'al-chat-mine' : 'al-chat-theirs');
  if (!animate) div.style.animation = 'none';

  const avatarContent = isMine
    ? (window.__INITIAL__ || 'A')
    : '<i class="fa fa-robot"></i>';
  const avatarClass = isMine ? 'al-chat-avatar-me' : 'al-chat-avatar-admin';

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

function appendChatError(msg) {
  const el = document.createElement('div');
  el.className   = 'al-chat-error';
  el.textContent = msg;
  chatMessages.appendChild(el);
  scrollBottom();
  setTimeout(() => el.remove(), 3500);
}

function scrollBottom() {
  if (chatMessages) chatMessages.scrollTop = chatMessages.scrollHeight;
}

function escHtml(s) {
  return String(s)
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
    .replace(/\n/g, '<br>');
}

function nowTime() {
  return new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
}

function showToast(msg, type = 'info') {
  const t = document.createElement('div');
  t.className   = `al-toast al-toast-${type}`;
  t.textContent = msg;
  document.body.appendChild(t);
  setTimeout(() => t.classList.add('show'), 10);
  setTimeout(() => { t.classList.remove('show'); setTimeout(() => t.remove(), 350); }, 3200);
}