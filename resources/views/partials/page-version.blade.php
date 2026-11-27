{{-- A page that sets @section('live_scope', '…') offers "Refresh" when its data
     changes while it is open (public/js/live-refresh.js, App\Support\PageVersion). --}}
@php
  $liveScope = trim($__env->yieldContent('live_scope'));
  $liveUser  = auth()->user();
@endphp
@if($liveScope !== '' && $liveUser && \App\Support\PageVersion::allowed($liveScope, $liveUser))
  <div id="pageVersion" hidden
       data-url="{{ route($liveUser->role === 'alumnus' ? 'alumnus.page.version' : 'admin.page.version', $liveScope) }}"
       data-version="{{ \App\Support\PageVersion::compute($liveScope, $liveUser) }}"
       data-interval="{{ $liveUser->role === 'alumnus' ? 60 : 30 }}"></div>
@endif
