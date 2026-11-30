@extends('layouts.admin')

@section('title', 'Alumni Records')
@section('page-title', 'Alumni Records')
@section('live_scope', 'alumni')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/alumni.css') }}?v={{ filemtime(public_path('css/admin/alumni.css')) }}">
@endpush

@section('content')


<div class="page-header">
  <div class="page-title-wrap">
    <h1 class="page-title">Alumni Records</h1>
    <p class="page-subtitle">Manage and view all registered NAVS alumni.</p>
  </div>
  @php $q = array_filter($filters); @endphp
  <div class="alm-header-actions">
    <a class="alm-btn-print" href="{{ route('alumni.report', $q) }}" target="_blank" rel="noopener noreferrer" data-turbo="false" title="Printable directory of the graduates shown (PDF)">
      <i class="fa fa-print"></i> Print directory
    </a>
    <details class="alm-export">
      <summary class="alm-btn-export"><i class="fa fa-download"></i> Export <i class="fa fa-chevron-down" style="font-size:10px"></i></summary>
      <div class="alm-export-menu">
        <a href="{{ route('alumni.export', $q + ['format' => 'xlsx']) }}" data-turbo="false"><i class="fa fa-file-excel"></i> Excel (.xlsx)</a>
        <a href="{{ route('alumni.export', $q + ['format' => 'csv']) }}" data-turbo="false"><i class="fa fa-file-csv"></i> CSV</a>
        <small>Exports the graduates matching the filters.</small>
      </div>
    </details>
    <a class="alm-btn-print" href="{{ route('alumni.import') }}">
      <i class="fa fa-file-import"></i> Import
    </a>
    <button class="alm-btn-add" id="openAddModal">
      <i class="fa fa-plus"></i> Add Alumni
    </button>
  </div>
</div>

<div class="stats-grid" style="margin-bottom:28px;">
  <div class="stat-card" style="--delay:.05s;--card-top:linear-gradient(90deg,#9b1c1c,#c8960c);--card-orb:radial-gradient(circle,rgba(155,28,28,0.08),transparent 70%)">
    <div class="stat-top">
      <div class="stat-icon ic1"><i class="fa fa-users"></i></div>
    </div>
    <span class="stat-num" data-target="{{ $totalCount }}">0</span>
    <span class="stat-label">Total Alumni</span>
    <div class="stat-shimmer"></div>
  </div>
  <div class="stat-card" style="--delay:.12s;--card-top:linear-gradient(90deg,#2563eb,#60a5fa);--card-orb:radial-gradient(circle,rgba(37,99,235,0.08),transparent 70%)">
    <div class="stat-top">
      <div class="stat-icon" style="background:linear-gradient(135deg,rgba(37,99,235,.12),rgba(96,165,250,.06));color:#2563eb;border:1px solid rgba(37,99,235,.15);width:52px;height:52px;border-radius:14px;display:grid;place-items:center;font-size:20px;">
        <i class="fa fa-graduation-cap"></i>
      </div>
    </div>
    <span class="stat-num" data-target="{{ $batchCount }}">0</span>
    <span class="stat-label">{{ $latestBatch ? "Batch {$latestBatch}" : "Latest Batch" }}</span>
    <div class="stat-shimmer"></div>
  </div>
  <div class="stat-card" style="--delay:.19s;--card-top:linear-gradient(90deg,#7c3aed,#a78bfa);--card-orb:radial-gradient(circle,rgba(124,58,237,0.08),transparent 70%)">
    <div class="stat-top">
      <div class="stat-icon" style="background:linear-gradient(135deg,rgba(124,58,237,.12),rgba(167,139,250,.06));color:#7c3aed;border:1px solid rgba(124,58,237,.15);width:52px;height:52px;border-radius:14px;display:grid;place-items:center;font-size:20px;">
        <i class="fa fa-layer-group"></i>
      </div>
    </div>
    <span class="stat-num" data-target="{{ $strandCount }}">0</span>
    <span class="stat-label">Active Strands</span>
    <div class="stat-shimmer"></div>
  </div>
  <div class="stat-card" style="--delay:.26s;--card-top:linear-gradient(90deg,#16a34a,#4ade80);--card-orb:radial-gradient(circle,rgba(22,163,74,0.08),transparent 70%)">
    <div class="stat-top">
      <div class="stat-icon" style="background:linear-gradient(135deg,rgba(22,163,74,.12),rgba(74,222,128,.06));color:#16a34a;border:1px solid rgba(22,163,74,.15);width:52px;height:52px;border-radius:14px;display:grid;place-items:center;font-size:20px;">
        <i class="fa fa-circle-check"></i>
      </div>
    </div>
    <span class="stat-num" data-target="{{ $verifiedCount }}">0</span>
    <span class="stat-label">With Portal Account</span>
    <div class="stat-shimmer"></div>
  </div>
