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
const attachBtn       = document.getElementById('alAttachBtn');
const attachInput     = document.getElementById('alAttachInput');
const attachPreview   = document.getElementById('alAttachPreview');
const attachName      = document.getElementById('alAttachName');
const attachRemove    = document.getElementById('alAttachRemove');

let pendingAttachment = null;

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

// ─── Attach a photo to send with (or instead of) a text message ─────────────
attachBtn?.addEventListener('click', () => attachInput?.click());

attachInput?.addEventListener('change', function () {
  const file = this.files[0];
  if (!file) return;
  pendingAttachment = file;
  if (attachName) attachName.textContent = file.name;
  if (attachPreview) attachPreview.style.display = 'flex';
});

attachRemove?.addEventListener('click', () => {
  pendingAttachment = null;
  if (attachInput) attachInput.value = '';
  if (attachPreview) attachPreview.style.display = 'none';
});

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
  if (!body.trim() && !pendingAttachment) return;

  try {
    let res;

    if (pendingAttachment) {
      const formData = new FormData();
      formData.append('body', body);
      formData.append('attachment', pendingAttachment);

      const label = attachName ? attachName.textContent : '';
      if (chatSend) chatSend.disabled = true;
      try {
        res = await postWithProgress(ROUTES.chatSend, formData, { 'X-CSRF-TOKEN': getCsrf(), 'Accept': 'application/json' },
          pct => { if (attachName) attachName.textContent = pct < 100 ? `Uploading… ${pct}%` : 'Sending…'; });
      } finally {
        if (attachName) attachName.textContent = label;
        if (chatSend) chatSend.disabled = false;
      }
    } else {
      res = await fetch(ROUTES.chatSend, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': getCsrf(), 'Accept': 'application/json' },
        body: JSON.stringify({ body }),
      });
    }

    const data = await res.json().catch(() => ({}));
    if (!res.ok || data.error || !data.user_message) {
      restoreDraft(body);
      appendChatError(requestErrorMessage(res, data, 'Your message could not be sent. Please try again.'));
      return;
    }

    appendMsg(data.user_message);
    lastMessageId = Math.max(lastMessageId, data.user_message.id);
    if (data.ai_message) {
      appendMsg(data.ai_message);
      lastMessageId = Math.max(lastMessageId, data.ai_message.id);
    }
    scrollBottom();

    pendingAttachment = null;
    if (attachInput) attachInput.value = '';
    if (attachPreview) attachPreview.style.display = 'none';
  } catch (e) {
    restoreDraft(body);
    appendChatError('Your message could not be sent. Check your connection and try again.');
  }
}

// POST with upload progress (fetch cannot report it). Resolves like fetch: { ok, status, json() }.
function postWithProgress(url, formData, headers, onProgress) {
  return new Promise((resolve, reject) => {
    const xhr = new XMLHttpRequest();
    xhr.open('POST', url);
    Object.entries(headers).forEach(([k, v]) => xhr.setRequestHeader(k, v));
    xhr.upload.onprogress = e => { if (e.lengthComputable) onProgress(Math.round(e.loaded / e.total * 100)); };
    xhr.onload = () => resolve({ ok: xhr.status >= 200 && xhr.status < 300, status: xhr.status, json: async () => JSON.parse(xhr.responseText || '{}') });
    xhr.onerror = () => reject(new Error('network'));
    xhr.timeout = 180000;
    xhr.ontimeout = () => reject(new Error('timeout'));
    xhr.send(formData);
  });
}

// Put the typed text back after a failed send so nothing has to be retyped.
function restoreDraft(body) {
  if (chatInput && !chatInput.value.trim() && body) chatInput.value = body;
}

