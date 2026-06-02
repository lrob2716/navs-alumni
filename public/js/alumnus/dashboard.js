'use strict';

// ── Tab switching ────────────────────────────────────────────────────────────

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

// ── Profile photo preview ────────────────────────────────────────────────────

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

// ── Chat widget ──────────────────────────────────────────────────────────────

const ROUTES   = window.__ROUTES__  || {};
const AL_CSRF  = window.__CSRF__    || '';

// Support both id="alChatFab" (dashboard.blade.php) and id="alChatBtn" (older markup)
const chatFab      = document.getElementById('alChatFab') || document.getElementById('alChatBtn');
const chatPanel    = document.getElementById('alChatPanel');
const chatClose    = document.getElementById('alChatClose');
const chatMessages = document.getElementById('alChatMessages');
const chatInput    = document.getElementById('alChatInput');
const chatSendBtn  = document.getElementById('alChatSend');
const chatClosed   = document.getElementById('alChatClosed');
const chatInputArea= document.getElementById('alChatInputArea');
const ybReqBtn     = document.getElementById('alYbReqBtn');
const chatBadge    = document.getElementById('alChatBadge');

let chatOpen  = false;
let pollTimer = null;
let lastMsgId = 0;

function openChat() {
  chatOpen = true;
  chatPanel?.classList.add('open');
  chatFab?.classList.add('active');
  loadMessages();
  startPolling();
  clearUnreadBadge();
}

function closeChat() {
  chatOpen = false;
  chatPanel?.classList.remove('open');
  chatFab?.classList.remove('active');
  stopPolling();
}

chatFab?.addEventListener('click', e => {
  e.stopPropagation();
  chatOpen ? closeChat() : openChat();
});
chatClose?.addEventListener('click', e => { e.stopPropagation(); closeChat(); });

// Stop clicks inside the panel from bubbling to the document
chatPanel?.addEventListener('click', e => e.stopPropagation());

// Close when clicking outside the panel
document.addEventListener('click', () => {
  if (chatOpen) closeChat();
});

// ── Send message ─────────────────────────────────────────────────────────────

function sendMessage() {
  const body = chatInput?.value?.trim();
  if (!body) return;
  chatInput.value = '';
  chatInput.style.height = 'auto';

  fetch(ROUTES.chatSend, {
    method:  'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': AL_CSRF },
    body:    JSON.stringify({ body }),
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
        showToast('Yearbook request submitted to admin.', 'success');
      }
      scrollBottom();
    })
    .catch(() => appendChatError('Message failed. Please try again.'));
}

chatSendBtn?.addEventListener('click', sendMessage);
chatInput?.addEventListener('keydown', e => {
  if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
});
chatInput?.addEventListener('input', function () {
  this.style.height = 'auto';
  this.style.height = Math.min(this.scrollHeight, 120) + 'px';
});

// ── Ask a Question button ─────────────────────────────────────────────────────

document.getElementById('alAskBtn')?.addEventListener('click', () => {
  chatInput?.focus();
});

// ── Request Yearbook (shared logic) ──────────────────────────────────────────

function requestYearbook() {
  const batchYear = window.__BATCH_YEAR__;
  if (!batchYear) {
    showToast('Please update your profile with your batch year first.', 'error');
    return;
  }

  // Always open the chat first
  if (!chatOpen) openChat();

  fetch(ROUTES.ybRequest, {
    method:  'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': AL_CSRF },
    body:    JSON.stringify({ batch_year: batchYear }),
  })
    .then(r => r.json())
    .then(data => {
      if (data.already_exists) {
        // Show the chat with existing messages
        const toastType = data.status === 'approved' ? 'success' : 'info';
        showToast(data.message, toastType);
      } else {
        // New request submitted
        showToast('Yearbook request submitted to admin.', 'success');
        if (data.ai_reply) {
          appendMsg({ body: data.ai_reply, sender_role: 'admin', time: nowTime() });
          scrollBottom();
        }
      }
    })
    .catch(() => showToast('Failed to submit. Please try again.', 'error'));
}

// ── Request Yearbook button (inside chat panel) ───────────────────────────────

ybReqBtn?.addEventListener('click', requestYearbook);

// ── Expose for "request your yearbook" link in blade ─────────────────────────

window.requestYearbookAndOpen = function (e) {
  if (e) e.stopPropagation();
  requestYearbook();
};

// ── Load messages ─────────────────────────────────────────────────────────────

function loadMessages() {
  fetch(ROUTES.chatGet)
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
      if (chatClosed)   chatClosed.style.display    = closed ? 'flex' : 'none';
      if (chatInputArea) chatInputArea.style.display = closed ? 'none' : 'flex';
      if (ybReqBtn)     ybReqBtn.style.display       = closed ? 'none' : 'flex';

      scrollBottom();
    });
}

// ── Polling ───────────────────────────────────────────────────────────────────

function startPolling() {
  stopPolling();
  pollTimer = setInterval(() => {
    fetch(ROUTES.chatPoll + '?after=' + lastMsgId)
      .then(r => r.json())
      .then(msgs => {
        if (!Array.isArray(msgs)) return;
        const newMsgs = msgs.filter(m => m.id > lastMsgId);
        if (newMsgs.length > 0) {
          newMsgs.forEach(m => appendMsg(m));
          lastMsgId = newMsgs[newMsgs.length - 1]?.id || lastMsgId;
          scrollBottom();
        }
      });
  }, 4500);
}

function stopPolling() {
  if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
}

// ── Unread badge (when chat is closed) ───────────────────────────────────────

function clearUnreadBadge() {
  if (chatBadge) chatBadge.style.display = 'none';
}

setInterval(() => {
  if (chatOpen) return;
  fetch(ROUTES.chatUnread)
    .then(r => r.json())
    .then(d => {
      const count = d.count || 0;
      if (chatBadge) {
        chatBadge.textContent  = count > 9 ? '9+' : count;
        chatBadge.style.display = count > 0 ? 'flex' : 'none';
      }
    }).catch(() => {});
}, 8000);

// ── Append message bubble ─────────────────────────────────────────────────────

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

// ── Helpers ───────────────────────────────────────────────────────────────────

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