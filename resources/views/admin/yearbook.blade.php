@extends('layouts.admin')

@section('title', 'Yearbook Builder')
@section('page-title', 'Yearbook Builder')

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/admin/yearbook.css') }}">
  <meta name="yb-routes" content="{{ json_encode([
    'ai'           => route('admin.ai.chat'),
    'print'        => route('yearbook.print'),
    'generate'     => route('yearbook.generate'),
    'checklist'    => route('yearbook.checklist'),
    'graduates'    => route('yearbook.alumni.batch'),
    'gradInfo'     => route('yearbook.save.motto'),
    'bulkSection'  => route('yearbook.bulk.section'),
    'programme'    => route('yearbook.programme.get'),
    'honors'       => route('yearbook.honors.save'),
    'sections'     => route('yearbook.sections.get'),
    'masterSections' => route('sections.all'),
    'staff'        => route('yearbook.staff.get'),
    'verses'       => route('yearbook.verses.get'),
    'content'      => route('yearbook.content.get'),
    'photo'        => route('yearbook.photo.upload'),
    'photoDelete'  => route('yearbook.photo.delete'),
    'photoSwap'    => route('yearbook.photo.swap'),
    'photoList'    => route('yearbook.photo.list'),
    'events'       => route('yearbook.events.index'),
    'eventsAlbum'  => route('yearbook.events.album'),
    'download'     => route('yearbook.download', '__ID__'),
    'destroy'      => route('yearbook.destroy', '__ID__'),
    'bulkDestroy'  => route('yearbook.bulk.destroy'),
  ]) }}">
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
        <span class="ybw-step-label">Content &amp; Pages</span>
        <span class="ybw-step-desc">Text, pictures &amp; fonts</span>
      </div>
    </div>
    <div class="ybw-step-line"></div>
    <div class="ybw-step" data-step="4">
      <div class="ybw-step-num">4</div>
      <div class="ybw-step-info">
        <span class="ybw-step-label">Build &amp; Send</span>
        <span class="ybw-step-desc">Preview, print &amp; publish</span>
      </div>
    </div>
  </div>
</div>

{{-- ============ STEP 1 — SELECT BATCH ============ --}}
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
        <label class="ybw-label" for="sharedBatchYear">Batch Year <span class="ybw-required">*</span></label>
        <select id="sharedBatchYear" class="ybw-select" onchange="onBatchYearChange(this.value)">
          <option value="">— Select batch year —</option>
          @forelse($availableBatches as $batch)
            <option value="{{ $batch }}">{{ $batch }}</option>
          @empty
            <option disabled>No batches found</option>
          @endforelse
        </select>
      </div>
      <div class="ybw-field">
        <label class="ybw-label" for="sharedStrand">Strand <span class="ybw-optional">(optional)</span></label>
        <select id="sharedStrand" class="ybw-select" onchange="onStrandChange()">
          <option value="">— All Strands —</option>
          @foreach($strands as $code)
            <option value="{{ $code }}">{{ $code }}</option>
          @endforeach
        </select>
      </div>
      <div class="ybw-field">
        <label class="ybw-label" for="sharedTone">AI Writing Tone <span class="ybw-optional">(optional)</span></label>
        <select id="sharedTone" class="ybw-select">
          <option value="formal">Formal</option>
          <option value="warm">Warm</option>
          <option value="inspirational">Inspirational</option>
          <option value="celebratory">Celebratory</option>
        </select>
      </div>
      <div class="ybw-field">
        <label class="ybw-label" for="sharedPaperSize">Page Size</label>
        <select id="sharedPaperSize" class="ybw-select">
          <option value="letter" selected>Short / Letter (8.5&quot; x 11&quot;)</option>
          <option value="a4">A4 (8.27&quot; x 11.69&quot;)</option>
          <option value="legal">Legal (8.5&quot; x 14&quot;)</option>
        </select>
      </div>
    </div>

    <div class="ybw-info-box" id="step1BatchInfo" style="display:none;">
      <i class="fa fa-circle-info"></i>
      <span id="step1BatchInfoText"></span>
    </div>

    <div style="margin-top:24px;">
      <button class="ybw-btn ybw-btn-primary" onclick="goToStep(2)" id="step1Next" disabled>
        Next: Graduate Photos <i class="fa fa-arrow-right"></i>
      </button>
    </div>
  </div>
</div>