// A clear sentence for a failed request: the server's own reason when it gave one.
function requestErrorMessage(res, data, fallback) {
  const first = data && data.errors ? Object.values(data.errors)[0] : null;
  if (first && first[0]) return first[0];
  if (data && data.error) return data.error;
  const status = res ? res.status : 0;
  if (status === 413) return 'That file is too large to upload.';
  if (status === 419 || status === 401) return 'Your session has ended. Please sign in again.';
  if (status === 429) return 'You are doing that too quickly. Please wait a minute and try again.';
  if (status === 403) return 'You are not allowed to do that.';
  if (status === 503) return 'The portal is under maintenance. Please try again shortly.';
  if (status >= 500) return 'Something went wrong on our side. Please try again in a moment.';
  return fallback;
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

ybReqBtn?.addEventListener('click', requestYearbook);

async function requestYearbook() {
  try {
    const res  = await fetch(ROUTES.ybRequest, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': getCsrf(), 'Accept': 'application/json' },
      body: JSON.stringify({}),
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
      showToast(requestErrorMessage(res, data, 'Your request could not be sent. Please try again.'), 'error');
      return;
    }
    showToast(data.message || 'Request submitted.', data.status === 'available' ? 'info' : 'success');
    loadChatHistory();
  } catch (e) {
    showToast('Your request could not be sent. Check your connection and try again.', 'error');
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
  if (!msg) return;
  if (msg.id && chatMessages.querySelector(`.al-chat-msg[data-id="${msg.id}"]`)) return;
  chatMessages.querySelector('.al-chat-empty')?.remove();

  const isMine = msg.sender_role === 'alumnus';
  const type   = isMine ? 'alumnus' : (msg.sender_type || 'person');
  const div    = document.createElement('div');
  div.className = 'al-chat-msg ' + (isMine ? 'al-chat-mine' : 'al-chat-theirs') + ' al-chat-from-' + type;
  if (msg.id) div.dataset.id = msg.id;
  if (!animate) div.style.animation = 'none';

  // Who is talking: the AI, an automatic notice, or a real person at school.
  const label = type === 'ai'     ? 'NAVS AI Assistant · automatic reply'
              : type === 'system' ? 'NAVS Alumni Office · notice'
              : 'Admin · ' + (msg.sender_name || 'NAVS');
  const avatarContent = isMine ? (window.__INITIAL__ || 'A')
              : type === 'ai'     ? '<i class="fa fa-robot"></i>'
              : type === 'system' ? '<i class="fa fa-bell"></i>'
              : '<i class="fa fa-user-tie"></i>';
  const avatarClass = isMine ? 'al-chat-avatar-me' : 'al-chat-avatar-admin';

  const attachmentHtml = !msg.attachment_url ? ''
    : msg.attachment_is_image === false
      ? `<a href="${msg.attachment_url}" class="al-chat-bubble al-chat-yb" download>
           <i class="fa fa-file-arrow-down"></i><span>${escHtml(msg.attachment_name || 'Attachment')}<small>Tap to download</small></span>
         </a>`
      : `<a href="${msg.attachment_url}" target="_blank" rel="noopener noreferrer" class="al-chat-attachment">
           <img src="${msg.attachment_url}" alt="${escHtml(msg.attachment_name || 'Attachment')}" loading="lazy"/>
         </a>`;
  let bodyHtml = msg.body ? `<div class="al-chat-bubble">${escHtml(msg.body)}</div>` : '';
  if (msg.yearbook_url) {
    bodyHtml = `<a class="al-chat-bubble al-chat-yb" href="${msg.yearbook_url}">
        <i class="fa fa-book-open"></i>
        <span>${escHtml(msg.body.replace(/^📚\s*/, ''))}<small>Tap to download</small></span>
        <i class="fa fa-download"></i>
      </a>`;
  }

  div.innerHTML = `
    ${!isMine ? `<div class="al-chat-avatar ${avatarClass}">${avatarContent}</div>` : ''}
    <div class="al-chat-bubble-wrap">
      ${!isMine ? `<span class="al-chat-label">${escHtml(label)}</span>` : ''}
      ${attachmentHtml}
      ${bodyHtml}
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