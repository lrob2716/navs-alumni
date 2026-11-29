<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
@php
    $css       = \App\Support\YearbookText::scaleCss(file_get_contents(public_path('css/admin/yearbook-pdf.css')), $fontScale);
    $pageClass = 'page-' . $paperSize;

    // Physical page counter. In double-sided printing an odd page is a
    // right-hand page and an even page is a left-hand page.
    $pageNo = 0;

    $paragraphs = fn(string $text) => array_values(array_filter(array_map('trim', preg_split('/\R/', $text))));
    $footer = function () use ($t, $strand) {
        return '<div class="page-footer"><span class="page-footer-left">' . e($t['footer_text'])
            . '</span><span class="page-footer-right">' . e($strand) . '</span></div>';
    };

    // The four messages, two per page.
    $messagePages = [['secretary', 'principal'], ['mayor', 'adviser']];
@endphp
<style>{!! $styleCss !!}{!! $css !!}</style>
</head>
<body>

{{-- Cover Page --}}
@php $pageNo++; @endphp
<div class="cover sec-cover {{ $pageClass }}">
  @if($pageImages['cover'])
    <img src="{{ $pageImages['cover'] }}" class="cover-bg" alt="Cover"/>
  @endif
  <div class="cover-overlay">
    <div class="cover-title-script">{{ $t['cover_title'] }}</div>
    <div class="cover-year-line">{{ $t['cover_year_line'] }}</div>
  </div>
</div>

{{-- Vision / Mission / Core Values --}}
@php $pageNo++; @endphp
<div class="page sec-vm vm-page {{ $pageClass }}">
  @if($pageImages['vm_bg'])
    <img src="{{ $pageImages['vm_bg'] }}" class="vm-bg" alt="School"/>
  @else
    <div class="vm-bg-placeholder"></div>
  @endif

  <div class="vm-logo">
    @if($logoImage)
      <img src="{{ $logoImage }}" alt="NAVS Logo"/>
    @endif
  </div>

  <div class="vm-card">
    <div class="vm-title">{{ $t['vm_vision_title'] }}</div>
    <div class="vm-text">
      @foreach($paragraphs($t['vm_vision_text']) as $para)
        <p>{{ $para }}</p>
      @endforeach
    </div>

    <div class="vm-title">{{ $t['vm_mission_title'] }}</div>
    <div class="vm-text">
      @php $inList = false; @endphp
      @foreach($paragraphs($t['vm_mission_text']) as $line)
        @if(str_starts_with($line, '-'))
          @if(!$inList) <ul> @php $inList = true; @endphp @endif
          <li>{{ ltrim($line, "- \t") }}</li>
        @else
          @if($inList) </ul> @php $inList = false; @endphp @endif
          <p>{{ $line }}</p>
        @endif
      @endforeach
      @if($inList) </ul> @endif
    </div>

    <div class="vm-title">{{ $t['vm_values_title'] }}</div>
    <div class="vm-core-values">
      @foreach($paragraphs($t['vm_values']) as $value)
        <div>{{ $value }}</div>
      @endforeach
    </div>
  </div>
</div>

{{-- School Hymn (left out until the lyrics are entered) --}}
@if(trim($t['hymn_text']) !== '')
@php $pageNo++; @endphp
<div class="page sec-hymn hymn-page {{ $pageClass }}">
  @if($pageImages['hymn_bg'])
    <img src="{{ $pageImages['hymn_bg'] }}" class="hymn-bg" alt="NAVS"/>
  @else
    <div class="hymn-bg-placeholder"></div>
  @endif

  <div class="hymn-header">
    <span class="hymn-header-navs">{{ $t['hymn_title_small'] }}</span>
    <span class="hymn-header-script">{{ $t['hymn_title_script'] }}</span>
  </div>

  <div class="hymn-card">
    @if(trim($t['hymn_attribution']) !== '')
      <div class="hymn-attribution">{{ $t['hymn_attribution'] }}</div>
    @endif

    @foreach(preg_split('/\R\s*\R/', trim($t['hymn_text'])) as $stanza)
      @php $lines = $paragraphs($stanza); $plain = []; @endphp
      @foreach($lines as $line)
        @if(preg_match('/^(?:[IVXLC]+|\d+)\.?$/', $line))
          <div class="hymn-verse-number">{{ $line }}</div>
        @elseif(str_starts_with($line, '('))
          <div class="hymn-repeat">{{ $line }}</div>
        @else
          @php $plain[] = $line; @endphp
        @endif
      @endforeach
      @if($plain)
        <div class="hymn-verse">
          @foreach($plain as $line)<p>{{ $line }}</p>@endforeach
        </div>
      @endif
    @endforeach
  </div>
