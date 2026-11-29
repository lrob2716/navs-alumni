@extends('layouts.admin')

@section('title', 'Yearbook Editor')
@section('page-title', 'Yearbook Editor')

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/admin/yearbook.css') }}?v={{ filemtime(public_path('css/admin/yearbook.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/pdf-pages.css') }}?v={{ filemtime(public_path('css/pdf-pages.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/admin/yearbook-editor.css') }}?v={{ filemtime(public_path('css/admin/yearbook-editor.css')) }}">
  <meta name="yb-routes" content="{{ json_encode([
    'ai'           => route('admin.ai.chat'),
    'print'        => route('yearbook.print'),
    'previewPage'  => route('yearbook.preview.page'),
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
    'eventCaption' => route('yearbook.events.caption', '__ID__'),
    'download'     => route('yearbook.download', '__ID__'),
    'destroy'      => route('yearbook.destroy', '__ID__'),
    'status'       => route('yearbook.status', '__ID__'),
    'bulkDestroy'  => route('yearbook.bulk.destroy'),
  ]) }}">
@endpush

@section('content')
@php
  $canPublish = auth()->user()->canPublish();
  // The editor keeps the open batch in the address bar (?batch=2024&tab=hymn);
  // a refresh then draws the editor straight away instead of the batch picker.
  $resumeYear = preg_match('/^\d{4}$/', (string) request('batch')) ? (string) request('batch') : null;
