@extends('layouts.admin')

@section('title', 'Yearbook Builder')
@section('page-title', 'Yearbook Builder')

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/admin/yearbook.css') }}">
  <meta name="csrf-token"            content="{{ csrf_token() }}">
  <meta name="ai-chat-url"           content="{{ route('admin.ai.chat') }}">
  <meta name="yb-preview-url"        content="{{ route('yearbook.preview') }}">
  <meta name="yb-generate-url"       content="{{ route('yearbook.generate') }}">
  <meta name="yb-bulk-photos-url"    content="{{ route('yearbook.bulk.photos') }}">
  <meta name="yb-alumni-batch-url"   content="{{ route('yearbook.alumni.batch') }}">
  <meta name="yb-save-motto-url"     content="{{ route('yearbook.save.motto') }}">
@endpush

@section('content')

<div class="ybw-header">
  <div class="ybw-steps">
    <div class="ybw-step active" data-step="1">
      <div class="ybw-step-num">1</div>
      <div class="ybw-step-info">
        <span class="ybw-step-label">Select Batch</span>
        <span class="ybw-step-desc">Choose year &amp; strand</span>
      </div>
    </div>
    <div class="ybw-step-line"></div>
    <div class="ybw-step" data-step="2">
      <div class="ybw-step-num">2</div>
      <div class="ybw-step-info">
        <span class="ybw-step-label">Graduate Photos</span>
        <span class="ybw-step-desc">Upload &amp; add captions</span>
      </div>
    </div>
    <div class="ybw-step-line"></div>
    <div class="ybw-step" data-step="3">
      <div class="ybw-step-num">3</div>
      <div class="ybw-step-info">
        <span class="ybw-step-label">AI Content</span>
        <span class="ybw-step-desc">Generate text sections</span>
      </div>
    </div>
    <div class="ybw-step-line"></div>
    <div class="ybw-step" data-step="4">
      <div class="ybw-step-num">4</div>
      <div class="ybw-step-info">
        <span class="ybw-step-label">Build &amp; Send</span>
        <span class="ybw-step-desc">Generate PDF &amp; publish</span>
      </div>
    </div>
  </div>
</div>

<div class="ybw-panel" id="step-1">
  <div class="ybw-panel-hd">
    <div class="ybw-panel-icon" style="background:rgba(155,28,28,.10);color:#9b1c1c;">
      <i class="fa fa-calendar-days"></i>
    </div>
    <div>
      <div class="ybw-panel-title">Step 1 — Select Batch</div>
      <div class="ybw-panel-sub">Choose the graduating batch you want to build a yearbook for</div>
    </div>
  </div>
  <div class="ybw-panel-body">
    <div class="ybw-field-row">
      <div class="ybw-field">
        <label class="ybw-label">Batch Year <span class="ybw-required">*</span></label>
        <select id="sharedBatchYear" class="ybw-select" onchange="onBatchYearChange(this.value)">
          <option value="">— Select batch year —</option>
          @forelse($availableBatches ?? [] as $batch)
            <option value="{{ $batch }}">Batch {{ $batch }}</option>
          @empty
            <option value="" disabled>No alumni records yet — add alumni first</option>
          @endforelse
        </select>
      </div>
      <div class="ybw-field">
        <label class="ybw-label">Academic Strand</label>
        <select id="sharedStrand" class="ybw-select">
          <option value="">All Strands</option>
          @foreach(['STEM','ABM','HUMSS','GAS','TVL'] as $s)
            <option value="{{ $s }}">{{ $s }}</option>
          @endforeach
        </select>
      </div>
      <div class="ybw-field">
        <label class="ybw-label">Content Tone</label>
        <select id="sharedTone" class="ybw-select">
          <option value="formal">Formal &amp; Professional</option>
          <option value="warm">Warm &amp; Personal</option>
          <option value="inspirational">Inspirational</option>
          <option value="celebratory">Celebratory</option>
        </select>
      </div>
    </div>
    <div id="step1BatchInfo" class="ybw-info-box" style="display:none;">
      <i class="fa fa-circle-check" style="color:#16a34a;"></i>
      <span id="step1BatchInfoText"></span>
    </div>
    <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
      <button class="ybw-btn ybw-btn-primary" onclick="goToStep(2)" id="step1Next">
        Next: Upload Graduate Photos <i class="fa fa-arrow-right"></i>
      </button>
      <button class="ybw-btn ybw-btn-outline" onclick="openLibrary()">
        <i class="fa fa-book-open"></i> View Yearbook Library
        @if(count($yearbooks ?? []) > 0)
          <span class="ybw-lib-badge">{{ count($yearbooks) }}</span>
        @endif
      </button>
    </div>
  </div>
