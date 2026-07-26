@extends('layouts.admin')

@section('title', 'Academic Strands')
@section('page-title', 'Academic Strands')

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/admin/strands.css') }}">
@endpush

@section('content')

  <div class="page-header">
    <div class="page-title-wrap">
      <h1 class="page-title">Academic Strands Overview</h1>
      <p class="page-subtitle">Manage and monitor all academic strands and their alumni.</p>
    </div>
    <button class="alm-btn-add" id="openAddModal" type="button" onclick="strandOpenAdd()">
      <i class="fa fa-plus"></i> Add Strand
    </button>
  </div>

  <div class="stats-grid" style="margin-bottom:32px;">
    <div class="stat-card" style="--delay:.05s;--card-top:linear-gradient(90deg,#9b1c1c,#c8960c);--card-orb:radial-gradient(circle,rgba(155,28,28,0.08),transparent 70%)">
      <div class="stat-top">
        <div class="stat-icon ic1"><i class="fa fa-graduation-cap"></i></div>
        <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 5%</span>
      </div>
      <span class="stat-num" data-target="{{ $totalStrands }}">0</span>
      <span class="stat-label">Total Strands</span>
      <div class="stat-shimmer"></div>
    </div>
    <div class="stat-card" style="--delay:.12s;--card-top:linear-gradient(90deg,#c8960c,#f5c842);--card-orb:radial-gradient(circle,rgba(200,150,12,0.08),transparent 70%)">
      <div class="stat-top">
        <div class="stat-icon ic2"><i class="fa fa-users"></i></div>
        <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 12%</span>
      </div>
      <span class="stat-num" data-target="{{ $totalGraduates }}">0</span>
      <span class="stat-label">Total Graduates</span>
      <div class="stat-shimmer"></div>
    </div>
    <div class="stat-card" style="--delay:.19s;--card-top:linear-gradient(90deg,#2563eb,#60a5fa);--card-orb:radial-gradient(circle,rgba(37,99,235,0.08),transparent 70%)">
      <div class="stat-top">
        <div class="stat-icon" style="background:linear-gradient(135deg,rgba(37,99,235,.12),rgba(96,165,250,.06));color:#2563eb;border:1px solid rgba(37,99,235,.15);width:52px;height:52px;border-radius:14px;display:grid;place-items:center;font-size:20px;">
          <i class="fa fa-trophy"></i>
        </div>
        <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 1</span>
      </div>
      <span class="stat-num" data-target="{{ $topStrand['graduates'] ?? 0 }}">0</span>
      <span class="stat-label">Top Strand ({{ $topStrand['code'] ?? '—' }})</span>
      <div class="stat-shimmer"></div>
    </div>
    <div class="stat-card" style="--delay:.26s;--card-top:linear-gradient(90deg,#7c3aed,#a78bfa);--card-orb:radial-gradient(circle,rgba(124,58,237,0.08),transparent 70%)">
      <div class="stat-top">
        <div class="stat-icon ic4"><i class="fa fa-chart-bar"></i></div>
        <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 8%</span>
      </div>
      <span class="stat-num" data-target="{{ $avgGraduates }}">0</span>
      <span class="stat-label">Avg. Graduates / Strand</span>
      <div class="stat-shimmer"></div>
    </div>
  </div>

  <div class="strand-grid" id="strandGrid">
    @foreach($strands as $s)
    <div class="strand-card strand-card-{{ $s['color'] }}"
         style="--delay:{{ 0.05 + $loop->index * 0.08 }}s"
         data-id="{{ $s['id'] }}">
      <div class="strand-top-bar"></div>
      <div class="strand-card-header">
        <div class="strand-card-icon strand-icon-{{ $s['color'] }}">
          <i class="fa {{ $s['icon'] }}"></i>
        </div>
        <div class="strand-card-meta">
          <h3 class="strand-code">{{ $s['code'] }}</h3>
          <p class="strand-desc">{{ $s['name'] }}</p>
        </div>
        <div class="strand-card-menu">
          <button class="strand-menu-btn" onclick="toggleMenu({{ $s['id'] }})">
            <i class="fa fa-ellipsis-vertical"></i>
          </button>
          <div class="strand-dropdown" id="menu-{{ $s['id'] }}">
            <button class="strand-dd-item"
              onclick="openEditModal({{ $s['id'] }},'{{ $s['code'] }}','{{ addslashes($s['name']) }}','{{ $s['graduates'] }}','{{ $s['icon'] }}')">
              <i class="fa fa-pen-to-square"></i> Edit
            </button>
            <form method="POST" action="{{ route('strands.destroy', $s['id']) }}"
              onsubmit="return confirm('Delete {{ $s['code'] }} strand?')">
              @csrf @method('DELETE')
              <button type="submit" class="strand-dd-item strand-dd-delete">
                <i class="fa fa-trash"></i> Delete
              </button>
            </form>
          </div>
        </div>
      </div>
      <div class="strand-graduates">
        <span class="strand-grad-num" data-target="{{ $s['graduates'] }}">0</span>
        <span class="strand-grad-label">Total Graduates</span>
      </div>
      <div class="strand-progress-wrap">
        <div class="strand-progress-bar strand-bar-{{ $s['color'] }}"
             style="--bar-width:{{ $totalGraduates > 0 ? round(($s['graduates'] / ($topStrand['graduates'] ?? 1)) * 100) : 0 }}%">
        </div>
      </div>
      <button class="strand-view-btn"
        data-code="{{ $s['code'] }}"
        data-name="{{ addslashes($s['name']) }}"
        data-graduates="{{ $s['graduates'] }}"
        data-color="{{ $s['color'] }}"
        data-icon="{{ $s['icon'] }}"
        data-alumni='{{ json_encode($s['alumni']) }}'
        onclick="openViewModal(
          this.dataset.code,
          this.dataset.name,
          this.dataset.graduates,
          this.dataset.color,
          this.dataset.icon,
          JSON.parse(this.dataset.alumni)
        )">
        <i class="fa fa-eye"></i> View Details
      </button>
    </div>
    @endforeach
  </div>