{{-- ============ STEP 2 — GRADUATE PHOTOS ============ --}}
<div class="ybw-panel" id="step-2" style="display:none;">
  <div class="ybw-panel-hd">
    <div class="ybw-panel-icon" style="background:rgba(37,99,235,.10);color:#2563eb;">
      <i class="fa fa-images"></i>
    </div>
    <div>
      <div class="ybw-panel-title">Step 2 — Graduate Photos</div>
      <div class="ybw-panel-sub">Add each graduate&rsquo;s portrait and yearbook details. Changes save automatically.</div>
    </div>
    <button class="ybw-btn ybw-btn-outline ybw-btn-sm" onclick="goToStep(1)">
      <i class="fa fa-arrow-left"></i> Back
    </button>
  </div>
  <div class="ybw-panel-body">

    <div class="yb-dropzone" id="gradBulkDrop">
      <i class="fa fa-cloud-arrow-up"></i>
      <div>
        <strong>Drag &amp; drop portraits here</strong>, or
        <button type="button" class="yb-link" onclick="document.getElementById('bulkPhotoInput').click()">browse for files</button>.
        <div class="ybw-hint" style="margin:4px 0 0;">
          Each file is matched to a graduate by its name, e.g. <code>Juan_Dela_Cruz.jpg</code>.
          You can also click a card&rsquo;s picture, or drop a photo straight onto it.
        </div>
      </div>
      <input type="file" id="bulkPhotoInput" multiple accept="image/*" hidden onchange="onBulkPhotosSelected(this.files); this.value='';">
    </div>

    <div id="gradLoading" class="yb-loading" style="display:none;">
      <i class="fa fa-spinner fa-spin"></i> Loading graduates…
    </div>

    <div id="graduatesGrid" class="ybw-grads-grid"></div>

    <div style="margin-top:24px;display:flex;gap:12px;">
      <button class="ybw-btn ybw-btn-outline" onclick="goToStep(1)">
        <i class="fa fa-arrow-left"></i> Back
      </button>
      <button class="ybw-btn ybw-btn-primary" onclick="goToStep(3)">
        Next: Content &amp; Pages <i class="fa fa-arrow-right"></i>
      </button>
    </div>
  </div>
</div>

