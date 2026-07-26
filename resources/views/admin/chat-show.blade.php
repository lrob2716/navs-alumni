@extends('layouts.admin')

@section('title', 'Chat – ' . $alumni->name)
@section('page-title', 'Messages')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/chat.css') }}">
@endpush

@section('content')

<div class="chat-full-wrap">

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

  <div class="chat-full-main">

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
                $ybTitle  = $ybMatch[1] ?? null;
                $ybRecord = $ybTitle ? ($yearbooks->firstWhere('title', $ybTitle) ?? null) : null;
                $ybUrl    = $ybRecord ? route('yearbook.download', $ybRecord->id) : null;
              @endphp

              @if($ybTitle && $ybUrl)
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

    @if($conversation->status === 'open')
    <div class="chat-full-input">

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
          @foreach($yearbooks as $yb)
            <option value="{{ $yb->id }}">{{ $yb->title }}</option>
          @endforeach
        </select>
        <button onclick="sendYearbook()" style="padding:5px 14px;border-radius:8px;
            background:var(--primary);color:#fff;border:none;font-size:12px;
            font-weight:700;cursor:pointer;font-family:inherit;">
          <i class="fa fa-paper-plane"></i> Send
        </button>
        <button onclick="toggleYbBar()" style="padding:5px 10px;border-radius:8px;
            background:var(--surface2);color:var(--muted);border:1.5px solid var(--border);
            font-size:12px;cursor:pointer;font-family:inherit;">
          Cancel
        </button>
      </div>

      <div class="chat-attach-preview" id="attachPreview">
        <i class="fa fa-paperclip"></i>
        <span id="attachName"></span>
        <button class="chat-attach-remove" onclick="removeAttach()"><i class="fa fa-xmark"></i></button>
      </div>

      <div class="chat-input-row">
        <input type="file" id="attachInput" style="display:none" onchange="onAttachSelected(this)">
        <button class="chat-icon-btn" onclick="document.getElementById('attachInput').click()" title="Attach file">
          <i class="fa fa-paperclip"></i>
        </button>
        <button class="chat-icon-btn" onclick="toggleYbBar()" title="Send yearbook">
          <i class="fa fa-book-open"></i>
        </button>
        <div class="chat-input-wrap">
          <textarea id="adminMsgInput" rows="1"
            placeholder="Type a message…"></textarea>
        </div>
        <button class="chat-send-btn" id="sendBtn" onclick="sendMessage()">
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
<meta name="chat-send-url"  content="{{ route('admin.chat.send', $conversation->id) }}">
<meta name="chat-poll-url"  content="{{ route('admin.chat.poll', $conversation->id) }}">
<meta name="chat-csrf"      content="{{ csrf_token() }}">
<meta name="chat-initial"   content="{{ strtoupper(substr($alumni->name, 0, 1)) }}">
<meta name="chat-yearbooks" content="{{ json_encode($yearbooks ?? []) }}">
<script src="{{ asset('js/admin/chat-show.js') }}"></script>
@endpush