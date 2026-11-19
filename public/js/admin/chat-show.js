(function () {

var SEND_URL       = document.querySelector('meta[name="chat-send-url"]').content;
var POLL_URL       = document.querySelector('meta[name="chat-poll-url"]').content;
var ADMIN_CSRF     = document.querySelector('meta[name="chat-csrf"]').content;
var ME_NAME        = (document.querySelector('meta[name="chat-me"]') || {}).content || '';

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
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

// Same labels as resources/views/admin/partials/chat-message.blade.php
function appendBubble(msg) {
  if (!msg || !msg.id || messagesEl.querySelector('.chat-msg-wrap[data-id="' + msg.id + '"]')) return;

  var type   = msg.sender_type || (msg.sender_role === 'alumnus' ? 'alumnus' : 'person');
  var isMine = type !== 'alumnus';
  var isYou  = type === 'person' && msg.sender_name === ME_NAME;
  var label  = type === 'alumnus' ? msg.sender_name
             : type === 'ai'      ? 'NAVS AI · auto-reply'
             : type === 'system'  ? 'Automatic notice'
             : (isYou ? 'You' : msg.sender_name);
  var icon   = type === 'ai' ? 'fa-robot' : (type === 'system' ? 'fa-bell' : null);
  var initial = String(msg.sender_name || '?').charAt(0).toUpperCase();

  var wrap = document.createElement('div');
  wrap.className  = 'chat-msg-wrap ' + (isMine ? 'mine' : 'theirs') + ' chat-from-' + type;
  wrap.dataset.id = msg.id;

  var attachHtml = msg.attachment_url
    ? '<a href="' + escHtml(msg.attachment_url) + '" target="_blank" rel="noopener noreferrer" class="chat-msg-attachment">' +
        '<i class="fa fa-file-arrow-down"></i><span>' + escHtml(msg.attachment_name || 'Attachment') + '</span></a>'
    : '';

  var bodyHtml = '';
  if (msg.body) {
    bodyHtml = msg.yearbook_url
      ? '<a href="' + escHtml(msg.yearbook_url) + '" target="_blank" rel="noopener noreferrer" class="chat-yb-bubble">' +
          '<i class="fa fa-book-open yb-icon"></i>' +
          '<span>' + escHtml(msg.body) + '<br><small style="font-weight:400;opacity:.8;">Click to Download</small></span>' +
          '<i class="fa fa-download yb-dl"></i></a>'
      : '<div class="chat-msg-bubble">' + escHtml(msg.body) + '</div>';
  }

  wrap.innerHTML =
    '<div class="chat-msg-avatar">' + (icon ? '<i class="fa ' + icon + '"></i>' : escHtml(initial)) + '</div>' +
    '<div class="chat-msg-content">' +
      (icon ? '<div class="chat-ai-badge"><i class="fa ' + icon + '"></i> ' + escHtml(label) + '</div>'
            : '<span class="chat-msg-sender">' + escHtml(label) + '</span>') +
      attachHtml + bodyHtml +
      '<span class="chat-msg-time">' + escHtml(msg.time || '') + '</span>' +
    '</div>';

  messagesEl.insertBefore(wrap, document.getElementById('chatBottom'));
  lastMsgId = Math.max(lastMsgId, parseInt(msg.id) || 0);
  scrollBottom();

  if (type === 'person') markAiPaused();
}

// A real reply pauses the AI for this conversation (see ChatController).
function markAiPaused() {
  var bar = document.getElementById('chatAiState');
  if (!bar || bar.classList.contains('paused')) return;
  bar.classList.add('paused');
  bar.querySelector('span').innerHTML = '<strong>AI auto-reply is paused</strong> because you replied in the last 15 minutes. It answers again when you stop replying.';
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

    var res;
    if (attachedFile) {
      // Show upload progress for attachments (fetch cannot report it).
      var nameEl = document.getElementById('attachName');
      var label  = nameEl ? nameEl.textContent : '';
      try {
        res = await new Promise(function (resolve, reject) {
          var xhr = new XMLHttpRequest();
          xhr.open('POST', SEND_URL);
          xhr.setRequestHeader('Accept', 'application/json');
          xhr.upload.onprogress = function (e) {
            if (e.lengthComputable && nameEl) {
              var pct = Math.round(e.loaded / e.total * 100);
              nameEl.textContent = pct < 100 ? 'Uploading… ' + pct + '%' : 'Sending…';
            }
          };
          xhr.onload = function () { resolve({ ok: xhr.status >= 200 && xhr.status < 300, status: xhr.status, json: function () { return Promise.resolve(JSON.parse(xhr.responseText || '{}')); } }); };
          xhr.onerror = function () { reject(new Error('network')); };
          xhr.timeout = 180000;
          xhr.ontimeout = function () { reject(new Error('timeout')); };
          xhr.send(formData);
        });
      } finally {
        if (nameEl) nameEl.textContent = label;
      }
    } else {
      res = await fetch(SEND_URL, { method: 'POST', headers: { 'Accept': 'application/json' }, body: formData });
    }
    var data = await res.json().catch(function () { return {}; });
    if (!res.ok || data.error) {
      window.adminNotice(window.requestErrorMessage(res, data, 'The message could not be sent. Please try again.'), 'error');
      return;
    }

    if (input)  { input.value = ''; input.style.height = ''; }
    window.removeAttach();

    appendBubble(data);
  } catch (e) {
    window.adminNotice('The message could not be sent. Check your connection and try again.', 'error');
  } finally {
    if (btn) btn.disabled = false;
  }
};

window.sendYearbook = async function () {
  var select = document.getElementById('ybSelect');
  var ybId   = select?.value;
  if (!ybId) { window.adminNotice('Choose a yearbook from the list first.', 'info'); select?.focus(); return; }

  try {
    var res  = await fetch(SEND_URL, {
      method:  'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': ADMIN_CSRF },
      body:    JSON.stringify({ yearbook_id: ybId }),
    });
    var data = await res.json().catch(function () { return {}; });
    if (!res.ok || data.error) {
      window.adminNotice(window.requestErrorMessage(res, data, 'The yearbook could not be sent. Please try again.'), 'error');
      return;
    }

    appendBubble(data);
    window.toggleYbBar();
    if (select) select.value = '';
    window.adminNotice('Yearbook sent.', 'success');
  } catch (e) {
    window.adminNotice('The yearbook could not be sent. Check your connection and try again.', 'error');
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
    if (!document.body.contains(messagesEl)) return stopPoll();
    var res  = await fetch(POLL_URL + '?after=' + lastMsgId, { headers: { 'Accept': 'application/json' } });
    var msgs = await res.json();
    msgs.forEach(appendBubble);
  } catch (e) {
    console.error('Poll error:', e);
  }
}

function stopPoll() {
  if (window.__CHAT_SHOW_POLL_INTERVAL__) clearInterval(window.__CHAT_SHOW_POLL_INTERVAL__);
  window.__CHAT_SHOW_POLL_INTERVAL__ = null;
}

stopPoll();
window.__CHAT_SHOW_POLL_INTERVAL__ = setInterval(poll, 3000);
document.addEventListener('turbo:before-render', stopPoll, { once: true });

})();