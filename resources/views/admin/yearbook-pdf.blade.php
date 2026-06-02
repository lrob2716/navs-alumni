<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family: DejaVu Sans, sans-serif; font-size:12px; color:#1a1a1a; background:#fff; }

  /* ── Cover ── */
  .cover {
    page-break-after: always;
    background: #9b1c1c;
    min-height: 100vh;
    text-align: center;
    padding: 80px 40px;
    color: #fff;
  }
  .cover-school  { font-size:11px; letter-spacing:3px; text-transform:uppercase; opacity:.75; margin-bottom:24px; }
  .cover-title   { font-size:38px; font-weight:700; letter-spacing:3px; margin-bottom:6px; }
  .cover-year    { font-size:60px; font-weight:900; letter-spacing:5px; opacity:.95; margin-bottom:18px; }
  .cover-strand  { font-size:12px; letter-spacing:2px; background:rgba(255,255,255,.15); border:1px solid rgba(255,255,255,.30); border-radius:20px; padding:6px 22px; display:inline-block; margin-bottom:20px; }
  .cover-theme   { font-size:13px; font-style:italic; opacity:.70; margin-bottom:36px; }
  .cover-total   { font-size:10px; opacity:.50; letter-spacing:1px; margin-top:40px; }
  .cover-footer  { font-size:9px; opacity:.40; letter-spacing:2px; text-transform:uppercase; margin-top:12px; }

  /* ── Pages ── */
  .page { padding:40px 44px; page-break-after:always; }
  .page:last-child { page-break-after:auto; }

  .section-label { font-size:9px; color:#888; text-transform:uppercase; letter-spacing:2px; margin-bottom:4px; }
  .section-title {
    font-size:18px; font-weight:700; color:#9b1c1c;
    border-bottom:2px solid #9b1c1c;
    padding-bottom:8px; margin-bottom:18px;
  }

  .text-block { font-size:12px; line-height:1.9; color:#333; }
  .text-block p { margin-bottom:12px; }

  .quote-box {
    background:#fef2f2; border-left:4px solid #9b1c1c;
    padding:14px 18px; margin:16px 0;
    font-size:12.5px; font-style:italic; color:#7b0000; line-height:1.7;
  }

  /* ── Graduate grid — real yearbook portrait style ── */
  .grad-table { width:100%; border-collapse:separate; border-spacing:8px; }

  .grad-cell {
    width:20%; vertical-align:top; text-align:center;
    padding:0 0 8px 0; background:transparent;
    overflow:hidden;
  }

  /* Tall vertical portrait — like a real school photo */
  .grad-photo {
    width:100%;
    height:170px;
    object-fit:cover;
    object-position:center top;
    display:block;
    margin-bottom:6px;
    border:1px solid #ddd;
  }

  .grad-initials {
    width:100%;
    height:170px;
    background: linear-gradient(170deg,#9b1c1c 0%,#c8960c 100%);
    color:#fff;
    font-size:40px;
    font-weight:700;
    display:table-cell;
    vertical-align:middle;
    text-align:center;
    border:1px solid #ddd;
    margin-bottom:6px;
  }

  .grad-name   {
    font-size:12px; font-weight:700; color:#111;
    padding:0 4px; line-height:1.4;
    word-break:break-word; margin-top:6px;
  }
  .grad-strand {
    font-size:10px; color:#9b1c1c; letter-spacing:.5px;
    text-transform:uppercase; margin-top:3px; padding:0 4px;
    font-weight:700;
  }
  .grad-motto  {
    font-size:9.5px; color:#555; font-style:italic;
    margin-top:5px; padding:0 4px;
    line-height:1.4;
  }

  /* ── Footer ── */
  .page-footer {
    margin-top:24px; padding-top:8px;
    border-top:1px solid #e5e7eb;
    display:block; overflow:hidden;
    font-size:9px; color:#aaa;
  }
  .page-footer-left  { float:left; }
  .page-footer-right { float:right; }
</style>
</head>
<body>

{{-- Cover Page --}}
<div class="cover">
  <div class="cover-school">Northern Antique Vocational School</div>
  <div class="cover-title">NAVS YEARBOOK</div>
  <div class="cover-year">{{ $batchYear }}</div>
  <div class="cover-strand">{{ $strand }}</div>
  @if(!empty($aiContent['batch_theme']))
    <div class="cover-theme">&ldquo;{{ $aiContent['batch_theme'] }}&rdquo;</div>
  @endif
  <div class="cover-total">{{ $total }} Graduates</div>
  <div class="cover-footer">Generated {{ $generatedAt }}</div>
</div>

{{-- Foreword --}}
<div class="page">
  <div class="section-label">Message from the School</div>
  <div class="section-title">Foreword</div>
  <div class="text-block">
    @foreach(explode("\n", $aiContent['foreword'] ?? '') as $para)
      @if(trim($para))<p>{{ trim($para) }}</p>@endif
    @endforeach
  </div>
  <div class="page-footer">
    <span class="page-footer-left">NAVS Yearbook {{ $batchYear }}</span>
    <span class="page-footer-right">{{ $strand }}</span>
  </div>
</div>

{{-- Batch Summary --}}
@if(!empty($aiContent['batch_summary']))
<div class="page">
  <div class="section-label">About the Batch</div>
  <div class="section-title">Batch Summary — Batch {{ $batchYear }}</div>
  <div class="text-block">
    @foreach(explode("\n", $aiContent['batch_summary']) as $para)
      @if(trim($para))<p>{{ trim($para) }}</p>@endif
    @endforeach
  </div>
  <div class="page-footer">
    <span class="page-footer-left">NAVS Yearbook {{ $batchYear }}</span>
    <span class="page-footer-right">{{ $strand }}</span>
  </div>
</div>
@endif

{{-- Dedication + Batch Theme --}}
<div class="page">
  <div class="section-label">With Love and Gratitude</div>
  <div class="section-title">Dedication</div>
  <div class="quote-box">{{ $aiContent['dedication'] ?? '' }}</div>

  <br/>
  <div class="section-label">Our Motto</div>
  <div class="section-title">Batch Theme</div>
  <div class="quote-box" style="font-size:14px;font-weight:700;">
    &ldquo;{{ $aiContent['batch_theme'] ?? '' }}&rdquo;
  </div>
  <div class="page-footer">
    <span class="page-footer-left">NAVS Yearbook {{ $batchYear }}</span>
    <span class="page-footer-right">{{ $strand }}</span>
  </div>
</div>

{{-- Graduates Pages — rectangular ID card grid --}}
@php $chunks = array_chunk($alumniData, 10); @endphp
@foreach($chunks as $chunkIndex => $chunk)
<div class="page">
  @if($chunkIndex === 0)
    <div class="section-label">Class of {{ $batchYear }}</div>
    <div class="section-title">Our Graduates ({{ $total }})</div>
  @endif
  <table class="grad-table">
    @foreach(array_chunk($chunk, 5) as $row)
    <tr>
      @foreach($row as $grad)
      <td class="grad-cell">
        @if(!empty($grad['photo']))
          <img src="{{ $grad['photo'] }}" class="grad-photo" alt="{{ $grad['name'] }}"/>
        @else
          <div class="grad-initials">{{ strtoupper(substr($grad['name'], 0, 1)) }}</div>
        @endif
        <div class="grad-name">{{ $grad['name'] }}</div>
        <div class="grad-strand">{{ $grad['strand'] }}</div>
        @if(!empty($grad['motto']))
          <div class="grad-motto">&ldquo;{{ $grad['motto'] }}&rdquo;</div>
        @endif
      </td>
      @endforeach
      @for($i = count($row); $i < 5; $i++)
        <td style="width:20%;border:none;background:transparent;"></td>
      @endfor
    </tr>
    @endforeach
  </table>
  <div class="page-footer">
    <span class="page-footer-left">NAVS Yearbook {{ $batchYear }}</span>
    <span class="page-footer-right">{{ $strand }}</span>
  </div>
</div>
@endforeach

{{-- Class Will --}}
<div class="page">
  <div class="section-label">From the Graduates</div>
  <div class="section-title">Class Will</div>
  <div class="text-block">
    @foreach(explode("\n", $aiContent['class_will'] ?? '') as $para)
      @if(trim($para))<p>{{ trim($para) }}</p>@endif
    @endforeach
  </div>
  <div class="page-footer">
    <span class="page-footer-left">NAVS Yearbook {{ $batchYear }}</span>
    <span class="page-footer-right">{{ $strand }}</span>
  </div>
</div>

{{-- Closing / Farewell --}}
<div class="page">
  <div class="section-label">Until We Meet Again</div>
  <div class="section-title">Farewell Message</div>
  <div class="quote-box" style="font-size:12.5px;line-height:1.8;">
    {{ $aiContent['farewell'] ?? $aiContent['closing_message'] ?? '' }}
  </div>
  <div style="text-align:center;margin-top:48px;color:#9b1c1c;font-size:16px;font-weight:700;">
    Batch {{ $batchYear }} &mdash; {{ $strand }}
  </div>
  <div style="text-align:center;color:#888;font-size:10px;margin-top:8px;">
    Northern Antique Vocational School &bull; Generated {{ $generatedAt }}
  </div>
  <div class="page-footer">
    <span class="page-footer-left">NAVS Yearbook {{ $batchYear }}</span>
    <span class="page-footer-right">End of Yearbook</span>
  </div>
</div>

</body>
</html>