@extends('layouts.admin')

@section('title', 'Announcements')
@section('page-title', 'Announcements')
@section('live_scope', 'announcements')

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/admin/announcements.css') }}?v={{ filemtime(public_path('css/admin/announcements.css')) }}">
@endpush

@section('content')
  @php $canPublish = auth()->user()->canPublish(); @endphp

  <div class="page-header">
    <div class="page-title-wrap">
      <h1 class="page-title">Announcements</h1>
      <p class="page-subtitle">Create and manage announcements for the NAVS alumni community.</p>
    </div>
    <button class="ann-add-btn" id="openAddModal">
      <i class="fa fa-plus"></i> Add Announcement
    </button>
  </div>


  <div class="stats-grid" style="margin-bottom:28px;">
    <div class="stat-card" style="--delay:.05s;--card-top:linear-gradient(90deg,#9b1c1c,#c8960c);--card-orb:radial-gradient(circle,rgba(155,28,28,0.08),transparent 70%)">
      <div class="stat-top">
        <div class="stat-icon ic1"><i class="fa fa-bullhorn"></i></div>
      </div>
      <span class="stat-num" data-target="{{ $totalCount }}">0</span>
      <span class="stat-label">Total Announcements</span>
      <div class="stat-shimmer"></div>
    </div>
    <div class="stat-card" style="--delay:.12s;--card-top:linear-gradient(90deg,#16a34a,#4ade80);--card-orb:radial-gradient(circle,rgba(22,163,74,0.08),transparent 70%)">
      <div class="stat-top">
        <div class="stat-icon" style="background:linear-gradient(135deg,rgba(22,163,74,.12),rgba(74,222,128,.06));color:#16a34a;border:1px solid rgba(22,163,74,.15);width:52px;height:52px;border-radius:14px;display:grid;place-items:center;font-size:20px;">
          <i class="fa fa-circle-check"></i>
        </div>
      </div>
      <span class="stat-num" data-target="{{ $publishedCount }}">0</span>
      <span class="stat-label">Published</span>
      <div class="stat-shimmer"></div>
    </div>
    <div class="stat-card" style="--delay:.19s;--card-top:linear-gradient(90deg,#d97706,#fbbf24);--card-orb:radial-gradient(circle,rgba(217,119,6,0.08),transparent 70%)">
      <div class="stat-top">
        <div class="stat-icon ic3"><i class="fa fa-file-pen"></i></div>
      </div>
      <span class="stat-num" data-target="{{ $draftCount }}">0</span>
      <span class="stat-label">Drafts</span>
      <div class="stat-shimmer"></div>
    </div>
  </div>

  <div class="panel" style="--delay:.26s">
    <div class="panel-header">
      <h2 class="panel-title"><i class="fa fa-list"></i> Manage Announcements</h2>
      <div style="display:flex;align-items:center;gap:10px;">
        <span class="panel-badge" id="tableCount">{{ $totalCount }} announcements</span>
        <button class="pr-filter-btn active" data-filter="all">All</button>
        <button class="pr-filter-btn" data-filter="published">Published</button>
        <button class="pr-filter-btn" data-filter="draft">Draft</button>
      </div>
    </div>

    <div class="table-wrap">
      <table class="data-table" id="annTable">
        <thead>
          <tr>
            <th>Title</th>
            <th>Category</th>
            <th>Date Posted</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($announcements as $a)
          <tr data-status="{{ $a['status'] }}">
            <td>
              <div class="ann-title-cell">
                <div class="ann-icon-wrap"><i class="fa fa-bullhorn"></i></div>
                <span class="ann-title-text">{{ $a['title'] }}</span>
              </div>
            </td>
            <td>
              <span class="ann-category ann-cat-{{ strtolower($a['category']) }}">
                {{ strtoupper($a['category']) }}
              </span>
            </td>
            <td style="font-size:13px;color:var(--muted);">{{ $a['date'] }}</td>
            <td>
              @if($a['status'] === 'published')
                <span class="ann-status-published">
                  <i class="fa fa-circle-check"></i> Published
                </span>
              @else
                <span class="ann-status-draft">
                  <i class="fa fa-file-pen"></i> Draft
                </span>
              @endif
            </td>
            <td>
              <div class="ann-actions">
                @if($canPublish || $a['status'] !== 'published')
                <button class="ann-btn ann-btn-edit"
                  onclick="openEditModal({{ $a['id'] }},@js($a['title']),@js($a['category']),@js($a['status']),@js($a['content'] ?? ''))">
                  <i class="fa fa-pen-to-square"></i> Edit
                </button>
                @else
                <span class="ann-locked" title="Live announcements can be changed by an administrator or an editor allowed to publish.">
                  <i class="fa fa-lock"></i> Live
                </span>
                @endif
                @if($canPublish)
                <form method="POST" action="{{ route('announcements.destroy', $a['id']) }}"
                      onsubmit="return confirm('Delete this announcement?')"
                      style="display:inline">
                  @csrf @method('DELETE')
                  <button type="submit" class="ann-btn ann-btn-delete">
                    <i class="fa fa-trash"></i> Delete
                  </button>
                </form>
                @endif
              </div>
            </td>
          </tr>
          @empty
          <tr>
            <td colspan="5">
              <div class="pr-empty" style="display:flex;">
                <i class="fa fa-bullhorn"></i>
                <p>No announcements yet. Click <strong>Add Announcement</strong> to create one.</p>
              </div>
            </td>
          </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="pr-empty" id="emptyState" style="display:none;">
      <i class="fa fa-bullhorn"></i>
      <p>No announcements found.</p>
    </div>
  </div>