@endphp
<script>window.__CAN_PUBLISH__ = {{ $canPublish ? 'true' : 'false' }};</script>
@if($resumeYear)<script>document.body.classList.add('yed-open');</script>@endif
<div class="yed" id="ybEditorApp">

  {{-- ═════════════ START: choose a batch, or manage published yearbooks ═════════════ --}}
  <section class="yed-start" id="ybStart" @if($resumeYear) hidden @endif>
    <div class="page-header">
      <div class="page-title-wrap">
        <h1 class="page-title">Yearbook Editor</h1>
        <p class="page-subtitle">Create a yearbook for a graduating batch, edit every page, preview it and publish it to the alumni.</p>
      </div>
    </div>

    <div class="yed-start-card">
      <div class="yed-start-icon"><i class="fa fa-book-open"></i></div>
      <div class="yed-start-main">
        <h2>Open a yearbook</h2>
        <p>Pick the graduating batch. Everything you edit is saved as a draft for that batch until you publish it.</p>
        <div class="yed-start-fields">
          <label>
            <span class="form-label">Batch year</span>
            <select id="sharedBatchYear" class="form-control" onchange="onBatchYearChange(this.value)">
              <option value="">Select batch year…</option>
              @forelse($availableBatches as $batch)
                <option value="{{ $batch }}">{{ $batch }}</option>
              @empty
                <option disabled>No batch years yet</option>
              @endforelse
            </select>
          </label>
          <label>
            <span class="form-label">Strand</span>
            <select id="sharedStrand" class="form-control" onchange="onStrandChange()">
              <option value="">All strands</option>
              @foreach($strands as $code)
                <option value="{{ $code }}">{{ $code }}</option>
              @endforeach
            </select>
          </label>
          <button class="btn btn-primary yed-start-go" id="step1Next" onclick="enterEditor()" disabled>
            <i class="fa fa-pen-ruler"></i> Open Editor
          </button>
        </div>
        <div class="ybw-info-box" id="step1BatchInfo" style="display:none;">
          <i class="fa fa-circle-info"></i> <span id="step1BatchInfoText"></span>
        </div>
      </div>
    </div>

    {{-- Published yearbooks --}}
    <div class="ybw-library" id="ybLibrarySection">
      <div class="ybw-library-toolbar">
        <h3 class="yed-lib-title"><i class="fa fa-book"></i> Published Yearbooks</h3>
        <input class="ybw-search" type="text" id="ybLibrarySearch" name="ybLibrarySearch"
               placeholder="Search yearbooks…" aria-label="Search yearbooks"
               oninput="filterYearbooks(this.value)">
        <span class="ybw-library-count" id="ybLibraryCount"></span>
      </div>

      @if($canPublish)
      <details class="yb-upload-pdf" {{ $errors->any() ? 'open' : '' }}>
        <summary><i class="fa fa-arrow-up-from-bracket"></i> Already have a finished yearbook PDF? Upload it instead</summary>
        <form method="POST" action="{{ route('yearbook.store') }}" enctype="multipart/form-data" data-turbo="false">
          @csrf
          <select name="batch_year" class="ybw-select" required aria-label="Batch year" style="width:160px;">
            <option value="">Batch year…</option>
            @foreach($availableBatches as $batch)
              <option value="{{ $batch }}" @selected(old('batch_year') == $batch)>{{ $batch }}</option>
            @endforeach
          </select>
          <input type="file" name="yearbook_file" accept="application/pdf" required aria-label="Yearbook PDF">
          <button type="submit" class="ybw-btn ybw-btn-outline ybw-btn-sm"><i class="fa fa-cloud-arrow-up"></i> Upload &amp; Publish</button>
        </form>
      </details>
      @else
      <p class="yb-perm-note"><i class="fa fa-lock"></i> Publishing needs permission: an administrator publishes your work (or turns on “Can publish” for you on the Staff page).</p>
      @endif

      <div class="ybw-lib-bulkbar" id="ybBulkBar" style="display:none;" @unless($canPublish) hidden @endunless>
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
        @php $isPub = $yb['status'] === 'published'; @endphp
        <div class="ybw-lib-row {{ $isPub ? '' : 'is-unpublished' }}" data-id="{{ $yb['id'] }}" data-title="{{ strtolower($yb['title']) }}">
          <input type="checkbox" class="ybw-lib-check" value="{{ $yb['id'] }}" onchange="ybUpdateBulk()" @unless($canPublish) hidden disabled @endunless aria-label="Select {{ $yb['title'] }}">
          <div class="ybw-lib-icon"><i class="fa fa-file-pdf"></i></div>
          <div class="ybw-lib-info">
            <div class="ybw-lib-title">
              {{ $yb['title'] }}
              @if($isPub)
                <span class="ybw-status ybw-status-pub" title="Alumni of this batch can open it"><i class="fa fa-circle-check"></i> Published</span>
              @else
                <span class="ybw-status ybw-status-off" title="Hidden from alumni; still kept here"><i class="fa fa-eye-slash"></i> Unpublished</span>
              @endif
            </div>
            <div class="ybw-lib-meta">Batch {{ $yb['batch_year'] }} &middot; {{ $yb['size'] }} &middot; {{ $yb['downloads'] }} download{{ $yb['downloads'] == 1 ? '' : 's' }} &middot; updated {{ $yb['updated'] }}</div>
          </div>
          <div class="ybw-lib-actions">
            <button type="button" class="ybw-btn ybw-btn-sm ybw-btn-outline" title="Open this batch in the editor to change its pictures and text, then publish again"
                    onclick="editYearbook('{{ $yb['batch_year'] }}', '{{ $yb['strand'] }}')">
              <i class="fa fa-pen-to-square"></i> Edit
            </button>
            <a href="{{ route('yearbook.download', $yb['id']) }}" class="ybw-btn ybw-btn-sm ybw-btn-outline" data-turbo="false">
              <i class="fa fa-download"></i> Download
            </a>
            @if($canPublish)
            <form method="POST" action="{{ route('yearbook.status', $yb['id']) }}" style="display:inline"
                  onsubmit="return confirm('{{ $isPub ? 'Unpublish this yearbook? Alumni will stop seeing it, but it stays here and you can publish it again any time.' : 'Publish this yearbook again? Alumni of that batch will be able to open it.' }}')">
              @csrf @method('PATCH')
              <button type="submit" class="ybw-btn ybw-btn-sm ybw-btn-outline" title="{{ $isPub ? 'Hide from alumni without deleting' : 'Show to alumni again' }}">
                <i class="fa {{ $isPub ? 'fa-eye-slash' : 'fa-eye' }}"></i> {{ $isPub ? 'Unpublish' : 'Publish' }}
              </button>
            </form>
            <form method="POST" action="{{ route('yearbook.destroy', $yb['id']) }}"
                  onsubmit="return confirm('Delete this yearbook for good? The PDF is removed. To only hide it from alumni, use Unpublish instead.')" style="display:inline">
              @csrf @method('DELETE')
              <button type="submit" class="ybw-btn ybw-btn-sm ybw-btn-danger" aria-label="Delete {{ $yb['title'] }}">
                <i class="fa fa-trash"></i>
              </button>
            </form>
            @endif
          </div>
        </div>
        @empty
        <div class="ybw-lib-empty">
          <i class="fa fa-book"></i>
          <p>No yearbooks yet. Open a batch above, build it and publish it.</p>
        </div>
        @endforelse
      </div>
    </div>
  </section>

  {{-- ═════════════ EDITOR ═════════════ --}}
  <section class="yed-app" id="ybApp" @unless($resumeYear) hidden @endunless>

    <header class="yed-top">
      <button type="button" class="yed-back" onclick="leaveEditor()" title="Back to all yearbooks" aria-label="Back to all yearbooks">
        <i class="fa fa-arrow-left"></i>
      </button>
      <div class="yed-top-title">
        <h1 id="ybTitle">{{ $resumeYear ? "Yearbook {$resumeYear}" : 'Yearbook Editor' }}</h1>
        <span id="ybSaveState" class="yed-save-state"><i class="fa fa-circle-check"></i> Drafts save to this batch</span>
      </div>
      <div class="yed-top-actions">
        <button type="button" class="btn btn-outline" id="buildPreviewBtn" onclick="buildPreview()" title="Build the whole book as a PDF to check or print">
          <i class="fa fa-book-open"></i> <span>Preview Book</span>
        </button>
        @if($canPublish)
        <button type="button" class="btn btn-primary" onclick="publishFlow()" title="Preview the finished book, then publish it to the batch">
          <i class="fa fa-upload"></i> <span>Publish</span>
        </button>
        @else
        <button type="button" class="btn btn-outline" disabled title="Publishing needs permission: an administrator publishes your work (or turns on “Can publish” for you on the Staff page).">
          <i class="fa fa-lock"></i> <span>Draft only</span>
        </button>
        @endif
      </div>
    </header>

    <div class="yed-body">

      {{-- Left: tools + pages --}}
      <aside class="yed-left" aria-label="Pages">
        <div class="yed-block">
          <div class="yed-block-title">Quick add</div>
          <div class="yed-tools">
            <button type="button" class="yed-tool" onclick="addContent('photos')" title="Add a photo to this page"><i class="fa fa-image"></i><span>Photos</span></button>
            <button type="button" class="yed-tool" onclick="addContent('text')" title="Edit all the wording in the book"><i class="fa fa-font"></i><span>Text</span></button>
            <button type="button" class="yed-tool" onclick="addContent('backgrounds')" title="Backgrounds and page artwork"><i class="fa fa-panorama"></i><span>Artwork</span></button>
            <button type="button" class="yed-tool" onclick="addContent('fonts')" title="Change fonts, sizes and colour"><i class="fa fa-palette"></i><span>Fonts</span></button>
          </div>
        </div>

        <div class="yed-block yed-block-pages">
          <div class="yed-block-title">
            Pages
            <span class="yed-progress" id="ybProgress" title="Pages ready"></span>
          </div>
          <div class="yed-legend" aria-hidden="true">
            <span><i class="yed-dot is-ok"></i> Ready</span>
            <span><i class="yed-dot is-missing"></i> Needs work</span>
            <span><i class="yed-dot is-optional"></i> Optional</span>
          </div>
          <nav class="yed-pages" id="ybPages"></nav>
        </div>
      </aside>

      {{-- Centre: the page being edited --}}
      <main class="yed-center">
        <div class="yed-canvas-bar">
          <div class="yed-page-head">
            <div class="yed-page-title" id="ybPageTitle">Page</div>
            <div class="yed-page-sub" id="ybPageSub"></div>
          </div>
          <div class="yed-canvas-actions">
            <span class="yed-page-status" id="ybPageStatus" role="status" hidden></span>
            <div class="yed-mode" role="tablist" aria-label="View">
              <button type="button" class="active" id="ybModeEdit" role="tab" aria-selected="true" onclick="setMode('edit')"><i class="fa fa-pen"></i> Edit</button>
              <button type="button" id="ybModePreview" role="tab" aria-selected="false" onclick="setMode('preview')"><i class="fa fa-eye"></i> See This Page</button>
            </div>
            {{-- The only Save button; every change also saves by itself. --}}
            <button type="button" class="btn btn-primary yed-save-btn" id="ybSaveBtn" onclick="saveCurrent()" title="Save this page (Ctrl+S). Changes also save by themselves.">
              <i class="fa fa-floppy-disk"></i> <span>Save</span>
            </button>
          </div>
        </div>

        <div class="yed-canvas" id="ybCanvas">
          <div class="yed-sheet" id="ybSheet">

            {{-- Graduates ("Our Class") --}}
            <div class="yb-tab-panel" id="ybPanel-graduates" style="display:none;">
              <div class="yb-dropzone" id="gradBulkDrop">
                <i class="fa fa-cloud-arrow-up"></i>
                <div>
                  <strong>Drop all the portraits here</strong>, or
                  <button type="button" class="yb-link" onclick="document.getElementById('bulkPhotoInput').click()">browse for files</button>.
                  <div class="ybw-hint" style="margin:4px 0 0;">
                    Files are matched to graduates by name, e.g. <code>Juan_Dela_Cruz.jpg</code>. Click a portrait to select it and edit the graduate&rsquo;s details on the right.
                  </div>
                </div>
                <input type="file" id="bulkPhotoInput" multiple accept="image/*" hidden onchange="onBulkPhotosSelected(this.files); this.value='';">
              </div>
              <div id="gradLoading" class="yb-loading" style="display:none;"><i class="fa fa-spinner fa-spin"></i> Loading graduates…</div>
              <div id="graduatesGrid" class="ybw-grads-grid"></div>
            </div>

            {{-- Message editor (secretary, principal, mayor, adviser, cover story, faculty list) --}}
            <div class="ybw-content-area" id="messagePanel" style="display:none;">
              <div class="ybw-content-toolbar">
                <div>
                  <div class="ybw-content-section-title" id="contentSectionTitle">Message</div>
                  <div class="ybw-content-section-sub" id="contentSectionSub"></div>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                  <button class="ybw-btn ybw-btn-outline ybw-btn-sm" id="genBtn" onclick="generateSection()">
                    <i class="fa fa-wand-magic-sparkles"></i> Write with AI
                  </button>
                  <button class="ybw-btn ybw-btn-outline ybw-btn-sm" onclick="copySection()">
                    <i class="fa fa-copy"></i> <span id="copyBtnText">Copy</span>
                  </button>
                  <button class="ybw-btn ybw-btn-primary ybw-btn-sm" id="saveSectionBtn" data-save onclick="saveSection()">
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

              {{-- Formatted text, like Word: highlight words, then style them in Text Settings --}}
              <div class="ybw-content-textarea ybr-editor is-empty" id="contentEditor" contenteditable="true" spellcheck="true"
                   role="textbox" aria-multiline="true" aria-label="Message text"
                   data-placeholder="Type the text here, or use “Write with AI” to draft it."></div>
              <textarea id="contentTextarea" hidden aria-hidden="true" tabindex="-1"></textarea>
              <div class="ybw-content-saved" id="contentSaved" style="display:none;">
                <i class="fa fa-circle-check"></i> Saved for this batch
              </div>
            </div>

            @foreach(['places', 'commencement', 'honors', 'advisers', 'words_heart', 'staff', 'verses', 'events', 'page_text', 'page_images'] as $panel)
              <div class="ybw-comm-panel yb-tab-panel" id="ybPanel-{{ $panel }}" style="display:none;"></div>
            @endforeach

            {{-- Pictures and wording that belong to the current page --}}
            <div class="yb-tab-panel yed-design" id="ybPanel-design" style="display:none;"></div>
          </div>

          <div class="yed-preview" id="ybPagePreview" hidden>
            <div class="yed-preview-loading" id="ybPagePreviewLoading"><i class="fa fa-spinner fa-spin"></i> Rendering this page…</div>
            <iframe id="ybPagePreviewFrame" title="Page preview" hidden></iframe>
            <div id="ybPagePreviewPages" class="yed-preview-pages" hidden></div>
          </div>
        </div>
      </main>

      {{-- Right: inspector --}}
      <aside class="yed-right" aria-label="Settings">

        <section class="yed-panel" id="ybInspectPhoto" hidden>
          <div class="yed-panel-title">Photo Settings</div>
          <button type="button" class="yed-photo-preview" onclick="viewFullSize()" title="View full size">
            <img id="ybInspectImg" alt="">
            <span class="yed-photo-zoom"><i class="fa fa-up-right-and-down-left-from-center"></i> View full size</span>
          </button>
          <div class="yed-photo-name" id="ybInspectName"></div>
          <label class="yed-caption" id="ybInspectCaptionWrap" hidden>
            <span class="form-label">Caption</span>
            <input type="text" id="ybInspectCaption" class="form-control" maxlength="200" placeholder="e.g. Honesty, Unity, Excellence">
          </label>
          <div class="yed-btn-grid">
            <button type="button" class="btn btn-outline btn-sm" onclick="inspectAction('crop')"><i class="fa fa-crop-simple"></i> Crop</button>
            <button type="button" class="btn btn-outline btn-sm" onclick="inspectAction('adjust')"><i class="fa fa-sliders"></i> Adjust</button>
            <button type="button" class="btn btn-outline btn-sm" onclick="inspectAction('replace')"><i class="fa fa-arrow-up-from-bracket"></i> Replace</button>
            <button type="button" class="btn btn-outline btn-sm yed-danger" onclick="inspectAction('remove')"><i class="fa fa-trash"></i> Remove</button>
            <button type="button" class="btn btn-outline btn-sm yed-span2" onclick="viewFullSize()"><i class="fa fa-magnifying-glass-plus"></i> View Full Size</button>
          </div>
          <div id="ybInspectGrad" class="yed-grad-details"></div>
        </section>

        <div class="yed-rtabs" role="tablist" aria-label="Settings">
          <button type="button" role="tab" data-rtab="style" class="active" aria-selected="true" onclick="setRightTab('style')"><i class="fa fa-palette"></i> Style</button>
          <button type="button" role="tab" data-rtab="setup" aria-selected="false" onclick="setRightTab('setup')"><i class="fa fa-sliders"></i> Setup</button>
          <button type="button" role="tab" data-rtab="check" aria-selected="false" onclick="setRightTab('check')"><i class="fa fa-list-check"></i> Checklist <span class="yed-rtab-badge" id="ybCheckBadge" hidden></span></button>
        </div>

        <section class="yed-panel yed-rpane" data-rpane="style" id="ybTextSettings">
          <div class="yed-muted">Open a batch to edit its fonts.</div>
        </section>

        <section class="yed-panel yed-rpane" data-rpane="setup" hidden>
          <div class="yed-panel-title">Page Setup</div>
          <label class="yed-field">
            <span class="form-label">Page size</span>
            <select id="sharedPaperSize" class="form-control">
              <option value="letter" selected>Short / Letter (8.5&quot; × 11&quot;)</option>
              <option value="a4">A4 (8.27&quot; × 11.69&quot;)</option>
              <option value="legal">Legal (8.5&quot; × 14&quot;)</option>
            </select>
          </label>
          <label class="yed-field">
            <span class="form-label">Hard-copy printing</span>
            <select id="sharedPrintMode" class="form-control" onchange="onPrintModeChange(this.value)">
              <option value="duplex" selected>Double-sided (back-to-back)</option>
              <option value="single">Single-sided</option>
            </select>
          </label>
          <p class="yed-muted" id="printModeHint"></p>
          <label class="yed-field">
            <span class="form-label">AI writing tone</span>
            <select id="sharedTone" class="form-control">
              <option value="formal">Formal</option>
              <option value="warm">Warm</option>
              <option value="inspirational">Inspirational</option>
              <option value="celebratory">Celebratory</option>
            </select>
          </label>
        </section>

        <section class="yed-panel yed-rpane" data-rpane="check" hidden>
          <div class="yed-panel-title">
            Ready to Publish
            <span class="yed-progress" id="bsReady"></span>
          </div>
          <div class="yb-checklist" id="ybChecklist"><div class="yed-muted">Open a batch to check it.</div></div>
          <div class="ybw-progress" id="genProgress" style="display:none;">
            <div class="ybw-progress-label" id="genProgressLabel">Publishing…</div>
            <div class="ybw-progress-bar"><div class="ybw-progress-fill" id="genProgressFill"></div></div>
          </div>
          <div id="genResult"></div>
        </section>
      </aside>
    </div>
  </section>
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
      {{-- Phones can't show a PDF inside the page: the pages are drawn here instead --}}
      <div id="previewPages" hidden></div>
    </div>
    <div class="ybw-modal-ft">
      <span id="previewHint" style="font-size:12px;color:var(--muted);"></span>
      <div id="previewActions" style="display:none;gap:10px;">
        <button class="ybw-btn ybw-btn-outline" onclick="printFromPreview()">
          <i class="fa fa-print"></i> Print
        </button>
        <button class="ybw-btn ybw-btn-primary" id="publishBtn" onclick="generateAndSave()">
          <i class="fa fa-upload"></i> Publish to Batch
        </button>
      </div>
    </div>
  </div>
</div>

@endsection

@push('scripts')
  <script src="{{ asset('js/pdf-pages.js') }}?v={{ filemtime(public_path('js/pdf-pages.js')) }}"></script>
  <script src="{{ asset('js/admin/yearbook.js') }}?v={{ filemtime(public_path('js/admin/yearbook.js')) }}"></script>
@endpush