</div>

<div class="ybw-panel" id="step-2" style="display:none;">
  <div class="ybw-panel-hd">
    <div class="ybw-panel-icon" style="background:rgba(124,58,237,.10);color:#7c3aed;">
      <i class="fa fa-images"></i>
    </div>
    <div>
      <div class="ybw-panel-title">Step 2 — Graduate Photos &amp; Captions</div>
      <div class="ybw-panel-sub">Upload each graduate's portrait and edit their caption/quote below the photo</div>
    </div>
    <button class="ybw-btn ybw-btn-outline ybw-btn-sm" onclick="goToStep(1)">
      <i class="fa fa-arrow-left"></i> Back
    </button>
  </div>
  <div class="ybw-panel-body">

    <div id="gradLoading" style="text-align:center;padding:40px;color:var(--muted);font-size:13px;display:none;">
      <i class="fa fa-spinner fa-spin" style="font-size:24px;margin-bottom:12px;display:block;"></i>
      Loading graduates…
    </div>

    <div id="gradGrid" class="ybw-grad-grid"></div>

    <div class="ybw-save-bar" id="gradSaveBar" style="display:none;">
      <div class="ybw-save-bar-info">
        <i class="fa fa-circle-info" style="color:#7c3aed;"></i>
        <span id="gradSaveCount">0 photos</span> ready to save
      </div>
      <div style="display:flex;gap:10px;">
        <button class="ybw-btn ybw-btn-outline" onclick="clearAllPhotos()">
          <i class="fa fa-xmark"></i> Clear
        </button>
        <button class="ybw-btn ybw-btn-purple" onclick="submitBulkPhotos()" id="bulkUploadBtn">
          <i class="fa fa-cloud-arrow-up"></i> Save All Photos
        </button>
      </div>
    </div>

    <div id="bulkResult"></div>

    <div style="margin-top:24px;display:flex;gap:12px;">
      <button class="ybw-btn ybw-btn-outline" onclick="goToStep(1)">
        <i class="fa fa-arrow-left"></i> Back
      </button>
      <button class="ybw-btn ybw-btn-primary" onclick="goToStep(3)" id="step2Next">
        Next: Generate AI Content <i class="fa fa-arrow-right"></i>
      </button>
    </div>
  </div>
</div>