</div>
@endif

{{-- Messages Pages: Secretary + Principal, then Mayor + Class Adviser --}}
@foreach($messagePages as $pair)
@php $pageNo++; @endphp
<div class="page sec-messages messages-page {{ $pageClass }}">
  @if($pageImages['messages_bg'])
    <img src="{{ $pageImages['messages_bg'] }}" class="messages-page-bg" alt="Background"/>
  @endif

  @foreach($pair as $position => $who)
    @if($position === 1)
      <div class="messages-banner">
        <div class="messages-banner-text">{{ $t['messages_banner'] }}</div>
      </div>
    @endif

    <div class="message-block">
      <div class="message-block-hd">
        <div class="mb-line1">{{ $t["{$who}_header_1"] }}</div>
        <div class="mb-line2">{{ $t["{$who}_header_2"] }}</div>
      </div>
      <table class="message-row">
        <tr>
          <td class="message-photo-col">
            @if($personPhotos[$who])
              <img src="{{ $personPhotos[$who] }}" class="message-photo" alt="{{ ucfirst($who) }}"/>
            @else
              <div class="message-photo-placeholder">Photo</div>
            @endif
            <div class="message-name">{{ $messages["{$who}_name"] }}</div>
            <div class="message-title">{{ $messages["{$who}_title"] }}</div>
          </td>
          <td class="message-text">
            {{-- Plain or formatted (highlighted words with their own font, size, colour) --}}
            @foreach(\App\Support\YearbookRichText::paragraphs($messages["{$who}_message"]) as $para)
              <p @if($para['align']) style="text-align: {{ $para['align'] }}" @endif>{!! $para['html'] !!}</p>
            @endforeach
          </td>
        </tr>
      </table>
    </div>
  @endforeach

  {!! $footer() !!}
</div>
@endforeach

{{-- Commencement Exercises Photos --}}
@php $pageNo++; @endphp
<div class="page sec-comm comm-page {{ $pageClass }}">
  <div class="comm-header">
    <div class="comm-header-title">{{ $t['comm_title'] }}</div>
    @if(!empty($commExtras['date_time']))
      <div class="comm-header-date">{{ $commExtras['date_time'] }}</div>
    @endif
    <div class="comm-header-sub">{{ $t['comm_subtitle'] }}</div>
  </div>

  <table class="comm-collage-top">
    <tr>
      <td class="comm-big-cell">
        @if($commPhotos[1])
          <img src="{{ $commPhotos[1] }}" class="comm-fill-big" alt="Commencement photo 1"/>
        @else Photo 1 @endif
      </td>
      <td class="comm-side-col">
        <table class="comm-side-table">
          @foreach([2, 3] as $i)
          <tr><td class="comm-side-cell">
            @if($commPhotos[$i])<img src="{{ $commPhotos[$i] }}" class="comm-fill-side" alt="Commencement photo {{ $i }}"/>@else Photo {{ $i }} @endif
          </td></tr>
          @endforeach
        </table>
      </td>
    </tr>
  </table>

  <table class="comm-collage-mid">
    <tr>
      @foreach([4, 5] as $i)
      <td class="comm-mid-cell">
        @if($commPhotos[$i])<img src="{{ $commPhotos[$i] }}" class="comm-fill-mid" alt="Commencement photo {{ $i }}"/>@else Photo {{ $i }} @endif
      </td>
      @endforeach
    </tr>
  </table>

  <table class="comm-collage-bot">
    <tr>
      @for ($i = 6; $i <= 9; $i++)
      <td class="comm-bot-cell">
        @if($commPhotos[$i])<img src="{{ $commPhotos[$i] }}" class="comm-fill-bot" alt="Commencement photo {{ $i }}"/>@else Photo {{ $i }} @endif
      </td>
      @endfor
    </tr>
  </table>

  <div class="comm-caption">{{ $commExtras['caption'] }}</div>
