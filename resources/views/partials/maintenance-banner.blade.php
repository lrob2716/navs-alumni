{{-- Scheduled maintenance notice (Settings → School Contact). --}}
@php $mnt = \App\Models\Setting::maintenanceNotice(); @endphp
@if($mnt)
  <div class="mnt-banner {{ $mnt['now'] ? 'is-now' : '' }}" role="status">
    <i class="fa fa-screwdriver-wrench" aria-hidden="true"></i>
    <span>
      <strong>{{ $mnt['now'] ? 'Maintenance in progress' : 'Scheduled maintenance' }}:</strong>
      {{ $mnt['starts']->format('D, M j, g:i A') }} – {{ $mnt['starts']->isSameDay($mnt['ends']) ? $mnt['ends']->format('g:i A') : $mnt['ends']->format('D, M j, g:i A') }}.
      The portal may be unavailable during this time.
      @if($mnt['message']) {{ $mnt['message'] }} @endif
    </span>
  </div>
  <style>
    .mnt-banner { display: flex; gap: 10px; align-items: flex-start; padding: 9px 16px; background: #fff7e0; color: #5c4400; border-bottom: 1px solid #f0d58a; font: 500 13px/1.5 Inter, system-ui, sans-serif; position: relative; z-index: 50; }
    .mnt-banner.is-now { background: #fdecec; color: #7f1414; border-color: #f2b8b8; }
    .mnt-banner i { margin-top: 3px; }
  </style>
@endif
