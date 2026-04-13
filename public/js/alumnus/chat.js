/* ══════════════════════════════════════════
   ALUMNUS CHAT — with smart auto-reply
══════════════════════════════════════════ */

const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';

let convId      = null;
let convStatus  = 'open';
let lastMsgId   = 0;
let pollTimer   = null;
let isOpen      = false;
let autoReplied = false; // prevent duplicate auto-replies per session

/* ── Auto-reply messages pool ── */
const AUTO_REPLIES = [
  "Hi there! 👋 Thank you for reaching out. The admin will get back to you shortly.",
  "Hello! We've received your message. Our team will respond as soon as possible. Please check back later!",
  "Thanks for your message! If you're asking about your yearbook, it will be available for download once uploaded by the admin. 📚",
  "Hi! We received your inquiry. For yearbook availability, please check the 'My Yearbooks' tab. The admin will notify you when it's ready!",
  "Hello! Your message has been received. If you have urgent concerns, please contact NAVS directly. We'll reply as soon as we can! 🎓"
];

function getAutoReply(msg) {
  const m = msg.toLowerCase();
  if (m.includes('yearbook') || m.includes('year book'))
    return "📚 Hi! Your yearbook will appear in the 'My Yearbooks' tab once it has been uploaded by the admin. You can also download it from there. We'll make sure it's available soon!";
  if (m.includes('hello') || m.includes('hi') || m.includes('hey'))
    return "👋 Hello! Welcome to NAVS Alumni Support. How can we help you today? Feel free to ask about your yearbook, announcements, or profile.";
  if (m.includes('download'))
    return "📥 To download your yearbook, go to the 'My Yearbooks' tab on your dashboard. Click the Download button next to your batch year. If it's not there yet, the admin hasn't uploaded it yet — we'll let you know!";
  if (m.includes('password') || m.includes('login') || m.includes('account'))
    return "🔐 For account or password issues, please go to the 'Security' tab on your profile page to change your password. If you're locked out, contact the admin directly.";
  if (m.includes('profile') || m.includes('update') || m.includes('edit'))
    return "✏️ You can update your profile anytime! Just go to the 'My Profile' tab on your dashboard and fill in your details, then click Save Changes.";
  if (m.includes('announcement') || m.includes('news') || m.includes('event'))
    return "📢 Check the 'Announcements' tab on your dashboard for the latest news, events, and updates from NAVS!";
  if (m.includes('thank') || m.includes('thanks') || m.includes('salamat'))
    return "😊 You're welcome! If you have any other questions, feel free to ask. Have a great day!";
  // Default random
  return AUTO_REPLIES[Math.floor(Math.random() * AUTO_REPLIES.length)];
}

/* ── Build a bubble HTML ── */
function buildBubble(msg) {
  const isMine = msg.sender_role === 'alumnus';
  return `
    <div class="al-chat-bubble-wrap ${isMine ? 'mine' : 'theirs'}" data-id="${msg.id}">
      ${!isMine ? `<div class="al-chat-bubble-avatar">A</div>` : ''}
      <div class="al-chat-bubble">
        <p>${escHtml(msg.body)}</p>
        <span class="al-chat-bubble-time">${msg.time}</span>
      </div>
    </div>`;
}