<div class="ybw-panel" id="step-3" style="display:none;">
  <div class="ybw-panel-hd">
    <div class="ybw-panel-icon" style="background:rgba(155,28,28,.10);color:#9b1c1c;">
      <i class="fa fa-wand-magic-sparkles"></i>
    </div>
    <div>
      <div class="ybw-panel-title">Step 3 — AI Yearbook Content</div>
      <div class="ybw-panel-sub">Generate and edit each section of the yearbook before building the PDF</div>
    </div>
    <button class="ybw-btn ybw-btn-outline ybw-btn-sm" onclick="goToStep(2)">
      <i class="fa fa-arrow-left"></i> Back
    </button>
  </div>
  <div class="ybw-panel-body">

    <div class="ybw-section-tabs" id="sectionTabs">
      <button class="ybw-tab active" data-type="foreword"        onclick="selectSection(this)"><i class="fa fa-book-open"></i> Foreword</button>
      <button class="ybw-tab"        data-type="batch_summary"   onclick="selectSection(this)"><i class="fa fa-users"></i> Batch Summary</button>
      <button class="ybw-tab"        data-type="dedication"      onclick="selectSection(this)"><i class="fa fa-heart"></i> Dedication</button>
      <button class="ybw-tab"        data-type="class_will"      onclick="selectSection(this)"><i class="fa fa-scroll"></i> Class Will</button>
      <button class="ybw-tab"        data-type="closing_message" onclick="selectSection(this)"><i class="fa fa-flag-checkered"></i> Closing</button>
    </div>

    <div class="ybw-ai-toolbar">
      <div style="font-size:12.5px;color:var(--muted);">
        <i class="fa fa-robot" style="color:#9b1c1c;"></i>
        AI will use batch <strong id="aiLabelBatch">—</strong> · strand <strong id="aiLabelStrand">All Strands</strong>
      </div>
      <div style="display:flex;gap:8px;">
        <button class="ybw-btn ybw-btn-outline ybw-btn-sm" onclick="generateSection()" id="aiRegenBtn">
          <i class="fa fa-rotate"></i> Regenerate
        </button>
        <button class="ybw-btn ybw-btn-primary ybw-btn-sm" onclick="generateSection()" id="aiGenBtn">
          <i class="fa fa-wand-magic-sparkles"></i> Generate
        </button>
      </div>
    </div>

    <div class="ybw-ai-loading" id="aiLoading" style="display:none;">
      <i class="fa fa-spinner fa-spin"></i> Generating…
    </div>

    <div class="ybw-content-editor" id="contentEditorWrap" style="display:none;">
      <div class="ybw-content-editor-hd">
        <span id="contentEditorLabel">Foreword</span>
        <div style="display:flex;gap:8px;">
          <button class="ybw-btn ybw-btn-outline ybw-btn-sm" onclick="copySection()">
            <i class="fa fa-copy"></i> <span id="copyBtnText">Copy</span>
          </button>
          <button class="ybw-btn ybw-btn-outline ybw-btn-sm" id="saveSectionBtn" onclick="saveSection()">
            <i class="fa fa-floppy-disk"></i> Save
          </button>
        </div>
      </div>
      <textarea class="ybw-content-textarea" id="contentTextarea" rows="12"
        placeholder="Generated content will appear here. You can edit it before saving."></textarea>
      <div class="ybw-content-saved" id="contentSaved" style="display:none;">
        <i class="fa fa-circle-check"></i> Content saved for this section
      </div>
    </div>

    <div class="ybw-sections-summary" id="sectionsSummary">
      <div class="ybw-ss-title"><i class="fa fa-list-check"></i> Section Status</div>
      <div class="ybw-ss-grid">
        <div class="ybw-ss-item" id="ss-foreword">        <i class="fa fa-circle-xmark"></i> Foreword</div>
        <div class="ybw-ss-item" id="ss-batch_summary">  <i class="fa fa-circle-xmark"></i> Batch Summary</div>
        <div class="ybw-ss-item" id="ss-dedication">     <i class="fa fa-circle-xmark"></i> Dedication</div>
        <div class="ybw-ss-item" id="ss-class_will">     <i class="fa fa-circle-xmark"></i> Class Will</div>
        <div class="ybw-ss-item" id="ss-closing_message"><i class="fa fa-circle-xmark"></i> Closing</div>
      </div>
    </div>

    <div style="margin-top:24px;display:flex;gap:12px;">
      <button class="ybw-btn ybw-btn-outline" onclick="goToStep(2)">
        <i class="fa fa-arrow-left"></i> Back
      </button>
      <button class="ybw-btn ybw-btn-primary" onclick="goToStep(4)">
        Next: Build &amp; Send <i class="fa fa-arrow-right"></i>
      </button>
    </div>
  </div>
</div>

