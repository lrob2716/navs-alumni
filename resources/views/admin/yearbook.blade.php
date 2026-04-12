@extends('layouts.admin')

@section('title', 'Yearbook Files')
@section('page-title', 'Yearbook Files')

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/admin/yearbook.css') }}">
  <style>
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
    .yb-upload-zone:hover,
    .yb-upload-zone.drag-over {
      border-color: rgba(155,28,28,.45);
      background: rgba(155,28,28,.03);
    }
    .yb-upload-icon {
      font-size: 38px;
      color: var(--primary);
      margin-bottom: 12px;
      opacity: .7;
    }
    .yb-upload-title {
      font-size: 15px;
      font-weight: 700;
      color: var(--text);
      margin-bottom: 4px;
    }
    .yb-upload-sub {
      font-size: 12.5px;
      color: var(--muted);
      margin-bottom: 18px;
    }
    .yb-year-input {
      height: 40px;
      padding: 0 14px;
      border: 1.5px solid var(--border);
      border-radius: 10px;
      background: var(--surface);
      color: var(--text);
      font-size: 13px;
      font-family: inherit;
      outline: none;
      margin-bottom: 12px;
      width: 180px;
      display: block;
      margin: 0 auto 12px;
    }
    .yb-browse-btn {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      padding: 10px 22px;
      background: linear-gradient(135deg, var(--primary), #c41e1e);
      color: #fff;
      border: none;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 700;
      font-family: inherit;
      cursor: pointer;
      transition: transform .2s, box-shadow .2s;
      box-shadow: 0 4px 14px rgba(155,28,28,.30);
    }
    .yb-browse-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 22px rgba(155,28,28,.38);
    }
    .yb-selected-file {
      display: flex;
      align-items: center;
      gap: 10px;
      justify-content: center;
      margin-top: 14px;
      font-size: 13px;
      color: var(--text2);
    }
    .yb-selected-file .fa-file-pdf {
      color: var(--primary);
      font-size: 18px;
    }
    .yb-upload-btn {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 8px 18px;
      background: linear-gradient(135deg, #16a34a, #22c55e);
      color: #fff;
      border: none;
      border-radius: 9px;
      font-size: 12.5px;
      font-weight: 700;
      font-family: inherit;
      cursor: pointer;
      transition: transform .2s, box-shadow .2s;
      box-shadow: 0 4px 14px rgba(22,163,74,.30);
    }
    .yb-upload-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(22,163,74,.38);
    }
    .yb-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
      gap: 20px;
      padding: 24px;
    }
    .yb-card {
      border-radius: 16px;
      overflow: hidden;
      box-shadow: var(--shadow-sm);
      transition: transform .28s, box-shadow .28s;
      border: 1.5px solid var(--border);
      animation: fadeUp .5s both;
    }
    .yb-card:hover {
      transform: translateY(-6px);
      box-shadow: var(--shadow-lg);
    }
    .yb-card-cover {
      height: 140px;
      display: flex;
      align-items: center;
      justify-content: center;
      position: relative;
      overflow: hidden;
    }
    .yb-pink  .yb-card-cover { background: linear-gradient(135deg,#f43f5e,#fb7185); }
    .yb-green .yb-card-cover { background: linear-gradient(135deg,#16a34a,#4ade80); }
    .yb-blue  .yb-card-cover { background: linear-gradient(135deg,#2563eb,#60a5fa); }
    .yb-orange .yb-card-cover { background: linear-gradient(135deg,#ea580c,#fb923c); }
    .yb-purple .yb-card-cover { background: linear-gradient(135deg,#7c3aed,#a78bfa); }
    .yb-red   .yb-card-cover { background: linear-gradient(135deg,#9b1c1c,#c41e1e); }
    .yb-cover-icon {
      font-size: 52px;
      color: rgba(255,255,255,.85);
      filter: drop-shadow(0 4px 12px rgba(0,0,0,.20));
    }
    .yb-cover-shine {
      position: absolute;
      inset: 0;
      background: linear-gradient(135deg,rgba(255,255,255,.15) 0%,transparent 60%);
    }
    .yb-card-body {
      padding: 16px;
      background: var(--surface);
    }
    .yb-card-title {
      font-size: 14px;
      font-weight: 700;
      color: var(--text);
      margin-bottom: 4px;
    }
    .yb-card-meta {
      font-size: 11.5px;
      color: var(--muted);
      margin-bottom: 12px;
    }
    .yb-card-actions {
      display: flex;
      gap: 8px;
    }
    .yb-btn {
      flex: 1;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 5px;
      padding: 7px 10px;
      border-radius: 8px;
      font-size: 12px;
      font-weight: 700;
      font-family: inherit;
      cursor: pointer;
      border: none;
      transition: transform .18s, box-shadow .22s;
      text-decoration: none;
    }
    .yb-btn:hover { transform: translateY(-2px); }
    .yb-btn-download {
      background: linear-gradient(135deg,var(--primary),#c41e1e);
      color: #fff;
      box-shadow: 0 3px 10px rgba(155,28,28,.28);
    }
    .yb-btn-download:hover { box-shadow: 0 6px 16px rgba(155,28,28,.38); }
    .yb-btn-delete {
      background: var(--surface2);
      color: var(--muted);
      border: 1.5px solid var(--border) !important;
      flex: 0 0 auto;
    }
    .yb-btn-delete:hover { color: #dc2626; border-color: rgba(220,38,38,.35) !important; }
    .yb-alert {
      margin: 0 24px 16px;
      padding: 12px 16px;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .yb-alert-success {
      background: rgba(22,163,74,.10);
      border: 1px solid rgba(22,163,74,.25);
      color: #15803d;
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

  <div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:28px;">
    <div class="stat-card" style="--delay:.05s;--card-top:linear-gradient(90deg,#9b1c1c,#c8960c);--card-orb:radial-gradient(circle,rgba(155,28,28,0.08),transparent 70%)">
      <div class="stat-top">
        <div class="stat-icon ic1"><i class="fa fa-book"></i></div>
        <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 1</span>
      </div>
      <span class="stat-num" data-target="{{ $totalFiles ?? 0 }}">0</span>
      <span class="stat-label">Total Yearbooks</span>
      <div class="stat-shimmer"></div>
    </div>
    <div class="stat-card" style="--delay:.12s;--card-top:linear-gradient(90deg,#2563eb,#60a5fa);--card-orb:radial-gradient(circle,rgba(37,99,235,0.08),transparent 70%)">
      <div class="stat-top">
        <div class="stat-icon" style="background:linear-gradient(135deg,rgba(37,99,235,.12),rgba(96,165,250,.06));color:#2563eb;border:1px solid rgba(37,99,235,.15);width:52px;height:52px;border-radius:14px;display:grid;place-items:center;font-size:20px;">
          <i class="fa fa-hard-drive"></i>
        </div>
        <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 5%</span>
      </div>
      <span class="stat-num" data-target="{{ $totalSizeMB ?? 0 }}">0</span>
      <span class="stat-label">Total Size (MB)</span>
      <div class="stat-shimmer"></div>
    </div>
    <div class="stat-card" style="--delay:.19s;--card-top:linear-gradient(90deg,#16a34a,#4ade80);--card-orb:radial-gradient(circle,rgba(22,163,74,0.08),transparent 70%)">
      <div class="stat-top">
        <div class="stat-icon" style="background:linear-gradient(135deg,rgba(22,163,74,.12),rgba(74,222,128,.06));color:#16a34a;border:1px solid rgba(22,163,74,.15);width:52px;height:52px;border-radius:14px;display:grid;place-items:center;font-size:20px;">
          <i class="fa fa-calendar"></i>
        </div>
        <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 1</span>
      </div>
      <span class="stat-num" data-target="{{ $latestBatch ?? date('Y') }}">0</span>
      <span class="stat-label">Latest Batch</span>
      <div class="stat-shimmer"></div>
    </div>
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
          placeholder="Batch Year e.g. 2024"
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
        <p>No yearbook files yet.</p>
      </div>
      @endforelse
    </div>
  </div>

@endsection

@push('scripts')
  <script src="{{ asset('js/admin/yearbook.js') }}"></script>
@endpush