</div>

{{-- Commencement Exercises Programme --}}
@php $pageNo++; @endphp
<div class="page sec-comm comm-prog-page {{ $pageClass }}">
  <div class="comm-header">
    <div class="comm-header-title">{{ $t['comm_title'] }}</div>
    @if(!empty($commExtras['date_time']))
      <div class="comm-header-date">{{ $commExtras['date_time'] }}</div>
    @endif
    <div class="comm-header-sub">{{ mb_strtoupper($t['programme_title']) }}</div>
  </div>

  <table class="comm-prog-layout">
    <tr>
      <td class="comm-prog-photos-td">
        <table class="comm-prog-photos-table">
          @for ($i = 10; $i <= 13; $i++)
            <tr><td class="comm-prog-photo-cell">
              @if($commPhotos[$i])
                <img src="{{ $commPhotos[$i] }}" class="comm-prog-photo" alt="Commencement photo {{ $i }}"/>
              @else
                Photo {{ $i }}
              @endif
            </td></tr>
          @endfor
        </table>
      </td>
      <td class="comm-prog-text-td">
        <div class="comm-prog-title">{{ $t['programme_title'] }}</div>
        <table class="comm-prog-table">
          @foreach($commProgramme as $item)
          <tr>
            <td class="comm-prog-num">{{ $item['number'] }}.</td>
            <td class="comm-prog-activity">{{ $item['activity'] }}</td>
            <td class="comm-prog-presenter">{!! nl2br(e($item['presenter'])) !!}</td>
          </tr>
          @endforeach
        </table>
      </td>
    </tr>
  </table>

  <div class="comm-bottom-row-wrap">
    <table class="comm-grid-table" style="margin:0;">
      <tr>
        @for ($i = 14; $i <= 16; $i++)
          <td class="comm-cell" style="width:33.33%;height:110px;">
            @if($commPhotos[$i])
              <img src="{{ $commPhotos[$i] }}" class="comm-photo" alt="Commencement photo {{ $i }}" style="height:110px;"/>
            @else
              Photo {{ $i }}
            @endif
          </td>
        @endfor
      </tr>
    </table>
  </div>

  @if(!empty($commExtras['emcee_name']))
    <div class="comm-emcee">{{ $commExtras['emcee_name'] }}, {{ $commExtras['emcee_title'] }}</div>
  @endif

  {!! $footer() !!}
</div>

{{-- Honor Students Pages (five per page; slots without a name are skipped) --}}
@foreach(array_chunk($honors, 5, true) as $hPageIdx => $hPage)
  @continue(!collect($hPage)->contains(fn($h) => trim($h['name']) !== ''))
  @php
    $pageNo++;
    $footerImg = $hPageIdx === 0 ? $pageImages['honor_footer'] : $pageImages['grad_footer'];
  @endphp
  <div class="page sec-honors grad-page {{ $pageClass }}">
    <table class="grad-layout">
      <tr>
        <td class="grad-layout-body">
          @foreach($hPage as $slotIdx => $h)
            @continue(trim($h['name']) === '')
            @php
              $photo = $honorPhotos[$slotIdx + 1] ?? '';
              $side  = ($slotIdx % 2) === 0 ? 'left' : 'right';
            @endphp
            <table class="grad-row">
              <tr>
                @if($side === 'right')
                  <td class="grad-text-col">
                    <div class="grad-name">{{ $h['name'] }}</div>
                    <div class="grad-title">{{ $h['title'] }}</div>
                    <div class="grad-msg">{{ $h['message'] }}</div>
                  </td>
                @endif
                <td class="grad-photo-col grad-photo-{{ $side }}">
                  @if($photo)
                    <img src="{{ $photo }}" class="grad-frame" alt="{{ $h['name'] }}"/>
                  @else
                    <div class="grad-initials">{{ strtoupper(substr(trim($h['name']), 0, 1)) }}</div>
                  @endif
                </td>
                @if($side === 'left')
                  <td class="grad-text-col">
                    <div class="grad-name">{{ $h['name'] }}</div>
                    <div class="grad-title">{{ $h['title'] }}</div>
                    <div class="grad-msg">{{ $h['message'] }}</div>
                  </td>
                @endif
              </tr>
            </table>
          @endforeach
        </td>
      </tr>
    </table>
    @if($footerImg)
      <img src="{{ $footerImg }}" class="grad-footer-img" alt="footer"/>
    @endif
  </div>