</div>

<div class="panel" style="--delay:.30s">

  {{-- Filters --}}
  <form class="alm-filters" id="almFilterForm" method="GET" action="{{ route('alumni.index') }}" role="search">
    <div class="alm-filter-group">
      <label class="alm-filter-label" for="filterStrand"><i class="fa fa-layer-group"></i> Filter by Strand</label>
      <div class="alm-dropdown-wrap">
        <select id="filterStrand" name="strand" class="alm-dropdown">
          <option value="">All Strands</option>
          @foreach($strandCodes as $s)
            <option value="{{ $s }}" @selected($filters['strand'] === $s)>{{ $s }}</option>
          @endforeach
        </select>
        <span class="alm-dropdown-arrow"><i class="fa fa-chevron-down"></i></span>
      </div>
    </div>
    <div class="alm-filter-group">
      <label class="alm-filter-label" for="filterYear"><i class="fa fa-calendar"></i> Filter by Year</label>
      <div class="alm-dropdown-wrap">
        <select id="filterYear" name="year" class="alm-dropdown">
          <option value="">All Years</option>
          @foreach($years as $y)
            <option value="{{ $y }}" @selected((string) $filters['year'] === (string) $y)>{{ $y }}</option>
          @endforeach
        </select>
        <span class="alm-dropdown-arrow"><i class="fa fa-chevron-down"></i></span>
      </div>
    </div>
    <div class="alm-filter-group" style="flex:2">
      <label class="alm-filter-label" for="nameSearch"><i class="fa fa-magnifying-glass"></i> Search by Name</label>
      <div class="alm-search-wrap">
        <i class="fa fa-magnifying-glass alm-search-icon"></i>
        <input type="search" id="nameSearch" name="q" value="{{ $filters['q'] }}" class="alm-dropdown alm-search-input" placeholder="Name or email…" aria-label="Search alumni by name or email"/>
      </div>
    </div>
    @if(array_filter($filters))
      <div class="alm-filter-group" style="flex:0 0 auto;align-self:flex-end">
        <a href="{{ route('alumni.index') }}" class="btn btn-ghost">Clear filters</a>
      </div>
    @endif
  </form>

  <div class="panel-header" style="border-top:1px solid var(--border)">
    <h2 class="panel-title"><i class="fa fa-users"></i> Alumni List</h2>
    <span class="panel-badge" id="tableCount">{{ $page->total() }} {{ $page->total() == 1 ? 'record' : 'records' }}{{ array_filter($filters) ? ' found' : '' }}</span>
  </div>

  <div class="table-wrap">
    <table class="data-table" id="alumniTable">
      <thead>
        <tr>
          <th>Name</th>
          <th>Strand</th>
          <th>Year Graduated</th>
          <th>Email</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="alumniBody">
        @forelse($alumni as $a)
        <tr data-strand="{{ $a['strand'] }}"
            data-year="{{ $a['year'] }}"
            data-name="{{ strtolower($a['name']) }}">
          <td>
            <div class="alm-name-cell">
              @if(!empty($a['photo_url']))
                <div class="alm-avatar">
                  <img src="{{ $a['photo_url'] }}" alt="{{ $a['name'] }}" loading="lazy"/>
                </div>
              @else
                <div class="alm-avatar is-empty" title="No photo yet">
                  <i class="fa fa-user" aria-hidden="true"></i>
                  <span class="sr-only">No photo yet</span>
                </div>
              @endif
              <span class="alm-name-text">{{ $a['name'] }}
                @if($a['account_status'] === 'pending')
                  <a href="{{ route('pending.index', ['tab' => 'accounts']) }}" class="badge badge-pending" style="margin-left:6px;font-size:10px;text-decoration:none" title="Registered; waiting for your approval">Waiting approval</a>
                @elseif($a['account_status'] === 'inactive')
                  <span class="badge badge-rejected" style="margin-left:6px;font-size:10px">Deactivated</span>
                @elseif($a['account_status'] === 'rejected')
                  <span class="badge badge-rejected" style="margin-left:6px;font-size:10px">Rejected</span>
                @endif
              </span>
            </div>
          </td>
          <td>
            <span class="alm-strand alm-strand-{{ strtolower($a['strand']) }}">
              {{ $a['strand'] }}
            </span>
          </td>
          <td>
            <span style="display:flex;align-items:center;gap:6px;font-size:13px;color:var(--text2)">
              <i class="fa fa-calendar-days" style="font-size:11px;color:var(--muted)"></i>
              {{ $a['year'] }}
            </span>
          </td>
          <td>
            <span style="display:flex;align-items:center;gap:6px;font-size:13px;color:var(--text2)">
              <i class="fa fa-envelope" style="font-size:11px;color:var(--muted)"></i>
              {{ $a['email'] }}
            </span>
          </td>
          <td>
            <div class="alm-actions">
              <button class="alm-btn alm-btn-view"
                onclick="openViewModal({{ $a['id'] }},@js($a['name']),@js($a['strand']),@js((string) $a['year']),@js($a['email']),@js($a['photo_url'] ?? ''))"
                title="View">
                <i class="fa fa-eye"></i> View
              </button>
              <button class="alm-btn alm-btn-edit"
                onclick="openEditModal({{ $a['id'] }},@js($a['name']),@js($a['strand']),@js((string) $a['year']),@js($a['email']),@js($a['photo_url'] ?? ''))"
                title="Edit">
                <i class="fa fa-pen-to-square"></i> Edit
              </button>
              @if(in_array($a['account_status'], ['active', 'inactive'], true))
              <form method="POST" action="{{ route('alumni.account.toggle', $a['id']) }}" style="display:inline"
                onsubmit="return confirm(@js($a['account_status'] === 'active' ? 'Deactivate ' . $a['name'] . '? They will not be able to sign in until you reactivate the account.' : 'Reactivate ' . $a['name'] . '? They can sign in again.'))">
                @csrf @method('PATCH')
                <button type="submit" class="alm-btn alm-btn-view" title="{{ $a['account_status'] === 'active' ? 'Stop this account from signing in' : 'Let this account sign in again' }}">
                  <i class="fa {{ $a['account_status'] === 'active' ? 'fa-user-slash' : 'fa-user-check' }}"></i> {{ $a['account_status'] === 'active' ? 'Deactivate' : 'Reactivate' }}
                </button>
              </form>
              @endif
              @if($a['has_account'])
              <form method="POST" action="{{ route('alumni.password.reset', $a['id']) }}" style="display:inline"
                onsubmit="return confirm('Give ' + @js($a['name']) + ' a new temporary password? Their current password will stop working.')">
                @csrf
                <button type="submit" class="alm-btn alm-btn-view" title="Forgot their password? Make a new temporary one">
                  <i class="fa fa-key"></i> Reset password
                </button>
              </form>
              @endif
              <form method="POST" action="{{ route('alumni.destroy', $a['id']) }}"
                style="display:inline"
                onsubmit="return confirm('Delete ' + @js($a['name']) + '?')">
                @csrf @method('DELETE')
                <button type="submit" class="alm-btn alm-btn-delete" title="Delete">
                  <i class="fa fa-trash"></i> Delete
                </button>
              </form>
            </div>
          </td>
        </tr>
        @empty
        <tr>
          <td colspan="5" style="text-align:center;padding:40px;color:var(--muted)">
            No alumni records found.
          </td>
        </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  @if($page->hasPages())
    <nav class="alm-pager" aria-label="Alumni pages">
      @if($page->onFirstPage())
        <span class="btn btn-outline" aria-disabled="true"><i class="fa fa-chevron-left"></i> Previous</span>
      @else
        <a class="btn btn-outline" href="{{ $page->previousPageUrl() }}"><i class="fa fa-chevron-left"></i> Previous</a>
      @endif
      <span class="alm-page-info">Showing {{ $page->firstItem() }}–{{ $page->lastItem() }} of {{ $page->total() }}</span>
      @if($page->hasMorePages())
        <a class="btn btn-outline" href="{{ $page->nextPageUrl() }}">Next <i class="fa fa-chevron-right"></i></a>
      @else
        <span class="btn btn-outline" aria-disabled="true">Next <i class="fa fa-chevron-right"></i></span>
      @endif
    </nav>
  @endif

  <div class="pr-empty" id="emptyState" style="display:none;">
    <i class="fa fa-users"></i>
    <p>No alumni records found.</p>
  </div>

