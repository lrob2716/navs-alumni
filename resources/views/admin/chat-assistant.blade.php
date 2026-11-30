@extends('layouts.admin')

@section('title', 'AI Assistant')
@section('page-title', 'Messages')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/chat.css') }}?v={{ filemtime(public_path('css/admin/chat.css')) }}">
@endpush

@section('content')

<div class="chat-full-wrap" id="aiChatPage"
     data-send="{{ route('admin.ai.chat') }}"
     data-clear="{{ route('admin.ai.clear') }}"
     data-visibility="{{ route('admin.ai.visibility') }}">

  <div class="chat-full-sidebar">
    <div class="chat-full-sidebar-hd">
      <a href="{{ route('admin.chat.index') }}" title="Back to all conversations" aria-label="Back to all conversations">
        <i class="fa fa-arrow-left"></i>
      </a>
      <span class="chat-full-sidebar-title">Conversations</span>
    </div>
    <div class="chat-full-list">
      <div class="chat-full-item active">
        <div class="chat-full-avatar chat-ai-avatar"><i class="fa fa-robot"></i></div>
        <div>
          <div class="chat-full-name">NAVS AI Assistant</div>
          <div class="chat-full-preview">Your private helper</div>
        </div>
      </div>
      <div style="padding:16px 12px;text-align:center;font-size:12px;">
        <a href="{{ route('admin.chat.index') }}" style="color:var(--primary);font-weight:600;text-decoration:none;">
          <i class="fa fa-list"></i> Alumni conversations
        </a>
      </div>
    </div>
  </div>

  <div class="chat-full-main">

    <div class="chat-full-header">
      <a href="{{ route('admin.chat.index') }}" class="chat-back-mobile" aria-label="Back to all conversations" title="All conversations">
        <i class="fa fa-arrow-left" aria-hidden="true"></i>
      </a>
      <div class="chat-full-hd-avatar chat-ai-avatar"><i class="fa fa-robot"></i></div>
      <div>
        <div class="chat-full-hd-name">NAVS AI Assistant</div>
        <div class="chat-full-hd-meta">Only you can see this chat · helps with statistics, announcements and yearbook writing</div>
      </div>
      <div class="chat-full-hd-actions">
        <label class="ai-switch" title="Show the round assistant button on every admin page">
          <input type="checkbox" id="aiFabToggle" {{ $aiVisible ? 'checked' : '' }}>
          <span class="ai-switch-track"><span class="ai-switch-thumb"></span></span>
          <span class="ai-switch-label">Floating button</span>
        </label>
        <button type="button" class="chat-hd-btn" id="aiClearBtn" aria-label="Clear chat" title="Clear chat" {{ $messages->isEmpty() ? 'disabled' : '' }}>
          <i class="fa fa-trash-can" aria-hidden="true"></i> <span class="chat-hd-btn-text">Clear chat</span>
        </button>
      </div>
    </div>

    <div class="chat-full-messages" id="aiMessages">
      @php $lastDate = null; @endphp
      @forelse($messages as $msg)
        @php $msgDate = $msg->created_at?->format('M d, Y'); @endphp
        @if($msgDate !== $lastDate)
          <div class="chat-date-divider">{{ $msgDate }}</div>
          @php $lastDate = $msgDate; @endphp
        @endif
        <div class="chat-msg-wrap {{ $msg->role === 'user' ? 'mine' : 'theirs' }}">
          <div class="chat-msg-avatar {{ $msg->role === 'user' ? '' : 'chat-ai-avatar' }}">
            @if($msg->role === 'user') {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }} @else <i class="fa fa-robot"></i> @endif
          </div>
          <div class="chat-msg-content">
            @if($msg->role !== 'user')<span class="chat-msg-sender">NAVS AI Assistant</span>@endif
            <div class="chat-msg-bubble ai-pre">{{ $msg->content }}</div>
            <span class="chat-msg-time">{{ $msg->created_at?->format('h:i A') }}</span>
          </div>
        </div>
      @empty
        <div class="ai-empty" id="aiEmpty">
          <div class="ai-empty-icon"><i class="fa fa-robot"></i></div>
          <h3>Ask the NAVS AI Assistant</h3>
          <p>It knows the alumni numbers and can draft text for you. Try one of these:</p>
          <div class="ai-chips">
            <button type="button" class="ai-chip" data-prompt="How many alumni are registered?">Alumni statistics</button>
            <button type="button" class="ai-chip" data-prompt="Draft an announcement for the alumni homecoming.">Draft an announcement</button>
            <button type="button" class="ai-chip" data-prompt="Help me write a short yearbook foreword for this year's graduates.">Yearbook foreword</button>
          </div>
        </div>
      @endforelse
      <div id="aiBottom"></div>
    </div>

    <div class="chat-full-input">
      <div class="chat-input-row">
        <div class="chat-input-wrap">
          <textarea id="aiInput" rows="1" placeholder="Ask the assistant anything…" aria-label="Message to the AI Assistant"></textarea>
        </div>
        <button class="chat-send-btn" id="aiSendBtn" aria-label="Send"><i class="fa fa-paper-plane"></i></button>
      </div>
      <p class="chat-input-hint">Press Enter to send · Shift+Enter for a new line</p>
    </div>
  </div>