@endforeach

{{-- Graduates Pages (16 per page, grouped by section, alternating spread backgrounds) --}}
@php
    $allGradPages = [];
    foreach ($gradGroups as $gi => $g) {
        foreach (array_chunk($g['students'], 16) as $chunk) {
            $allGradPages[] = ['group' => $gi, 'label' => $g['label'], 'students' => $chunk];
        }
    }
@endphp
@foreach($allGradPages as $pageIdx => $page)
@php
    $pageNo++;
    // Back-to-back printing: the page's real position decides which side of the
    // spread it is. Single-sided: simply alternate.
    $isLeftPage = $duplex ? ($pageNo % 2 === 0) : ($pageIdx % 2 === 0);
    $bgImg      = $isLeftPage ? $pageImages['grad_bg_left'] : $pageImages['grad_bg_right'];
    $tabSide    = $isLeftPage ? 'right' : 'left'; // tab is top-right on a left page, top-left on a right page

    // Adviser + class photo close each section.
    $isLastOfGroup = !isset($allGradPages[$pageIdx + 1]) || $allGradPages[$pageIdx + 1]['group'] !== $page['group'];
    $adv        = $gradGroups[$page['group']]['adviser'];
    $classPhoto = $gradGroups[$page['group']]['class_photo'];

    // Long section names shrink to stay on one line inside the tab.
    $tabLength = mb_strlen($page['label']);
    $tabStyle  = $tabLength > 16 ? 'font-size:11px;letter-spacing:1px;'
               : ($tabLength > 12 ? 'font-size:14px;letter-spacing:2px;'
               : ($tabLength > 8  ? 'font-size:18px;letter-spacing:3px;' : ''));
@endphp
<div class="page sec-grads gradgrid-page {{ $pageClass }}">
  @if($bgImg)
    <img src="{{ $bgImg }}" class="gradgrid-bg" alt="bg"/>
  @endif

  <div class="gradgrid-strand-label gradgrid-strand-{{ $tabSide }}" style="{{ $tabStyle }}">{{ mb_strtoupper($page['label']) }}</div>

  <div class="gradgrid-side gradgrid-side-{{ $isLeftPage ? 'left' : 'right' }}">
    @foreach(mb_str_split($t['grad_side_text']) as $ch)
      <span>{{ $ch === ' ' ? "\u{00A0}" : $ch }}</span>
    @endforeach
  </div>

  <div class="gradgrid-inner {{ $isLastOfGroup ? 'gradgrid-inner-last' : '' }}">
    <table class="gradgrid-table">
      @foreach(array_chunk($page['students'], 4) as $rowStudents)
      <tr>
        @foreach($rowStudents as $grad)
        <td class="gradgrid-cell">
          @if($grad['photo'])
            <img src="{{ $grad['photo'] }}" class="gradgrid-photo" alt="{{ $grad['name'] }}"/>
          @else
            <div class="gradgrid-initials">{{ $grad['initials'] }}</div>
          @endif
          <div class="gradgrid-name">{{ mb_strtoupper($grad['name']) }}</div>
          <div class="gradgrid-info">
            @if($grad['strand']){{ $grad['strand'] }}<br>@endif
            @if($grad['birthdate']){{ $grad['birthdate'] }}<br>@endif
            @if($grad['address']){{ $grad['address'] }}<br>@endif
            @if($grad['parent_guardian']){{ $grad['parent_guardian'] }}@endif
          </div>
          @if($grad['motto'])<div class="gradgrid-motto">"{{ $grad['motto'] }}"</div>@endif
          @if($grad['ambition'])<div class="gradgrid-motto">{{ $grad['ambition'] }}</div>@endif
        </td>
        @endforeach
        @for($k = count($rowStudents); $k < 4; $k++)<td class="gradgrid-cell"></td>@endfor
      </tr>
      @endforeach
    </table>
  </div>

  @if($isLastOfGroup)
    @if(trim($t['grad_quote']) !== '')
    <div class="gradgrid-bottom">
      <div class="gradgrid-quote">{!! nl2br(e($t['grad_quote'])) !!}</div>
    </div>
    @endif
    @if($adv && ($adv['name'] !== '' || $adv['photo']))
    <div class="gradgrid-adviser">
      @if($adv['photo'])
        <img src="{{ $adv['photo'] }}" alt="Adviser"/>
      @endif
      <div class="gradgrid-adviser-name">{{ $adv['name'] }}</div>
      <div class="gradgrid-adviser-title">{{ $adv['title'] }}</div>
      @if($adv['message'] !== '')
        <div class="gradgrid-adviser-msg">{{ $adv['message'] }}</div>
      @endif
    </div>
    @endif
  @endif
