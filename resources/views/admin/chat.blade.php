@extends('layouts.admin')

@section('title', 'Messages')
@section('page-title', 'Messages')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/chat.css') }}">
<style>
/* ── Chat layout — full height minus topbar ── */
.chat-layout {
  display: grid;
  grid-template-columns: 320px 1fr;
  height: calc(100vh - var(--topbar-h, 68px));
  margin: -32px;
  overflow: hidden;
  background: var(--bg);
}

/* ── Left sidebar ── */
.chat-sidebar {
  background: var(--surface2);
  border-right: 1.5px solid var(--border);
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.chat-sidebar-hd {
  padding: 20px 18px 14px;
  border-bottom: 1.5px solid var(--border);
  flex-shrink: 0;
  background: var(--surface);
}

.chat-sidebar-title {
  font-size: 15px;
  font-weight: 800;
  color: var(--text);
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 12px;
}
.chat-sidebar-title i { color: var(--primary); }

.chat-search {
  display: flex;
  align-items: center;
  gap: 8px;
  background: var(--surface2);
  border: 1.5px solid var(--border);
  border-radius: 10px;
  padding: 8px 12px;
  transition: border-color .2s, box-shadow .2s;
}
.chat-search:focus-within {
  border-color: rgba(155,28,28,.35);
  box-shadow: 0 0 0 3px rgba(155,28,28,.07);
}
.chat-search i { color: var(--muted); font-size: 13px; }
.chat-search input {
  border: none;
  outline: none;
  background: transparent;
  font-size: 13px;
  color: var(--text);
  width: 100%;
  font-family: inherit;
}
.chat-search input::placeholder { color: var(--muted); }

.chat-list {
  flex: 1;
  overflow-y: auto;
  padding: 8px;
}

/* Conversation items */
.chat-conv-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px;
  border-radius: 12px;
  cursor: pointer;
  text-decoration: none;
  transition: background .18s;
  margin-bottom: 2px;
  border: 1.5px solid transparent;
}
.chat-conv-item:hover { background: rgba(155,28,28,.05); }
.chat-conv-item.active {
  background: rgba(155,28,28,.08);
  border-color: rgba(155,28,28,.18);
}
.chat-conv-item.unread .chat-conv-name { font-weight: 800; }

.chat-conv-avatar {
  width: 42px;
  height: 42px;
  border-radius: 50%;
  flex-shrink: 0;
  background: linear-gradient(135deg, var(--primary), #e53e3e);
  display: grid;
  place-items: center;
  font-size: 16px;
  font-weight: 700;
  color: #fff;
}

.chat-conv-info { flex: 1; min-width: 0; }
.chat-conv-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 3px;
}
.chat-conv-name    { font-size: 13px; font-weight: 600; color: var(--text); }
.chat-conv-time    { font-size: 11px; color: var(--muted); flex-shrink: 0; }
.chat-conv-preview { font-size: 12px; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.chat-conv-badges  { display: flex; align-items: center; gap: 5px; margin-top: 3px; }

.chat-unread-badge {
  background: var(--primary);
  color: #fff;
  font-size: 10px;
  font-weight: 800;
  padding: 2px 7px;
  border-radius: 20px;
}
.chat-status-pill {
  font-size: 10px;
  font-weight: 700;
  padding: 2px 7px;
  border-radius: 20px;
}
.chat-status-pill.open   { background: rgba(22,163,74,.12); color: #15803d; }
.chat-status-pill.closed { background: rgba(107,114,128,.12); color: var(--muted); }

.chat-empty-list {
  text-align: center;
  padding: 48px 20px;
  color: var(--muted);
}
.chat-empty-list i {
  font-size: 36px;
  display: block;
  margin-bottom: 10px;
  opacity: .25;
}
.chat-empty-list p { font-size: 13px; line-height: 1.6; }

/* ── Right panel — placeholder ── */
.chat-main {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  background: var(--surface);
}

.chat-main-placeholder { text-align: center; color: var(--muted); }
.chat-main-placeholder .big-icon {
  width: 80px;
  height: 80px;
  border-radius: 50%;
  background: rgba(155,28,28,.07);
  display: grid;
  place-items: center;
  font-size: 32px;
  color: var(--primary);
  margin: 0 auto 18px;
}
.chat-main-placeholder h3 {
  font-size: 18px;
  font-weight: 700;
  color: var(--text);
  margin-bottom: 6px;
}
.chat-main-placeholder p { font-size: 14px; color: var(--muted); }

/* ── Dark mode overrides ── */
html.dark .chat-sidebar     { background: var(--surface2); border-right-color: var(--border); }
html.dark .chat-sidebar-hd  { background: var(--surface); border-bottom-color: var(--border); }
html.dark .chat-search       { background: var(--surface3); border-color: var(--border); }
html.dark .chat-conv-item:hover  { background: rgba(155,28,28,.08); }
html.dark .chat-conv-item.active { background: rgba(155,28,28,.14); border-color: rgba(155,28,28,.28); }
html.dark .chat-main         { background: var(--surface); }
html.dark .chat-main-placeholder .big-icon { background: rgba(155,28,28,.14); }

/* ── Responsive ── */
@media (max-width: 768px) {
  .chat-layout { grid-template-columns: 1fr; }
  .chat-main   { display: none; }
}
</style>
@endpush

@section('content')

<div class="chat-layout">

  {{-- ── LEFT: Conversation List ── --}}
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
      @forelse($conversations as $conv)
      <a href="{{ route('admin.chat.show', $conv['id']) }}"
         class="chat-conv-item {{ $conv['unread'] > 0 ? 'unread' : '' }}"
         data-name="{{ strtolower($conv['alumni_name']) }}">
        <div class="chat-conv-avatar">
          {{ strtoupper(substr($conv['alumni_name'], 0, 1)) }}
        </div>
        <div class="chat-conv-info">
          <div class="chat-conv-top">
            <span class="chat-conv-name">{{ $conv['alumni_name'] }}</span>
            <span class="chat-conv-time">{{ $conv['last_time'] }}</span>
          </div>
          <div class="chat-conv-preview">{{ Str::limit($conv['last_message'], 45) }}</div>
          <div class="chat-conv-badges">
            <span class="chat-status-pill {{ $conv['status'] }}">{{ ucfirst($conv['status']) }}</span>
            @if($conv['unread'] > 0)
              <span class="chat-unread-badge">{{ $conv['unread'] }}</span>
            @endif
          </div>
        </div>
      </a>
      @empty
      <div class="chat-empty-list">
        <i class="fa fa-comments"></i>
        <p>No conversations yet.<br>Alumni will appear here when they send a message.</p>
      </div>
      @endforelse
    </div>
  </div>

  {{-- ── RIGHT: Placeholder ── --}}
  <div class="chat-main">
    <div class="chat-main-placeholder">
      <div class="big-icon"><i class="fa fa-comment-dots"></i></div>
      <h3>Select a Conversation</h3>
      <p>Choose an alumni conversation from the left to view and reply.</p>
    </div>
  </div>

</div>

<script>
// Search filter
document.getElementById('convSearch')?.addEventListener('input', function() {
  const q = this.value.trim().toLowerCase();
  document.querySelectorAll('.chat-conv-item').forEach(item => {
    const name = item.dataset.name || '';
    item.style.display = name.includes(q) ? '' : 'none';
  });
});
</script>

@endsection