@endsection

@push('modals')

<div id="modalOverlay" style="display:none;" onclick="window.closeModal(event)">
  <div class="pr-modal" style="max-width:480px">
    <div class="pr-modal-header">
      <h3 class="pr-modal-title" id="modalTitle">
        <i class="fa fa-graduation-cap"></i> Add Strand
      </h3>
      <button class="pr-modal-close" type="button" onclick="window.closeModal(null)">
        <i class="fa fa-xmark"></i>
      </button>
    </div>
    <form method="POST" id="strandForm"
          action="{{ route('strands.store') }}"
          data-store-url="{{ route('strands.store') }}"
          data-turbo="false">
      @csrf
      <input type="hidden" name="_method" id="formMethod" value="POST">
      <input type="hidden" name="strand_id" id="strandId">
      <div style="padding:24px;display:flex;flex-direction:column;gap:16px;">

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
          <div style="display:flex;flex-direction:column;gap:6px;">
            <label style="font-size:10.5px;font-weight:700;letter-spacing:.10em;text-transform:uppercase;color:var(--muted);display:flex;align-items:center;gap:5px;">
              <span style="width:5px;height:5px;border-radius:50%;background:var(--primary);display:inline-block;"></span>
              Strand Code
            </label>
            <input type="text" name="code" id="fCode" placeholder="e.g. STEM" maxlength="10" required
              style="height:44px;width:100%;background:var(--surface2);border:1.5px solid var(--border);border-radius:11px;padding:0 14px;color:var(--text);font-size:13.5px;font-family:inherit;outline:none;transition:border-color .2s,box-shadow .2s;"
              onfocus="this.style.borderColor='rgba(155,28,28,.40)';this.style.boxShadow='0 0 0 3px rgba(155,28,28,.07)'"
              onblur="this.style.borderColor='';this.style.boxShadow=''"/>
          </div>
          <div style="display:flex;flex-direction:column;gap:6px;">
            <label style="font-size:10.5px;font-weight:700;letter-spacing:.10em;text-transform:uppercase;color:var(--muted);display:flex;align-items:center;gap:5px;">
              <span style="width:5px;height:5px;border-radius:50%;background:var(--gold);display:inline-block;"></span>
              Total Graduates
            </label>
            <input type="number" name="graduates" id="fGraduates" placeholder="e.g. 342" min="0" required
              style="height:44px;width:100%;background:var(--surface2);border:1.5px solid var(--border);border-radius:11px;padding:0 14px;color:var(--text);font-size:13.5px;font-family:inherit;outline:none;transition:border-color .2s,box-shadow .2s;"
              onfocus="this.style.borderColor='rgba(155,28,28,.40)';this.style.boxShadow='0 0 0 3px rgba(155,28,28,.07)'"
              onblur="this.style.borderColor='';this.style.boxShadow=''"/>
          </div>
        </div>

        <div style="display:flex;flex-direction:column;gap:6px;">
          <label style="font-size:10.5px;font-weight:700;letter-spacing:.10em;text-transform:uppercase;color:var(--muted);display:flex;align-items:center;gap:5px;">
            <span style="width:5px;height:5px;border-radius:50%;background:#7c3aed;display:inline-block;"></span>
            Full Name / Description
          </label>
          <input type="text" name="name" id="fName"
            placeholder="e.g. Science, Technology, Engineering, Mathematics" required
            style="height:44px;width:100%;background:var(--surface2);border:1.5px solid var(--border);border-radius:11px;padding:0 14px;color:var(--text);font-size:13.5px;font-family:inherit;outline:none;transition:border-color .2s,box-shadow .2s;"
            onfocus="this.style.borderColor='rgba(155,28,28,.40)';this.style.boxShadow='0 0 0 3px rgba(155,28,28,.07)'"
            onblur="this.style.borderColor='';this.style.boxShadow=''"/>
        </div>

        <input type="hidden" name="icon" id="fIcon" value="fa-graduation-cap"/>
      </div>
      <div class="pr-modal-footer">
        <button type="button" class="pr-btn pr-btn-view"
          style="color:var(--text)" onclick="window.closeModal(null)">
          <i class="fa fa-xmark"></i> Cancel
        </button>
        <button type="submit" class="alm-btn alm-btn-save">
          <i class="fa fa-floppy-disk"></i>
          <span id="saveBtnText">Save Strand</span>
        </button>
      </div>
    </form>
  </div>
