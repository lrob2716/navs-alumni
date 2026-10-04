{{-- Result of the last action: success, failure, or the first validation problem --}}
@if(session('success'))
  <div class="al-flash al-flash-success" role="status"><i class="fa fa-circle-check"></i> {{ session('success') }}</div>
@endif
@if(session('error') || $errors->any())
  <div class="al-flash al-flash-error" role="alert"><i class="fa fa-circle-exclamation"></i> {{ session('error') ?: $errors->first() }}</div>
@endif
