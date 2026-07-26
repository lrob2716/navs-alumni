(function () {

var SEND_URL       = document.querySelector('meta[name="chat-send-url"]').content;
var POLL_URL       = document.querySelector('meta[name="chat-poll-url"]').content;
var ADMIN_CSRF     = document.querySelector('meta[name="chat-csrf"]').content;
var ALUMNI_INITIAL = document.querySelector('meta[name="chat-initial"]').content;
var YEARBOOKS      = JSON.parse(document.querySelector('meta[name="chat-yearbooks"]').content || '[]');

var lastMsgId    = 0;
var attachedFile = null;
var messagesEl   = document.getElementById('chatMessages');

document.querySelectorAll('.chat-msg-wrap[data-id]').forEach(function (el) {
  lastMsgId = Math.max(lastMsgId, parseInt(el.dataset.id) || 0);
});

function scrollBottom() {
  document.getElementById('chatBottom')?.scrollIntoView({ behavior: 'smooth' });
}
scrollBottom();

function escHtml(s) {
  return String(s)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;');
}

function parseYearbookBody(body) {
  if (!body) return null;
  var m = body.match(/^📚 Yearbook sent: (.+)$/);
  return m ? m[1] : null;
}

function appendBubble(msg) {
  var isMine = msg.sender_role === 'admin';
  var wrap   = document.createElement('div');
  wrap.className  = 'chat-msg-wrap ' + (isMine ? 'mine' : 'theirs');
  wrap.dataset.id = msg.id;

  var attachHtml = '';
  if (msg.attachment_url) {
    attachHtml = '<a href="' + escHtml(msg.attachment_url) + '" target="_blank" class="chat-msg-attachment">' +
      '<i class="fa fa-file-arrow-down"></i>' +
      '<span>' + escHtml(msg.attachment_name || 'Attachment') + '</span>' +
      '</a>';
  }

  var bodyHtml = '';
  if (msg.body) {
    var ybTitle = parseYearbookBody(msg.body);
    if (ybTitle && msg.yearbook_download_url) {
      bodyHtml = '<a href="' + escHtml(msg.yearbook_download_url) + '" target="_blank" class="chat-yb-bubble">' +
        '<i class="fa fa-book-open yb-icon"></i>' +
        '<span>📚 ' + escHtml(ybTitle) + '<br><small style="font-weight:400;opacity:.8;">Click to Download</small></span>' +
        '<i class="fa fa-download yb-dl"></i>' +
        '</a>';
    } else {
      bodyHtml = '<div class="chat-msg-bubble">' + escHtml(msg.body) + '</div>';
    }
  }

  wrap.innerHTML =
    '<div class="chat-msg-avatar">' + (isMine ? 'A' : ALUMNI_INITIAL) + '</div>' +
    '<div class="chat-msg-content">' +
      (isMine
        ? '<div class="chat-ai-badge"><i class="fa fa-robot"></i> NAVS AI · Admin</div>'
        : '<span class="chat-msg-sender">' + ALUMNI_INITIAL + '</span>') +
      attachHtml +
      bodyHtml +
      '<span class="chat-msg-time">' + (msg.time || '') + '</span>' +
    '</div>';

  var bottom = document.getElementById('chatBottom');
  messagesEl.insertBefore(wrap, bottom);
  lastMsgId = Math.max(lastMsgId, parseInt(msg.id) || 0);
  scrollBottom();
}

window.toggleYbBar = function () {
  var bar = document.getElementById('ybBar');
  if (!bar) return;
  bar.style.display = bar.style.display === 'none' ? 'flex' : 'none';
};

window.onAttachSelected = function (input) {
  if (!input.files || !input.files[0]) return;
  attachedFile = input.files[0];
  var preview  = document.getElementById('attachPreview');
  var nameEl   = document.getElementById('attachName');
  if (preview) preview.classList.add('show');
  if (nameEl)  nameEl.textContent = attachedFile.name;
};

window.removeAttach = function () {
  attachedFile = null;
  var input   = document.getElementById('attachInput');
  var preview = document.getElementById('attachPreview');
  if (input)   input.value = '';
  if (preview) preview.classList.remove('show');
};

window.sendMessage = async function () {
  var input  = document.getElementById('adminMsgInput');
  var btn    = document.getElementById('sendBtn');
  var body   = input?.value.trim();
  if (!body && !attachedFile) return;
  if (btn) btn.disabled = true;

  try {
    var formData = new FormData();
    if (body)         formData.append('body', body);
    if (attachedFile) formData.append('attachment', attachedFile);
    formData.append('_token', ADMIN_CSRF);

    var res  = await fetch(SEND_URL, { method: 'POST', body: formData });
    var data = await res.json();

    if (input)  { input.value = ''; input.style.height = ''; }
    window.removeAttach();

    if (data.id) appendBubble(data);
  } catch (e) {
    console.error(e);
  } finally {
    if (btn) btn.disabled = false;
  }
};

window.sendYearbook = async function () {
  var select = document.getElementById('ybSelect');
  var ybId   = select?.value;
  if (!ybId) { alert('Please select a yearbook.'); return; }

  var yb    = YEARBOOKS.find(function (y) { return y.id == ybId; });
  var title = yb?.title || 'Yearbook';

  try {
    var res  = await fetch(SEND_URL, {
      method:  'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': ADMIN_CSRF },
      body:    JSON.stringify({ body: '📚 Yearbook sent: ' + title, yearbook_id: ybId }),
    });
    var data = await res.json();

    if (data.id) appendBubble(data);
    window.toggleYbBar();
    if (select) select.value = '';
  } catch (e) {
    console.error(e);
    alert('Failed to send yearbook. Please try again.');
  }
};

document.getElementById('adminMsgInput')?.addEventListener('keydown', function (e) {
  if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); window.sendMessage(); }
});

document.getElementById('adminMsgInput')?.addEventListener('input', function () {
  this.style.height = 'auto';
  this.style.height = Math.min(this.scrollHeight, 120) + 'px';
});

async function poll() {
  try {
    var res  = await fetch(POLL_URL + '?after=' + lastMsgId);
    var msgs = await res.json();
    msgs.forEach(appendBubble);
  } catch (e) {
    console.error('Poll error:', e);
  }
}

if (window.__CHAT_SHOW_POLL_INTERVAL__) clearInterval(window.__CHAT_SHOW_POLL_INTERVAL__);
window.__CHAT_SHOW_POLL_INTERVAL__ = setInterval(poll, 3000);

})();