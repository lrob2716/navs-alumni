{{-- Result of the last action (success, failure, or the first validation problem),
     shown as a pop-up at the top centre by js/notice.js --}}
@if(session('success'))
  <script type="application/json" data-notice>{!! json_encode(['text' => session('success'), 'kind' => 'success'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
@endif
@if(session('error') || $errors->any())
  <script type="application/json" data-notice>{!! json_encode(['text' => session('error') ?: $errors->first(), 'kind' => 'error'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
@endif