</div>

@endsection

@push('scripts')
<script>
(function () {
  const page = document.getElementById('aiChatPage');
  if (!page) return;
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const list = document.getElementById('aiMessages');
  const input = document.getElementById('aiInput');
  const sendBtn = document.getElementById('aiSendBtn');
  const initial = @json(strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)));
  const scrollDown = () => document.getElementById('aiBottom')?.scrollIntoView({ block: 'end' });
  const now = () => new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
  scrollDown();

  function bubble(text, mine) {
    document.getElementById('aiEmpty')?.remove();
    const wrap = document.createElement('div');
    wrap.className = `chat-msg-wrap ${mine ? 'mine' : 'theirs'}`;
    wrap.innerHTML = `
      <div class="chat-msg-avatar ${mine ? '' : 'chat-ai-avatar'}">${mine ? initial : '<i class="fa fa-robot"></i>'}</div>
      <div class="chat-msg-content">
        ${mine ? '' : '<span class="chat-msg-sender">NAVS AI Assistant</span>'}
        <div class="chat-msg-bubble ai-pre"></div>
        <span class="chat-msg-time">${now()}</span>
      </div>`;
    wrap.querySelector('.chat-msg-bubble').textContent = text;
    list.insertBefore(wrap, document.getElementById('aiBottom'));
    scrollDown();
    return wrap;
  }

  async function send(text) {
    text = (text ?? input.value).trim();
    if (!text) return;
    input.value = '';
    input.style.height = '';
    sendBtn.disabled = true;
    bubble(text, true);
    const typing = bubble('…', false);
    typing.classList.add('ai-typing');
    try {
      const res = await fetch(page.dataset.send, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify({ message: text }),
      });
      const data = await res.json().catch(() => ({}));
      typing.classList.remove('ai-typing');
      typing.querySelector('.chat-msg-bubble').textContent = res.ok ? (data.reply || 'Sorry, I could not answer that.') : 'Something went wrong. Please try again.';
      document.getElementById('aiClearBtn').disabled = false;
    } catch (e) {
      typing.classList.remove('ai-typing');
      typing.querySelector('.chat-msg-bubble').textContent = 'Could not reach the server. Check your connection.';
    } finally {
      sendBtn.disabled = false;
      input.focus();
      scrollDown();
    }
  }

  sendBtn.addEventListener('click', () => send());
  input.addEventListener('keydown', e => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send(); } });
  input.addEventListener('input', () => { input.style.height = 'auto'; input.style.height = Math.min(input.scrollHeight, 140) + 'px'; });
  page.addEventListener('click', e => { const chip = e.target.closest('.ai-chip'); if (chip) send(chip.dataset.prompt); });

  document.getElementById('aiClearBtn').addEventListener('click', async e => {
    if (!(window.askConfirm ? await askConfirm('Clear your whole conversation with the AI Assistant?', { okText: 'Clear' }) : confirm('Clear your whole conversation with the AI Assistant?'))) return;
    await fetch(page.dataset.clear, { method: 'DELETE', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf } });
    window.location.reload();
  });

  document.getElementById('aiFabToggle').addEventListener('change', async e => {
    await fetch(page.dataset.visibility, {
      method: 'PATCH',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
      body: JSON.stringify({ visible: e.target.checked }),
    });
  });
})();
</script>
@endpush
