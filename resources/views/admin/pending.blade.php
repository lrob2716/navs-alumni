@extends('layouts.admin')
@section('title', 'Pending Requests')
@section('page-title', 'Pending Requests')
@section('live_scope', 'pending')
@section('page-sub', 'New portal accounts to approve, and alumni asking for their batch yearbook.')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/pending.css') }}?v={{ filemtime(public_path('css/admin/pending.css')) }}">
@endpush
@section('content')
@php
  // An email may only wrap at the "@" (never "testing1@gmail.c / om"). Each part is escaped.
  $splitEmail = fn($email) => str_contains((string) $email, '@')
      ? e(strstr($email, '@', true)) . '<wbr>' . e(strstr($email, '@'))
      : e($email);
  $initials = function ($name) {
      $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
      $first = mb_substr($parts[0] ?? '?', 0, 1);
      $last  = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
      return mb_strtoupper($first . $last);
  };
  $waitingAccounts  = $accounts->where('status', 'pending');
  $rejectedAccounts = $accounts->where('status', 'rejected');
  $requestTotal     = count($requests);
@endphp

<div class="page-header">
  <div class="page-title-wrap">
    <h1 class="page-title">Pending Requests</h1>
    <p class="page-subtitle">Decide who can use the alumni portal, and who gets their batch yearbook.</p>
  </div>
</div>

{{-- Two kinds of request, one tab each; the count shows how many are waiting --}}
<div class="pq-tabs" role="tablist" aria-label="Kind of request">
  <button type="button" class="pq-tab {{ $tab === 'accounts' ? 'active' : '' }}" role="tab" id="tabAccounts"
          aria-controls="panelAccounts" aria-selected="{{ $tab === 'accounts' ? 'true' : 'false' }}" data-tab="accounts">
    <i class="fa fa-user-clock" aria-hidden="true"></i>
    <span class="pq-tab-long">New accounts</span><span class="pq-tab-short">Accounts</span>
    <span class="pq-count {{ $accountsPending ? 'is-waiting' : '' }}">{{ $accountsPending }}</span>
  </button>
  <button type="button" class="pq-tab {{ $tab === 'requests' ? 'active' : '' }}" role="tab" id="tabRequests"
          aria-controls="panelRequests" aria-selected="{{ $tab === 'requests' ? 'true' : 'false' }}" data-tab="requests">
    <i class="fa fa-book-open" aria-hidden="true"></i>
    <span class="pq-tab-long">Yearbook requests</span><span class="pq-tab-short">Yearbooks</span>
    <span class="pq-count {{ $requestCounts['pending'] ? 'is-waiting' : '' }}">{{ $requestCounts['pending'] }}</span>
  </button>
</div>