{{-- ============ STEP 3 — CONTENT & PAGES ============ --}}
<div class="ybw-panel" id="step-3" style="display:none;">
  <div class="ybw-panel-hd">
    <div class="ybw-panel-icon" style="background:rgba(155,28,28,.10);color:#9b1c1c;">
      <i class="fa fa-wand-magic-sparkles"></i>
    </div>
    <div>
      <div class="ybw-panel-title">Step 3 — Content &amp; Pages</div>
      <div class="ybw-panel-sub">Fill in every page of the yearbook: messages, programme, pictures, wording and fonts</div>
    </div>
    <button class="ybw-btn ybw-btn-outline ybw-btn-sm" onclick="goToStep(2)">
      <i class="fa fa-arrow-left"></i> Back
    </button>
  </div>
  <div class="ybw-panel-body">

    <div class="ybw-ai-toolbar">
      <div style="font-size:12.5px;color:var(--muted);">
        <i class="fa fa-calendar-days"></i> Batch <strong id="aiLabelBatch" style="color:var(--text);">—</strong>
        &nbsp;&middot;&nbsp;
        <i class="fa fa-layer-group"></i> <strong id="aiLabelStrand" style="color:var(--text);">All Strands</strong>
      </div>
      <div class="yb-tip"><i class="fa fa-hand-pointer"></i> Click any picture to edit it, drop a file on it to replace it, or drag one picture onto another to swap them.</div>
    </div>

    <div id="sectionTabs">
      <div class="ybw-tab-group">
        <div class="ybw-tab-group-label"><i class="fa fa-envelope-open-text"></i> Messages</div>
        <div class="ybw-section-tabs">
          <button class="ybw-tab active" data-type="secretary_message" onclick="selectSection(this)"><i class="fa fa-landmark"></i> Secretary's Message</button>
          <button class="ybw-tab" data-type="principal_message" onclick="selectSection(this)"><i class="fa fa-user-tie"></i> Principal's Message</button>
          <button class="ybw-tab" data-type="mayor_message"     onclick="selectSection(this)"><i class="fa fa-building-columns"></i> Mayor's Message</button>
          <button class="ybw-tab" data-type="adviser_message"   onclick="selectSection(this)"><i class="fa fa-person-chalkboard"></i> Class Adviser's Message</button>
          <button class="ybw-tab" data-type="cover_story"       onclick="selectSection(this)"><i class="fa fa-scroll"></i> Cover Story &amp; Places</button>
          <button class="ybw-tab" data-type="faculty_list"      onclick="selectSection(this)"><i class="fa fa-chalkboard-user"></i> Faculty List</button>
        </div>
      </div>
      <div class="ybw-tab-group">
        <div class="ybw-tab-group-label"><i class="fa fa-graduation-cap"></i> Programme &amp; Honors</div>
        <div class="ybw-section-tabs">
          <button class="ybw-tab" data-type="commencement" onclick="selectSection(this)"><i class="fa fa-graduation-cap"></i> Commencement</button>
          <button class="ybw-tab" data-type="honors"       onclick="selectSection(this)"><i class="fa fa-award"></i> Honor Students</button>
          <button class="ybw-tab" data-type="advisers"     onclick="selectSection(this)"><i class="fa fa-layer-group"></i> Sections &amp; Advisers</button>
        </div>
      </div>
      <div class="ybw-tab-group">
        <div class="ybw-tab-group-label"><i class="fa fa-images"></i> Custom Pages &amp; Photos</div>
        <div class="ybw-section-tabs">
          <button class="ybw-tab" data-type="words_heart" onclick="selectSection(this)"><i class="fa fa-heart"></i> Words From The Heart</button>
          <button class="ybw-tab" data-type="staff"       onclick="selectSection(this)"><i class="fa fa-users"></i> Staff</button>
          <button class="ybw-tab" data-type="verses"      onclick="selectSection(this)"><i class="fa fa-music"></i> Verses</button>
          <button class="ybw-tab" data-type="events"      onclick="selectSection(this)"><i class="fa fa-camera-retro"></i> Events Album</button>
        </div>
      </div>
      <div class="ybw-tab-group">
        <div class="ybw-tab-group-label"><i class="fa fa-pen-ruler"></i> Wording &amp; Design</div>
        <div class="ybw-section-tabs">
          <button class="ybw-tab" data-type="page_text"   onclick="selectSection(this)"><i class="fa fa-font"></i> Page Text</button>
          <button class="ybw-tab" data-type="fonts"       onclick="selectSection(this)"><i class="fa fa-palette"></i> Fonts &amp; Style</button>
          <button class="ybw-tab" data-type="page_images" onclick="selectSection(this)"><i class="fa fa-panorama"></i> Page Pictures</button>
        </div>
      </div>
    </div>

    {{-- Message editor (the six "Messages" tabs) --}}
    <div class="ybw-content-area" id="messagePanel">
      <div class="ybw-content-toolbar">
        <div>
          <div class="ybw-content-section-title" id="contentSectionTitle">Secretary's Message</div>
          <div class="ybw-content-section-sub" id="contentSectionSub">Congratulatory message from the DepEd Secretary</div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          <button class="ybw-btn ybw-btn-outline ybw-btn-sm" id="genBtn" onclick="generateSection()">
            <i class="fa fa-wand-magic-sparkles"></i> Write with AI
          </button>
          <button class="ybw-btn ybw-btn-outline ybw-btn-sm" onclick="copySection()">
            <i class="fa fa-copy"></i> <span id="copyBtnText">Copy</span>
          </button>
          <button class="ybw-btn ybw-btn-primary ybw-btn-sm" id="saveSectionBtn" onclick="saveSection()">
            <i class="fa fa-floppy-disk"></i> Save
          </button>
        </div>
      </div>

      <div class="yb-message-meta" id="messageFields" style="display:none;">
        <div id="personPhotoSlot"></div>
        <div class="ybw-field-row" style="margin-bottom:0;flex:1;">
          <div class="ybw-field">
            <label class="ybw-label" for="messageNameInput">Name</label>
            <input type="text" id="messageNameInput" class="ybw-select" placeholder="e.g. Juan Dela Cruz" maxlength="120">
          </div>
          <div class="ybw-field">
            <label class="ybw-label" for="messageTitleInput">Title / Position</label>
            <input type="text" id="messageTitleInput" class="ybw-select" placeholder="e.g. Principal III" maxlength="120">
          </div>
        </div>
      </div>

      <textarea class="ybw-content-textarea" id="contentTextarea"
        placeholder="Type the text here, or use “Write with AI” to draft it. Click Save to keep it."></textarea>
      <div class="ybw-content-saved" id="contentSaved" style="display:none;">
        <i class="fa fa-circle-check"></i> Saved for this batch
      </div>
    </div>

    {{-- Every other tab renders into its own panel --}}
    @foreach(['places', 'commencement', 'honors', 'advisers', 'words_heart', 'staff', 'verses', 'events', 'page_text', 'fonts', 'page_images'] as $panel)
      <div class="ybw-comm-panel yb-tab-panel" id="ybPanel-{{ $panel }}" style="display:none;"></div>
    @endforeach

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