</div>

{{-- Section Class Photo Page (rotated landscape, full-bleed) --}}
@if($isLastOfGroup && $classPhoto)
@php $pageNo++; @endphp
<div class="page sec-grads classphoto-page {{ $pageClass }}">
  <div style="visibility:hidden;height:0.01in;">.</div>
  <div class="classphoto-rot">
    <img src="{{ $classPhoto }}" class="classphoto-img" alt="Class photo"/>

    <div class="classphoto-side">{{ $t['classphoto_title'] }}</div>

    <div class="classphoto-section">{{ $page['label'] }}</div>

    @if($adv && $adv['name'] !== '')
    <div class="classphoto-adviser">
      <div class="classphoto-adviser-name">{{ $adv['name'] }}</div>
      <div class="classphoto-adviser-label">{{ $t['classphoto_adviser_label'] }}</div>
    </div>
    @endif
  </div>
</div>
@endif
@endforeach

{{-- Words From The Heart Pages (10 message photos per page, inside the border frame) --}}
@foreach(array_chunk($wordsHeartPhotos, 10) as $wfthPage)
@php $pageNo++; @endphp
<div class="page sec-wfth wfth-page {{ $pageClass }}">
  @if($pageImages['wfth_border'])
    <img src="{{ $pageImages['wfth_border'] }}" class="wfth-border" alt=""/>
  @endif
  <table class="wfth-frame"><tr><td class="wfth-frame-cell">
  <table class="wfth-grid">
      @foreach(array_chunk($wfthPage, 2) as $wfthRow)
      <tr>
        @foreach($wfthRow as $wfthImg)
        <td class="wfth-cell" width="50%"><img src="{{ $wfthImg }}" class="wfth-msg" alt="Message"/></td>
        @endforeach
        @if(count($wfthRow) === 1)<td class="wfth-cell" width="50%"></td>@endif
      </tr>
      @endforeach
  </table>
  </td></tr></table>
</div>
@endforeach

{{-- Sections Overview (all class photos of a strand, 10 per page) --}}
@php
  $secovByStrand = [];
  foreach ($gradGroups as $g) {
      if ($g['class_photo']) {
          $secovByStrand[$g['strand'] ?: 'Sections'][] = ['label' => $g['label'], 'photo' => $g['class_photo']];
      }
  }
@endphp
@foreach($secovByStrand as $secovStrand => $secovSections)
  @foreach(array_chunk($secovSections, 10) as $secovPage)
  @php $pageNo++; @endphp
  <div class="page sec-secov secov-page {{ $pageClass }}">
    <table class="secov-frame"><tr><td class="secov-frame-cell">
    <div class="secov-title">{{ $secovStrand }}</div>
    <table class="secov-grid">
      @foreach(array_chunk($secovPage, 2) as $secovRow)
      <tr>
        @foreach($secovRow as $secovItem)
        <td class="secov-cell" width="50%">
          <img src="{{ $secovItem['photo'] }}" class="secov-photo" alt="Section"/>
          <div class="secov-label">{{ $secovItem['label'] }}</div>
        </td>
        @endforeach
        @if(count($secovRow) === 1)<td class="secov-cell" width="50%"></td>@endif
      </tr>
      @endforeach
    </table>
    <div class="secov-verse">{!! nl2br(e($t['sections_verse'])) !!}</div>
    </td></tr></table>
  </div>
  @endforeach
