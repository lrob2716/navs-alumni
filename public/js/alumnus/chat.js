/* ══════════════════════════════════════════════════
   NAVS Alumni — Alumnus Chat Panel JS
   Handles: open/close, send/receive, AI reply,
            yearbook request button, unread badge,
            notifications polling
══════════════════════════════════════════════════ */

(function () {
  'use strict';

  /* ── Route tokens injected by Blade (set on window by dashboard view) ── */
  const ROUTES = window.__ALUMNUS_CHAT_ROUTES__ || {};
  const CSRF   = document.querySelector('meta[name="csrf-token"]')?.content || '';

  /* ── DOM refs ── */
  const chatBtn       = document.getElementById('alChatBtn');
  const chatPanel     = document.getElementById('alChatPanel');
  const chatClose     = document.getElementById('alChatClose');
  const chatMessages  = document.getElementById('alChatMessages');
  const chatInput     = document.getElementById('alChatInput');
  const chatSendBtn   = document.getElementById('alChatSend');
  const chatClosed    = document.getElementById('alChatClosed');
  const chatInputArea = document.getElementById('alChatInputArea');
  const ybReqBtn      = document.getElementById('alYbReqBtn');
  const unreadBadge   = document.getElementById('alChatUnread');
  const notifBtn      = document.getElementById('alNotifBtn');
  const notifBadge    = document.getElementById('alNotifBadge');
  const notifDropdown = document.getElementById('alNotifDropdown');

  if (!chatPanel) return; // guard: not on alumnus dashboard

  let isOpen   = false;
  let pollTimer = null;
  let lastMsgId = 0;
  let unreadCount = 0;

  /* ── Open / Close ── */
  function openChat() {
    isOpen = true;
    chatPanel.classList.add('open');
    if (chatBtn) chatBtn.classList.add('active');
    loadMessages();
    startPolling();
    clearUnread();
  }

  function closeChat() {
    isOpen = false;
    chatPanel.classList.remove('open');
    if (chatBtn) chatBtn.classList.remove('active');
    stopPolling();
  }

  chatBtn?.addEventListener('click',  openChat);
  chatClose?.addEventListener('click', closeChat);

  /* ── Send message ── */
  function sendMessage() {
    const body = chatInput?.value?.trim();
    if (!body) return;
    chatInput.value = '';
    chatInput.style.height = 'auto';

    fetch(ROUTES.send, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
      body: JSON.stringify({ body }),
    })
    .then(r => r.json())
    .then(data => {
      if (data.error) { showChatError(data.error); return; }
      appendMessage(data.user_message);
      appendMessage(data.ai_message);
      scrollBottom();
      // If AI detected a yearbook request, show subtle toast
      if (data.yearbook_requested) {
        showToast('📚 Yearbook request submitted to admin!', 'success');
      }
    })
    .catch(() => showChatError('Failed to send. Please try again.'));
  }

  chatSendBtn?.addEventListener('click', sendMessage);
  chatInput?.addEventListener('keydown', e => {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
  });
  chatInput?.addEventListener('input', function () {
    this.style.height = 'auto';
    this.style.height = Math.min(this.scrollHeight, 120) + 'px';
  });

  /* ── Yearbook request button ── */
  ybReqBtn?.addEventListener('click', () => {
    const batchYear = window.__ALUMNUS_BATCH_YEAR__ || new Date().getFullYear();
    fetch(ROUTES.requestYearbook, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
      body: JSON.stringify({ batch_year: batchYear }),
    })
    .then(r => r.json())
    .then(data => {
      if (data.already_exists) {
        showToast('You already have a pending request for this batch.', 'info');
      } else {
        showToast('📚 Yearbook request submitted!', 'success');
        if (data.ai_reply) {
          appendMessage({ body: data.ai_reply, sender_role: 'admin', time: nowTime() });
          scrollBottom();
        }
        if (!isOpen) openChat();
      }
    })
    .catch(() => showToast('Failed to submit request.', 'error'));
  });

  /* ── Load messages ── */
  function loadMessages() {
    fetch(ROUTES.get)
      .then(r => r.json())
      .then(data => {
        if (data.error) return;

        const msgs = data.messages || [];
        if (msgs.length === 0) {
          chatMessages.innerHTML = `
            <div class="al-chat-empty">
              <i class="fa fa-comments"></i>
              <p>No messages yet.<br>Say hello or request your yearbook below!</p>
            </div>`;
        } else {
          chatMessages.innerHTML = '';
          msgs.forEach(m => appendMessage(m, false));
          lastMsgId = msgs[msgs.length - 1]?.id || 0;
        }

        // Show/hide closed state
        const closed = data.status === 'closed';
        if (chatClosed)    chatClosed.style.display    = closed ? 'flex' : 'none';
        if (chatInputArea) chatInputArea.style.display = closed ? 'none' : 'flex';
        if (ybReqBtn)      ybReqBtn.style.display      = closed ? 'none' : 'flex';

        scrollBottom();
      });
  }

  /* ── Poll for new messages ── */
  function startPolling() {
    stopPolling();
    pollTimer = setInterval(() => {
      fetch(ROUTES.poll)
        .then(r => r.json())
        .then(msgs => {
          if (!Array.isArray(msgs)) return;
          const newMsgs = msgs.filter(m => m.id > lastMsgId);
          if (newMsgs.length > 0) {
            chatMessages.innerHTML = '';
            msgs.forEach(m => appendMessage(m, false));
            lastMsgId = msgs[msgs.length - 1]?.id || lastMsgId;
            scrollBottom();
          }
        });
    }, 4000);
  }

  function stopPolling() {
    if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
  }

  /* ── Append a single message bubble ── */
  function appendMessage(msg, animate = true) {
    // Remove empty state
    chatMessages.querySelector('.al-chat-empty')?.remove();

    const isMine = msg.sender_role === 'alumnus';
    const div = document.createElement('div');
    div.className = 'al-chat-msg ' + (isMine ? 'al-chat-mine' : 'al-chat-theirs');
    if (animate) div.style.animation = 'msgIn .25s ease both';

    const isAI = !isMine;
    div.innerHTML = `
      ${isAI ? `<div class="al-chat-avatar al-avatar-admin"><i class="fa fa-robot"></i></div>` : ''}
      <div class="al-chat-bubble-wrap">
        ${isAI ? `<span class="al-chat-label">NAVS AI · Support</span>` : ''}
        <div class="al-chat-bubble">${escHtml(msg.body)}</div>
        <span class="al-chat-time">${msg.time || ''}</span>
      </div>
      ${isMine ? `<div class="al-chat-avatar al-avatar-me">${window.__ALUMNUS_INITIAL__ || 'A'}</div>` : ''}
    `;
    chatMessages.appendChild(div);
  }

  function scrollBottom() {
    chatMessages.scrollTop = chatMessages.scrollHeight;
  }

  /* ── Unread badge ── */
  function clearUnread() {
    unreadCount = 0;
    if (unreadBadge) unreadBadge.style.display = 'none';
  }

  // Poll unread count when chat is closed
  setInterval(() => {
    if (isOpen) return;
    fetch(ROUTES.unread)
      .then(r => r.json())
      .then(d => {
        unreadCount = d.count || 0;
        if (unreadBadge) {
          unreadBadge.textContent = unreadCount > 9 ? '9+' : unreadCount;
          unreadBadge.style.display = unreadCount > 0 ? 'flex' : 'none';
        }
      }).catch(() => {});
  }, 8000);

  /* ── Notification dropdown ── */
  if (notifBtn && notifDropdown) {
    notifBtn.addEventListener('click', e => {
      e.stopPropagation();
      const open = notifDropdown.classList.toggle('open');
      if (open) loadNotifications();
    });
    document.addEventListener('click', () => notifDropdown.classList.remove('open'));
    notifDropdown.addEventListener('click', e => e.stopPropagation());
  }

  function loadNotifications() {
    fetch(ROUTES.unread)
      .then(r => r.json())
      .then(d => {
        const count = d.count || 0;
        if (notifBadge) {
          notifBadge.textContent = count > 9 ? '9+' : count;
          notifBadge.style.display = count > 0 ? 'flex' : 'none';
        }
        const list = document.getElementById('alNotifList');
        if (!list) return;
        if (count === 0) {
          list.innerHTML = `<div class="al-notif-empty"><i class="fa fa-bell-slash"></i><p>No new notifications</p></div>`;
        } else {
          list.innerHTML = `<div class="al-notif-item" onclick="document.getElementById('alChatBtn').click()">
            <i class="fa fa-message al-notif-icon"></i>
            <div><strong>${count} new message${count !== 1 ? 's' : ''}</strong><br><span>from NAVS Admin Support</span></div>
          </div>`;
        }
      });
  }

  /* ── Toast helper ── */
  function showToast(msg, type = 'info') {
    const t = document.createElement('div');
    t.className = `al-toast al-toast-${type}`;
    t.textContent = msg;
    document.body.appendChild(t);
    setTimeout(() => t.classList.add('show'), 10);
    setTimeout(() => { t.classList.remove('show'); setTimeout(() => t.remove(), 350); }, 3200);
  }

  function showChatError(msg) {
    const el = document.createElement('div');
    el.className = 'al-chat-error';
    el.textContent = msg;
    chatMessages.appendChild(el);
    scrollBottom();
    setTimeout(() => el.remove(), 3500);
  }

  function escHtml(s) {
    return String(s)
      .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
      .replace(/\n/g,'<br>');
  }

  function nowTime() {
    return new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
  }

})();