function escHtml(s) {
  return String(s)
    .replace(/&/g,'&amp;').replace(/</g,'&lt;')
    .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function scrollBottom() {
  const msgs = document.getElementById('alChatMessages');
  if (msgs) msgs.scrollTop = msgs.scrollHeight;
}

/* ── Load conversation ── */
async function loadChat() {
  try {
    const res  = await fetch('/alumnus/chat/get', {
      headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' }
    });
    const data = await res.json();
    if (data.error) return;

    convId     = data.conversation_id;
    convStatus = data.status;

    const msgs = document.getElementById('alChatMessages');
    if (!msgs) return;

    if (data.messages.length === 0) {
      msgs.innerHTML = `
        <div class="al-chat-empty">
          <i class="fa fa-comments"></i>
          <p>No messages yet.<br>Say hello to the admin!</p>
        </div>`;
    } else {
      msgs.innerHTML = data.messages.map(buildBubble).join('');
      lastMsgId = Math.max(...data.messages.map(m => m.id));
    }

    // Show/hide input based on status
    toggleChatStatus(convStatus);
    scrollBottom();

    // Start polling
    clearInterval(pollTimer);
    pollTimer = setInterval(pollMessages, 4000);

  } catch (e) { console.error('Chat load error:', e); }
}

/* ── Poll for new messages ── */
async function pollMessages() {
  if (!convId) return;
  try {
    const res  = await fetch(`/alumnus/chat/poll?after=${lastMsgId}`, {
      headers: { 'Accept': 'application/json' }
    });
    const msgs = await res.json();
    if (!Array.isArray(msgs)) return;

    const container = document.getElementById('alChatMessages');
    if (!container) return;

    // Remove empty state if present
    const empty = container.querySelector('.al-chat-empty');
    if (empty && msgs.length > 0) empty.remove();

    msgs.forEach(msg => {
      container.insertAdjacentHTML('beforeend', buildBubble(msg));
      lastMsgId = Math.max(lastMsgId, msg.id);
    });

    if (msgs.length > 0) {
      scrollBottom();
      // Update unread badge
      updateUnreadBadge();
    }
  } catch (e) { console.error('Poll error:', e); }
}

/* ── Send message ── */
async function alSend() {
  const input = document.getElementById('alChatInput');
  const body  = input?.value.trim();
  if (!body || convStatus === 'closed') return;

  input.value = '';
  input.style.height = '';

  try {
    const res  = await fetch('/alumnus/chat/send', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': CSRF,
        'Accept': 'application/json'
      },
      body: JSON.stringify({ body })
    });
    const msg = await res.json();
    if (msg.error) { alert(msg.error); return; }

    const container = document.getElementById('alChatMessages');
    const empty     = container?.querySelector('.al-chat-empty');
    if (empty) empty.remove();

    container?.insertAdjacentHTML('beforeend', buildBubble(msg));
    lastMsgId = Math.max(lastMsgId, msg.id);
    scrollBottom();

    // ── Auto-reply after 1.5 seconds if no admin reply ──
    if (!autoReplied) {
      autoReplied = true;
      setTimeout(async () => {
        // Check if admin has already replied
        try {
          const check = await fetch(`/alumnus/chat/poll?after=${lastMsgId}`, {
            headers: { 'Accept': 'application/json' }
          });
          const newMsgs = await check.json();
          const adminReplied = Array.isArray(newMsgs) && newMsgs.some(m => m.sender_role === 'admin');

          if (!adminReplied) {
            // Show typing indicator
            const typing = document.createElement('div');
            typing.id = 'typingIndicator';
            typing.className = 'al-chat-bubble-wrap theirs';
            typing.innerHTML = `
              <div class="al-chat-bubble-avatar">A</div>
              <div class="al-chat-bubble" style="padding:12px 16px;">
                <span style="display:flex;gap:4px;align-items:center">
                  <span style="width:7px;height:7px;background:var(--muted2);border-radius:50%;
                    animation:typingDot .8s infinite;animation-delay:0s"></span>
                  <span style="width:7px;height:7px;background:var(--muted2);border-radius:50%;
                    animation:typingDot .8s infinite;animation-delay:.2s"></span>
                  <span style="width:7px;height:7px;background:var(--muted2);border-radius:50%;
                    animation:typingDot .8s infinite;animation-delay:.4s"></span>
                </span>
              </div>`;
            if (!document.getElementById('typingStyle')) {
              const s = document.createElement('style');
              s.id = 'typingStyle';
              s.textContent = `
                @keyframes typingDot {
                  0%,60%,100% { transform:translateY(0); opacity:.4; }
                  30% { transform:translateY(-6px); opacity:1; }
                }`;
              document.head.appendChild(s);
            }
            container?.appendChild(typing);
            scrollBottom();

            // Show auto-reply after typing animation
            setTimeout(() => {
              typing.remove();
              const autoMsg = {
                id: Date.now(),
                body: getAutoReply(body),
                sender_role: 'admin',
                time: new Date().toLocaleTimeString('en-US', { hour:'2-digit', minute:'2-digit' })
              };
              container?.insertAdjacentHTML('beforeend', buildBubble(autoMsg));
              scrollBottom();
              // Reset so next message can trigger auto-reply again after 30s
              setTimeout(() => { autoReplied = false; }, 30000);
            }, 2000);
          } else {
            // Admin actually replied, show those messages
            newMsgs.forEach(m => {
              container?.insertAdjacentHTML('beforeend', buildBubble(m));
              lastMsgId = Math.max(lastMsgId, m.id);
            });
            scrollBottom();
            autoReplied = false;
          }
        } catch(e) { autoReplied = false; }
      }, 1500);
    }

  } catch (e) { console.error('Send error:', e); }
}

/* ── Toggle chat open/closed status ── */
function toggleChatStatus(status) {
  const inputBar  = document.getElementById('alChatInputBar');
  const closedNote= document.getElementById('alChatClosed');
  if (status === 'closed') {
    if (inputBar)   inputBar.style.display   = 'none';
    if (closedNote) closedNote.style.display = 'block';
  } else {
    if (inputBar)   inputBar.style.display   = '';
    if (closedNote) closedNote.style.display = 'none';
  }
}

/* ── Update unread badge ── */
async function updateUnreadBadge() {
  try {
    const res  = await fetch('/alumnus/chat/unread', { headers: { 'Accept': 'application/json' } });
    const data = await res.json();
    const badge = document.getElementById('alChatBadge');
    if (!badge) return;
    if (data.count > 0) {
      badge.textContent    = data.count;
      badge.style.display  = 'grid';
    } else {
      badge.style.display  = 'none';
    }
  } catch(e) {}
}

/* ── FAB toggle ── */
function initChatFab() {
  const fab   = document.getElementById('chatFab');
  const panel = document.getElementById('alChatPanel');
  const close = document.getElementById('alChatClose');

  if (!fab || !panel) return;

  fab.addEventListener('click', () => {
    isOpen = !isOpen;
    panel.classList.toggle('open', isOpen);
    if (isOpen && !convId) loadChat();
    if (isOpen) {
      const badge = document.getElementById('alChatBadge');
      if (badge) badge.style.display = 'none';
    }
  });

  if (close) {
    close.addEventListener('click', () => {
      isOpen = false;
      panel.classList.remove('open');
    });
  }

  // Auto-resize textarea
  document.getElementById('alChatInput')?.addEventListener('input', function() {
    this.style.height = 'auto';
    this.style.height = Math.min(this.scrollHeight, 90) + 'px';
  });

  // Send on Enter (Shift+Enter = newline)
  document.getElementById('alChatInput')?.addEventListener('keydown', function(e) {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      alSend();
    }
  });

  // Check unread badge on load
  updateUnreadBadge();
  setInterval(updateUnreadBadge, 15000);
}

/* ── Init ── */
document.addEventListener('DOMContentLoaded', initChatFab);