@endforeach

{{-- Memories / Places to Remember / Cover Story Page --}}
@php
  $pageNo++;
  $coverStory = trim($messages['cover_story']);
  if (trim(\App\Support\YearbookRichText::plain($coverStory)) === '') {
      $coverStory = 'Education is a journey where resilience and determination shape who we become. Along the way, students face countless challenges that test their strength, character, and resolve. Graduation stands as a testament to the enduring Filipino spirit that despite every obstacle, students rise, adapt, and overcome. After years of perseverance, the graduates now step beyond the portals of their Alma Mater, equipped with the competencies and values they have gained. The institution looks forward to the day they return, with pride and honour, to the place where their story began.';
  }
@endphp
<div class="page sec-memories mem-page {{ $pageClass }}">
  <table class="mem-frame"><tr><td class="mem-frame-cell">
  <table class="mem-grid">
    <tr>
      <td class="mem-left" width="58%">
        <div class="mem-title">{{ $t['memories_title'] }}</div>
        @foreach($paragraphs($t['memories_lines']) as $line)
          @if(str_starts_with($line, '#'))
            <div class="mem-section-head">{{ ltrim($line, "# \t") }}</div>
          @elseif(str_starts_with($line, '-'))
            <div class="mem-line mem-sub">{{ ltrim($line, "- \t") }}</div>
          @elseif(trim($line, '_ ') === '')
            <div class="mem-line">&nbsp;</div>
          @else
            <div class="mem-line">{{ $line }}</div>
          @endif
        @endforeach
      </td>
      <td class="mem-right" width="42%">
        <div class="places-title">{{ $t['places_title'] }}</div>
        @foreach(array_slice($placesPhotos, 0, 6) as $ppImg)
        <img src="{{ $ppImg }}" class="places-img" alt="Place"/>
        @endforeach
      </td>
    </tr>
  </table>
  <div class="cover-story">
    <div class="cover-story-title">{{ $t['cover_story_title'] }}</div>
    <table class="cover-story-tbl">
      <tr>
        @if($pageImages['cover_story'])
        <td class="cover-story-imgcell"><img src="{{ $pageImages['cover_story'] }}" class="cover-story-img" alt="Cover"/></td>
        @endif
        <td class="cover-story-textcell">
          @if(\App\Support\YearbookRichText::isRich($coverStory))
            <div class="cover-story-text cover-story-rich">{!! \App\Support\YearbookRichText::html($coverStory) !!}</div>
          @else
            <div class="cover-story-text">{!! nl2br(e($coverStory)) !!}</div>
          @endif
        </td>
      </tr>
    </table>
  </div>
  </td></tr></table>
</div>

