{{-- One message in the admin's view of a support conversation.
     $msg comes from ChatController::messagePayload(). --}}
@php
  $type   = $msg['sender_type'];
  $isMine = $type !== 'alumnus';
  $isYou  = $type === 'person' && $msg['sender_name'] === auth()->user()->name;
  $label  = match ($type) {
    'alumnus' => $msg['sender_name'],
    'ai'      => 'NAVS AI · auto-reply',
    'system'  => 'Automatic notice',
    default   => $isYou ? 'You' : $msg['sender_name'],
  };
  $icon = match ($type) { 'ai' => 'fa-robot', 'system' => 'fa-bell', default => null };
  $initial = strtoupper(mb_substr($msg['sender_name'] ?: '?', 0, 1));
@endphp
<div class="chat-msg-wrap {{ $isMine ? 'mine' : 'theirs' }} chat-from-{{ $type }}" data-id="{{ $msg['id'] }}">
  <div class="chat-msg-avatar">
    @if($icon)<i class="fa {{ $icon }}"></i>@else{{ $initial }}@endif
  </div>
  <div class="chat-msg-content">
    @if($icon)
      <div class="chat-ai-badge"><i class="fa {{ $icon }}"></i> {{ $label }}</div>
    @else
      <span class="chat-msg-sender">{{ $label }}</span>
    @endif

    @if($msg['attachment_url'])
      <a href="{{ $msg['attachment_url'] }}" target="_blank" rel="noopener noreferrer" class="chat-msg-attachment">
        <i class="fa fa-file-arrow-down"></i>
        <span>{{ $msg['attachment_name'] ?? 'Attachment' }}</span>
      </a>
    @endif

    @if($msg['body'])
      @if($msg['yearbook_url'])
        <a href="{{ $msg['yearbook_url'] }}" target="_blank" rel="noopener noreferrer" class="chat-yb-bubble">
          <i class="fa fa-book-open yb-icon"></i>
          <span>{{ $msg['body'] }}<br><small style="font-weight:400;opacity:.8;">Click to Download</small></span>
          <i class="fa fa-download yb-dl"></i>
        </a>
      @else
        <div class="chat-msg-bubble">{{ $msg['body'] }}</div>
      @endif
    @endif

    <span class="chat-msg-time">{{ $msg['time'] }}</span>
  </div>
</div>
