@extends('layouts.admin')

@section('title', 'Messages')
@section('page-title', 'Messages')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/chat.css') }}?v={{ filemtime(public_path('css/admin/chat.css')) }}">
@endpush

@section('content')

<div class="chat-layout">

  <div class="chat-sidebar">
    <div class="chat-sidebar-hd">
      <div class="chat-sidebar-title">
        <i class="fa fa-comments"></i> All Conversations
        <span class="panel-badge" style="margin-left:auto">{{ $conversations->count() }}</span>
      </div>
      <div class="chat-search">
        <i class="fa fa-magnifying-glass"></i>
        <input type="text" id="convSearch" placeholder="Search alumni…"/>
      </div>
    </div>

    <div class="chat-list" id="convList">
      {{-- Your conversation with the AI Assistant, pinned above the alumni chats --}}
      <a href="{{ route('admin.chat.assistant') }}" class="chat-conv-item chat-conv-ai" data-pinned="1">
        <div class="chat-full-avatar chat-ai-avatar"><i class="fa fa-robot"></i></div>
        <div style="flex:1;min-width:0;">
          <div class="chat-full-name">NAVS AI Assistant <span class="chat-ai-pill">Assistant</span></div>
          <div class="chat-full-preview">{{ $assistant['last_message'] }}</div>
        </div>
        <div style="display:flex;flex-direction:column;align-items:flex-end;gap:4px;flex-shrink:0;">
          <span style="font-size:10px;color:var(--muted);">{{ $assistant['last_time'] }}</span>
          <i class="fa fa-thumbtack" style="font-size:10px;color:var(--muted);" title="Pinned"></i>
        </div>
      </a>

      @forelse($conversations as $conv)
      <a href="{{ route('admin.chat.show', $conv['id']) }}"
         class="chat-conv-item {{ $conv['unread'] > 0 ? 'chat-conv-row unread' : '' }}">
        <div class="chat-full-avatar">{{ $conv['initial'] ?? '?' }}</div>
        <div style="flex:1;min-width:0;">
          <div class="chat-full-name">{{ $conv['name'] }}</div>
          <div class="chat-full-preview">{{ $conv['last_message'] }}</div>
        </div>
        <div style="display:flex;flex-direction:column;align-items:flex-end;gap:4px;flex-shrink:0;">
          <span style="font-size:10px;color:var(--muted);">{{ $conv['last_time'] }}</span>
          @if($conv['unread'] > 0)
            <span style="background:var(--primary);color:#fff;font-size:9px;font-weight:800;
              padding:2px 6px;border-radius:10px;">{{ $conv['unread'] }}</span>
          @endif
        </div>
      </a>
      @empty
      <div style="padding:40px 20px;text-align:center;color:var(--muted);font-size:13px;">
        <i class="fa fa-inbox" style="font-size:28px;display:block;margin-bottom:10px;opacity:.3;"></i>
        No conversations yet.
      </div>
      @endforelse
    </div>
  </div>

  <div class="chat-main" id="chatMain">
    <div class="chat-main-placeholder">
      <div class="big-icon"><i class="fa fa-comments"></i></div>
      <h3>Select a conversation</h3>
      <p>Choose an alumni conversation from the list to start messaging.</p>
    </div>
  </div>

</div>

@endsection