<div class="ybw-panel" id="step-4" style="display:none;">
  <div class="ybw-panel-hd">
    <div class="ybw-panel-icon" style="background:rgba(22,163,74,.10);color:#16a34a;">
      <i class="fa fa-paper-plane"></i>
    </div>
    <div>
      <div class="ybw-panel-title">Step 4 — Build &amp; Send to Alumni</div>
      <div class="ybw-panel-sub">Generate the final PDF and publish it so alumni can download it</div>
    </div>
    <button class="ybw-btn ybw-btn-outline ybw-btn-sm" onclick="goToStep(3)">
      <i class="fa fa-arrow-left"></i> Back
    </button>
  </div>
  <div class="ybw-panel-body">

    <div class="ybw-build-summary" id="buildSummary">
      <div class="ybw-bs-row">
        <span class="ybw-bs-label"><i class="fa fa-calendar-days"></i> Batch Year</span>
        <span class="ybw-bs-val" id="bsBatch">—</span>
      </div>
      <div class="ybw-bs-row">
        <span class="ybw-bs-label"><i class="fa fa-layer-group"></i> Strand</span>
        <span class="ybw-bs-val" id="bsStrand">All Strands</span>
      </div>
      <div class="ybw-bs-row">
        <span class="ybw-bs-label"><i class="fa fa-user-graduate"></i> Graduates</span>
        <span class="ybw-bs-val" id="bsGrads">—</span>
      </div>
      <div class="ybw-bs-row">
        <span class="ybw-bs-label"><i class="fa fa-list-check"></i> Content Sections</span>
        <span class="ybw-bs-val" id="bsSections">—</span>
      </div>
    </div>

    <div class="ybw-divider"><span>Generate AI Yearbook PDF</span></div>

    <div class="ybw-build-actions">
      <div class="ybw-build-option" id="buildOption">
        <div class="ybw-bo-icon"><i class="fa fa-wand-magic-sparkles"></i></div>
        <div class="ybw-bo-text">
          <strong>Generate PDF with AI</strong>
          <span>Compiles photos &amp; content into a complete printable yearbook PDF</span>
        </div>
        <button class="ybw-btn ybw-btn-primary" onclick="previewYearbook()" id="previewBtn">
          <i class="fa fa-eye"></i> Preview &amp; Generate
        </button>
      </div>
    </div>

    <div class="ybw-progress-wrap" id="genProgress" style="display:none;">
      <div class="ybw-progress-label" id="genProgressLabel">Generating yearbook…</div>
      <div class="ybw-progress-bar"><div class="ybw-progress-fill" id="genProgressFill"></div></div>
    </div>

    <div id="genResult"></div>

    <div class="ybw-divider"><span>OR upload existing PDF</span></div>

    <form method="POST" action="{{ route('yearbook.store') }}"
          enctype="multipart/form-data" id="uploadForm" data-turbo="false">
      @csrf
      <input type="file" name="yearbook_file" id="fileInput"
             accept=".pdf,application/pdf" style="display:none"
             onchange="onFileSelected(this)">
      <input type="hidden" name="batch_year" id="uploadBatchYear">
      <div class="ybw-upload-zone" id="uploadZone" onclick="document.getElementById('fileInput').click()">
        <i class="fa fa-file-pdf ybw-upload-icon"></i>
        <div class="ybw-upload-title">Upload Existing PDF</div>
        <div class="ybw-upload-sub">Click to browse or drag &amp; drop · PDF only · Max 50MB</div>
        <div class="ybw-upload-sel" id="uploadSelInfo" style="display:none;">
          <i class="fa fa-file-pdf" style="color:#9b1c1c;"></i>
          <span id="uploadFileName"></span>
          <button type="submit" class="ybw-btn ybw-btn-primary ybw-btn-sm"
                  onclick="event.stopPropagation()">
            <i class="fa fa-cloud-arrow-up"></i> Upload
          </button>
        </div>
      </div>
    </form>

    <div class="ybw-divider"><span>Yearbook Library</span></div>
    <div class="ybw-library-toolbar">
      <input class="ybw-search" type="text" placeholder="Search yearbooks…"
             oninput="filterYearbooks(this.value)">
      <span class="ybw-library-count">
        <i class="fa fa-book-open"></i> {{ count($yearbooks ?? []) }} yearbooks
      </span>
    </div>
    <div class="ybw-library" id="ybLibrary">
      @forelse($yearbooks ?? [] as $yb)
      <div class="ybw-lib-row" data-title="{{ strtolower($yb['title']) }}">
        <div class="ybw-lib-icon"><i class="fa fa-file-pdf"></i></div>
        <div class="ybw-lib-info">
          <div class="ybw-lib-title">{{ $yb['title'] }}</div>
          <div class="ybw-lib-meta">Batch {{ $yb['batch'] }} · {{ $yb['size'] }} · {{ $yb['downloads'] ?? 0 }} downloads</div>
        </div>
        <div class="ybw-lib-actions">
          <a href="{{ route('yearbook.download', $yb['id']) }}" class="ybw-btn ybw-btn-sm ybw-btn-outline">
            <i class="fa fa-download"></i> Download
          </a>
          <form method="POST" action="{{ route('yearbook.destroy', $yb['id']) }}"
                onsubmit="return confirm('Delete {{ $yb['title'] }}?')" style="display:inline">
            @csrf @method('DELETE')
            <button type="submit" class="ybw-btn ybw-btn-sm ybw-btn-danger">
              <i class="fa fa-trash"></i>
            </button>
          </form>
        </div>
      </div>
      @empty
      <div class="ybw-lib-empty">
        <i class="fa fa-book"></i>
        <p>No yearbooks yet. Generate or upload one above.</p>
      </div>
      @endforelse
    </div>

  </div>
</div>