</div>

@endsection

@push('modals')
{{-- Add / Edit Modal --}}
<div id="modalOverlay" style="display:none;" onclick="closeModal(event)">
  <div class="pr-modal alm-fm" role="dialog" aria-modal="true" aria-labelledby="modalTitle">

    <div class="pr-modal-header alm-fm-head">
      <div>
        <h3 class="alm-fm-title" id="modalTitle">New alumni record</h3>
        <p class="alm-fm-sub">A graduate whose email is on record is let into the portal automatically when they register.</p>
      </div>
      <button class="pr-modal-close" type="button" onclick="almCloseModal()" aria-label="Close"><i class="fa fa-xmark"></i></button>
    </div>

    <form method="POST" id="alumniForm" data-turbo="false"
          action="{{ route('alumni.store') }}"
          data-store-url="{{ route('alumni.store') }}"
          data-update-url="{{ route('alumni.update', '__ID__') }}"
          enctype="multipart/form-data"
          class="alm-fm-form">
      @csrf
      <input type="hidden" name="_method"   id="formMethod" value="POST">
      <input type="hidden" name="alumni_id" id="alumniId">

      <div class="pr-modal-body alm-fm-body">

        {{-- Yearbook photo --}}
        <div class="alm-fm-photo">
          <div class="alm-fm-avatar is-empty" id="photoPreview"><i class="fa fa-user" aria-hidden="true"></i></div>
          <div class="alm-fm-photo-text">
            <span class="alm-fm-label">Yearbook photo <span class="alm-fm-optional">(optional)</span></span>
            <span class="alm-fm-hint">Used for the graduate's portrait in the yearbook. JPG, PNG or WebP, up to 2 MB.</span>
            <div class="alm-fm-photo-actions">
              <label class="alm-fm-btn alm-fm-btn-ghost alm-fm-btn-sm" for="photoFileInput">
                <i class="fa fa-arrow-up-from-bracket" aria-hidden="true"></i> <span id="photoBtnText">Upload photo</span>
              </label>
              <input type="file" name="photo" id="photoFileInput" class="alm-fm-file" accept="image/jpeg,image/png,image/webp"/>
              <button type="button" class="alm-fm-link-btn" id="photoRemoveBtn" hidden onclick="removePhoto()">Remove</button>
            </div>
            <span class="alm-fm-error" id="photoError" role="alert" hidden></span>
          </div>
          <input type="hidden" name="remove_photo" id="removePhotoFlag" value="0"/>
        </div>

        <div class="alm-fm-grid">
          <div class="alm-fm-field">
            <label class="alm-fm-label" for="fFirstName">First name</label>
            <input type="text" name="first_name" id="fFirstName" class="alm-fm-input" placeholder="e.g. Juan" maxlength="100" autocomplete="off" required/>
          </div>
          <div class="alm-fm-field">
            <label class="alm-fm-label" for="fLastName">Last name</label>
            <input type="text" name="last_name" id="fLastName" class="alm-fm-input" placeholder="e.g. Dela Cruz" maxlength="100" autocomplete="off" required/>
          </div>
          <div class="alm-fm-field alm-fm-span">
            <label class="alm-fm-label" for="fEmail">Email address</label>
            <input type="email" name="email" id="fEmail" class="alm-fm-input" placeholder="name@example.com" autocomplete="off" required/>
            <span class="alm-fm-hint">The graduate signs up for the portal with this email.</span>
          </div>
          <div class="alm-fm-field">
            <label class="alm-fm-label" for="fStrand">Strand</label>
            <div class="alm-fm-select-wrap">
              <select name="strand" id="fStrand" class="alm-fm-input alm-fm-select" required>
                @foreach($strandCodes as $code)
                  <option value="{{ $code }}">{{ $code }}</option>
                @endforeach
              </select>
            </div>
          </div>
          <div class="alm-fm-field">
            <label class="alm-fm-label" for="fYear">Year graduated</label>
            <input type="number" name="year_graduated" id="fYear" class="alm-fm-input" placeholder="e.g. {{ now()->year }}" min="1990" max="2099" inputmode="numeric" autocomplete="off" required/>
          </div>
        </div>
      </div>

      <div class="pr-modal-footer alm-fm-foot">
        <button type="button" class="alm-fm-btn alm-fm-btn-ghost" onclick="almCloseModal()">Cancel</button>
        <button type="submit" class="alm-fm-btn alm-fm-btn-primary">
          <span id="saveBtnText">Add alumni</span>
        </button>
      </div>
    </form>
  </div>