{{-- ══ New accounts ═══════════════════════════════════════════════════════ --}}
<section class="pq-panel" id="panelAccounts" role="tabpanel" aria-labelledby="tabAccounts" @if($tab !== 'accounts') hidden @endif>
  <div id="newAccounts"></div>
  <div class="pq-intro">
    <i class="fa fa-circle-info" aria-hidden="true"></i>
    <p>These people signed up with an email the school does not have on record. <strong>Check that they really graduated from NAVS in that batch.</strong>
       Approving lets them sign in and see their batch's yearbook and classmates. Graduates whose email is already on record get in automatically.</p>
  </div>

  @if($waitingAccounts->isEmpty())
    <div class="pq-empty">
      <div class="pq-empty-icon"><i class="fa fa-circle-check" aria-hidden="true"></i></div>
      <h3>No one is waiting</h3>
      <p>New sign-ups that need a check will appear here.</p>
    </div>
  @else
    <ul class="pq-list">
      @foreach($waitingAccounts as $acc)
        <li class="pq-card">
          <div class="pq-person">
            <span class="pq-avatar" aria-hidden="true">{{ $initials($acc['name']) }}</span>
            <div class="pq-person-text">
              <strong class="pq-name">{{ $acc['name'] }}</strong>
              <span class="pq-email">{!! $splitEmail($acc['email']) !!}</span>
            </div>
          </div>

          <dl class="pq-facts">
            <div>
              <dt>Says they are</dt>
              <dd>{{ $acc['strand'] }} · Batch {{ $acc['year'] }}</dd>
            </div>
            <div>
              <dt>On record</dt>
              <dd class="{{ $acc['batchmates'] ? '' : 'pq-warn' }}">
                @if($acc['batchmates'])
                  {{ $acc['batchmates'] }} other graduate{{ $acc['batchmates'] == 1 ? '' : 's' }} in Batch {{ $acc['year'] }}
                @else
                  <i class="fa fa-triangle-exclamation" aria-hidden="true"></i> No other graduates in Batch {{ $acc['year'] }} yet
                @endif
              </dd>
            </div>
            <div>
              <dt>Signed up</dt>
              <dd>{{ $acc['date'] }}</dd>
            </div>
          </dl>

          @if($acc['minor'])
            <p class="pq-note"><i class="fa fa-child" aria-hidden="true"></i> Under 18 · parent or guardian who agreed: <strong>{{ $acc['guardian'] ?: 'not given' }}</strong></p>
          @endif

          <div class="pq-actions">
            <form method="POST" action="{{ route('accounts.reject', $acc['id']) }}"
                  onsubmit="return confirm('Reject ' + @js($acc['name']) + '? They will be told their registration was not approved.')">
              @csrf @method('PATCH')
              <button type="submit" class="pq-btn pq-btn-ghost"><i class="fa fa-xmark" aria-hidden="true"></i> Reject</button>
            </form>
            <form method="POST" action="{{ route('accounts.approve', $acc['id']) }}"
                  onsubmit="return confirm('Approve ' + @js($acc['name']) + '? They can sign in and open the Batch {{ $acc['year'] }} yearbook.')">
              @csrf @method('PATCH')
              <button type="submit" class="pq-btn pq-btn-approve"><i class="fa fa-check" aria-hidden="true"></i> Approve</button>
            </form>
          </div>
        </li>
      @endforeach
    </ul>
  @endif

  @if($rejectedAccounts->isNotEmpty())
    <details class="pq-rejected">
      <summary>Rejected sign-ups <span class="pq-count">{{ $rejectedAccounts->count() }}</span> <small>· can still be approved if it was a mistake</small></summary>
      <ul class="pq-mini-list">
        @foreach($rejectedAccounts as $acc)
          <li>
            <span class="pq-avatar pq-avatar-sm" aria-hidden="true">{{ $initials($acc['name']) }}</span>
            <span class="pq-mini-text"><strong>{{ $acc['name'] }}</strong> <span>{{ $acc['strand'] }} · Batch {{ $acc['year'] }} · {{ $acc['email'] }}</span></span>
            <form method="POST" action="{{ route('accounts.approve', $acc['id']) }}"
                  onsubmit="return confirm('Approve ' + @js($acc['name']) + ' after all? They can sign in and open the Batch {{ $acc['year'] }} yearbook.')">
              @csrf @method('PATCH')
              <button type="submit" class="pq-btn pq-btn-ghost pq-btn-sm"><i class="fa fa-check" aria-hidden="true"></i> Approve</button>
            </form>
          </li>
        @endforeach
      </ul>
    </details>
  @endif
</section>

