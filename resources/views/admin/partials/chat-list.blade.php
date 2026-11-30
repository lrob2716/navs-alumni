{{-- The conversation list on the left of every Messages screen.
     $activeChat: null (nothing open), 'assistant', or a conversation id. --}}
<aside class="chat-sidebar" aria-label="Conversations">
  <div class="chat-sidebar-hd">
    <div class="chat-sidebar-title">
      <i class="fa fa-comments" aria-hidden="true"></i> All Conversations
      <span class="panel-badge" style="margin-left:auto">{{ $conversations->count() }}</span>
    </div>
    <div class="chat-search">
      <i class="fa fa-magnifying-glass" aria-hidden="true"></i>
      <input type="search" id="convSearch" placeholder="Search alumni…" aria-label="Search conversations" autocomplete="off"/>
    </div>
  </div>

  <nav class="chat-list" id="convList">
    {{-- Your conversation with the AI Assistant, pinned above the alumni chats --}}
    <a href="{{ route('admin.chat.assistant') }}" class="chat-conv-item chat-conv-ai {{ $activeChat === 'assistant' ? 'active' : '' }}"
       data-pinned="1" @if($activeChat === 'assistant') aria-current="page" @endif>
      <div class="chat-full-avatar chat-ai-avatar"><i class="fa fa-robot" aria-hidden="true"></i></div>
      <div style="flex:1;min-width:0;">
        <div class="chat-full-name">NAVS AI Assistant <span class="chat-ai-pill">Assistant</span></div>
        <div class="chat-full-preview">{{ $assistant['last_message'] }}</div>
      </div>
      <div style="display:flex;flex-direction:column;align-items:flex-end;gap:4px;flex-shrink:0;">
        <span style="font-size:10px;color:var(--muted);">{{ $assistant['last_time'] }}</span>
        <i class="fa fa-thumbtack" style="font-size:10px;color:var(--muted);" title="Pinned" aria-hidden="true"></i>
      </div>
    </a>

    @forelse($conversations as $conv)
      @php $isActive = $activeChat !== null && $activeChat !== 'assistant' && (int) $activeChat === (int) $conv['id']; @endphp
      <a href="{{ route('admin.chat.show', $conv['id']) }}"
         class="chat-conv-item {{ $conv['unread'] > 0 && !$isActive ? 'chat-conv-row unread' : '' }} {{ $isActive ? 'active' : '' }}"
         data-name="{{ mb_strtolower($conv['name']) }}" @if($isActive) aria-current="page" @endif>
        <div class="chat-full-avatar">{{ $conv['initial'] ?? '?' }}</div>
        <div style="flex:1;min-width:0;">
          <div class="chat-full-name">{{ $conv['name'] }}</div>
          <div class="chat-full-preview">{{ $conv['last_message'] }}</div>
        </div>
        <div style="display:flex;flex-direction:column;align-items:flex-end;gap:4px;flex-shrink:0;">
          <span style="font-size:10px;color:var(--muted);">{{ $conv['last_time'] }}</span>
          @if($conv['unread'] > 0 && !$isActive)
            <span style="background:var(--primary);color:#fff;font-size:9px;font-weight:800;
              padding:2px 6px;border-radius:10px;">{{ $conv['unread'] }}</span>
          @endif
        </div>
      </a>
    @empty
      <div class="chat-list-empty">
        <i class="fa fa-inbox" aria-hidden="true"></i>
        No conversations with alumni yet.
      </div>
    @endforelse
    <div class="chat-list-empty" id="convNoMatch" hidden>No conversation matches your search.</div>
  </nav>
</aside>

@push('scripts')
<script>
  // Search the list by name, and keep the list where it was when another chat is opened.
  (function () {
    function init() {
      var list = document.getElementById('convList');
      if (!list || list._ready) return;
      list._ready = true;
      var input = document.getElementById('convSearch');
      var none  = document.getElementById('convNoMatch');
      if (input) input.addEventListener('input', function () {
        var q = input.value.trim().toLowerCase(), shown = 0;
        list.querySelectorAll('.chat-conv-item[data-name]').forEach(function (a) {
          var on = !q || a.dataset.name.indexOf(q) !== -1;
          a.hidden = !on;
          if (on) shown++;
        });
        if (none) none.hidden = !q || shown > 0;
      });
      try {
        var y = sessionStorage.getItem('chatListScroll');
        if (y) list.scrollTop = Number(y) || 0;
      } catch (e) {}
      list.addEventListener('click', function (e) {
        if (e.target.closest('a')) { try { sessionStorage.setItem('chatListScroll', String(list.scrollTop)); } catch (err) {} }
      });
    }
    document.addEventListener('turbo:load', init);
    if (document.readyState !== 'loading') init(); else document.addEventListener('DOMContentLoaded', init);
  })();
</script>
@endpush