{{-- Staff Page (poem + individual staff photos + moderators) --}}
@if($staffList || trim($staffPoem) !== '' || $staffModerator1 !== '' || $staffModerator2 !== '')
@php $pageNo++; @endphp
<div class="page sec-staff staff-page {{ $pageClass }}">
  <table class="staff-frame"><tr><td class="staff-frame-cell">
  <div class="staff-title">{{ $t['staff_title'] }}</div>
  <div class="staff-subtitle">{{ $t['staff_subtitle'] }}</div>
  <table class="staff-body">
    <tr>
      <td class="staff-poem-cell">
        <div class="staff-poem-heading">{{ $t['staff_poem_title'] }}</div>
        <div class="staff-poem-text">{{ trim($staffPoem) }}</div>
      </td>
      <td class="staff-people-cell">
        <table class="staff-people-grid">
          @foreach($staffList as $staffPerson)
          <tr>
            <td class="staff-person-cell">
              @if($staffPerson['photo'])
                <img src="{{ $staffPerson['photo'] }}" class="staff-photo" alt="{{ $staffPerson['name'] }}"/>
              @else
                <div class="staff-photo-empty"></div>
              @endif
              <div class="staff-person-name">{{ $staffPerson['name'] }}</div>
            </td>
          </tr>
          @endforeach
        </table>
      </td>
    </tr>
  </table>

  @if($staffModerator1 !== '' || $staffModerator2 !== '' || $staffModeratorsPhoto)
  <table class="staff-moderators">
    <tr>
      @if($staffModeratorsPhoto)
      <td class="staff-mod-photo-cell">
        <img src="{{ $staffModeratorsPhoto }}" class="staff-mod-photo" alt="Moderators"/>
      </td>
      @endif
      <td class="staff-mod-info-cell">
        @if($staffModerator1 !== '')<div class="staff-mod-name">{{ $staffModerator1 }}</div>@endif
        @if($staffModerator2 !== '')<div class="staff-mod-name">{{ $staffModerator2 }}</div>@endif
        <div class="staff-mod-label">{{ $staffModeratorLabel }}</div>
      </td>
    </tr>
  </table>
  @endif
  </td></tr></table>
</div>
@endif

{{-- Verses Page (two side-by-side text blocks) --}}
@if(trim($versesLeftText) !== '' || trim($versesRightText) !== '')
@php $pageNo++; @endphp
<div class="page sec-verses verses-page {{ $pageClass }}">
  <table class="verses-frame"><tr><td class="verses-frame-cell">
  <table class="verses-table">
    <tr>
      <td class="verses-col">
        @if(trim($versesLeftTitle) !== '')<div class="verses-title">{{ trim($versesLeftTitle) }}</div>@endif
        <div class="verses-text">{{ trim($versesLeftText) }}</div>
      </td>
      <td class="verses-col">
        @if(trim($versesRightTitle) !== '')<div class="verses-title">{{ trim($versesRightTitle) }}</div>@endif
        <div class="verses-text">{{ trim($versesRightText) }}</div>
      </td>
    </tr>
  </table>
  </td></tr></table>
</div>
@endif

{{-- Faculty / Administrative Personnel Page --}}
@php $pageNo++; @endphp
<div class="page sec-faculty faculty-page {{ $pageClass }}">
  <div class="faculty-inner">
  <div class="section-label">{{ $t['faculty_label'] }}</div>
  <div class="section-title">{{ $t['faculty_title'] }}</div>

  <div class="faculty-photo-wrap">
    @if($pageImages['faculty'])
      <img src="{{ $pageImages['faculty'] }}" class="faculty-photo" alt="Faculty"/>
    @else
      <div class="faculty-photo-placeholder">Faculty Photo</div>
    @endif
  </div>

  @php
    // Split the list into two balanced columns, keeping each department together.
    // A line written in capitals is a department heading.
    $isHeading = fn(string $line) => preg_match('/\p{L}/u', $line) && mb_strtoupper($line) === $line && !str_contains($line, '—');
    $blocks = [];
    foreach ($paragraphs($messages['faculty_list']) as $line) {
        if ($isHeading($line) || !$blocks) {
            $blocks[] = [];
        }
        $blocks[count($blocks) - 1][] = $line;
    }
    $total   = array_sum(array_map('count', $blocks));
    $columns = [[], []];
    $filled  = 0;
    foreach ($blocks as $block) {
        $columns[$filled >= $total / 2 ? 1 : 0][] = $block;
        $filled += count($block);
    }
  @endphp
  <table class="faculty-cols">
    <tr>
      @foreach($columns as $column)
      <td class="faculty-col">
        @foreach($column as $block)
          @foreach($block as $n => $line)
            @if($n === 0 && $isHeading($line))
              <div class="faculty-dept">{{ $line }}</div>
            @else
              <div class="faculty-line">{{ $line }}</div>
            @endif
          @endforeach
        @endforeach
      </td>
      @endforeach
    </tr>
  </table>
  </div>

  {!! $footer() !!}
</div>

</body>
</html>