{{-- ============ STEP 4 — BUILD & SEND ============ --}}
<div class="ybw-panel" id="step-4" style="display:none;">
  <div class="ybw-panel-hd">
    <div class="ybw-panel-icon" style="background:rgba(22,163,74,.10);color:#16a34a;">
      <i class="fa fa-paper-plane"></i>
    </div>
    <div>
      <div class="ybw-panel-title">Step 4 — Build &amp; Send to Alumni</div>
      <div class="ybw-panel-sub">Check the contents, preview the PDF, then print it or publish it to the batch</div>
    </div>
    <button class="ybw-btn ybw-btn-outline ybw-btn-sm" onclick="goToStep(3)">
      <i class="fa fa-arrow-left"></i> Back
    </button>
  </div>
  <div class="ybw-panel-body">

    <div class="ybw-build-summary">
      <div class="ybw-bs-item"><span class="ybw-bs-label">Batch Year</span><span class="ybw-bs-val" id="bsBatch">—</span></div>
      <div class="ybw-bs-item"><span class="ybw-bs-label">Strand</span><span class="ybw-bs-val" id="bsStrand">—</span></div>
      <div class="ybw-bs-item"><span class="ybw-bs-label">Graduates</span><span class="ybw-bs-val" id="bsGrads">—</span></div>
      <div class="ybw-bs-item"><span class="ybw-bs-label">Contents Ready</span><span class="ybw-bs-val" id="bsReady">—</span></div>
    </div>

    <div class="yb-checklist" id="ybChecklist"></div>

    <div class="yb-print-mode">
      <div class="ybw-field" style="max-width:340px;">
        <label class="ybw-label" for="sharedPrintMode">Hard-copy Printing</label>
        <select id="sharedPrintMode" class="ybw-select" onchange="onPrintModeChange(this.value)">
          <option value="duplex" selected>Double-sided (back-to-back)</option>
          <option value="single">Single-sided</option>
        </select>
      </div>
      <p class="ybw-hint" id="printModeHint" style="margin:0;flex:1;min-width:240px;"></p>
    </div>

    <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:20px;">
      <button class="ybw-btn ybw-btn-primary" id="buildPreviewBtn" onclick="buildPreview()">
        <i class="fa fa-eye"></i> Build &amp; Preview
      </button>
    </div>

    <div class="ybw-progress" id="genProgress" style="display:none;">
      <div class="ybw-progress-label" id="genProgressLabel">Publishing…</div>
      <div class="ybw-progress-bar"><div class="ybw-progress-fill" id="genProgressFill"></div></div>
    </div>

    <div id="genResult"></div>
  </div>
</div>

