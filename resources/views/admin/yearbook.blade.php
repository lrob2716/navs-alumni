@extends('layouts.admin')

@section('title', 'Yearbook Builder')
@section('page-title', 'Yearbook Builder')

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/admin/yearbook.css') }}">
  <link rel="stylesheet" href="{{ asset('css/admin/yearbook-preview-modal.css') }}">
  <link rel="stylesheet" href="{{ asset('css/admin/yearbook-tab-groups.css') }}">
  <meta name="ai-chat-url"               content="{{ route('admin.ai.chat') }}">
  <meta name="yb-preview-url"            content="{{ route('yearbook.preview') }}">
  <meta name="yb-generate-url"           content="{{ route('yearbook.generate') }}">
  <meta name="yb-print-url"             content="{{ route('yearbook.print') }}">
  <meta name="yb-bulk-photos-url"        content="{{ route('yearbook.bulk.photos') }}">
  <meta name="yb-alumni-batch-url"       content="{{ route('yearbook.alumni.batch') }}">
  <meta name="yb-save-motto-url"         content="{{ route('yearbook.save.motto') }}">
  <meta name="yb-person-photo-url"       content="{{ route('yearbook.person.photo') }}">
  <meta name="yb-commencement-photo-url" content="{{ route('yearbook.commencement.photo') }}">
  <meta name="yb-honor-photo-url"        content="{{ route('yearbook.honor.photo') }}">
  <meta name="yb-programme-url"          content="{{ route('yearbook.programme.get') }}">
  <meta name="yb-honors-url"             content="{{ route('yearbook.honors.save') }}">
  <meta name="yb-destroy-url"            content="{{ route('yearbook.destroy', '__ID__') }}">
  <meta name="yb-bulk-destroy-url"       content="{{ route('yearbook.bulk.destroy') }}">
  <meta name="yb-advisers-url"           content="{{ route('yearbook.advisers.save') }}">
  <meta name="yb-adviser-photo-url"      content="{{ route('yearbook.adviser.photo') }}">
  <meta name="yb-sections-get-url"       content="{{ route('yearbook.sections.get') }}">
  <meta name="yb-master-sections-url"    content="{{ route('sections.all') }}">
  <meta name="yb-sections-save-url"      content="{{ route('yearbook.sections.save') }}">
  <meta name="yb-section-photo-url"      content="{{ route('yearbook.section.photo') }}">
  <meta name="yb-section-class-photo-url" content="{{ route('yearbook.section.class.photo') }}">
  <meta name="yb-words-heart-url" content="{{ route('yearbook.words.heart.photo') }}">
  <meta name="yb-staff-get-url"        content="{{ route('yearbook.staff.get') }}">
  <meta name="yb-staff-save-url"       content="{{ route('yearbook.staff.save') }}">
  <meta name="yb-staff-photo-url"      content="{{ route('yearbook.staff.photo') }}">
  <meta name="yb-staff-moderators-photo-url" content="{{ route('yearbook.moderators.photo') }}">
  <meta name="yb-verses-get-url"  content="{{ route('yearbook.verses.get') }}">
  <meta name="yb-verses-save-url" content="{{ route('yearbook.verses.save') }}">
@endpush

