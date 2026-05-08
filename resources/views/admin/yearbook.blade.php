@extends('layouts.admin')

@section('title', 'Yearbook Files')
@section('page-title', 'Yearbook Files')

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/admin/yearbook.css') }}">
  <style>
    /* ── Upload zone ── */
    .yb-upload-zone {
      border: 2px dashed var(--border);
      border-radius: var(--radius);
      padding: 40px 24px;
      text-align: center;
      margin: 0 24px 24px;
      transition: border-color .28s, background .28s;
      background: var(--surface2);
      cursor: pointer;
    }
    .yb-upload-zone:hover, .yb-upload-zone.drag-over {
      border-color: rgba(155,28,28,.45);
      background: rgba(155,28,28,.03);
    }
    .yb-upload-icon  { font-size:38px; color:var(--primary); margin-bottom:12px; opacity:.7; }
    .yb-upload-title { font-size:15px; font-weight:700; color:var(--text); margin-bottom:4px; }
    .yb-upload-sub   { font-size:12.5px; color:var(--muted); margin-bottom:18px; }
    .yb-year-input {
      height:40px; padding:0 14px;
      border:1.5px solid var(--border); border-radius:10px;
      background:var(--surface); color:var(--text);
      font-size:13px; font-family:inherit; outline:none;
      width:180px; display:block; margin:0 auto 12px;
    }
    .yb-browse-btn {
      display:inline-flex; align-items:center; gap:7px;
      padding:10px 22px;
      background:linear-gradient(135deg,var(--primary),#c41e1e);
      color:#fff; border:none; border-radius:10px;
      font-size:13px; font-weight:700; font-family:inherit; cursor:pointer;
      transition:transform .2s, box-shadow .2s;
      box-shadow:0 4px 14px rgba(155,28,28,.30);
      position:relative; z-index:10;
    }
    .yb-browse-btn:hover { transform:translateY(-2px); box-shadow:0 8px 22px rgba(155,28,28,.38); }
    .yb-selected-file {
      display:flex; align-items:center; gap:10px;
      justify-content:center; margin-top:14px;
      font-size:13px; color:var(--text2);
    }
    .yb-selected-file .fa-file-pdf { color:var(--primary); font-size:18px; }
    .yb-upload-btn {
      display:inline-flex; align-items:center; gap:6px;
      padding:8px 18px;
      background:linear-gradient(135deg,#16a34a,#22c55e);
      color:#fff; border:none; border-radius:9px;
      font-size:12.5px; font-weight:700; font-family:inherit; cursor:pointer;
      transition:transform .2s, box-shadow .2s;
      box-shadow:0 4px 14px rgba(22,163,74,.30);
      position:relative; z-index:10;
    }
    .yb-upload-btn:hover { transform:translateY(-2px); box-shadow:0 8px 20px rgba(22,163,74,.38); }

    /* ── Yearbook grid cards ── */
    .yb-grid {
      display:grid;
      grid-template-columns:repeat(auto-fill,minmax(200px,1fr));
      gap:20px; padding:24px;
    }
    .yb-card {
      border-radius:16px; overflow:hidden;
      box-shadow:var(--shadow-sm);
      transition:transform .28s, box-shadow .28s;
      border:1.5px solid var(--border);
      animation:fadeUp .5s both;
    }
    .yb-card:hover { transform:translateY(-6px); box-shadow:var(--shadow-lg); }
    .yb-card-cover {
      height:140px; display:flex;
      align-items:center; justify-content:center;
      position:relative; overflow:hidden;
    }
    .yb-cover-icon { font-size:48px; opacity:.85; color:#fff; }
    .yb-cover-shine {
      position:absolute; inset:0;
      background:linear-gradient(135deg,rgba(255,255,255,.14),transparent 60%);
    }
    .yb-card.red    .yb-card-cover { background:linear-gradient(145deg,#9b1c1c,#7f1d1d); }
    .yb-card.blue   .yb-card-cover { background:linear-gradient(145deg,#1d4ed8,#1e3a8a); }
    .yb-card.green  .yb-card-cover { background:linear-gradient(145deg,#15803d,#14532d); }
    .yb-card.purple .yb-card-cover { background:linear-gradient(145deg,#7c3aed,#5b21b6); }
    .yb-card.gold   .yb-card-cover { background:linear-gradient(145deg,#b45309,#92400e); }
    .yb-card-body { padding:16px 18px; background:var(--surface); }
    .yb-card-title { font-size:14px; font-weight:800; color:var(--text); margin-bottom:4px; }
    .yb-card-meta  { font-size:12px; color:var(--muted); margin-bottom:12px; }
    .yb-card-actions { display:flex; gap:8px; align-items:center; }
    .yb-btn {
      flex:1; display:inline-flex; align-items:center; justify-content:center; gap:6px;
      padding:8px 10px; border-radius:9px;
      font-size:12.5px; font-weight:700; font-family:inherit;
      cursor:pointer; border:none; text-decoration:none;
      transition:all .22s; position:relative; z-index:10;
    }
    .yb-btn-download {
      background:linear-gradient(135deg,var(--primary),#c41e1e);
      color:#fff; box-shadow:0 3px 10px rgba(155,28,28,.28);
    }
    .yb-btn-download:hover { box-shadow:0 6px 16px rgba(155,28,28,.38); }
    .yb-btn-delete {
      background:var(--surface2); color:var(--muted);
      border:1.5px solid var(--border) !important; flex:0 0 auto;
    }
    .yb-btn-delete:hover { color:#dc2626; border-color:rgba(220,38,38,.35) !important; }

    /* ── AI Generator section ── */
    .yb-ai-panel {
      margin: 0 0 28px 0;
      background: var(--surface);
      border: 1.5px solid var(--border);
      border-radius: var(--radius);
      overflow: hidden;
      box-shadow: var(--shadow-sm);
    }
    .yb-ai-panel-hd {
      padding: 18px 24px;
      background: linear-gradient(135deg, var(--dark), var(--dark2, #111827));
      display: flex; align-items: center; justify-content: space-between;
      gap: 12px;
    }
    .yb-ai-panel-title {
      font-size: 15px; font-weight: 800; color: #fff;
      display: flex; align-items: center; gap: 9px;
    }
    .yb-ai-panel-title i { color: #f0c040; }
    .yb-ai-panel-sub { font-size: 12px; color: rgba(255,255,255,.45); margin-top: 2px; }
    .yb-ai-badge {
      display: inline-flex; align-items: center; gap: 5px;
      padding: 4px 11px; border-radius: 20px;
      background: rgba(240,192,64,.15);
      border: 1px solid rgba(240,192,64,.30);
      font-size: 11px; font-weight: 700; color: #f0c040;
    }

    .yb-ai-body { padding: 24px; }

    .yb-ai-filters {
      display: grid;
      grid-template-columns: 1fr 1fr 1fr auto;
      gap: 12px;
      margin-bottom: 18px;
      align-items: end;
    }
    .yb-ai-fg { display: flex; flex-direction: column; gap: 6px; }
    .yb-ai-label {
      font-size: 11px; font-weight: 700; text-transform: uppercase;
      letter-spacing: .08em; color: var(--muted);
    }
    .yb-ai-input, .yb-ai-select {
      height: 42px; padding: 0 14px;
      background: var(--surface2); border: 1.5px solid var(--border);
      border-radius: 10px; font-size: 13.5px; font-family: inherit;
      color: var(--text); outline: none;
      transition: border-color .2s, box-shadow .2s;
      -webkit-appearance: none;
    }
    .yb-ai-input:focus, .yb-ai-select:focus {
      border-color: rgba(155,28,28,.40);
      box-shadow: 0 0 0 3px rgba(155,28,28,.08);
    }
    .yb-ai-type-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
      gap: 8px;
      margin-bottom: 18px;
    }
    .yb-ai-type-btn {
      display: flex; align-items: center; gap: 8px;
      padding: 10px 14px; border-radius: 10px;
      background: var(--surface2); border: 1.5px solid var(--border);
      font-size: 12.5px; font-weight: 600; color: var(--text2);
      cursor: pointer; transition: all .2s; font-family: inherit;
      position: relative; z-index: 10;
    }
    .yb-ai-type-btn:hover { border-color: rgba(155,28,28,.30); color: var(--primary); background: rgba(155,28,28,.04); }
    .yb-ai-type-btn.active {
      border-color: var(--primary); background: rgba(155,28,28,.08);
      color: var(--primary);
    }
    .yb-ai-type-btn i { font-size: 14px; width: 16px; text-align: center; }

    .yb-ai-generate-btn {
      height: 42px; padding: 0 24px;
      background: linear-gradient(135deg, var(--primary), #c41e1e);
      color: #fff; border: none; border-radius: 10px;
      font-size: 13.5px; font-weight: 700; font-family: inherit;
      cursor: pointer; display: flex; align-items: center; gap: 8px;
      box-shadow: 0 4px 14px rgba(155,28,28,.30);
      transition: transform .2s, box-shadow .2s;
      position: relative; z-index: 10; white-space: nowrap;
    }
    .yb-ai-generate-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 22px rgba(155,28,28,.38); }
    .yb-ai-generate-btn:disabled { opacity: .6; cursor: not-allowed; transform: none; }

    .yb-ai-output-wrap {
      display: none;
      flex-direction: column; gap: 12px;
    }
    .yb-ai-output-wrap.visible { display: flex; }

    .yb-ai-output-hd {
      display: flex; align-items: center; justify-content: space-between; gap: 12px;
    }
    .yb-ai-output-label {
      font-size: 12px; font-weight: 700; text-transform: uppercase;
      letter-spacing: .08em; color: var(--muted);
      display: flex; align-items: center; gap: 7px;
    }
    .yb-ai-output-label i { color: #f0c040; }

    .yb-ai-output-actions { display: flex; gap: 8px; }
    .yb-ai-copy-btn, .yb-ai-regen-btn {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 7px 14px; border-radius: 8px;
      font-size: 12px; font-weight: 700; font-family: inherit;
      cursor: pointer; transition: all .2s;
      position: relative; z-index: 10;
    }
    .yb-ai-copy-btn {
      background: rgba(22,163,74,.10); color: #16a34a;
      border: 1.5px solid rgba(22,163,74,.25);
    }
    .yb-ai-copy-btn:hover { background: #16a34a; color: #fff; }
    .yb-ai-regen-btn {
      background: rgba(155,28,28,.08); color: var(--primary);
      border: 1.5px solid rgba(155,28,28,.20);
    }
    .yb-ai-regen-btn:hover { background: var(--primary); color: #fff; }

    .yb-ai-output {
      background: var(--surface2);
      border: 1.5px solid var(--border);
      border-radius: 12px;
      padding: 18px 20px;
      font-size: 13.5px; color: var(--text2);
      line-height: 1.75;
      white-space: pre-wrap;
      min-height: 120px;
      max-height: 420px;
      overflow-y: auto;
      font-family: inherit;
    }

    .yb-ai-loading {
      display: none;
      align-items: center; gap: 12px;
      padding: 16px; color: var(--muted); font-size: 13.5px;
    }
    .yb-ai-loading.show { display: flex; }
    .yb-ai-spinner {
      width: 20px; height: 20px; border-radius: 50%;
      border: 2.5px solid rgba(155,28,28,.15);
      border-top-color: var(--primary);
      animation: spin .8s linear infinite; flex-shrink: 0;
    }
    @keyframes spin { to { transform: rotate(360deg); } }

    .yb-alert {
      margin: 0 24px 16px;
      padding: 12px 16px; border-radius: 10px;
      font-size: 13px; font-weight: 600;
      display: flex; align-items: center; gap: 8px;
    }
    .yb-alert-success { background:rgba(22,163,74,.10); border:1px solid rgba(22,163,74,.25); color:#15803d; }

    @keyframes fadeUp {
      from { opacity:0; transform:translateY(16px); }
      to   { opacity:1; transform:none; }
    }

    @media (max-width: 768px) {
      .yb-ai-filters { grid-template-columns: 1fr 1fr; }
      .yb-ai-generate-btn { grid-column: 1/-1; }
      .yb-ai-type-grid { grid-template-columns: repeat(2,1fr); }
      .yb-grid { grid-template-columns: repeat(2,1fr); }
    }
    @media (max-width: 480px) {
      .yb-ai-filters { grid-template-columns: 1fr; }
      .yb-grid { grid-template-columns: 1fr; }
    }
  </style>
@endpush

@section('content')

  @if(session('success'))
    <div class="yb-alert yb-alert-success">
      <i class="fa fa-circle-check"></i> {{ session('success') }}
    </div>
  @endif

  <div class="page-header">
    <div class="page-title-wrap">
      <h1 class="page-title">Yearbook Files</h1>
      <p class="page-subtitle">Upload, manage, and download digital yearbooks for each batch.</p>
    </div>
  </div>

  {{-- ── Stats ── --}}
  <div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:28px;">

    {{-- Total Yearbooks --}}
    <div class="stat-card" style="--delay:.05s;--card-top:linear-gradient(90deg,#9b1c1c,#c8960c);--card-orb:radial-gradient(circle,rgba(155,28,28,0.08),transparent 70%)">
      <div class="stat-top">
        <div class="stat-icon ic1"><i class="fa fa-book"></i></div>
        <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 1</span>
      </div>
      <span class="stat-num" data-target="{{ $totalFiles ?? 0 }}">0</span>
      <span class="stat-label">Total Yearbooks</span>
      <div class="stat-shimmer"></div>
    </div>

    {{-- Total Size (MB) --}}
    <div class="stat-card" style="--delay:.12s;--card-top:linear-gradient(90deg,#2563eb,#60a5fa);--card-orb:radial-gradient(circle,rgba(37,99,235,0.08),transparent 70%)">
      <div class="stat-top">
        <div class="stat-icon" style="background:linear-gradient(135deg,rgba(37,99,235,.12),rgba(96,165,250,.06));color:#2563eb;border:1px solid rgba(37,99,235,.15);width:52px;height:52px;border-radius:14px;display:grid;place-items:center;font-size:20px;">
          <i class="fa fa-hard-drive"></i>
        </div>
        <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 5%</span>
      </div>
      <span class="stat-num" data-target="{{ round($totalSizeMB ?? 0) }}">0</span>
      <span class="stat-label">Total Size (MB)</span>
      <div class="stat-shimmer"></div>
    </div>

    {{-- Latest Batch — show "—" when null, skip counter animation to avoid "2,023" --}}
    <div class="stat-card" style="--delay:.19s;--card-top:linear-gradient(90deg,#16a34a,#4ade80);--card-orb:radial-gradient(circle,rgba(22,163,74,0.08),transparent 70%)">
      <div class="stat-top">
        <div class="stat-icon" style="background:linear-gradient(135deg,rgba(22,163,74,.12),rgba(74,222,128,.06));color:#16a34a;border:1px solid rgba(22,163,74,.15);width:52px;height:52px;border-radius:14px;display:grid;place-items:center;font-size:20px;">
          <i class="fa fa-calendar"></i>
        </div>
        <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 1</span>
      </div>
      @if($latestBatch ?? null)
        {{-- data-format="plain" tells the counter JS to skip toLocaleString so the year stays "2023" --}}
        <span class="stat-num" data-target="{{ $latestBatch }}" data-format="plain">{{ $latestBatch }}</span>
      @else
        <span class="stat-num" style="font-size:28px;line-height:1">—</span>
      @endif
      <span class="stat-label">Latest Batch</span>
      <div class="stat-shimmer"></div>
    </div>

    {{-- Total Downloads --}}
    <div class="stat-card" style="--delay:.26s;--card-top:linear-gradient(90deg,#7c3aed,#a78bfa);--card-orb:radial-gradient(circle,rgba(124,58,237,0.08),transparent 70%)">
      <div class="stat-top">
        <div class="stat-icon ic4"><i class="fa fa-download"></i></div>
        <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 8%</span>
      </div>
      <span class="stat-num" data-target="{{ $totalDownloads ?? 0 }}">0</span>
      <span class="stat-label">Total Downloads</span>
      <div class="stat-shimmer"></div>
    </div>

  </div>

  {{-- ══════════════════════════════════════════
       AI YEARBOOK GENERATOR
  ══════════════════════════════════════════ --}}
  <div class="yb-ai-panel" style="--delay:.20s">
    <div class="yb-ai-panel-hd">
      <div>
        <div class="yb-ai-panel-title">
          <i class="fa fa-wand-magic-sparkles"></i> AI Yearbook Content Generator
        </div>
        <div class="yb-ai-panel-sub">Generate professional yearbook content — forewords, batch summaries, graduate profiles, and more</div>
      </div>
      <span class="yb-ai-badge"><i class="fa fa-robot"></i> NAVS AI</span>
    </div>

    <div class="yb-ai-body">

      {{-- Filters row --}}
      <div class="yb-ai-filters">
        <div class="yb-ai-fg">
          <label class="yb-ai-label">Batch Year</label>
          <input type="number" id="aiBatchYear" class="yb-ai-input"
            placeholder="e.g. {{ date('Y') }}" min="1990" max="{{ date('Y') }}"
            value="{{ $latestBatch ?? date('Y') }}"/>
        </div>
        <div class="yb-ai-fg">
          <label class="yb-ai-label">Academic Strand</label>
          <select id="aiStrand" class="yb-ai-select">
            <option value="All Strands">All Strands</option>
            @foreach(['STEM','ABM','HUMSS','GAS','TVL'] as $s)
              <option value="{{ $s }}">{{ $s }}</option>
            @endforeach
          </select>
        </div>
        <div class="yb-ai-fg">
          <label class="yb-ai-label">Tone</label>
          <select id="aiTone" class="yb-ai-select">
            <option value="formal">Formal & Professional</option>
            <option value="warm">Warm & Personal</option>
            <option value="inspirational">Inspirational</option>
            <option value="celebratory">Celebratory</option>
          </select>
        </div>
        <button class="yb-ai-generate-btn" id="aiGenerateBtn" onclick="generateYearbookContent()">
          <i class="fa fa-wand-magic-sparkles"></i> Generate
        </button>
      </div>

      {{-- Content type selector --}}
      <div style="margin-bottom:14px">
        <div class="yb-ai-label" style="margin-bottom:8px">Content Type</div>
        <div class="yb-ai-type-grid">
          <button class="yb-ai-type-btn active" data-type="foreword" onclick="selectType(this)">
            <i class="fa fa-book-open"></i> Foreword
          </button>
          <button class="yb-ai-type-btn" data-type="batch_summary" onclick="selectType(this)">
            <i class="fa fa-users"></i> Batch Summary
          </button>
          <button class="yb-ai-type-btn" data-type="dedication" onclick="selectType(this)">
            <i class="fa fa-heart"></i> Dedication
          </button>
          <button class="yb-ai-type-btn" data-type="class_will" onclick="selectType(this)">
            <i class="fa fa-scroll"></i> Class Will
          </button>
          <button class="yb-ai-type-btn" data-type="closing_message" onclick="selectType(this)">
            <i class="fa fa-flag-checkered"></i> Closing Message
          </button>
          <button class="yb-ai-type-btn" data-type="graduate_profile" onclick="selectType(this)">
            <i class="fa fa-id-card"></i> Graduate Profile
          </button>
        </div>
      </div>

      {{-- Loading indicator --}}
      <div class="yb-ai-loading" id="aiLoading">
        <div class="yb-ai-spinner"></div>
        <span id="aiLoadingText">Generating content…</span>
      </div>

      {{-- Output --}}
      <div class="yb-ai-output-wrap" id="aiOutputWrap">
        <div class="yb-ai-output-hd">
          <span class="yb-ai-output-label">
            <i class="fa fa-wand-magic-sparkles"></i>
            <span id="aiOutputLabel">Generated Content</span>
          </span>
          <div class="yb-ai-output-actions">
            <button class="yb-ai-regen-btn" onclick="generateYearbookContent()">
              <i class="fa fa-rotate"></i> Regenerate
            </button>
            <button class="yb-ai-copy-btn" onclick="copyOutput()">
              <i class="fa fa-copy"></i> <span id="copyBtnText">Copy</span>
            </button>
          </div>
        </div>
        <div class="yb-ai-output" id="aiOutput"></div>
      </div>

    </div>
  </div>

  {{-- ── Upload Panel ── --}}
  <div class="panel" style="--delay:.28s;margin-bottom:28px;">
    <div class="panel-header">
      <h2 class="panel-title"><i class="fa fa-cloud-arrow-up"></i> Upload Yearbook</h2>
    </div>
    <div class="yb-upload-zone" id="uploadZone">
      <div class="yb-upload-icon"><i class="fa fa-cloud-arrow-up"></i></div>
      <p class="yb-upload-title">Upload Yearbook File</p>
      <p class="yb-upload-sub">Click to browse or drag and drop PDF files</p>
      <form method="POST" action="{{ route('yearbook.store') }}"
            enctype="multipart/form-data" id="uploadForm" data-turbo="false">
        @csrf
        <input type="file" name="yearbook_file" id="fileInput" accept=".pdf" style="display:none"/>
        <input type="number" name="batch_year" id="batchYear"
          placeholder="Batch Year e.g. {{ date('Y') }}"
          class="yb-year-input" min="1990" max="2099"/>
        <button type="button" class="yb-browse-btn"
          onclick="document.getElementById('fileInput').click()">
          <i class="fa fa-folder-open"></i> Browse File
        </button>
        <div class="yb-selected-file" id="selectedFile" style="display:none">
          <i class="fa fa-file-pdf"></i>
          <span id="selectedFileName">No file chosen</span>
          <button type="submit" class="yb-upload-btn">
            <i class="fa fa-cloud-arrow-up"></i> Upload
          </button>
        </div>
      </form>
    </div>
  </div>

  {{-- ── Library ── --}}
  <div class="panel" style="--delay:.34s">
    <div class="panel-header">
      <h2 class="panel-title"><i class="fa fa-book-open"></i> Yearbook Library</h2>
      <span class="panel-badge" id="ybCount">{{ count($yearbooks ?? []) }} files</span>
    </div>
    <div class="yb-grid" id="ybGrid">
      @forelse($yearbooks ?? [] as $yb)
      <div class="yb-card {{ $yb['color'] }}" data-title="{{ strtolower($yb['title']) }}">
        <div class="yb-card-cover">
          <i class="fa fa-book-open yb-cover-icon"></i>
          <div class="yb-cover-shine"></div>
        </div>
        <div class="yb-card-body">
          <h3 class="yb-card-title">{{ $yb['title'] }}</h3>
          <p class="yb-card-meta">{{ $yb['batch'] }} &bull; {{ $yb['size'] }}</p>
          <div class="yb-card-actions">
            <a href="{{ route('yearbook.download', $yb['id']) }}" class="yb-btn yb-btn-download">
              <i class="fa fa-download"></i> Download
            </a>
            <form method="POST" action="{{ route('yearbook.destroy', $yb['id']) }}"
              onsubmit="return confirm('Delete {{ $yb['title'] }}?')" style="display:inline">
              @csrf @method('DELETE')
              <button type="submit" class="yb-btn yb-btn-delete">
                <i class="fa fa-trash"></i>
              </button>
            </form>
          </div>
        </div>
      </div>
      @empty
      <div class="pr-empty" style="grid-column:1/-1">
        <i class="fa fa-book"></i>
        <p>No yearbook files yet. Upload your first one above!</p>
      </div>
      @endforelse
    </div>
  </div>

@endsection

@push('scripts')
<script src="{{ asset('js/admin/yearbook.js') }}"></script>
<script>
/* ── AI Yearbook Generator ── */
const CSRF   = document.querySelector('meta[name="csrf-token"]')?.content || '';
const AI_URL = '{{ route("admin.ai.chat") }}';

let selectedType = 'foreword';
const typeLabels = {
  foreword:        "Foreword / Principal's Message",
  batch_summary:   'Batch Summary',
  dedication:      'Dedication Page',
  class_will:      'Class Will & Testament',
  closing_message: 'Closing / Farewell Message',
  graduate_profile:'Graduate Profile Template',
};

/* Make output div contenteditable so it's manually editable */
document.addEventListener('DOMContentLoaded', () => {
  const out = document.getElementById('aiOutput');
  if (out) {
    out.setAttribute('contenteditable', 'true');
    out.setAttribute('role', 'textbox');
    out.setAttribute('aria-multiline', 'true');
    out.setAttribute('aria-label', 'Generated content — editable');
    out.setAttribute('spellcheck', 'true');
    out.style.cursor = 'text';

    let counter = document.getElementById('aiCharCount');
    if (!counter) {
      counter = document.createElement('div');
      counter.id = 'aiCharCount';
      counter.className = 'yb-ai-char-count';
      out.insertAdjacentElement('afterend', counter);
    }
    const updateCount = () => {
      const len = (out.innerText || '').replace(/\n/g,'').length;
      counter.textContent = len + ' characters';
    };
    out.addEventListener('input', updateCount);
    updateCount();
  }
});

window.selectType = function(btn) {
  document.querySelectorAll('.yb-ai-type-btn').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  selectedType = btn.dataset.type;
};

window.generateYearbookContent = function() {
  const year   = document.getElementById('aiBatchYear')?.value || '{{ date("Y") }}';
  const strand = document.getElementById('aiStrand')?.value || 'All Strands';
  const tone   = document.getElementById('aiTone')?.value   || 'formal';
  const label  = typeLabels[selectedType] || selectedType;

  const toneMap = {
    formal:        'formal and professional',
    warm:          'warm and personal',
    inspirational: 'inspirational and motivational',
    celebratory:   'celebratory and joyful',
  };

  const prompt = `Generate a ${label} for the NAVS (Northern Antique Vocational School) Yearbook.
Batch Year: ${year}
Strand: ${strand}
Tone: ${toneMap[tone] || tone}

Requirements:
- Specific to NAVS and relevant to ${strand === 'All Strands' ? 'all strands' : `the ${strand} strand`}
- Batch year is ${year}
- Length: 2-4 paragraphs (or a structured template if it is a profile)
- ${toneMap[tone] || tone} tone
- Include references to academic excellence, NAVS values, and future aspirations
- Ready to copy-paste directly into a yearbook

Generate the ${label} now:`;

  const loadEl  = document.getElementById('aiLoading');
  const outWrap = document.getElementById('aiOutputWrap');
  const outEl   = document.getElementById('aiOutput');
  const genBtn  = document.getElementById('aiGenerateBtn');
  const loadTxt = document.getElementById('aiLoadingText');

  if (loadEl)  loadEl.classList.add('show');
  if (outWrap) outWrap.classList.remove('visible');
  if (genBtn)  genBtn.disabled = true;
  if (loadTxt) loadTxt.textContent = `Generating ${label}…`;

  fetch(AI_URL, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
    body: JSON.stringify({ message: prompt, history: [] }),
  })
  .then(r => r.json())
  .then(data => {
    if (loadEl)  loadEl.classList.remove('show');
    if (genBtn)  genBtn.disabled = false;

    const content = data.reply || 'No content generated. Please try again.';

    if (outEl) {
      outEl.innerText = content;
      outEl.dispatchEvent(new Event('input'));
    }

    const labelEl = document.getElementById('aiOutputLabel');
    if (labelEl) {
      labelEl.textContent = `${label} — Batch ${year}${strand !== 'All Strands' ? ' · ' + strand : ''}`;
    }

    if (outWrap) {
      outWrap.classList.add('visible');
      outWrap.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
  })
  .catch(() => {
    if (loadEl)  loadEl.classList.remove('show');
    if (genBtn)  genBtn.disabled = false;
    if (outEl)   outEl.innerText = 'Error generating content. Please check your connection and try again.';
    if (outWrap) outWrap.classList.add('visible');
  });
};

window.copyOutput = function() {
  const out = document.getElementById('aiOutput');
  if (!out) return;
  const text = out.innerText || out.textContent || '';
  if (!text.trim()) return;
  navigator.clipboard.writeText(text).then(() => {
    const btn = document.getElementById('copyBtnText');
    if (btn) { btn.textContent = 'Copied!'; setTimeout(() => btn.textContent = 'Copy', 2200); }
  }).catch(() => {
    const ta = document.createElement('textarea');
    ta.value = text;
    document.body.appendChild(ta);
    ta.select();
    document.execCommand('copy');
    ta.remove();
  });
};
</script>
@endpush