{{-- ============ PUBLISHED YEARBOOKS ============ --}}
<div class="ybw-library" id="ybLibrarySection" style="margin-top:28px;">
  <div class="ybw-library-toolbar">
    <h3 style="font-size:15px;font-weight:800;color:var(--text);margin:0;">
      <i class="fa fa-book-open"></i> Published Yearbooks
    </h3>
    <input class="ybw-search" type="text" id="ybLibrarySearch" name="ybLibrarySearch"
           placeholder="Search yearbooks…" aria-label="Search yearbooks"
           oninput="filterYearbooks(this.value)">
    <span class="ybw-library-count" id="ybLibraryCount"></span>
  </div>

  <details class="yb-upload-pdf" {{ $errors->any() ? 'open' : '' }}>
    <summary><i class="fa fa-arrow-up-from-bracket"></i> Already have a finished yearbook PDF? Upload it instead</summary>
    <form method="POST" action="{{ route('yearbook.store') }}" enctype="multipart/form-data" data-turbo="false">
      @csrf
      <input type="number" name="batch_year" class="ybw-select" min="1990" max="2099" required
             placeholder="Batch year" aria-label="Batch year" value="{{ old('batch_year') }}" style="width:140px;">
      <input type="file" name="yearbook_file" accept="application/pdf" required aria-label="Yearbook PDF">
      <button type="submit" class="ybw-btn ybw-btn-outline ybw-btn-sm"><i class="fa fa-cloud-arrow-up"></i> Upload &amp; Publish</button>
    </form>
  </details>

  <div class="ybw-lib-bulkbar" id="ybBulkBar" style="display:none;">
    <label class="yb-check-label">
      <input type="checkbox" id="ybSelectAll" onchange="ybToggleAll(this)"> Select all
    </label>
    <span id="ybSelCount" style="font-size:12px;color:var(--muted);"></span>
    <button type="button" class="ybw-btn ybw-btn-danger ybw-btn-sm" id="ybBulkDelBtn"
            onclick="ybBulkDelete()" disabled style="margin-left:auto;">
      <i class="fa fa-trash"></i> Delete Selected
    </button>
  </div>

  <div id="ybLibrary">
    @forelse($yearbooks as $yb)
    <div class="ybw-lib-row" data-id="{{ $yb['id'] }}" data-title="{{ strtolower($yb['title']) }}">
      <input type="checkbox" class="ybw-lib-check" value="{{ $yb['id'] }}" onchange="ybUpdateBulk()" aria-label="Select {{ $yb['title'] }}">
      <div class="ybw-lib-icon"><i class="fa fa-file-pdf"></i></div>
      <div class="ybw-lib-info">
        <div class="ybw-lib-title">{{ $yb['title'] }}</div>
        <div class="ybw-lib-meta">Batch {{ $yb['batch_year'] }} &middot; {{ $yb['size'] }} &middot; {{ $yb['downloads'] }} download{{ $yb['downloads'] == 1 ? '' : 's' }} &middot; updated {{ $yb['updated'] }}</div>
      </div>
      <div class="ybw-lib-actions">
        <button type="button" class="ybw-btn ybw-btn-sm ybw-btn-outline" title="Open this batch in the builder to edit its pictures and text, then publish again"
                onclick="editYearbook('{{ $yb['batch_year'] }}', '{{ $yb['strand'] }}')">
          <i class="fa fa-pen-to-square"></i> Edit
        </button>
        <a href="{{ route('yearbook.download', $yb['id']) }}" class="ybw-btn ybw-btn-sm ybw-btn-outline" data-turbo="false">
          <i class="fa fa-download"></i> Download
        </a>
        <form method="POST" action="{{ route('yearbook.destroy', $yb['id']) }}"
              onsubmit="return confirm('Delete this yearbook? Alumni will no longer be able to download it.')" style="display:inline">
          @csrf @method('DELETE')
          <button type="submit" class="ybw-btn ybw-btn-sm ybw-btn-danger" aria-label="Delete {{ $yb['title'] }}">
            <i class="fa fa-trash"></i>
          </button>
        </form>
      </div>
    </div>
    @empty
    <div class="ybw-lib-empty">
      <i class="fa fa-book"></i>
      <p>No yearbooks yet. Build one above and publish it.</p>
    </div>
    @endforelse
  </div>
</div>

{{-- ============ BUILD PREVIEW MODAL ============ --}}
<div class="ybw-modal-backdrop" id="previewModal" style="display:none;">
  <div class="ybw-modal">
    <div class="ybw-modal-hd">
      <span><i class="fa fa-eye"></i> <span id="previewTitle">Yearbook Preview</span></span>
      <button class="ybw-modal-close" onclick="closePreviewModal()" aria-label="Close preview"><i class="fa fa-xmark"></i></button>
    </div>
    <div class="ybw-modal-body">
      <div id="previewLoading" class="yb-loading"></div>
      <iframe id="previewFrame" class="ybw-preview-frame" src="about:blank" title="PDF preview" style="display:none;"></iframe>
    </div>
    <div class="ybw-modal-ft">
      <span id="previewHint" style="font-size:12px;color:var(--muted);"></span>
      <div id="previewActions" style="display:none;gap:10px;">
        <button class="ybw-btn ybw-btn-outline" onclick="printFromPreview()">
          <i class="fa fa-print"></i> Print
        </button>
        <button class="ybw-btn ybw-btn-primary" id="publishBtn" onclick="generateAndSave()">
          <i class="fa fa-file-pdf"></i> Generate &amp; Publish
        </button>
      </div>
    </div>
  </div>
</div>

@endsection

@push('scripts')
  <script src="{{ asset('js/admin/yearbook.js') }}?v={{ filemtime(public_path('js/admin/yearbook.js')) }}"></script>
@endpush
