document.addEventListener('turbo:load', function() {
/* ══════════════════════════
   ADMIN CHAT — chat-show page
   Polling every 3 seconds
══════════════════════════ */
let lastMsgId = 0;
const messagesEl = document.getElementById('chatMessages');

// Find the last rendered message ID on page load
document.querySelectorAll('.chat-bubble-wrap[data-id]').forEach(el => {
  lastMsgId = Math.max(lastMsgId, parseInt(el.dataset.id) || 0);
});

function scrollBottom() {
  const el = document.getElementById('chatBottom');
  el?.scrollIntoView({ behavior: 'smooth' });
}
scrollBottom();

/* Append a new bubble */
function appendBubble(msg) {
  const isMine = msg.sender_role === 'admin';
  const wrap   = document.createElement('div');
  wrap.className = `chat-bubble-wrap ${isMine ? 'mine' : 'theirs'}`;
  wrap.dataset.id = msg.id;

  wrap.innerHTML = `
    ${!isMine ? `<div class="chat-bubble-avatar">${ALUMNI_INITIAL}</div>` : ''}
    <div class="chat-bubble">
      <p>${escHtml(msg.body)}</p>
      <span class="chat-bubble-time">${msg.time}</span>
    </div>`;

  const bottom = document.getElementById('chatBottom');
  messagesEl.insertBefore(wrap, bottom);
  lastMsgId = Math.max(lastMsgId, msg.id);
  scrollBottom();
}

function escHtml(str) {
  return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

/* Send message */
async function adminSend() {
  const input = document.getElementById('adminMsgInput');
  const body  = input?.value.trim();
  if (!body) return;

  input.value    = '';
  input.style.height = '';

  try {
    const res = await fetch(SEND_URL, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': CSRF,
      },
      body: JSON.stringify({ body }),
    });
    if (!res.ok) throw new Error('Send failed');
  } catch (e) {
    console.error(e);
  }
}

/* Poll for new messages */
async function poll() {
  try {
    const res  = await fetch(`${POLL_URL}?after=${lastMsgId}`);
    const msgs = await res.json();
    msgs.forEach(appendBubble);
  } catch (e) {
    console.error('Poll error:', e);
  }
}

// Auto-resize textarea
document.getElementById('adminMsgInput')?.addEventListener('input', function () {
  this.style.height = 'auto';
  this.style.height = Math.min(this.scrollHeight, 120) + 'px';
});

// Start polling every 3 seconds
setInterval(poll, 3000);
});