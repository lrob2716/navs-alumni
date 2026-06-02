@extends('layouts.admin')

@section('title', 'Chat – ' . $alumni->name)
@section('page-title', 'Messages')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/chat.css') }}">
<style>
.chat-full-wrap {
  display: grid;
  grid-template-columns: 300px 1fr;
  height: calc(100vh - var(--topbar-h, 68px));
  margin: -32px;
  overflow: hidden;
  background: var(--bg);
}

.chat-full-sidebar {
  background: var(--surface2);
  border-right: 1.5px solid var(--border);
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.chat-full-sidebar-hd {
  padding: 16px 14px;
  border-bottom: 1.5px solid var(--border);
  display: flex;
  align-items: center;
  gap: 10px;
  flex-shrink: 0;
  background: var(--surface);
}
.chat-full-sidebar-hd a {
  width: 32px; height: 32px;
  border-radius: 8px;
  background: var(--surface2);
  border: 1.5px solid var(--border);
  display: grid; place-items: center;
  color: var(--muted); font-size: 13px;
  text-decoration: none; transition: all .2s; flex-shrink: 0;
}
.chat-full-sidebar-hd a:hover { background: var(--primary); color: #fff; border-color: var(--primary); }
.chat-full-sidebar-title { font-size: 14px; font-weight: 700; color: var(--text); }
.chat-full-list { flex: 1; overflow-y: auto; padding: 8px; }

.chat-full-item {
  display: flex; align-items: center; gap: 10px;
  padding: 10px; border-radius: 10px; cursor: pointer;
  text-decoration: none; transition: background .18s;
  margin-bottom: 2px; border: 1.5px solid transparent;
}
.chat-full-item:hover  { background: rgba(155,28,28,.05); }
.chat-full-item.active { background: rgba(155,28,28,.08); border-color: rgba(155,28,28,.20); }

.chat-full-avatar {
  width: 36px; height: 36px; border-radius: 50%; flex-shrink: 0;
  background: linear-gradient(135deg, var(--primary), #e53e3e);
  display: grid; place-items: center; font-size: 13px; font-weight: 700; color: #fff;
}
.chat-full-name    { font-size: 13px; font-weight: 600; color: var(--text); }
.chat-full-preview { font-size: 11px; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; width: 160px; }

.chat-full-main { display: flex; flex-direction: column; background: var(--surface); overflow: hidden; }

.chat-full-header {
  padding: 14px 24px;
  border-bottom: 1.5px solid var(--border);
  display: flex; align-items: center; gap: 14px;
  background: var(--surface); flex-shrink: 0;
  box-shadow: 0 1px 4px rgba(0,0,0,.04);
}
.chat-full-hd-avatar {
  width: 40px; height: 40px; border-radius: 50%;
  background: linear-gradient(135deg, var(--primary), #e53e3e);
  display: grid; place-items: center; font-size: 16px; font-weight: 700; color: #fff; flex-shrink: 0;
}
.chat-full-hd-name { font-size: 15px; font-weight: 700; color: var(--text); }
.chat-full-hd-meta { font-size: 12px; color: var(--muted); margin-top: 1px; }
.chat-full-hd-actions { margin-left: auto; display: flex; gap: 8px; }

.chat-hd-btn {
  display: inline-flex; align-items: center; gap: 6px;
  padding: 7px 14px; border-radius: 8px; font-size: 12px; font-weight: 700;
  font-family: inherit; border: none; cursor: pointer; transition: all .2s;
}
.chat-hd-btn-toggle-open   { background: rgba(22,163,74,.10); color: #15803d; border: 1px solid rgba(22,163,74,.25); }
.chat-hd-btn-toggle-closed { background: rgba(107,114,128,.10); color: var(--muted); border: 1px solid var(--border); }
.chat-hd-btn-toggle-open:hover   { background: #16a34a; color: #fff; }
.chat-hd-btn-toggle-closed:hover { background: var(--primary); color: #fff; }

.chat-full-messages {
  flex: 1; overflow-y: auto; padding: 24px;
  display: flex; flex-direction: column; gap: 4px;
  background: var(--surface2);
}

.chat-date-divider {
  text-align: center; font-size: 11px; font-weight: 600;
  color: var(--muted); margin: 14px 0 8px; position: relative;
}
.chat-date-divider::before, .chat-date-divider::after {
  content: ''; position: absolute; top: 50%; width: 38%; height: 1px; background: var(--border);
}
.chat-date-divider::before { left: 0; }
.chat-date-divider::after  { right: 0; }

.chat-msg-wrap {
  display: flex; align-items: flex-end; gap: 8px;
  max-width: 72%; margin-bottom: 6px;
}
.chat-msg-wrap.mine   { align-self: flex-end; flex-direction: row-reverse; }
.chat-msg-wrap.theirs { align-self: flex-start; }

.chat-msg-avatar {
  width: 28px; height: 28px; border-radius: 50%; flex-shrink: 0;
  background: linear-gradient(135deg, var(--primary), #e53e3e);
  display: grid; place-items: center; font-size: 11px; font-weight: 700; color: #fff;
}
.chat-msg-content  { display: flex; flex-direction: column; }
.chat-msg-sender   { font-size: 11px; font-weight: 600; color: var(--muted); margin-bottom: 3px; }
.chat-ai-badge     { font-size: 10px; font-weight: 700; color: var(--primary); margin-bottom: 3px; }

.chat-msg-bubble {
  padding: 10px 14px; border-radius: 18px;
  font-size: 13.5px; line-height: 1.55; max-width: 100%; word-break: break-word;
}
.chat-msg-wrap.mine   .chat-msg-bubble { background: var(--primary); color: #fff; border-bottom-right-radius: 4px; }
.chat-msg-wrap.theirs .chat-msg-bubble { background: var(--surface); color: var(--text); border-bottom-left-radius: 4px; border: 1.5px solid var(--border); }
.chat-msg-time { font-size: 10px; color: var(--muted); margin-top: 3px; padding: 0 4px; }
.chat-msg-wrap.mine .chat-msg-time { text-align: right; }

/* Attachment bubble */
.chat-msg-attachment {
  display: inline-flex; align-items: center; gap: 8px;
  padding: 8px 12px; border-radius: 10px; margin-top: 4px;
  background: rgba(155,28,28,.08); border: 1px solid rgba(155,28,28,.18);
  font-size: 12px; color: var(--primary); font-weight: 600;
  text-decoration: none; max-width: 240px;
}
.chat-msg-attachment i    { font-size: 16px; flex-shrink: 0; }
.chat-msg-attachment span { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

/* Yearbook download bubble */
.chat-yb-bubble {
  display: inline-flex; align-items: center; gap: 10px;
  padding: 10px 14px; border-radius: 14px; margin-top: 4px;
  background: rgba(155,28,28,.08); border: 1.5px solid rgba(155,28,28,.25);
  font-size: 13px; color: var(--primary); font-weight: 600;
  text-decoration: none; max-width: 300px; transition: background .18s;
}
.chat-yb-bubble:hover { background: rgba(155,28,28,.16); }
.chat-yb-bubble .yb-icon { font-size: 20px; flex-shrink: 0; }
.chat-yb-bubble .yb-dl   { margin-left: auto; font-size: 14px; flex-shrink: 0; opacity: .7; }

/* Attachment preview row */
.chat-attach-preview {
  display: none; align-items: center; gap: 8px;
  padding: 7px 12px; border-radius: 8px; margin-bottom: 8px;
  background: rgba(155,28,28,.06); border: 1px solid rgba(155,28,28,.18);
  font-size: 12px; color: var(--text); font-weight: 500;
}
.chat-attach-preview.show { display: flex; }
.chat-attach-remove {
  margin-left: auto; background: none; border: none;
  color: var(--muted); cursor: pointer; font-size: 13px; padding: 2px 4px;
}
.chat-attach-remove:hover { color: var(--primary); }

/* Input Area */
.chat-full-input {
  padding: 14px 20px;
  border-top: 1.5px solid var(--border);
  background: var(--surface);
  flex-shrink: 0;
}

.chat-input-row {
  display: flex; align-items: flex-end; gap: 10px;
}
.chat-input-wrap {
  flex: 1; display: flex; align-items: flex-end; gap: 8px;
  background: var(--surface2); border: 1.5px solid var(--border);
  border-radius: 14px; padding: 8px 10px;
  transition: border-color .2s, box-shadow .2s;
}
.chat-input-wrap:focus-within {
  border-color: rgba(155,28,28,.40);
  box-shadow: 0 0 0 3px rgba(155,28,28,.07);
}
.chat-input-wrap textarea {
  flex: 1; border: none; outline: none; background: transparent;
  font-size: 13.5px; font-family: inherit; color: var(--text);
  resize: none; max-height: 120px; min-height: 22px; line-height: 1.5;
}
.chat-input-wrap textarea::placeholder { color: var(--muted); }

.chat-icon-btn {
  width: 32px; height: 32px; border-radius: 8px; flex-shrink: 0;
  background: transparent; border: 1.5px solid var(--border);
  color: var(--muted); cursor: pointer; display: grid; place-items: center;
  font-size: 14px; transition: all .18s;
}
.chat-icon-btn:hover { background: rgba(155,28,28,.08); color: var(--primary); border-color: rgba(155,28,28,.25); }

.chat-send-btn {
  width: 42px; height: 42px; border-radius: 12px; flex-shrink: 0;
  background: var(--primary); color: #fff; border: none; cursor: pointer;
  display: grid; place-items: center; font-size: 16px;
  box-shadow: 0 4px 14px rgba(155,28,28,.30);
  transition: background .18s, transform .15s;
}
.chat-send-btn:hover    { background: #c41e1e; }
.chat-send-btn:active   { transform: scale(.95); }
.chat-send-btn:disabled { opacity: .6; cursor: not-allowed; }

.chat-input-hint { font-size: 11px; color: var(--muted); margin-top: 6px; text-align: center; }

.chat-closed-bar {
  padding: 16px; text-align: center; font-size: 13px;
  color: var(--muted); font-weight: 500;
  border-top: 1px solid var(--border);
  display: flex; align-items: center; justify-content: center; gap: 8px; flex-shrink: 0;
}

html.dark .chat-full-sidebar    { background: var(--surface2); }
html.dark .chat-full-sidebar-hd { background: var(--surface); }
html.dark .chat-full-main       { background: var(--surface); }
html.dark .chat-full-header     { background: var(--surface); border-bottom-color: var(--border); }
html.dark .chat-full-messages   { background: var(--surface2); }
html.dark .chat-msg-wrap.theirs .chat-msg-bubble { background: var(--surface3); border-color: var(--border); }
html.dark .chat-full-input      { background: var(--surface); border-top-color: var(--border); }
html.dark .chat-input-wrap      { background: var(--surface3); border-color: var(--border); }

@media (max-width: 768px) {
  .chat-full-wrap    { grid-template-columns: 1fr; }
  .chat-full-sidebar { display: none; }
}
</style>
@endpush

@section('content')

<div class="chat-full-wrap">

  {{-- Sidebar --}}
  <div class="chat-full-sidebar">
    <div class="chat-full-sidebar-hd">
      <a href="{{ route('admin.chat.index') }}" title="Back">
        <i class="fa fa-arrow-left"></i>
      </a>
      <span class="chat-full-sidebar-title">Conversations</span>
    </div>
    <div class="chat-full-list">
      <div style="padding:20px 12px;text-align:center;color:var(--muted);font-size:12px;">
        <a href="{{ route('admin.chat.index') }}" style="color:var(--primary);font-weight:600;text-decoration:none;">
          <i class="fa fa-list"></i> View all conversations
        </a>
      </div>
      <div class="chat-full-item active">
        <div class="chat-full-avatar">{{ strtoupper(substr($alumni->name, 0, 1)) }}</div>
        <div>
          <div class="chat-full-name">{{ $alumni->name }}</div>
          <div class="chat-full-preview">{{ $alumni->strand }} · {{ $alumni->year_graduated }}</div>
        </div>
      </div>
    </div>
  </div>

  {{-- Main --}}
  <div class="chat-full-main">

    {{-- Header --}}
    <div class="chat-full-header">
      <div class="chat-full-hd-avatar">{{ strtoupper(substr($alumni->name, 0, 1)) }}</div>
      <div>
        <div class="chat-full-hd-name">{{ $alumni->name }}</div>
        <div class="chat-full-hd-meta">
          {{ $alumni->strand }} · Class of {{ $alumni->year_graduated }} · {{ $alumni->email }}
        </div>
      </div>
      <div class="chat-full-hd-actions">
        <form method="POST" action="{{ route('admin.chat.toggle', $conversation->id) }}">
          @csrf @method('PATCH')
          <button type="submit"
            class="chat-hd-btn {{ $conversation->status === 'open' ? 'chat-hd-btn-toggle-open' : 'chat-hd-btn-toggle-closed' }}">
            @if($conversation->status === 'open')
              <i class="fa fa-lock"></i> Close Chat
            @else
              <i class="fa fa-lock-open"></i> Reopen
            @endif
          </button>
        </form>
      </div>
    </div>

    {{-- Messages --}}
    <div class="chat-full-messages" id="chatMessages">
      @php $lastDate = null; @endphp
      @foreach($messages as $msg)
        @php $msgDate = $msg->created_at->format('M d, Y'); @endphp
        @if($msgDate !== $lastDate)
          <div class="chat-date-divider">{{ $msgDate }}</div>
          @php $lastDate = $msgDate; @endphp
        @endif

        <div class="chat-msg-wrap {{ $msg->sender_role === 'admin' ? 'mine' : 'theirs' }}"
             data-id="{{ $msg->id }}">
          <div class="chat-msg-avatar">
            {{ $msg->sender_role === 'admin' ? 'A' : strtoupper(substr($alumni->name, 0, 1)) }}
          </div>
          <div class="chat-msg-content">
            @if($msg->sender_role === 'admin')
              <div class="chat-ai-badge"><i class="fa fa-robot"></i> NAVS AI · Admin</div>
            @else
              <span class="chat-msg-sender">{{ $alumni->name }}</span>
            @endif

            @if($msg->attachment_path)
              <a href="{{ asset('storage/' . $msg->attachment_path) }}"
                 target="_blank" class="chat-msg-attachment">
                <i class="fa fa-file-arrow-down"></i>
                <span>{{ $msg->attachment_name ?? 'Attachment' }}</span>
              </a>
            @endif

            @if($msg->body)
              @php
                preg_match('/^📚 Yearbook sent: (.+)$/', $msg->body, $ybMatch);
                $ybTitle = $ybMatch[1] ?? null;
                $ybRecord = $ybTitle
                    ? ($yearbooks->firstWhere('title', $ybTitle) ?? null)
                    : null;
                $ybUrl = $ybRecord ? route('yearbook.download', $ybRecord->id) : null;
              @endphp

              @if($ybTitle && $ybUrl)
                {{-- Yearbook message → clickable download card --}}
                <a href="{{ $ybUrl }}" target="_blank" class="chat-yb-bubble">
                  <i class="fa fa-book-open yb-icon"></i>
                  <span>📚 {{ $ybTitle }}<br><small style="font-weight:400;opacity:.8;">Click to Download</small></span>
                  <i class="fa fa-download yb-dl"></i>
                </a>
              @else
                <div class="chat-msg-bubble">{{ $msg->body }}</div>
              @endif
            @endif

            <span class="chat-msg-time">{{ $msg->created_at->format('h:i A') }}</span>
          </div>
        </div>
      @endforeach
      <div id="chatBottom"></div>
    </div>

    {{-- Input --}}
    @if($conversation->status === 'open')
    <div class="chat-full-input">

      {{-- Yearbook picker (hidden by default) --}}
      <div id="ybBar" style="display:none;align-items:center;gap:8px;padding:8px 12px;
           background:rgba(155,28,28,.05);border:1px solid rgba(155,28,28,.15);
           border-radius:10px;margin-bottom:10px;flex-wrap:wrap;">
        <label style="font-size:12px;font-weight:600;color:var(--text);flex-shrink:0;">
          <i class="fa fa-book"></i> Send Yearbook:
        </label>
        <select id="ybSelect" style="flex:1;min-width:160px;padding:5px 10px;
            border:1.5px solid var(--border);border-radius:8px;
            background:var(--surface);color:var(--text);font-size:12px;font-family:inherit;outline:none;">
          <option value="">— Select yearbook —</option>
          @foreach($yearbooks ?? [] as $yb)
            <option value="{{ $yb->id }}">{{ $yb->title }}</option>
          @endforeach
        </select>
        <button onclick="sendYearbook()"
          style="padding:6px 14px;border-radius:8px;font-size:12px;font-weight:700;
                 background:var(--primary);color:#fff;border:none;cursor:pointer;
                 font-family:inherit;display:flex;align-items:center;gap:6px;">
          <i class="fa fa-paper-plane"></i> Send
        </button>
        <button onclick="toggleYbBar()"
          style="padding:6px 10px;border-radius:8px;font-size:12px;font-weight:600;
                 background:transparent;color:var(--muted);border:1px solid var(--border);
                 cursor:pointer;font-family:inherit;">
          Cancel
        </button>
      </div>

      {{-- Attachment preview --}}
      <div class="chat-attach-preview" id="attachPreview">
        <i class="fa fa-paperclip" style="color:var(--primary)"></i>
        <span id="attachName">file.pdf</span>
        <button class="chat-attach-remove" onclick="removeAttachment()" title="Remove">
          <i class="fa fa-xmark"></i>
        </button>
      </div>

      {{-- Input row --}}
      <div class="chat-input-row">
        <div class="chat-input-wrap">
          <label class="chat-icon-btn" title="Attach file" style="cursor:pointer;">
            <i class="fa fa-paperclip"></i>
            <input type="file" id="attachFile" style="display:none"
                   accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.zip"
                   onchange="handleAttach(this)"/>
          </label>
          <button class="chat-icon-btn" title="Send Yearbook" onclick="toggleYbBar()">
            <i class="fa fa-book"></i>
          </button>
          <textarea id="adminMsgInput"
            placeholder="Reply to {{ $alumni->name }}… (Enter to send)"
            rows="1"
            onkeydown="if(event.key==='Enter'&&!event.shiftKey){event.preventDefault();adminSend();}"></textarea>
        </div>
        <button class="chat-send-btn" id="sendBtn" onclick="adminSend()" title="Send">
          <i class="fa fa-paper-plane"></i>
        </button>
      </div>
      <p class="chat-input-hint">Press Enter to send · Shift+Enter for new line</p>
    </div>

    @else
    <div class="chat-closed-bar">
      <i class="fa fa-lock"></i> This conversation is closed.
      <form method="POST" action="{{ route('admin.chat.toggle', $conversation->id) }}" style="display:inline">
        @csrf @method('PATCH')
        <button type="submit" style="background:none;border:none;color:var(--primary);
          font-weight:700;cursor:pointer;font-size:13px;padding:0;margin-left:6px;">
          Reopen to reply
        </button>
      </form>
    </div>
    @endif

  </div>
</div>

@endsection

@push('scripts')
<script>
(function () {
const CONV_ID        = {{ $conversation->id }};
const SEND_URL       = "{{ route('admin.chat.send', $conversation->id) }}";
const POLL_URL       = "{{ route('admin.chat.poll', $conversation->id) }}";
const ADMIN_CSRF     = "{{ csrf_token() }}";
const ALUMNI_INITIAL = "{{ strtoupper(substr($alumni->name, 0, 1)) }}";
const YEARBOOKS      = @json($yearbooks ?? []);

let lastMsgId    = 0;
let attachedFile = null;
const messagesEl = document.getElementById('chatMessages');

document.querySelectorAll('.chat-msg-wrap[data-id]').forEach(el => {
  lastMsgId = Math.max(lastMsgId, parseInt(el.dataset.id) || 0);
});

function scrollBottom() {
  document.getElementById('chatBottom')?.scrollIntoView({ behavior: 'smooth' });
}
scrollBottom();

function escHtml(s) {
  return String(s)
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

// Detect yearbook message body → returns title string or null
function parseYearbookBody(body) {
  if (!body) return null;
  const m = body.match(/^📚 Yearbook sent: (.+)$/);
  return m ? m[1] : null;
}

function appendBubble(msg) {
  const isMine = msg.sender_role === 'admin';
  const wrap   = document.createElement('div');
  wrap.className  = `chat-msg-wrap ${isMine ? 'mine' : 'theirs'}`;
  wrap.dataset.id = msg.id;

  let attachHtml = '';
  if (msg.attachment_url) {
    attachHtml = `<a href="${escHtml(msg.attachment_url)}" target="_blank" class="chat-msg-attachment">
      <i class="fa fa-file-arrow-down"></i>
      <span>${escHtml(msg.attachment_name || 'Attachment')}</span>
    </a>`;
  }

  let bodyHtml = '';
  if (msg.body) {
    const ybTitle = parseYearbookBody(msg.body);
    if (ybTitle && msg.yearbook_download_url) {
      bodyHtml = `<a href="${escHtml(msg.yearbook_download_url)}" target="_blank" class="chat-yb-bubble">
        <i class="fa fa-book-open yb-icon"></i>
        <span>📚 ${escHtml(ybTitle)}<br><small style="font-weight:400;opacity:.8;">Click to Download</small></span>
        <i class="fa fa-download yb-dl"></i>
      </a>`;
    } else {
      bodyHtml = `<div class="chat-msg-bubble">${escHtml(msg.body)}</div>`;
    }
  }

  wrap.innerHTML = `
    <div class="chat-msg-avatar">${isMine ? 'A' : ALUMNI_INITIAL}</div>
    <div class="chat-msg-content">
      ${isMine
        ? '<div class="chat-ai-badge"><i class="fa fa-robot"></i> NAVS AI · Admin</div>'
        : `<span class="chat-msg-sender">${escHtml(msg.sender_name || '')}</span>`}
      ${attachHtml}
      ${bodyHtml}
      <span class="chat-msg-time">${msg.time}</span>
    </div>`;

  messagesEl.insertBefore(wrap, document.getElementById('chatBottom'));
  lastMsgId = Math.max(lastMsgId, msg.id);
  scrollBottom();
}

window.adminSend = async function () {
  const textarea = document.getElementById('adminMsgInput');
  const btn      = document.getElementById('sendBtn');
  const body     = textarea?.value.trim();

  if (!body && !attachedFile) return;

  textarea.value = '';
  textarea.style.height = '';
  if (btn) btn.disabled = true;

  try {
    if (attachedFile) {
      const fd = new FormData();
      fd.append('body', body || '');
      fd.append('attachment', attachedFile);
      fd.append('_token', ADMIN_CSRF);
      await fetch(SEND_URL, { method: 'POST', body: fd });
      removeAttachment();
    } else {
      await fetch(SEND_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': ADMIN_CSRF },
        body: JSON.stringify({ body }),
      });
    }
  } catch (e) {
    console.error(e);
  } finally {
    if (btn) btn.disabled = false;
    textarea?.focus();
  }
}

// Attachment handling
window.handleAttach = function (input) {
  const file = input.files[0];
  if (!file) return;
  attachedFile = file;
  document.getElementById('attachName').textContent = file.name;
  document.getElementById('attachPreview').classList.add('show');
}

window.removeAttachment = function () {
  attachedFile = null;
  document.getElementById('attachPreview').classList.remove('show');
  document.getElementById('attachFile').value = '';
}

// Yearbook bar toggle
window.toggleYbBar = function () {
  const bar = document.getElementById('ybBar');
  if (!bar) return;
  bar.style.display = bar.style.display === 'flex' ? 'none' : 'flex';
}

// Send yearbook — posts to server then immediately renders a clickable bubble
window.sendYearbook = async function () {
  const select = document.getElementById('ybSelect');
  const ybId   = select?.value;
  if (!ybId) { alert('Please select a yearbook.'); return; }

  const yb    = YEARBOOKS.find(y => y.id == ybId);
  const title = yb?.title || 'Yearbook';

  try {
    const res  = await fetch(SEND_URL, {
      method:  'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
      body:    JSON.stringify({ body: `📚 Yearbook sent: ${title}`, yearbook_id: ybId }),
    });
    const data = await res.json();

    // Render the download bubble immediately
    if (data.id) {
      appendBubble({
        id:                    data.id,
        body:                  data.body,
        sender_role:           data.sender_role,
        sender_name:           data.sender_name || 'Admin',
        time:                  data.time,
        yearbook_download_url: data.yearbook_download_url,
      });
    }

    toggleYbBar();
    select.value = '';
  } catch (e) {
    console.error(e);
    alert('Failed to send yearbook. Please try again.');
  }
}

// Auto-resize textarea
document.getElementById('adminMsgInput')?.addEventListener('input', function () {
  this.style.height = 'auto';
  this.style.height = Math.min(this.scrollHeight, 120) + 'px';
});

// Poll for new messages
async function poll() {
  try {
    const res  = await fetch(`${POLL_URL}?after=${lastMsgId}`);
    const msgs = await res.json();
    msgs.forEach(appendBubble);
  } catch (e) {
    console.error('Poll error:', e);
  }
}

setInterval(poll, 3000);

})(); 
</script>
@endpush