@endsection

@push('modals')
  @php $annCategories = ['Event', 'Activity', 'Update', 'Workshop', 'Newsletter', 'Notice']; @endphp
  <div class="pr-modal-overlay" id="modalOverlay" onclick="closeModal(event)">
    <div class="pr-modal an-modal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
      <div class="pr-modal-header an-head">
        <div class="an-head-text">
          <h3 class="an-title" id="modalTitle">New announcement</h3>
          <p class="an-sub" id="modalSub">Published announcements appear on every alumnus's dashboard.</p>
        </div>
        <button type="button" class="pr-modal-close" onclick="closeModal(null)" aria-label="Close">
          <i class="fa fa-xmark"></i>
        </button>
      </div>
      <form method="POST" id="annForm"
            action="{{ route('announcements.store') }}"
            data-store-url="{{ route('announcements.store') }}"
            data-update-url="{{ route('announcements.update', '__ID__') }}"
            data-can-publish="{{ $canPublish ? '1' : '0' }}">
        @csrf
        <input type="hidden" name="_method" id="formMethod" value="POST">
        <input type="hidden" name="ann_id" id="annId">
        <div class="pr-modal-body an-body">

          <div class="an-field">
            <div class="an-label-row">
              <label class="an-label" for="fTitle">Title</label>
              <span class="an-counter" id="fTitleCount" aria-live="polite">0 / 255</span>
            </div>
            <input type="text" name="title" id="fTitle" class="an-input" maxlength="255"
              placeholder="e.g. Alumni Homecoming 2026" autocomplete="off" required/>
          </div>

          <fieldset class="an-field">
            <legend class="an-label">Category</legend>
            <div class="an-chips">
              @foreach($annCategories as $cat)
                <label class="an-chip">
                  <input type="radio" name="category" value="{{ $cat }}" @checked($loop->first)>
                  <span>{{ $cat }}</span>
                </label>
              @endforeach
            </div>
          </fieldset>

          <div class="an-field">
            <label class="an-label" for="fContent">Message</label>
            <textarea name="content" id="fContent" class="an-input an-textarea"
              placeholder="What do you want alumni to know? Include the date, time and place for events."></textarea>
          </div>

          <fieldset class="an-field">
            <legend class="an-label">Visibility</legend>
            <div class="an-options">
              <label class="an-option">
                <input type="radio" name="status" value="published" @checked($canPublish) @disabled(!$canPublish)>
                <span class="an-option-icon"><i class="fa fa-globe"></i></span>
                <span class="an-option-text">
                  <strong>Publish now</strong>
                  <small>{{ $canPublish ? 'Alumni can see it right away.' : 'An administrator needs to publish it.' }}</small>
                </span>
              </label>
              <label class="an-option">
                <input type="radio" name="status" value="draft" @checked(!$canPublish)>
                <span class="an-option-icon"><i class="fa fa-file-pen"></i></span>
                <span class="an-option-text">
                  <strong>Save as draft</strong>
                  <small>Only staff can see it.</small>
                </span>
              </label>
            </div>
          </fieldset>

        </div>
        <div class="pr-modal-footer an-foot">
          <button type="button" class="an-btn an-btn-ghost" onclick="closeModal(null)">Cancel</button>
          <button type="submit" class="an-btn an-btn-primary">
            <i class="fa fa-paper-plane" id="saveBtnIcon"></i>
            <span id="saveBtnText">Publish announcement</span>
          </button>
        </div>
      </form>
    </div>
  </div>
@endpush

@push('scripts')
  <script src="{{ asset('js/admin/announcements.js') }}?v={{ filemtime(public_path('js/admin/announcements.js')) }}"></script>
@endpush