</div>
<div id="viewOverlay" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.55);align-items:center;justify-content:center;padding:16px;backdrop-filter:blur(3px);">
  <div style="background:var(--surface,#fff);border-radius:18px;width:100%;max-width:460px;display:flex;flex-direction:column;box-shadow:0 32px 80px rgba(0,0,0,.28);overflow:hidden;animation:almIn .25s cubic-bezier(.22,1,.36,1) both;">
    <div class="pr-modal-header">
      <h3 class="pr-modal-title"><i class="fa fa-id-card"></i> Alumni Profile</h3>
      <button class="pr-modal-close" type="button" onclick="almCloseView()" aria-label="Close"><i class="fa fa-xmark"></i></button>
    </div>
    <div class="pr-modal-body alm-view-body">
      <div class="alm-view-avatar is-empty" id="vAvatar"><i class="fa fa-user" aria-hidden="true"></i></div>
      <h4 class="alm-view-name" id="vName">—</h4>
      <div class="alm-view-sub"><span id="vStrand">—</span><span class="alm-view-batch">Batch <span id="vYear">—</span></span></div>
      <dl class="alm-view-list">
        <div><dt>Email</dt><dd id="vEmail">—</dd></div>
        <div><dt>Yearbook photo</dt><dd id="vPhoto">—</dd></div>
      </dl>
    </div>
    <div class="pr-modal-footer alm-view-foot">
      <button type="button" class="alm-view-close" onclick="almCloseView()">Close</button>
    </div>
  </div>
</div>

@endpush

@push('scripts')
<script src="{{ asset('js/admin/alumni.js') }}?v={{ filemtime(public_path('js/admin/alumni.js')) }}"></script>
@endpush