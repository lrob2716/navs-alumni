<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
@php
    $photoTotal = array_sum(array_map(fn($e) => count($e['photos']), $events));

    $css = <<<'CSS'
    * { margin: 0; padding: 0; box-sizing: border-box; }
    @page { margin: 0; }
    body { font-family: var(--yb-sans); font-size: 11px; color: #1a1a1a; }

    .page { width: 8.5in; height: 11in; position: relative; overflow: hidden; page-break-after: always; }
    body > .page:last-child { page-break-after: avoid; }

    /* Cover */
    .cover { background: var(--yb-accent); color: #fff; text-align: center; }
    .cover-frame { position: absolute; top: 0.45in; left: 0.45in; width: 7.6in; height: 10.1in; border: 1.5px solid #e8c766; }
    .cover-logo { margin-top: 1.5in; }
    .cover-logo img { width: 1.7in; height: 1.7in; }
    .cover-school { font-family: var(--yb-serif); font-size: 15px; letter-spacing: 4px; text-transform: uppercase; margin-top: 0.35in; }
    .cover-place { font-size: 10px; letter-spacing: 3px; text-transform: uppercase; color: #f1dca0; margin-top: 6px; }
    .cover-rule { width: 1.2in; height: 1.5px; background: #e8c766; margin: 0.45in auto; }
    .cover-title { font-family: var(--yb-script); font-style: italic; font-size: 64px; line-height: 1.1; }
    .cover-year { font-family: var(--yb-serif); font-size: 26px; font-weight: 700; letter-spacing: 8px; color: #e8c766; margin-top: 0.25in; }
    .cover-count { position: absolute; left: 0; bottom: 1.1in; width: 8.5in; font-size: 10px; letter-spacing: 2px; text-transform: uppercase; color: #f1dca0; }

    /* Contents */
    .inner { padding: 0.7in 0.75in 0.6in; }
    .kicker { font-size: 9px; letter-spacing: 3px; text-transform: uppercase; color: #8a8a8a; }
    .heading { font-family: var(--yb-serif); font-size: 26px; font-weight: 700; color: var(--yb-accent); border-bottom: 2px solid var(--yb-accent); padding-bottom: 8px; margin: 4px 0 18px; }
    .toc { width: 100%; border-collapse: collapse; }
    .toc td { padding: 9px 4px; border-bottom: 1px solid #e3e3e3; font-size: 12px; vertical-align: top; }
    .toc-no { width: 0.4in; color: var(--yb-accent); font-weight: 700; }
    .toc-title { font-family: var(--yb-serif); font-weight: 700; }
    .toc-date { width: 1.7in; color: #666; text-align: right; }
    .toc-count { width: 1in; color: #666; text-align: right; }

    /* Event pages */
    .event-band { background: var(--yb-accent); color: #fff; padding: 0.42in 0.75in 0.3in; }
    .event-no { font-size: 9px; letter-spacing: 3px; text-transform: uppercase; color: #f1dca0; }
    .event-title { font-family: var(--yb-serif); font-size: 24px; font-weight: 700; line-height: 1.2; margin-top: 3px; }
    .event-date { font-size: 10.5px; letter-spacing: 1px; margin-top: 5px; color: #f6e9c3; }
    .event-desc { padding: 0.2in 0.75in 0; font-family: var(--yb-serif); font-style: italic; font-size: 11.5px; line-height: 1.6; color: #444; }
    .grid { width: 7.3in; margin: 0.22in 0.6in 0; border-collapse: separate; border-spacing: 0.1in; }
    .grid td { width: 50%; vertical-align: top; }
    .shot { width: 3.45in; height: 2.45in; object-fit: cover; display: block; border: 4px solid #fff; outline: 1px solid #cfcfcf; }
    .grid.captioned .shot { height: 2.2in; }
    .caption { font-size: 9px; line-height: 1.35; color: #555; text-align: center; padding: 4px 6px 0; height: 0.25in; overflow: hidden; }
    .event-cat { display: inline-block; margin-left: 8px; padding: 1px 7px; border: 1px solid #f1dca0; border-radius: 8px; font-size: 8px; letter-spacing: 1.5px; color: #f6e9c3; }
    .toc-cat { display: block; font-family: var(--yb-sans); font-weight: 400; font-size: 9px; color: #888; letter-spacing: 1px; text-transform: uppercase; margin-top: 2px; }
    .folio { position: absolute; left: 0.75in; bottom: 0.35in; width: 7in; border-top: 1px solid #ddd; padding-top: 6px; font-size: 8.5px; color: #999; }
    .folio-right { float: right; }
CSS;
    $css = \App\Support\YearbookText::scaleCss($css, $fontScale);

    // First page of an event carries its title band, so it holds one row less.
    $pagesFor = function (array $photos, bool $hasDescription) {
        $first = $hasDescription ? 4 : 6;
        $pages = [array_slice($photos, 0, $first)];
        foreach (array_chunk(array_slice($photos, $first), 6) as $chunk) {
            $pages[] = $chunk;
        }
        return $pages;
    };
@endphp
<style>{!! $styleCss !!}{!! $css !!}</style>
</head>
<body>

<div class="page cover">
  <div class="cover-frame"></div>
  @if($logoImage)
    <div class="cover-logo"><img src="{{ $logoImage }}" alt="NAVS"/></div>
  @endif
  <div class="cover-school">Northern Antique Vocational School</div>
  <div class="cover-place">Culasi, Antique</div>
  <div class="cover-rule"></div>
  <div class="cover-title">Events Album</div>
  <div class="cover-year">{{ $batchYear }}</div>
  <div class="cover-count">{{ count($events) }} {{ count($events) === 1 ? 'event' : 'events' }} &middot; {{ $photoTotal }} {{ $photoTotal === 1 ? 'picture' : 'pictures' }}</div>
</div>

<div class="page">
  <div class="inner">
    <div class="kicker">School Year {{ $batchYear }}</div>
    <div class="heading">Events in this Album</div>
    <table class="toc">
      @foreach($events as $i => $event)
      <tr>
        <td class="toc-no">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</td>
        <td class="toc-title">{{ $event['title'] }}@if($event['category'] !== '')<span class="toc-cat">{{ $event['category'] }}</span>@endif</td>
        <td class="toc-date">{{ $event['date'] }}</td>
        <td class="toc-count">{{ count($event['photos']) }} {{ count($event['photos']) === 1 ? 'picture' : 'pictures' }}</td>
      </tr>
      @endforeach
    </table>
  </div>
  <div class="folio">NAVS Events Album {{ $batchYear }}</div>
</div>

@foreach($events as $i => $event)
  @foreach($pagesFor($event['photos'], trim($event['description']) !== '') as $pageIdx => $photos)
  <div class="page">
    <div class="event-band">
      <div class="event-no">Event {{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}{{ $pageIdx > 0 ? ' — continued' : '' }}@if($event['category'] !== '')<span class="event-cat">{{ $event['category'] }}</span>@endif</div>
      <div class="event-title">{{ $event['title'] }}</div>
      @if($event['date'] !== '')
        <div class="event-date">{{ $event['date'] }}</div>
      @endif
    </div>

    @if($pageIdx === 0 && trim($event['description']) !== '')
      <div class="event-desc">{!! nl2br(e(trim($event['description']))) !!}</div>
    @endif

    @php $captioned = collect($photos)->contains(fn($p) => trim($p['caption']) !== ''); @endphp
    <table class="grid{{ $captioned ? ' captioned' : '' }}">
      @foreach(array_chunk($photos, 2) as $row)
      <tr>
        @foreach($row as $photo)
          <td>
            <img src="{{ $photo['src'] }}" class="shot" alt="{{ $photo['caption'] ?: $event['title'] }}"/>
            @if($captioned)<div class="caption">{{ $photo['caption'] }}</div>@endif
          </td>
        @endforeach
        @if(count($row) === 1)<td></td>@endif
      </tr>
      @endforeach
    </table>

    <div class="folio">NAVS Events Album {{ $batchYear }}<span class="folio-right">{{ $event['title'] }}</span></div>
  </div>
  @endforeach
@endforeach

</body>
</html>