@section('content')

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
        <label class="ybw-label">Batch Year <span class="ybw-required">*</span></label>
        <select id="sharedBatchYear" class="ybw-select" onchange="onBatchYearChange(this.value)">
          <option value="">— Select batch year —</option>
          @forelse($availableBatches ?? [] as $batch)
            <option value="{{ $batch }}">{{ $batch }}</option>
          @empty
            <option disabled>No batches found</option>
          @endforelse
        </select>
      </div>
      <div class="ybw-field">
        <label class="ybw-label">Strand <span style="color:var(--muted);font-weight:400;">(optional)</span></label>
        <select id="sharedStrand" class="ybw-select" onchange="onStrandChange(this.value)">
          <option value="">— All Strands —</option>
          <option value="STEM">STEM</option>
          <option value="ABM">ABM</option>
          <option value="HUMSS">HUMSS</option>
          <option value="GAS">GAS</option>
          <option value="TVL">TVL</option>
        </select>
      </div>
      <div class="ybw-field">
        <label class="ybw-label">Content Tone <span style="color:var(--muted);font-weight:400;">(optional)</span></label>
        <select id="sharedTone" class="ybw-select">
          <option value="formal">Formal</option>
          <option value="warm">Warm</option>
          <option value="inspirational">Inspirational</option>
          <option value="celebratory">Celebratory</option>
        </select>
      </div>
      <div class="ybw-field">
        <label class="ybw-label">Page Size <span style="color:var(--muted);font-weight:400;">(optional)</span></label>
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

    <div class="ybw-batch-preview" id="batchPreview" style="display:none;">
      <div class="ybw-bp-stat"><span id="bpGrads">0</span><small>Graduates</small></div>
      <div class="ybw-bp-stat"><span id="bpStrand">—</span><small>Strand</small></div>
      <div class="ybw-bp-stat"><span id="bpYear">—</span><small>Batch Year</small></div>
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
      <div class="ybw-panel-sub">Upload photos and edit each graduate&rsquo;s yearbook details</div>
    </div>
    <button class="ybw-btn ybw-btn-outline ybw-btn-sm" onclick="goToStep(1)">
      <i class="fa fa-arrow-left"></i> Back
    </button>
  </div>
  <div class="ybw-panel-body">

    <div class="ybw-bulk-upload">
      <label class="ybw-label">Bulk Photo Upload</label>
      <p class="ybw-hint">
        Upload multiple photos at once. Filenames should contain the alumni's name
        (e.g. <code>Juan_Dela_Cruz.jpg</code>, <code>juan-dela-cruz.png</code>) so they can be matched automatically.
      </p>
      <input type="file" id="bulkPhotoInput" multiple accept="image/*" style="display:none"
             onchange="onBulkPhotosSelected(this)">
      <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <button class="ybw-btn ybw-btn-outline" onclick="document.getElementById('bulkPhotoInput').click()">
          <i class="fa fa-arrow-up-from-bracket"></i> Select Photos
        </button>
        <button class="ybw-btn ybw-btn-outline" onclick="clearAllPhotos()">
          <i class="fa fa-broom"></i> Clear Pending
        </button>
        <button class="ybw-btn ybw-btn-primary" id="bulkUploadBtn" onclick="submitBulkPhotos()" style="display:none;">
          <i class="fa fa-cloud-arrow-up"></i> Upload Selected
        </button>
      </div>
    </div>

    <div class="ybw-save-bar" id="gradSaveBar" style="display:none;">
      <div class="ybw-save-bar-info">
        <i class="fa fa-circle-info"></i>
        <span id="gradSaveCount">0 photos</span> pending — click &ldquo;Upload Selected&rdquo; above to save them.
      </div>
    </div>

    <div id="gradLoading" style="display:none;text-align:center;padding:48px 0;color:var(--muted);font-size:13px;">
      <i class="fa fa-spinner fa-spin" style="font-size:24px;display:block;margin-bottom:10px;"></i>
      Loading graduates…
    </div>

    <div id="graduatesGrid" class="ybw-grads-grid"></div>
    <datalist id="ybSectionOptions"></datalist>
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