</div>

<div id="viewOverlay" style="display:none;" onclick="window.closeView(event)">
  <div class="pr-modal" style="max-width:460px;overflow:hidden;">

    <div id="vBanner" style="background:linear-gradient(135deg,#9b1c1c,#c8960c);padding:24px 24px 20px;position:relative;overflow:hidden;">
      <div style="position:absolute;inset:0;background:repeating-linear-gradient(45deg,transparent,transparent 16px,rgba(255,255,255,.03) 16px,rgba(255,255,255,.03) 17px);pointer-events:none;"></div>

      <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:18px;">
        <div style="display:flex;align-items:center;gap:14px;">
          <div id="vIcon" style="width:56px;height:56px;border-radius:16px;background:rgba(255,255,255,.18);border:2px solid rgba(255,255,255,.30);color:#fff;font-size:24px;display:grid;place-items:center;flex-shrink:0;box-shadow:0 4px 16px rgba(0,0,0,.20);">
            <i class="fa fa-flask"></i>
          </div>
          <div>
            <div id="vCode" style="font-size:26px;font-weight:900;color:#fff;letter-spacing:-.02em;line-height:1;">—</div>
            <div id="vName" style="font-size:12px;color:rgba(255,255,255,.75);font-weight:500;margin-top:3px;line-height:1.4;max-width:240px;">—</div>
          </div>
        </div>
        <button type="button" onclick="window.closeView(null)"
          style="width:30px;height:30px;flex-shrink:0;border-radius:50%;background:rgba(255,255,255,.15);border:none;color:#fff;font-size:13px;cursor:pointer;display:grid;place-items:center;transition:background .18s;position:relative;z-index:2;"
          onmouseover="this.style.background='rgba(255,255,255,.28)'" onmouseout="this.style.background='rgba(255,255,255,.15)'">
          <i class="fa fa-xmark"></i>
        </button>
      </div>

      <div style="display:flex;gap:12px;">
        <div style="background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.20);border-radius:12px;padding:10px 16px;flex:1;text-align:center;">
          <div id="vGrads" style="font-size:22px;font-weight:800;color:#fff;line-height:1;">—</div>
          <div style="font-size:10px;color:rgba(255,255,255,.65);font-weight:600;letter-spacing:.08em;text-transform:uppercase;margin-top:2px;">Graduates</div>
        </div>
        <div style="background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.20);border-radius:12px;padding:10px 16px;flex:1;text-align:center;">
          <div id="vAlumniCount" style="font-size:22px;font-weight:800;color:#fff;line-height:1;">0</div>
          <div style="font-size:10px;color:rgba(255,255,255,.65);font-weight:600;letter-spacing:.08em;text-transform:uppercase;margin-top:2px;">Registered</div>
        </div>
      </div>
    </div>

    <div style="padding:20px 24px;">
      <div style="font-size:10.5px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--muted);margin-bottom:12px;display:flex;align-items:center;gap:6px;">
        <i class="fa fa-users" style="color:var(--primary);"></i> Alumni in this Strand
      </div>
      <div id="vAlumniList" style="display:flex;flex-direction:column;gap:6px;max-height:200px;overflow-y:auto;">
        <div style="text-align:center;color:var(--muted);font-size:13px;padding:20px 0;">
          <i class="fa fa-users" style="font-size:24px;display:block;margin-bottom:8px;opacity:.3;"></i>
          No alumni registered yet.
        </div>
      </div>
    </div>

    <div class="pr-modal-footer">
      <button type="button" class="pr-btn pr-btn-view" style="color:var(--text)" onclick="window.closeView(null)">
        <i class="fa fa-xmark"></i> Close
      </button>
      <a href="{{ route('alumni.index') }}" class="alm-btn alm-btn-view" style="text-decoration:none;">
        <i class="fa fa-users"></i> View Alumni
      </a>
    </div>

  </div>
</div>

@endpush

@push('scripts')
  <script src="{{ asset('js/admin/strands.js') }}"></script>
@endpush