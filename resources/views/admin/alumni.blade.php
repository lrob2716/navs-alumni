@extends('layouts.admin')

@section('title', 'Alumni Records')
@section('page-title', 'Alumni Records')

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
    <a class="alm-btn-print" href="{{ route('alumni.report', $q) }}" target="_blank" data-turbo="false" title="Printable directory of the graduates shown (PDF)">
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
              <div class="alm-avatar">
                @if(!empty($a['photo_url']))
                  <img src="{{ $a['photo_url'] }}" alt="{{ $a['name'] }}"/>
                @else
                  {{ strtoupper(substr($a['name'], 0, 1)) }}
                @endif
              </div>
              <span class="alm-name-text">{{ $a['name'] }}
                @if($a['account_status'] === 'pending')
                  <a href="{{ route('pending.index') }}#newAccounts" class="badge badge-pending" style="margin-left:6px;font-size:10px;text-decoration:none" title="Registered; waiting for your approval">Waiting approval</a>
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
                onclick="openViewModal({{ $a['id'] }},'{{ addslashes($a['name']) }}','{{ $a['strand'] }}','{{ $a['year'] }}','{{ $a['email'] }}','{{ $a['photo_url'] ?? '' }}')"
                title="View">
                <i class="fa fa-eye"></i> View
              </button>
              <button class="alm-btn alm-btn-edit"
                onclick="openEditModal({{ $a['id'] }},'{{ addslashes($a['name']) }}','{{ $a['strand'] }}','{{ $a['year'] }}','{{ $a['email'] }}','{{ $a['photo_url'] ?? '' }}')"
                title="Edit">
                <i class="fa fa-pen-to-square"></i> Edit
              </button>
              @if(in_array($a['account_status'], ['active', 'inactive'], true))
              <form method="POST" action="{{ route('alumni.account.toggle', $a['id']) }}" style="display:inline"
                onsubmit="return confirm('{{ $a['account_status'] === 'active' ? 'Deactivate ' . addslashes($a['name']) . '? They will not be able to sign in until you reactivate the account.' : 'Reactivate ' . addslashes($a['name']) . '? They can sign in again.' }}')">
                @csrf @method('PATCH')
                <button type="submit" class="alm-btn alm-btn-view" title="{{ $a['account_status'] === 'active' ? 'Stop this account from signing in' : 'Let this account sign in again' }}">
                  <i class="fa {{ $a['account_status'] === 'active' ? 'fa-user-slash' : 'fa-user-check' }}"></i> {{ $a['account_status'] === 'active' ? 'Deactivate' : 'Reactivate' }}
                </button>
              </form>
              @endif
              @if($a['has_account'])
              <form method="POST" action="{{ route('alumni.password.reset', $a['id']) }}" style="display:inline"
                onsubmit="return confirm('Give {{ addslashes($a['name']) }} a new temporary password? Their current password will stop working.')">
                @csrf
                <button type="submit" class="alm-btn alm-btn-view" title="Forgot their password? Make a new temporary one">
                  <i class="fa fa-key"></i> Reset password
                </button>
              </form>
              @endif
              <form method="POST" action="{{ route('alumni.destroy', $a['id']) }}"
                style="display:inline"
                onsubmit="return confirm('Delete {{ addslashes($a['name']) }}?')">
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
<div id="modalOverlay" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.55);align-items:center;justify-content:center;padding:16px;backdrop-filter:blur(3px);">
  <div style="background:var(--surface,#fff);border-radius:18px;width:100%;max-width:560px;max-height:90vh;display:flex;flex-direction:column;box-shadow:0 32px 80px rgba(0,0,0,.28);overflow:hidden;animation:almIn .25s cubic-bezier(.22,1,.36,1) both;">

    <div class="pr-modal-header">
      <h3 class="pr-modal-title" id="modalTitle"><i class="fa fa-user-plus"></i> Add Alumni</h3>
      <button class="pr-modal-close" type="button" onclick="almCloseModal()" aria-label="Close"><i class="fa fa-xmark"></i></button>
    </div>

    <form method="POST" id="alumniForm" data-turbo="false"
          action="{{ route('alumni.store') }}"
          data-store-url="{{ route('alumni.store') }}"
          data-update-url="{{ route('alumni.update', '__ID__') }}"
          enctype="multipart/form-data"
          style="display:flex;flex-direction:column;flex:1;min-height:0;overflow:hidden;">
      @csrf
      <input type="hidden" name="_method"   id="formMethod" value="POST">
      <input type="hidden" name="alumni_id" id="alumniId">

      <div class="alm-modal-body">
        {{-- Photo Section --}}
        <div class="alm-modal-photo-section">
          <div class="alm-modal-avatar" id="photoPreview">
            <i class="fa fa-user"></i>
          </div>
          <label class="alm-modal-photo-btn" for="photoFileInput">
            <i class="fa fa-camera"></i> Upload Photo
            <input type="file" name="photo" id="photoFileInput" accept="image/jpeg,image/png,image/webp" style="display:none"/>
          </label>
          <button type="button" class="alm-modal-photo-remove" id="photoRemoveBtn" style="display:none" onclick="removePhoto()">
            <i class="fa fa-trash"></i>
          </button>
          <span class="alm-modal-photo-hint">JPG, PNG or WebP · Max 2 MB</span>
          <input type="hidden" name="remove_photo" id="removePhotoFlag" value="0"/>
        </div>

        {{-- Divider --}}
        <div class="alm-modal-divider"></div>

        {{-- Fields --}}
        <div class="alm-modal-fields">
          <div class="alm-modal-row">
            <div class="alm-modal-field">
              <label class="alm-modal-label" for="fFirstName">First Name <span class="alm-req">*</span></label>
              <input type="text" name="first_name" id="fFirstName" class="alm-modal-input" placeholder="Juan" autocomplete="given-name" required/>
            </div>
            <div class="alm-modal-field">
              <label class="alm-modal-label" for="fLastName">Last Name <span class="alm-req">*</span></label>
              <input type="text" name="last_name" id="fLastName" class="alm-modal-input" placeholder="dela Cruz" autocomplete="family-name" required/>
            </div>
          </div>
          <div class="alm-modal-field" style="width:100%">
            <label class="alm-modal-label" for="fEmail">Email Address <span class="alm-req">*</span></label>
            <div class="alm-modal-input-icon-wrap">
              <i class="fa fa-envelope alm-modal-input-icon"></i>
              <input type="email" name="email" id="fEmail" class="alm-modal-input alm-modal-input-with-icon" placeholder="juan@email.com" autocomplete="email" required/>
            </div>
          </div>
          <div class="alm-modal-row">
            <div class="alm-modal-field">
              <label class="alm-modal-label" for="fStrand">Strand <span class="alm-req">*</span></label>
              <div style="position:relative">
                <select name="strand" id="fStrand" class="alm-modal-input alm-modal-select">
                  @foreach($strandCodes as $code)
                    <option value="{{ $code }}">{{ $code }}</option>
                  @endforeach
                </select>
                <i class="fa fa-chevron-down" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);font-size:10px;color:var(--muted);pointer-events:none"></i>
              </div>
            </div>
            <div class="alm-modal-field">
              <label class="alm-modal-label" for="fYear">Year Graduated <span class="alm-req">*</span></label>
              <div class="alm-modal-input-icon-wrap">
                <i class="fa fa-calendar alm-modal-input-icon"></i>
                <input type="number" name="year_graduated" id="fYear" class="alm-modal-input alm-modal-input-with-icon" placeholder="2023" min="1990" max="2099" autocomplete="off" required/>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="pr-modal-footer">
        <button type="button" class="pr-btn pr-btn-view" style="color:var(--text)" onclick="almCloseModal()">
          <i class="fa fa-xmark"></i> Cancel
        </button>
        <button type="submit" class="alm-btn alm-btn-save">
          <i class="fa fa-floppy-disk"></i> <span id="saveBtnText">Save Alumni</span>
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
    <div class="pr-modal-body">
      <div class="alm-view-avatar" id="vAvatar">J</div>
      <div class="pr-modal-grid">
        <div class="pr-modal-field">
          <span class="pr-modal-label">Full Name</span>
          <span class="pr-modal-value" id="vName">—</span>
        </div>
        <div class="pr-modal-field">
          <span class="pr-modal-label">Strand</span>
          <span class="pr-modal-value" id="vStrand">—</span>
        </div>
        <div class="pr-modal-field">
          <span class="pr-modal-label">Year Graduated</span>
          <span class="pr-modal-value" id="vYear">—</span>
        </div>
        <div class="pr-modal-field">
          <span class="pr-modal-label">Email</span>
          <span class="pr-modal-value" id="vEmail">—</span>
        </div>
      </div>
    </div>
    <div class="pr-modal-footer">
      <button type="button" class="pr-btn pr-btn-view" style="color:var(--text)" onclick="almCloseView()">
        <i class="fa fa-xmark"></i> Close
      </button>
    </div>
  </div>
</div>

@endpush

@push('scripts')
<script src="{{ asset('js/admin/alumni.js') }}?v={{ filemtime(public_path('js/admin/alumni.js')) }}"></script>
@endpush