{{-- ============ STEP 3 — AI YEARBOOK CONTENT ============ --}}
<div class="ybw-panel" id="step-3" style="display:none;">
  <div class="ybw-panel-hd">
    <div class="ybw-panel-icon" style="background:rgba(155,28,28,.10);color:#9b1c1c;">
      <i class="fa fa-wand-magic-sparkles"></i>
    </div>
    <div>
      <div class="ybw-panel-title">Step 3 — Content &amp; Pages</div>
      <div class="ybw-panel-sub">Write AI messages, fill in the programme, and build custom pages before assembling the PDF</div>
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
    </div>

    <div id="sectionTabs">
      <div class="ybw-tab-group">
        <div class="ybw-tab-group-label"><i class="fa fa-wand-magic-sparkles"></i> AI-Written Messages</div>
        <div class="ybw-section-tabs">
          <button class="ybw-tab active" data-type="foreword"          onclick="selectSection(this)"><i class="fa fa-book-open"></i> Foreword</button>
          <button class="ybw-tab"        data-type="dedication"        onclick="selectSection(this)"><i class="fa fa-heart-circle-check"></i> Dedication</button>
          <button class="ybw-tab"        data-type="secretary_message" onclick="selectSection(this)"><i class="fa fa-landmark"></i> Secretary's Message</button>
          <button class="ybw-tab"        data-type="principal_message" onclick="selectSection(this)"><i class="fa fa-user-tie"></i> Principal's Message</button>
          <button class="ybw-tab"        data-type="mayor_message"     onclick="selectSection(this)"><i class="fa fa-building-columns"></i> Mayor's Message</button>
          <button class="ybw-tab"        data-type="adviser_message"   onclick="selectSection(this)"><i class="fa fa-person-chalkboard"></i> Class Adviser's Message</button>
          <button class="ybw-tab"        data-type="cover_story"       onclick="selectSection(this)"><i class="fa fa-scroll"></i> Cover Story</button>
          <button class="ybw-tab"        data-type="class_will"        onclick="selectSection(this)"><i class="fa fa-scroll"></i> Class Will</button>
          <button class="ybw-tab"        data-type="faculty_list"      onclick="selectSection(this)"><i class="fa fa-chalkboard-user"></i> Faculty List</button>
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
        </div>
      </div>
    </div>

    {{-- AI content editor (hidden when Commencement tab is active) --}}
    <div class="ybw-content-area">
      <div class="ybw-content-toolbar">
        <div>
          <div class="ybw-content-section-title" id="contentSectionTitle">Foreword</div>
          <div class="ybw-content-section-sub" id="contentSectionSub">Opening message for the yearbook</div>
        </div>
        <div style="display:flex;gap:8px;">
          <button class="ybw-btn ybw-btn-outline ybw-btn-sm" id="regenBtn" onclick="generateSection(true)">
            <i class="fa fa-rotate"></i> Regenerate
          </button>
          <button class="ybw-btn ybw-btn-outline ybw-btn-sm" onclick="copySection()">
            <i class="fa fa-copy"></i> <span id="copyBtnText">Copy</span>
          </button>
          <button class="ybw-btn ybw-btn-primary ybw-btn-sm" onclick="saveSection()">
            <i class="fa fa-floppy-disk"></i> Save
          </button>
        </div>
      </div>

      <div class="ybw-gen-wrap" id="genWrap" style="display:none;">
        <button class="ybw-btn ybw-btn-primary" id="genBtn" onclick="generateSection(false)">
          <i class="fa fa-wand-magic-sparkles"></i> Generate with AI
        </button>
      </div>

      <div class="ybw-message-fields" id="messageFields" style="display:none;padding:14px 16px;border-top:1px solid var(--border);background:var(--surface2);">
        <div class="ybw-field-row" style="margin-bottom:0;">
          <div class="ybw-field">
            <label class="ybw-label">Name</label>
            <input type="text" id="messageNameInput" class="ybw-select" placeholder="e.g. Juan Dela Cruz">
          </div>
          <div class="ybw-field">
            <label class="ybw-label">Title / Position</label>
            <input type="text" id="messageTitleInput" class="ybw-select" placeholder="e.g. Principal III">
          </div>
        </div>
        <div style="margin-top:12px;display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
          <input type="file" id="personPhotoInput" accept="image/*" style="display:none"
                 onchange="onPersonPhotoSelected(this)">
          <button class="ybw-btn ybw-btn-outline ybw-btn-sm" onclick="document.getElementById('personPhotoInput').click()">
            <i class="fa fa-camera"></i> <span id="personPhotoBtnLabel">Upload Photo</span>
          </button>
          <span id="personPhotoStatus" style="font-size:12px;color:var(--muted);"></span>
        </div>
      </div>

      <div class="ybw-progress" id="contentProgress" style="display:none;">
        <div class="ybw-progress-label" id="contentProgressLabel">Generating…</div>
        <div class="ybw-progress-bar"><div class="ybw-progress-fill" id="contentProgressFill"></div></div>
      </div>

      <textarea class="ybw-content-textarea" id="contentTextarea"
        placeholder="Generated content will appear here. You can edit it before saving."></textarea>
      <div class="ybw-content-saved" id="contentSaved" style="display:none;">
        <i class="fa fa-circle-check"></i> Content saved for this section
      </div>
    </div>

    {{-- Commencement visual builder (shown only when Commencement tab is active) --}}
    <div id="commPanel" style="display:none;">
      <div id="commLoading" style="text-align:center;padding:48px 0;color:var(--muted);font-size:13px;display:none;">
        <i class="fa fa-spinner fa-spin" style="font-size:22px;display:block;margin-bottom:10px;"></i> Loading…
      </div>
      <div id="commBuilder"></div>
    </div>

    <div class="ybw-comm-panel" id="honorsPanel" style="display:none;">
      <div class="ybw-comm-section-title"><i class="fa fa-award"></i> Honor Students (Valedictorian, Salutatorian, Honorable Mentions)</div>
      <div class="ybw-comm-loading" id="honorsLoading">Loading…</div>
      <div id="honorsBuilder"></div>
    </div>

    <div class="ybw-comm-panel" id="advisersPanel" style="display:none;">
      <div class="ybw-comm-section-title"><i class="fa fa-layer-group"></i> Sections (add the sections for each strand &mdash; the section name shows in the parallelogram tab, with its adviser at the end of that section's pages)</div>
      <div class="ybw-comm-loading" id="advisersLoading">Loading…</div>
      <div id="advisersBuilder"></div>
    </div>

    <div class="ybw-comm-panel" id="wordsHeartPanel" style="display:none;">
      <div class="ybw-comm-section-title"><i class="fa fa-heart"></i> Words From The Heart (collage of student messages &mdash; placed after the last section's class photo, inside the decorative border frame)</div>
      <div class="ybw-honors-hint">
        Upload a single image containing the graduates&rsquo; messages. It is placed inside the
        <strong>Words From The Heart</strong> border frame and appears right after the last section&rsquo;s class photo.
        Select the batch year in Step 1 first.
      </div>
      <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-top:14px;">
        <input type="file" id="wordsHeartInput" accept="image/*" style="display:none" onchange="onWordsHeartSelected(this)">
        <button class="ybw-btn ybw-btn-outline" onclick="document.getElementById('wordsHeartInput').click()">
          <i class="fa fa-arrow-up-from-bracket"></i> Upload Collage Image
        </button>
        <span id="wordsHeartStatus" style="font-size:12px;color:var(--muted);"></span>
      </div>
      <div id="wordsHeartPreviewWrap" style="margin-top:16px;display:none;">
        <img id="wordsHeartPreview" src="" alt="Words From The Heart"
             style="max-width:320px;width:100%;border:1px solid var(--border);border-radius:10px;display:block;">
      </div>
    </div>

    <div class="ybw-comm-panel" id="placesPanel" style="display:none;"></div>

    <div class="ybw-comm-panel" id="staffPanel" style="display:none;"></div>

    <div class="ybw-comm-panel" id="versesPanel" style="display:none;"></div>

    <div class="ybw-sections-summary" id="sectionsSummary">
      <div class="ybw-ss-title"><i class="fa fa-list-check"></i> Section Status</div>
      <div class="ybw-ss-grid">
        <div class="ybw-ss-item" id="ss-secretary_message"><i class="fa fa-circle-xmark"></i> Secretary's Message</div>
        <div class="ybw-ss-item" id="ss-principal_message"><i class="fa fa-circle-xmark"></i> Principal's Message</div>
        <div class="ybw-ss-item" id="ss-mayor_message">    <i class="fa fa-circle-xmark"></i> Mayor's Message</div>
        <div class="ybw-ss-item" id="ss-adviser_message">  <i class="fa fa-circle-xmark"></i> Class Adviser's Message</div>
        <div class="ybw-ss-item" id="ss-faculty_list">     <i class="fa fa-circle-xmark"></i> Faculty List</div>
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

{{-- ============ STEP 4 — BUILD & SEND ============ --}}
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
      <div class="ybw-bs-item"><span class="ybw-bs-label">Batch Year</span><span class="ybw-bs-val" id="bsBatch">—</span></div>
      <div class="ybw-bs-item"><span class="ybw-bs-label">Strand</span><span class="ybw-bs-val" id="bsStrand">—</span></div>
      <div class="ybw-bs-item"><span class="ybw-bs-label">Graduates</span><span class="ybw-bs-val" id="bsGrads">—</span></div>
      <div class="ybw-bs-item"><span class="ybw-bs-label">Sections</span><span class="ybw-bs-val" id="bsSections">—</span></div>
    </div>

    <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:20px;">
      <button class="ybw-btn ybw-btn-primary" onclick="buildPreview()">
        <i class="fa fa-eye"></i> Build &amp; Preview
      </button>
    </div>

    <div class="ybw-progress" id="genProgress" style="display:none;">
      <div class="ybw-progress-label" id="genProgressLabel">Generating yearbook…</div>
      <div class="ybw-progress-bar"><div class="ybw-progress-fill" id="genProgressFill"></div></div>
    </div>

    <div id="genResult"></div>

    <input type="hidden" id="uploadBatchYear" value="">
  </div>
</div>

{{-- ============ YEARBOOK LIBRARY (inline list) ============ --}}
<div class="ybw-library" id="ybLibrarySection" style="margin-top:28px;">
  <div class="ybw-library-toolbar">
    <h3 style="font-size:15px;font-weight:800;color:var(--text);margin:0;">
      <i class="fa fa-book-open"></i> Published Yearbooks
    </h3>
    <input class="ybw-search" type="text" placeholder="Search yearbooks…"
           oninput="filterYearbooks(this.value)">
    <span class="ybw-library-count" id="ybLibraryCount">
      <i class="fa fa-book-open"></i> {{ count($yearbooks ?? []) }} yearbook{{ count($yearbooks ?? []) === 1 ? '' : 's' }}
    </span>
  </div>

  @if(count($yearbooks ?? []) > 0)
  <div class="ybw-lib-bulkbar" style="display:flex;align-items:center;gap:14px;padding:8px 2px 14px;flex-wrap:wrap;">
    <label style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:700;color:var(--text);cursor:pointer;">
      <input type="checkbox" id="ybSelectAll" onchange="ybToggleAll(this)" style="width:16px;height:16px;cursor:pointer;"> Select all
    </label>
    <span id="ybSelCount" style="font-size:12px;color:var(--muted);"></span>
    <button type="button" class="ybw-btn ybw-btn-danger ybw-btn-sm" id="ybBulkDelBtn"
            onclick="ybBulkDelete()" disabled style="margin-left:auto;opacity:.55;">
      <i class="fa fa-trash"></i> Delete Selected
    </button>
  </div>
  @endif

  <div id="ybLibrary">
    @forelse($yearbooks ?? [] as $yb)
    <div class="ybw-lib-row" data-title="{{ strtolower($yb['title']) }}">
      <input type="checkbox" class="ybw-lib-check" value="{{ $yb['id'] }}" onchange="ybUpdateBulk()"
             title="Select" style="width:16px;height:16px;cursor:pointer;flex:0 0 auto;margin-right:4px;">
      <div class="ybw-lib-icon"><i class="fa fa-file-pdf"></i></div>
      <div class="ybw-lib-info">
        <div class="ybw-lib-title">{{ $yb['title'] }}</div>
        <div class="ybw-lib-meta">Batch {{ $yb['batch'] }} &middot; {{ $yb['size'] }} &middot; {{ $yb['downloads'] ?? 0 }} downloads</div>
      </div>
      <div class="ybw-lib-actions">
        <a href="{{ route('yearbook.download', $yb['id']) }}" class="ybw-btn ybw-btn-sm ybw-btn-outline" target="_blank">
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

{{-- ============ LIBRARY MODAL ============ --}}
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
          <i class="fa fa-book-open"></i> {{ count($yearbooks ?? []) }} yearbook{{ count($yearbooks ?? []) === 1 ? '' : 's' }}
        </span>
      </div>
      <div id="libModalList">
        @forelse($yearbooks ?? [] as $yb)
        <div class="ybw-lib-row" data-title="{{ strtolower($yb['title']) }}">
          <div class="ybw-lib-icon"><i class="fa fa-file-pdf"></i></div>
          <div class="ybw-lib-info">
            <div class="ybw-lib-title">{{ $yb['title'] }}</div>
            <div class="ybw-lib-meta">Batch {{ $yb['batch'] }} &middot; {{ $yb['size'] }} &middot; {{ $yb['downloads'] ?? 0 }} downloads</div>
          </div>
          <div class="ybw-lib-actions">
            <a href="{{ route('yearbook.download', $yb['id']) }}" class="ybw-btn ybw-btn-sm ybw-btn-outline" target="_blank">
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
    <div class="ybw-modal-ft">
      <span style="font-size:12px;color:var(--muted);"><i class="fa fa-circle-info"></i> Alumni can download published yearbooks from their dashboard.</span>
      <button class="ybw-btn ybw-btn-outline" onclick="closeLibrary()">Close</button>
    </div>
  </div>
</div>

{{-- ============ BUILD PREVIEW MODAL ============ --}}
<div class="ybw-modal-backdrop" id="previewModal" style="display:none;">
  <div class="ybw-modal">
    <div class="ybw-modal-hd">
      <span><i class="fa fa-eye"></i> Yearbook Preview</span>
      <button class="ybw-modal-close" onclick="closePreviewModal()"><i class="fa fa-xmark"></i></button>
    </div>
    <div class="ybw-modal-body">
      <div id="previewLoading" style="text-align:center;padding:60px 0;color:var(--muted);font-size:13px;">
        <i class="fa fa-spinner fa-spin" style="font-size:24px;display:block;margin-bottom:10px;"></i> Building preview…
      </div>
      <iframe id="previewFrame" class="ybw-preview-frame" src="about:blank" style="display:none;"></iframe>
    </div>
    <div class="ybw-modal-ft">
      <span id="previewReadyHint" style="font-size:12px;color:var(--muted);display:none;"><i class="fa fa-circle-info"></i> Review the pages, then print or publish.</span>
      <span id="previewBuildingHint" style="font-size:12px;color:var(--muted);"><i class="fa fa-gear fa-spin"></i> Assembling your yearbook&hellip;</span>
      <div id="previewActions" style="display:none;gap:10px;">
        <button class="ybw-btn ybw-btn-outline" onclick="printFromPreview()">
          <i class="fa fa-print"></i> Print
        </button>
        <button class="ybw-btn ybw-btn-primary" onclick="generateAndSave()">
          <i class="fa fa-file-pdf"></i> Generate &amp; Publish
        </button>
      </div>
    </div>
  </div>
</div>

<iframe id="printFrame" src="about:blank" style="position:fixed;right:0;bottom:0;width:0;height:0;border:0;" aria-hidden="true"></iframe>

@endsection

@push('scripts')
  <script src="{{ asset('js/admin/yearbook.js') }}"></script>
@endpush