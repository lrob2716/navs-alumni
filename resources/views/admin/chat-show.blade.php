@extends('layouts.admin')

@section('title', 'Chat – ' . $alumni->name)
@section('page-title', 'Messages')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/chat.css') }}">
<style>
/* ── Full-screen chat layout ── */
.chat-full-wrap {
  display: grid;
  grid-template-columns: 300px 1fr;
  height: calc(100vh - 64px);
  margin: -32px;
  overflow: hidden;
}

/* Left sidebar */
.chat-full-sidebar {
  background: #f9fafb;
  border-right: 1px solid var(--border);
  display: flex; flex-direction: column; overflow: hidden;
}
.chat-full-sidebar-hd {
  padding: 16px 14px;
  border-bottom: 1px solid var(--border);
  display: flex; align-items: center; gap: 10px;
  flex-shrink: 0;
}
.chat-full-sidebar-hd a {
  width: 32px; height: 32px; border-radius: 8px;
  background: var(--surface); border: 1px solid var(--border);
  display: grid; place-items: center;
  color: var(--muted); font-size: 13px;
  text-decoration: none; transition: all .2s;
}
.chat-full-sidebar-hd a:hover { background: var(--primary); color: #fff; border-color: var(--primary); }
.chat-full-sidebar-title { font-size: 14px; font-weight: 700; color: var(--text); }
.chat-full-list { flex: 1; overflow-y: auto; padding: 8px; }
.chat-full-item {
  display: flex; align-items: center; gap: 10px;
  padding: 10px 10px; border-radius: 10px;
  cursor: pointer; text-decoration: none;
  transition: background .2s; margin-bottom: 2px;
  border: 1.5px solid transparent;
}
.chat-full-item:hover { background: rgba(155,28,28,.05); }
.chat-full-item.active {
  background: rgba(155,28,28,.08);
  border-color: rgba(155,28,28,.20);
}
.chat-full-avatar {
  width: 36px; height: 36px; border-radius: 50%; flex-shrink: 0;
  background: linear-gradient(135deg, var(--primary), #e53e3e);
  display: grid; place-items: center;
  font-size: 13px; font-weight: 700; color: #fff;
}
.chat-full-name    { font-size: 13px; font-weight: 600; color: var(--text); }
.chat-full-preview { font-size: 11px; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; width: 160px; }

/* Right: main chat area */
.chat-full-main {
  display: flex; flex-direction: column;
  background: var(--surface); overflow: hidden;
}

/* Chat header */
.chat-full-header {
  padding: 14px 24px;
  border-bottom: 1px solid var(--border);
  display: flex; align-items: center; gap: 14px;
  background: var(--surface); flex-shrink: 0;
  box-shadow: 0 1px 4px rgba(0,0,0,.04);
}
.chat-full-hd-avatar {
  width: 40px; height: 40px; border-radius: 50%;
  background: linear-gradient(135deg, var(--primary), #e53e3e);
  display: grid; place-items: center;
  font-size: 16px; font-weight: 700; color: #fff; flex-shrink: 0;
}
.chat-full-hd-name  { font-size: 15px; font-weight: 700; color: var(--text); }
.chat-full-hd-meta  { font-size: 12px; color: var(--muted); margin-top: 1px; }
.chat-full-hd-actions { margin-left: auto; display: flex; gap: 8px; }
.chat-hd-btn {
  display: inline-flex; align-items: center; gap: 6px;
  padding: 7px 14px; border-radius: 8px;
  font-size: 12px; font-weight: 700; font-family: inherit;
  border: none; cursor: pointer; transition: all .2s;
}
.chat-hd-btn-toggle-open   { background: rgba(22,163,74,.10); color: #15803d; border: 1px solid rgba(22,163,74,.25); }
.chat-hd-btn-toggle-closed { background: rgba(107,114,128,.10); color: var(--muted); border: 1px solid var(--border); }
.chat-hd-btn-toggle-open:hover   { background: #16a34a; color: #fff; }
.chat-hd-btn-toggle-closed:hover { background: var(--primary); color: #fff; }

/* Messages area */
.chat-full-messages {
  flex: 1; overflow-y: auto; padding: 24px;
  display: flex; flex-direction: column; gap: 20px;
  scroll-behavior: smooth;
}

/* Date divider */
.chat-date-divider {
  display: flex; align-items: center; gap: 12px;
  color: var(--muted); font-size: 12px; font-weight: 600;
}
.chat-date-divider::before,
.chat-date-divider::after {
  content: ''; flex: 1;
  height: 1px; background: var(--border);
}

/* Message bubbles */
.chat-msg-wrap {
  display: flex; gap: 12px; max-width: 75%;
}
.chat-msg-wrap.mine {
  align-self: flex-end; flex-direction: row-reverse;
}
.chat-msg-wrap.theirs { align-self: flex-start; }

.chat-msg-avatar {
  width: 34px; height: 34px; border-radius: 50%; flex-shrink: 0;
  display: grid; place-items: center;
  font-size: 13px; font-weight: 700;
}
.chat-msg-wrap.mine .chat-msg-avatar {
  background: linear-gradient(135deg, #374151, #1f2937);
  color: #fff;
}
.chat-msg-wrap.theirs .chat-msg-avatar {
  background: linear-gradient(135deg, var(--primary), #e53e3e);
  color: #fff;
}

.chat-msg-content { display: flex; flex-direction: column; gap: 4px; }
.chat-msg-wrap.mine .chat-msg-content { align-items: flex-end; }

.chat-msg-sender { font-size: 11px; font-weight: 700; color: var(--muted); padding: 0 4px; }

.chat-msg-bubble {
  padding: 12px 16px; border-radius: 18px;
  font-size: 14px; line-height: 1.6; max-width: 100%;
  word-break: break-word;
}
.chat-msg-wrap.theirs .chat-msg-bubble {
  background: #f3f4f6; color: var(--text);
  border-bottom-left-radius: 4px;
}
.chat-msg-wrap.mine .chat-msg-bubble {
  background: var(--primary); color: #fff;
  border-bottom-right-radius: 4px;
}
.chat-msg-time { font-size: 10px; color: var(--muted); padding: 0 4px; }

/* AI badge */
.chat-ai-badge {
  display: inline-flex; align-items: center; gap: 4px;
  font-size: 10px; font-weight: 700;
  background: rgba(124,58,237,.10); color: #7c3aed;
  border: 1px solid rgba(124,58,237,.20);
  padding: 2px 8px; border-radius: 20px;
  margin-bottom: 4px;
}

/* Input area */
.chat-full-input-area {
  padding: 16px 24px;
  border-top: 1px solid var(--border);
  background: var(--surface); flex-shrink: 0;
}
.chat-full-input-wrap {
  display: flex; align-items: flex-end; gap: 10px;
  background: #f9fafb; border: 1.5px solid var(--border);
  border-radius: 16px; padding: 10px 14px;
  transition: border-color .2s, box-shadow .2s;
}
.chat-full-input-wrap:focus-within {
  border-color: var(--primary);
  box-shadow: 0 0 0 3px rgba(155,28,28,.08);
}
.chat-full-textarea {
  flex: 1; border: none; outline: none; background: transparent;
  font-size: 14px; font-family: inherit; color: var(--text);
  resize: none; min-height: 24px; max-height: 120px; line-height: 1.5;
}
.chat-full-send {
  width: 38px; height: 38px; border-radius: 10px; flex-shrink: 0;
  background: var(--primary); color: #fff; font-size: 15px;
  border: none; cursor: pointer;
  display: grid; place-items: center;
  transition: background .2s, transform .18s;
}
.chat-full-send:hover { background: var(--primary2); transform: scale(1.05); }
.chat-full-send:disabled { background: var(--muted2); cursor: not-allowed; transform: none; }

.chat-closed-bar {
  padding: 14px 24px; text-align: center;
  background: #f9fafb; border-top: 1px solid var(--border);
  font-size: 13px; color: var(--muted);
  display: flex; align-items: center; justify-content: center; gap: 8px;
}

@media (max-width: 900px) {
  .chat-full-wrap { grid-template-columns: 1fr; }
  .chat-full-sidebar { display: none; }
}
</style>
@endpush

@section('content')

<div class="chat-full-wrap">

  {{-- ── LEFT SIDEBAR: conversation list ── --}}
  <div class="chat-full-sidebar">
    <div class="chat-full-sidebar-hd">
      <a href="{{ route('admin.chat.index') }}" title="Back">
        <i class="fa fa-arrow-left"></i>
      </a>
      <span class="chat-full-sidebar-title">Conversations</span>
    </div>
    <div class="chat-full-list">
      {{-- Will be populated via JS or you can pass $allConversations --}}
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

  {{-- ── RIGHT MAIN: chat window ── --}}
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
            <div class="chat-msg-bubble">{{ $msg->body }}</div>
            <span class="chat-msg-time">{{ $msg->created_at->format('h:i A') }}</span>
          </div>
        </div>
      @endforeach

      <div id="chatBottom"></div>
    </div>

    {{-- Input or closed bar --}}
    @if($conversation->status === 'open')
    <div class="chat-full-input-area">
      <div class="chat-full-input-wrap">
        <textarea id="adminMsgInput" class="chat-full-textarea"
          placeholder="Reply to {{ $alumni->name }}…" rows="1"
          onkeydown="if(event.key==='Enter'&&!event.shiftKey){event.preventDefault();adminSend();}">
        </textarea>
        <button class="chat-full-send" id="sendBtn" onclick="adminSend()">
          <i class="fa fa-paper-plane"></i>
        </button>
      </div>
      <p style="font-size:11px;color:var(--muted);margin-top:8px;text-align:center;">
        Press Enter to send · Shift+Enter for new line
      </p>
    </div>
    @else
    <div class="chat-closed-bar">
      <i class="fa fa-lock"></i> This conversation is closed.
      <form method="POST" action="{{ route('admin.chat.toggle', $conversation->id) }}" style="display:inline">
        @csrf @method('PATCH')
        <button type="submit" style="background:none;border:none;color:var(--primary);font-weight:700;cursor:pointer;font-size:13px;padding:0;margin-left:6px;">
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
const CONV_ID        = {{ $conversation->id }};
const SEND_URL       = "{{ route('admin.chat.send', $conversation->id) }}";
const POLL_URL       = "{{ route('admin.chat.poll', $conversation->id) }}";
const CSRF           = "{{ csrf_token() }}";
const ALUMNI_INITIAL = "{{ strtoupper(substr($alumni->name, 0, 1)) }}";

let lastMsgId = 0;
const messagesEl = document.getElementById('chatMessages');

// Find last message id on load
document.querySelectorAll('.chat-msg-wrap[data-id]').forEach(el => {
  lastMsgId = Math.max(lastMsgId, parseInt(el.dataset.id) || 0);
});

function scrollBottom() {
  document.getElementById('chatBottom')?.scrollIntoView({ behavior: 'smooth' });
}
scrollBottom();

function escHtml(s) {
  return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

function appendBubble(msg) {
  const isMine = msg.sender_role === 'admin';
  const wrap   = document.createElement('div');
  wrap.className = `chat-msg-wrap ${isMine ? 'mine' : 'theirs'}`;
  wrap.dataset.id = msg.id;
  wrap.innerHTML = `
    <div class="chat-msg-avatar">${isMine ? 'A' : ALUMNI_INITIAL}</div>
    <div class="chat-msg-content">
      ${isMine
        ? '<div class="chat-ai-badge"><i class="fa fa-robot"></i> NAVS AI · Admin</div>'
        : `<span class="chat-msg-sender">${escHtml(msg.sender_name || '')}</span>`}
      <div class="chat-msg-bubble">${escHtml(msg.body)}</div>
      <span class="chat-msg-time">${msg.time}</span>
    </div>`;
  messagesEl.insertBefore(wrap, document.getElementById('chatBottom'));
  lastMsgId = Math.max(lastMsgId, msg.id);
  scrollBottom();
}

async function adminSend() {
  const input = document.getElementById('adminMsgInput');
  const btn   = document.getElementById('sendBtn');
  const body  = input?.value.trim();
  if (!body) return;

  input.value = '';
  input.style.height = '';
  if (btn) btn.disabled = true;

  try {
    const res = await fetch(SEND_URL, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
      body: JSON.stringify({ body }),
    });
    if (!res.ok) throw new Error('Send failed');
  } catch(e) {
    console.error(e);
  } finally {
    if (btn) btn.disabled = false;
    input?.focus();
  }
}

async function poll() {
  try {
    const res  = await fetch(`${POLL_URL}?after=${lastMsgId}`);
    const msgs = await res.json();
    msgs.forEach(appendBubble);
  } catch(e) { console.error('Poll error:', e); }
}

// Auto-resize textarea
document.getElementById('adminMsgInput')?.addEventListener('input', function() {
  this.style.height = 'auto';
  this.style.height = Math.min(this.scrollHeight, 120) + 'px';
});

setInterval(poll, 3000);
</script>
@endpush