<div class="ybw-modal-backdrop" id="libraryModal" style="display:none;">
  <div class="ybw-modal" style="max-width:700px;">
    <div class="ybw-modal-hd">
      <span><i class="fa fa-book-open"></i> Yearbook Library</span>
      <button class="ybw-modal-close" onclick="closeLibrary()"><i class="fa fa-xmark"></i></button>
    </div>
    <div class="ybw-modal-body" style="padding:20px;overflow-y:auto;max-height:60vh;">
      <div class="ybw-library-toolbar" style="margin-bottom:16px;">
        <input class="ybw-search" type="text" placeholder="Search yearbooks…"
               oninput="filterLibraryModal(this.value)">
        <span class="ybw-library-count" id="libModalCount">
          <i class="fa fa-book-open"></i> {{ count($yearbooks ?? []) }} yearbooks
        </span>
      </div>
      <div id="libModalList">
        @forelse($yearbooks ?? [] as $yb)
        <div class="ybw-lib-row" data-title="{{ strtolower($yb['title']) }}">
          <div class="ybw-lib-icon"><i class="fa fa-file-pdf"></i></div>
          <div class="ybw-lib-info">
            <div class="ybw-lib-title">{{ $yb['title'] }}</div>
            <div class="ybw-lib-meta">Batch {{ $yb['batch'] }} · {{ $yb['size'] }} · {{ $yb['downloads'] ?? 0 }} downloads</div>
          </div>
          <div class="ybw-lib-actions">
            <a href="{{ route('yearbook.download', $yb['id']) }}" class="ybw-btn ybw-btn-sm ybw-btn-outline">
              <i class="fa fa-download"></i> Download
            </a>
            <form method="POST" action="{{ route('yearbook.destroy', $yb['id']) }}"
                  onsubmit="return confirm('Delete {{ $yb['title'] }}?')" style="display:inline">
              @csrf @method('DELETE')
              <button type="submit" class="ybw-btn ybw-btn-sm ybw-btn-danger">
                <i class="fa fa-trash"></i>
              </button>
            </form>
          </div>
        </div>
        @empty
        <div class="ybw-lib-empty">
          <i class="fa fa-book"></i>
          <p>No yearbooks yet. Generate or upload one to get started.</p>
        </div>
        @endforelse
      </div>
    </div>
    <div class="ybw-modal-ft">
      <span style="font-size:12px;color:var(--muted);"><i class="fa fa-circle-info"></i> Alumni can download published yearbooks from their dashboard.</span>
      <button class="ybw-btn ybw-btn-outline" onclick="closeLibrary()">Close</button>
    </div>
  </div>
</div>

<div class="ybw-modal-backdrop" id="previewModal" style="display:none;">
  <div class="ybw-modal">
    <div class="ybw-modal-hd">
      <span><i class="fa fa-eye"></i> Yearbook Preview</span>
      <button class="ybw-modal-close" onclick="closePreview()"><i class="fa fa-xmark"></i></button>
    </div>
    <div class="ybw-modal-body">
      <iframe id="previewFrame" class="ybw-preview-frame" src="about:blank"></iframe>
    </div>
    <div class="ybw-modal-ft">
      <button class="ybw-btn ybw-btn-outline" onclick="closePreview()">Close</button>
      <button class="ybw-btn ybw-btn-primary" onclick="saveYearbook()" id="saveYbBtn">
        <i class="fa fa-floppy-disk"></i> Save &amp; Publish to Alumni
      </button>
    </div>
  </div>
</div>

@endsection

@push('scripts')
  <div id="libFab" onclick="openLibrary()" title="View Yearbook Library"
    style="position:fixed;bottom:90px;right:28px;z-index:900;
      width:50px;height:50px;border-radius:50%;
      background:linear-gradient(135deg,#1d4ed8,#2563eb);
      color:#fff;font-size:18px;
      display:flex;align-items:center;justify-content:center;
      cursor:pointer;box-shadow:0 6px 20px rgba(29,78,216,.35);
      transition:transform .2s,box-shadow .2s;"
    onmouseover="this.style.transform='scale(1.1)'"
    onmouseout="this.style.transform='scale(1)'">
    <i class="fa fa-book-open"></i>
    @if(count($yearbooks ?? []) > 0)
    <span style="position:absolute;top:-4px;right:-4px;
      background:#9b1c1c;color:#fff;font-size:10px;font-weight:800;
      width:18px;height:18px;border-radius:50%;
      display:flex;align-items:center;justify-content:center;
      font-family:inherit;border:2px solid var(--surface);">
      {{ count($yearbooks) }}
    </span>
    @endif
  </div>
  <script src="{{ asset('js/admin/yearbook.js') }}"></script>
@endpush