{{-- ══ Yearbook requests ═════════════════════════════════════════════════ --}}
<section class="pq-panel" id="panelRequests" role="tabpanel" aria-labelledby="tabRequests" @if($tab !== 'requests') hidden @endif>
  <div class="pq-intro">
    <i class="fa fa-circle-info" aria-hidden="true"></i>
    <p>Alumni asking for their batch's yearbook. If it is already published, <strong>Approve</strong> sends them the download link; if not, they are told it is coming and get the link when you publish it.
       Publishing a batch's yearbook also approves its waiting requests automatically.</p>
  </div>

  @if($requestTotal === 0)
    <div class="pq-empty">
      <div class="pq-empty-icon"><i class="fa fa-inbox" aria-hidden="true"></i></div>
      <h3>No yearbook requests yet</h3>
      <p>When an alumnus asks for their batch's yearbook, the request appears here.</p>
    </div>
  @else
    <div class="pq-filters" role="group" aria-label="Show requests">
      @php $defaultFilter = $requestCounts['pending'] ? 'pending' : 'all'; @endphp
      @foreach(['pending' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $key => $label)
        <button type="button" class="pq-filter {{ $defaultFilter === $key ? 'active' : '' }}" data-filter="{{ $key }}" aria-pressed="{{ $defaultFilter === $key ? 'true' : 'false' }}">
          {{ $label }} <span class="pq-filter-count">{{ $key === 'all' ? $requestTotal : $requestCounts[$key] }}</span>
        </button>
      @endforeach
    </div>

    <div class="pq-table-wrap">
      <table class="pq-table" id="pendingTable">
        <thead>
          <tr>
            <th scope="col">Alumnus</th>
            <th scope="col">Batch</th>
            <th scope="col">Asked on</th>
            <th scope="col">Yearbook</th>
            <th scope="col">Status</th>
            <th scope="col"><span class="sr-only">Actions</span></th>
          </tr>
        </thead>
        <tbody id="pendingBody">
          @foreach($requests as $r)
            <tr data-status="{{ $r['status'] }}">
              <td data-label="Alumnus">
                <div class="pq-person">
                  <span class="pq-avatar pq-avatar-sm" aria-hidden="true">{{ $initials($r['name']) }}</span>
                  <div class="pq-person-text">
                    <strong class="pq-name">{{ $r['name'] }}</strong>
                    <span class="pq-email">{!! $splitEmail($r['email']) !!}</span>
                  </div>
                </div>
              </td>
              <td data-label="Batch"><strong>{{ $r['batch_year'] }}</strong> <span class="pq-muted">{{ $r['strand'] }}</span></td>
              <td data-label="Asked on" class="pq-muted">{{ $r['date'] }}</td>
              <td data-label="Yearbook">
                @if($r['yearbook_ready'])
                  <span class="pq-tag pq-tag-ok">Published</span>
                @else
                  <span class="pq-tag">Not published yet</span>
                @endif
              </td>
              <td data-label="Status">
                @if($r['status'] === 'approved')
                  <span class="pq-status pq-status-ok">Approved</span>
                @elseif($r['status'] === 'rejected')
                  <span class="pq-status pq-status-no">Rejected</span>
                @else
                  <span class="pq-status pq-status-wait">Waiting</span>
                @endif
              </td>
              <td class="pq-cell-actions">
                @if($r['status'] === 'pending')
                  <div class="pq-actions">
                    <form method="POST" action="{{ route('pending.reject', $r['id']) }}"
                          onsubmit="return confirm('Reject this request from ' + @js($r['name']) + '?')">
                      @csrf @method('PATCH')
                      <button type="submit" class="pq-btn pq-btn-ghost pq-btn-sm"><i class="fa fa-xmark" aria-hidden="true"></i> Reject</button>
                    </form>
                    <form method="POST" action="{{ route('pending.approve', $r['id']) }}"
                          onsubmit="return confirm(@js($r['yearbook_ready'] ? 'Approve and send ' . $r['name'] . ' the download link?' : 'Approve? ' . $r['name'] . ' will be told the yearbook is coming, and gets the link automatically once you publish it.'))">
                      @csrf @method('PATCH')
                      <button type="submit" class="pq-btn pq-btn-approve pq-btn-sm"
                              title="{{ $r['yearbook_ready'] ? 'Sends the download link' : 'They get the link when the yearbook is published' }}">
                        <i class="fa fa-check" aria-hidden="true"></i> {{ $r['yearbook_ready'] ? 'Approve & send link' : 'Approve' }}
                      </button>
                    </form>
                  </div>
                @else
                  <span class="pq-muted pq-done">Done</span>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
      <div class="pq-empty pq-empty-filter" id="emptyState" hidden>
        <p>No requests with this status. <button type="button" class="pq-link" data-filter="all">Show all</button></p>
      </div>
    </div>
  @endif
</section>

@endsection

@push('scripts')
<script src="{{ asset('js/admin/pending.js') }}?v={{ filemtime(public_path('js/admin/pending.js')) }}"></script>
@endpush
