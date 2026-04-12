@extends('layouts.admin')

@section('title', 'Chat with ' . $alumni->name)
@section('page-title', $alumni->name)

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/admin/chat.css') }}">
@endpush

@section('content')

  <div class="chat-window-wrap" style="margin:-32px;height:calc(100vh - 68px);">

    <div class="chat-win-header">
      <a href="{{ route('admin.chat.index') }}" class="chat-back-btn">
        <i class="fa fa-arrow-left"></i>
      </a>
      <div class="chat-win-avatar">{{ strtoupper(substr($alumni->name, 0, 1)) }}</div>
      <div class="chat-win-info">
        <span class="chat-win-name">{{ $alumni->name }}</span>
        <span class="chat-win-meta">{{ $alumni->strand }} · Class of {{ $alumni->year_graduated }}</span>
      </div>
      <form method="POST" action="{{ route('admin.chat.toggle', $conversation->id) }}"
            style="margin-left:auto" data-turbo="false">
        @csrf @method('PATCH')
        <button type="submit"
          class="chat-status-toggle {{ $conversation->status === 'open' ? 'open' : 'closed' }}">
          @if($conversation->status === 'open')
            <i class="fa fa-lock"></i> Close Chat
          @else
            <i class="fa fa-lock-open"></i> Reopen
          @endif
        </button>
      </form>
    </div>

    <div class="chat-messages" id="chatMessages">
      @foreach($messages as $msg)
      <div class="chat-bubble-wrap {{ $msg->sender_role === 'admin' ? 'mine' : 'theirs' }}"
           data-id="{{ $msg->id }}">
        @if($msg->sender_role !== 'admin')
          <div class="chat-bubble-avatar">{{ strtoupper(substr($alumni->name, 0, 1)) }}</div>
        @endif
        <div class="chat-bubble">
          <p>{{ $msg->body }}</p>
          <span class="chat-bubble-time">{{ $msg->created_at->format('h:i A') }}</span>
        </div>
      </div>
      @endforeach
      <div id="chatBottom"></div>
    </div>

    @if($conversation->status === 'open')
    <div class="chat-input-bar">
      <textarea id="adminMsgInput" class="chat-textarea"
        placeholder="Type a message…" rows="1"
        onkeydown="if(event.key==='Enter'&&!event.shiftKey){event.preventDefault();adminSend();}">
      </textarea>
      <button class="chat-send-btn" onclick="adminSend()">
        <i class="fa fa-paper-plane"></i>
      </button>
    </div>
    @else
    <div class="chat-closed-bar">
      <i class="fa fa-lock"></i> This conversation is closed. Reopen it to reply.
    </div>
    @endif

  </div>

@endsection

@push('scripts')
<script>
const CONV_ID        = {{ $conversation->id }};
const SEND_URL       = "{{ route('admin.chat.send', $conversation->id) }}";
const POLL_URL       = "{{ route('admin.chat.poll', $conversation->id) }}";
const CSRF           = "{{ csrf_token() }}";
const ALUMNI_INITIAL = "{{ strtoupper(substr($alumni->name, 0, 1)) }}";
</script>
<script src="{{ asset('js/admin/chat.js') }}"></script>
@endpush