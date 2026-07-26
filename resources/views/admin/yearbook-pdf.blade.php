<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
@php
    $coverPath = public_path('images/front-page.png');
    $coverImage = file_exists($coverPath)
        ? 'data:image/png;base64,' . base64_encode(file_get_contents($coverPath))
        : '';

    $facultyPath = public_path('images/yearbook/faculty-photo.jpg');
    $facultyImage = file_exists($facultyPath)
        ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($facultyPath))
        : '';

    $vmBgPath = public_path('images/yearbook/vision-mission-bg.jpg');
    $vmBgImage = file_exists($vmBgPath)
        ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($vmBgPath))
        : '';

    $hymnBgPath = public_path('images/yearbook/hymn-bg.jpg');
    $hymnBgImage = file_exists($hymnBgPath)
        ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($hymnBgPath))
        : '';

    $findPersonPhoto = function (string $base) {
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $path = public_path("images/yearbook/{$base}.{$ext}");
            if (file_exists($path)) {
                $mime = $ext === 'jpg' ? 'jpeg' : $ext;
                return 'data:image/' . $mime . ';base64,' . base64_encode(file_get_contents($path));
            }
        }
        return '';
    };

    $secretaryPhoto = $findPersonPhoto('secretary-photo');
    $principalPhoto = $findPersonPhoto('principal-photo');
    $mayorPhoto     = $findPersonPhoto('mayor-photo');
    $adviserPhoto   = $findPersonPhoto('adviser-photo');

    $honorFooterImg     = $findPersonPhoto('footer-honor');
    $graduatesFooterImg = $findPersonPhoto('footer-graduates');

    // Graduates spread backgrounds
    $gradBgLeft  = $findPersonPhoto('graduates-bg-left');   // tab top-right (left page)
    $gradBgRight = $findPersonPhoto('graduates-bg-right');  // tab top-left  (right page)

    if (!isset($commPhotos)) {
        $commPhotos = [];
        for ($i = 1; $i <= 16; $i++) {
            $commPhotos[$i] = $findPersonPhoto("commencement-photo-{$batchYear}-{$i}")
                ?: $findPersonPhoto("commencement-photo-{$i}");
        }
    }

    if (!isset($honors)) {
        $honorTitles = ['Class Valedictorian','Class Salutatorian','Class 1st Hon. Mention','Class 2nd Hon. Mention','Class 3rd Hon. Mention','Class 4th Hon. Mention','Class 5th Hon. Mention','Class 6th Hon. Mention','Class 7th Hon. Mention','Class 8th Hon. Mention'];
        $honors = array_map(fn($t) => ['name' => '', 'title' => $t, 'message' => ''], $honorTitles);
    }
    if (!isset($honorPhotos)) {
        $honorPhotos = [];
        for ($i = 1; $i <= 10; $i++) {
            $honorPhotos[$i] = $findPersonPhoto("honor-photo-{$batchYear}-{$i}");
        }
    }

    $commExtras = $commExtras ?? [
        'date_time'   => '',
        'caption'     => 'Graduation is a time for reflection on the labor of the past, the accomplishment of the present, and the possibilities of the future.',
        'emcee_name'  => '',
        'emcee_title' => 'T-III, Emcee',
    ];

    if (!isset($commProgramme)) {
        $commProgramme = [
            ['number' => 'I',     'activity' => 'Pinning of Ribbons to the Graduates',                  'presenter' => 'Parents'],
            ['number' => 'II',    'activity' => 'Processional',                                          'presenter' => "Entrance of the Graduating Class\nParents, Guests, Administrative and Teaching Staff"],
            ['number' => 'III',   'activity' => 'Prayer',                                                'presenter' => 'NAVS Chorale'],
            ['number' => 'IV',    'activity' => 'Pambansang Awit',                                       'presenter' => 'NAVS Chorale'],
            ['number' => 'V',     'activity' => 'Welcome Address',                                       'presenter' => '[Name], Class Salutatorian'],
            ['number' => 'VI',    'activity' => 'Message',                                               'presenter' => '[Name], Municipal Mayor'],
            ['number' => 'VII',   'activity' => 'Presentation of Candidates for Graduation',             'presenter' => '[Name], 4th Year Class Adviser'],
            ['number' => 'VIII',  'activity' => 'Recommendation of Candidates for Graduation',           'presenter' => '[Name], Principal'],
            ['number' => 'IX',    'activity' => 'Confirmation of Graduation',                            'presenter' => '[Name], Municipal Mayor'],
            ['number' => 'X',     'activity' => 'Awarding of Certificates of Graduation (to be assisted by)', 'presenter' => "[Name]\n[Name]\n[Name]\n[Name]"],
            ['number' => 'XI',    'activity' => 'Message',                                               'presenter' => '[Name]'],
            ['number' => 'XII',   'activity' => 'Commencement Message',                                  'presenter' => 'Secretary of Education (read by [Name])'],
            ['number' => 'XIII',  'activity' => 'Introduction of the Guest Speaker',                     'presenter' => '[Name]'],
            ['number' => 'XIV',   'activity' => 'Message',                                               'presenter' => '[Name], Guest Speaker'],
            ['number' => 'XV',    'activity' => 'Awarding of Medals to the Honor Students',              'presenter' => 'Gold, Silver &amp; Bronze Medals'],
            ['number' => 'XVI',   'activity' => 'Awarding of Special Awards',                            'presenter' => '[Names of Awardees]'],
            ['number' => 'XVII',  'activity' => 'Valedictory Address',                                   'presenter' => '[Name], Valedictorian'],
            ['number' => 'XVIII', 'activity' => 'Commencement Song',                                     'presenter' => 'Graduating Class'],
            ['number' => 'XIX',   'activity' => 'Tribute to the Parents',                                'presenter' => '[Name]'],
            ['number' => 'XX',    'activity' => 'Pledge of Commitment',                                  'presenter' => 'Graduating Class'],
            ['number' => 'XXI',   'activity' => 'Induction of Graduates to Alumni Association',          'presenter' => '[Name], Alumni Association President'],
            ['number' => 'XXII',  'activity' => 'Loyalty Song',                                          'presenter' => 'NAVS Hymn'],
            ['number' => 'XXIII', 'activity' => 'Recessional',                                           'presenter' => ''],
            ['number' => 'XXIV',  'activity' => 'Bouquet Offering, Gift Giving and Picture Taking',      'presenter' => ''],
        ];
    }

    $messagesPageBgPath = public_path('images/yearbook/messages-page-bg.jpg');
    $messagesPageBg = file_exists($messagesPageBgPath)
        ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($messagesPageBgPath))
        : '';

    $logoPath = public_path('images/navslogo.png');
    $logoImage = file_exists($logoPath)
        ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
        : '';

    $css = file_get_contents(public_path('css/admin/yearbook-pdf.css'));

    $paperSize = $paperSize ?? 'letter';
    $pageClass = 'page-' . $paperSize;
    $commBaseYear   = 2014;
    $commBaseNumber = 69;
    $commNumber     = $commBaseNumber + ((int) $batchYear - $commBaseYear);
    $commSuffix     = 'th';
    if (!in_array($commNumber % 100, [11, 12, 13])) {
        $commSuffix = match ($commNumber % 10) {
            1 => 'st', 2 => 'nd', 3 => 'rd', default => 'th',
        };
    }
@endphp
<style>{!! $css !!}</style>
</head>
<body>

{{-- Cover Page --}}
<div class="cover {{ $pageClass }}">
  @if($coverImage)
    <img src="{{ $coverImage }}" class="cover-bg" alt="Cover"/>
  @endif
  <div class="cover-overlay">
    <div class="cover-title-script">Handumanan</div>
    <div class="cover-year-line">CLASS OF {{ $batchYear }}</div>
  </div>
</div>

{{-- Foreword (optional — only renders if generated/written in Step 3) --}}
@php $forewordText = trim($aiContent['foreword'] ?? ''); @endphp
@if($forewordText !== '')
<div class="page foreword-page {{ $pageClass }}">
  <table class="foreword-frame"><tr><td class="foreword-frame-cell">
    <div class="foreword-title">Foreword</div>
    <div class="foreword-text">{{ $forewordText }}</div>
  </td></tr></table>
</div>
@endif

{{-- Dedication (optional — only renders if generated/written in Step 3) --}}
@php $dedicationText = trim($aiContent['dedication'] ?? ''); @endphp
@if($dedicationText !== '')
<div class="page dedication-page {{ $pageClass }}">
  <table class="dedication-frame"><tr><td class="dedication-frame-cell">
    <div class="dedication-title">Dedication</div>
    <div class="dedication-text">{{ $dedicationText }}</div>
  </td></tr></table>
</div>
@endif

{{-- Vision / Mission / Core Values --}}
<div class="page vm-page {{ $pageClass }}">
  @if($vmBgImage)
    <img src="{{ $vmBgImage }}" class="vm-bg" alt="School"/>
  @else
    <div class="vm-bg-placeholder"></div>
  @endif

  <div class="vm-logo">
    @if($logoImage)
      <img src="{{ $logoImage }}" alt="NAVS Logo"/>
    @endif
  </div>

  <div class="vm-card">
    <div class="vm-title">Vision</div>
    <div class="vm-text">
      <p>We dream of Filipinos who passionately love their country and whose values and competencies enable them to realize their full potential and contribute meaningfully to building the nation.</p>
      <p>As a learner-centered public institution, the Department of Education continuously improves itself to better serve its stakeholders.</p>
    </div>

    <div class="vm-title">Mission</div>
    <div class="vm-text">
      <p>To protect and promote the right of every Filipino to quality, equitable, culture-based, and complete basic education where:</p>
      <ul>
        <li>Students learn in a child-friendly, gender-sensitive, safe, and motivating environment;</li>
        <li>Teachers facilitate learning and constantly nurture every learner;</li>
        <li>Administrators and staff of the institution ensure an enabling and supporting environment for effective learning to happen; and</li>
        <li>Family, community, and other stakeholders are actively engaged and share responsibility for developing life-long learners.</li>
      </ul>
    </div>

    <div class="vm-title">Core Values</div>
    <div class="vm-core-values">
      <div>Maka-Diyos</div>
      <div>Makatao</div>
      <div>Makabayan</div>
      <div>Makakalikasan</div>
    </div>
  </div>
</div>

{{-- NAVS Hymn --}}
<div class="page hymn-page {{ $pageClass }}">
  @if($hymnBgImage)
    <img src="{{ $hymnBgImage }}" class="hymn-bg" alt="NAVS"/>
  @else
    <div class="hymn-bg-placeholder"></div>
  @endif

  <div class="hymn-header">
    <span class="hymn-header-navs">NAVS</span>
    <span class="hymn-header-script">Hymn</span>
  </div>

  <div class="hymn-card">
    <div class="hymn-attribution">(Author Name, Position)</div>

    <div class="hymn-verse-number">I</div>
    <div class="hymn-verse">
      <p>Replace this line with the first line</p>
      <p>of verse one of the NAVS Hymn.</p>
      <p>Continue with the remaining lines</p>
      <p>of the verse here.</p>
    </div>

    <div class="hymn-verse-number">II</div>
    <div class="hymn-verse">
      <p>Replace this line with the first line</p>
      <p>of verse two of the NAVS Hymn.</p>
      <p>Continue with the remaining lines</p>
      <p>of the verse here.</p>
    </div>

    <div class="hymn-verse-number">III</div>
    <div class="hymn-verse">
      <p>Replace this line with the first line</p>
      <p>of verse three of the NAVS Hymn.</p>
      <p>Continue with the remaining lines</p>
      <p>of the verse here.</p>
    </div>

    <div class="hymn-verse-number">IV</div>
    <div class="hymn-verse">
      <p>Replace this line with the first line</p>
      <p>of verse four of the NAVS Hymn.</p>
      <p>Continue with the remaining lines</p>
      <p>of the verse here.</p>
    </div>

    <div class="hymn-repeat">(Repeat II)</div>

    <div class="hymn-verse-number">V</div>
    <div class="hymn-verse">
      <p>Replace this line with the first line</p>
      <p>of verse five of the NAVS Hymn.</p>
      <p>Continue with the remaining lines</p>
      <p>of the verse here.</p>
    </div>

    <div class="hymn-repeat">(Repeat III &amp; IV)</div>
  </div>
</div>

{{-- Messages Page 1: Secretary + Principal --}}
<div class="page messages-page {{ $pageClass }}">
  @if($messagesPageBg)
    <img src="{{ $messagesPageBg }}" class="messages-page-bg" alt="Background"/>
  @endif

  <div class="message-block">
    <div class="message-block-hd">
      <div class="mb-line1">Republic of the Philippines &middot; Department of Education</div>
      <div class="mb-line2">Office of the Secretary</div>
    </div>
    <table class="message-row">
      <tr>
        <td class="message-photo-col">
          @if($secretaryPhoto)
            <img src="{{ $secretaryPhoto }}" class="message-photo" alt="Secretary"/>
          @else
            <div class="message-photo-placeholder">Photo</div>
          @endif
          <div class="message-name">{{ $aiContent['secretary_name'] ?? 'Secretary Name' }}</div>
          <div class="message-title">{{ $aiContent['secretary_title'] ?? 'Secretary, Department of Education' }}</div>
        </td>
        <td class="message-text">
          @foreach(explode("\n", $aiContent['secretary_message'] ?? '') as $para)
            @if(trim($para))<p>{{ trim($para) }}</p>@endif
          @endforeach
        </td>
      </tr>
    </table>
  </div>

  <div class="messages-banner">
    <div class="messages-banner-text">Messages</div>
  </div>

  <div class="message-block">
    <div class="message-block-hd">
      <div class="mb-line1">Northern Antique Vocational School &middot; Culasi, Antique</div>
      <div class="mb-line2">Office of the School Principal</div>
    </div>
    <table class="message-row">
      <tr>
        <td class="message-photo-col">
          @if($principalPhoto)
            <img src="{{ $principalPhoto }}" class="message-photo" alt="Principal"/>
          @else
            <div class="message-photo-placeholder">Photo</div>
          @endif
          <div class="message-name">{{ $aiContent['principal_name'] ?? 'Principal Name' }}</div>
          <div class="message-title">{{ $aiContent['principal_title'] ?? 'Principal III' }}</div>
        </td>
        <td class="message-text">
          @foreach(explode("\n", $aiContent['principal_message'] ?? '') as $para)
            @if(trim($para))<p>{{ trim($para) }}</p>@endif
          @endforeach
        </td>
      </tr>
    </table>
  </div>

  <div class="page-footer">
    <span class="page-footer-left">NAVS Yearbook {{ $batchYear }}</span>
    <span class="page-footer-right">{{ $strand }}</span>
  </div>
</div>

{{-- Messages Page 2: Mayor + Class Adviser --}}
<div class="page messages-page {{ $pageClass }}">
  @if($messagesPageBg)
    <img src="{{ $messagesPageBg }}" class="messages-page-bg" alt="Background"/>
  @endif

  <div class="message-block">
    <div class="message-block-hd">
      <div class="mb-line1">Republic of the Philippines &middot; Municipality of Culasi, Antique</div>
      <div class="mb-line2">Office of the Municipal Mayor</div>
    </div>
    <table class="message-row">
      <tr>
        <td class="message-photo-col">
          @if($mayorPhoto)
            <img src="{{ $mayorPhoto }}" class="message-photo" alt="Mayor"/>
          @else
            <div class="message-photo-placeholder">Photo</div>
          @endif
          <div class="message-name">{{ $aiContent['mayor_name'] ?? 'Mayor Name' }}</div>
          <div class="message-title">{{ $aiContent['mayor_title'] ?? 'Municipal Mayor' }}</div>
        </td>
        <td class="message-text">
          @foreach(explode("\n", $aiContent['mayor_message'] ?? '') as $para)
            @if(trim($para))<p>{{ trim($para) }}</p>@endif
          @endforeach
        </td>
      </tr>
    </table>
  </div>

  <div class="messages-banner">
    <div class="messages-banner-text">Messages</div>
  </div>

  <div class="message-block">
    <div class="message-block-hd">
      <div class="mb-line1">Northern Antique Vocational School &middot; Culasi, Antique</div>
      <div class="mb-line2">Office of the Class Adviser</div>
    </div>
    <table class="message-row">
      <tr>
        <td class="message-photo-col">
          @if($adviserPhoto)
            <img src="{{ $adviserPhoto }}" class="message-photo" alt="Class Adviser"/>
          @else
            <div class="message-photo-placeholder">Photo</div>
          @endif
          <div class="message-name">{{ $aiContent['adviser_name'] ?? 'Class Adviser Name' }}</div>
          <div class="message-title">{{ $aiContent['adviser_title'] ?? 'Class Adviser' }}</div>
        </td>
        <td class="message-text">
          @foreach(explode("\n", $aiContent['adviser_message'] ?? '') as $para)
            @if(trim($para))<p>{{ trim($para) }}</p>@endif
          @endforeach
        </td>
      </tr>
    </table>
  </div>

  <div class="page-footer">
    <span class="page-footer-left">NAVS Yearbook {{ $batchYear }}</span>
    <span class="page-footer-right">{{ $strand }}</span>
  </div>
</div>

{{-- Commencement Exercises Photos --}}
<div class="page comm-page {{ $pageClass }}">
  <div class="comm-header">
    <div class="comm-header-title">The {{ $commNumber }}{{ $commSuffix }} Annual Commencement Exercises</div>
    @if(!empty($commExtras['date_time']))
      <div class="comm-header-date">{{ $commExtras['date_time'] }}</div>
    @endif
    <div class="comm-header-sub">CLASS OF {{ $batchYear }}</div>
  </div>

  <table class="comm-collage-top">
    <tr>
      <td class="comm-big-cell">
        @if(!empty($commPhotos[1]))
          <img src="{{ $commPhotos[1] }}" class="comm-fill-big" alt="Commencement photo 1"/>
        @else Photo 1 @endif
      </td>
      <td class="comm-side-col">
        <table class="comm-side-table">
          <tr><td class="comm-side-cell">
            @if(!empty($commPhotos[2]))<img src="{{ $commPhotos[2] }}" class="comm-fill-side" alt="Commencement photo 2"/>@else Photo 2 @endif
          </td></tr>
          <tr><td class="comm-side-cell">
            @if(!empty($commPhotos[3]))<img src="{{ $commPhotos[3] }}" class="comm-fill-side" alt="Commencement photo 3"/>@else Photo 3 @endif
          </td></tr>
        </table>
      </td>
    </tr>
  </table>

  <table class="comm-collage-mid">
    <tr>
      <td class="comm-mid-cell">
        @if(!empty($commPhotos[4]))<img src="{{ $commPhotos[4] }}" class="comm-fill-mid" alt="Commencement photo 4"/>@else Photo 4 @endif
      </td>
      <td class="comm-mid-cell">
        @if(!empty($commPhotos[5]))<img src="{{ $commPhotos[5] }}" class="comm-fill-mid" alt="Commencement photo 5"/>@else Photo 5 @endif
      </td>
    </tr>
  </table>

  <table class="comm-collage-bot">
    <tr>
      @for ($i = 6; $i <= 9; $i++)
      <td class="comm-bot-cell">
        @if(!empty($commPhotos[$i]))<img src="{{ $commPhotos[$i] }}" class="comm-fill-bot" alt="Commencement photo {{ $i }}"/>@else Photo {{ $i }} @endif
      </td>
      @endfor
    </tr>
  </table>

  <div class="comm-caption">
    {{ $commExtras['caption'] ?? 'Graduation is a time for reflection on the labor of the past, the accomplishment of the present, and the possibilities of the future.' }}
  </div>
</div>

{{-- Commencement Exercises Programme --}}
<div class="page comm-prog-page {{ $pageClass }}">
  <div class="comm-header">
    <div class="comm-header-title">The {{ $commNumber }}{{ $commSuffix }} Annual Commencement Exercises</div>
    @if(!empty($commExtras['date_time']))
      <div class="comm-header-date">{{ $commExtras['date_time'] }}</div>
    @endif
    <div class="comm-header-sub">PROGRAMME</div>
  </div>

  <table class="comm-prog-layout">
    <tr>
      <td class="comm-prog-photos-td">
        <table class="comm-prog-photos-table">
          @for ($i = 10; $i <= 13; $i++)
            @php $photo = $commPhotos[$i] ?? ''; @endphp
            <tr><td class="comm-prog-photo-cell">
              @if($photo)
                <img src="{{ $photo }}" class="comm-prog-photo" alt="Commencement photo {{ $i }}"/>
              @else
                Photo {{ $i }}
              @endif
            </td></tr>
          @endfor
        </table>
      </td>
      <td class="comm-prog-text-td">
        <div class="comm-prog-title">Programme</div>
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
          @php $photo = $commPhotos[$i] ?? ''; @endphp
          <td class="comm-cell" style="width:33.33%;height:120px;">
            @if($photo)
              <img src="{{ $photo }}" class="comm-photo" alt="Commencement photo {{ $i }}" style="height:120px;"/>
            @else
              Photo {{ $i }}
            @endif
          </td>
        @endfor
      </tr>
    </table>
  </div>

  <div class="page-footer" style="margin:14px 30px 0;">
    @if(!empty($commExtras['emcee_name']))
    <span style="font-size:8px;font-style:italic;color:#444;">
      {{ $commExtras['emcee_name'] }}<br>{{ $commExtras['emcee_title'] ?? 'T-III, Emcee' }}
    </span>
    @endif
    <span class="page-footer-left">NAVS Yearbook {{ $batchYear }}</span>
    <span class="page-footer-right">{{ $strand }}</span>
  </div>
</div>

{{-- Honor Students Pages --}}
@php
    $namedHonors = collect($honors)->contains(fn($h) => !empty($h['name']));
    $honorPages  = array_chunk($honors, 5, true);
@endphp
@if($namedHonors)
  @foreach($honorPages as $hPageIdx => $hPage)
    @php $pageHasNames = collect($hPage)->contains(fn($h) => !empty($h['name'])); @endphp
    @if($pageHasNames)
    @php $footerImg = $hPageIdx === 0 ? $honorFooterImg : $graduatesFooterImg; @endphp
    <div class="page grad-page {{ $pageClass }}">
      <table class="grad-layout">
        <tr>
          <td class="grad-layout-body">
            @foreach($hPage as $slotIdx => $h)
              @if(!empty($h['name']))
                @php
                  $slot  = $slotIdx + 1;
                  $photo = $honorPhotos[$slot] ?? '';
                  $side  = ($slotIdx % 2) === 0 ? 'left' : 'right';
                @endphp
                <table class="grad-row">
                  <tr>
                    @if($side === 'left')
                      <td class="grad-photo-col grad-photo-{{ $side }}">
                        @if($photo)
                          <img src="{{ $photo }}" class="grad-frame" alt="{{ $h['name'] }}"/>
                        @else
                          <div class="grad-initials">{{ strtoupper(substr(trim($h['name']), 0, 1)) }}</div>
                        @endif
                      </td>
                      <td class="grad-text-col">
                        <div class="grad-name">{{ $h['name'] }}</div>
                        <div class="grad-title">{{ $h['title'] }}</div>
                        <div class="grad-msg">{{ $h['message'] }}</div>
                      </td>
                    @else
                      <td class="grad-text-col">
                        <div class="grad-name">{{ $h['name'] }}</div>
                        <div class="grad-title">{{ $h['title'] }}</div>
                        <div class="grad-msg">{{ $h['message'] }}</div>
                      </td>
                      <td class="grad-photo-col grad-photo-{{ $side }}">
                        @if($photo)
                          <img src="{{ $photo }}" class="grad-frame" alt="{{ $h['name'] }}"/>
                        @else
                          <div class="grad-initials">{{ strtoupper(substr(trim($h['name']), 0, 1)) }}</div>
                        @endif
                      </td>
                    @endif
                  </tr>
                </table>
              @endif
            @endforeach
          </td>
        </tr>
      </table>
      @if($footerImg)
        <img src="{{ $footerImg }}" class="grad-footer-img" alt="footer"/>
      @endif
    </div>
    @endif
  @endforeach
@endif

{{-- Graduates Pages (per-strand 4-column grid, alternating spread backgrounds) --}}
@php
    // Groups are built per SECTION in the controller (falls back to strand).
    $gradGroups   = $gradGroups ?? [];
    $allGradPages = [];
    foreach ($gradGroups as $gi => $g) {
        foreach (array_chunk($g['students'], 16) as $chunk) {
            $allGradPages[] = [
                'group'    => $gi,
                'name'     => $g['name'],
                'label'    => $g['label'] ?? $g['name'],
                'strand'   => $g['strand'],
                'students' => $chunk,
            ];
        }
    }
    $sideText = 'CLASS OF ' . $batchYear;
@endphp
@foreach($allGradPages as $pageIdx => $page)
@php
    $isLeftPage = ($pageIdx % 2) === 0;          // page 1 = left, page 2 = right, ...
    $bgImg      = $isLeftPage ? $gradBgLeft : $gradBgRight;
    $tabSide    = $isLeftPage ? 'right' : 'left'; // tab is top-right on left page, top-left on right page

    // Last page for THIS section? (adviser + class photo show at end of each section)
    $isLastOfGroup = !isset($allGradPages[$pageIdx + 1])
        || $allGradPages[$pageIdx + 1]['group'] !== $page['group'];
    $adv        = $gradGroups[$page['group']]['adviser'] ?? null;
    $classPhoto = $gradGroups[$page['group']]['class_photo'] ?? '';
@endphp
<div class="page gradgrid-page {{ $pageClass }}">
  @if($bgImg)
    <img src="{{ $bgImg }}" class="gradgrid-bg" alt="bg"/>
  @endif

  <div class="gradgrid-strand-label gradgrid-strand-{{ $tabSide }}">{{ strtoupper($page['label']) }}</div>

  <div class="gradgrid-side gradgrid-side-{{ $isLeftPage ? 'left' : 'right' }}">
    @foreach(str_split($sideText) as $ch)
      <span>{{ $ch }}</span>
    @endforeach
  </div>

  <div class="gradgrid-inner {{ $isLastOfGroup ? 'gradgrid-inner-last' : '' }}">
    <table class="gradgrid-table">
      @foreach(array_chunk($page['students'], 4) as $rowStudents)
      <tr>
        @foreach($rowStudents as $grad)
        <td class="gradgrid-cell">
          @if(!empty($grad['photo']))
            <img src="{{ $grad['photo'] }}" class="gradgrid-photo" alt="{{ $grad['name'] }}"/>
          @else
            <div class="gradgrid-initials">{{ $grad['initials'] }}</div>
          @endif
          <div class="gradgrid-name">{{ strtoupper($grad['name']) }}</div>
          <div class="gradgrid-info">
            @if(!empty($grad['strand'])){{ $grad['strand'] }}<br>@endif
            @if(!empty($grad['birthdate'])){{ $grad['birthdate'] }}<br>@endif
            @if(!empty($grad['address'])){{ $grad['address'] }}<br>@endif
            @if(!empty($grad['parent_guardian'])){{ $grad['parent_guardian'] }}@endif
          </div>
          @if(!empty($grad['motto']))<div class="gradgrid-motto">"{{ $grad['motto'] }}"</div>@endif
          @if(!empty($grad['ambition']))<div class="gradgrid-motto">{{ $grad['ambition'] }}</div>@endif
        </td>
        @endforeach
        @for($k = count($rowStudents); $k < 4; $k++)<td class="gradgrid-cell"></td>@endfor
      </tr>
      @endforeach
    </table>
  </div>

  @if($isLastOfGroup)
    <div class="gradgrid-bottom">
      <div class="gradgrid-quote">&ldquo;Start where you are. Use what you have. Do what you can.&rdquo;</div>
    </div>
    @if($adv && (!empty($adv['name']) || !empty($adv['photo'])))
    <div class="gradgrid-adviser">
      @if(!empty($adv['photo']))
        <img src="{{ $adv['photo'] }}" alt="Adviser"/>
      @endif
      <div class="gradgrid-adviser-name">{{ $adv['name'] }}</div>
      <div class="gradgrid-adviser-title">{{ $adv['title'] }}</div>
      @if(!empty($adv['message']))
        <div class="gradgrid-adviser-msg">{{ $adv['message'] }}</div>
      @endif
    </div>
    @endif
  @endif
</div>

{{-- Section Class Photo Page (rotated landscape, full-bleed) --}}
@if($isLastOfGroup && !empty($classPhoto))
<div class="page classphoto-page {{ $pageClass }}">
  <div style="visibility:hidden;height:0.01in;">.</div>
  <div class="classphoto-rot">
    <img src="{{ $classPhoto }}" class="classphoto-img" alt="Class photo"/>

    <div class="classphoto-side">The Class of {{ $batchYear }}</div>

    <div class="classphoto-section">{{ $page['label'] }}</div>

    @if($adv && !empty($adv['name']))
    <div class="classphoto-adviser">
      <div class="classphoto-adviser-name">{{ $adv['name'] }}</div>
      <div class="classphoto-adviser-label">- Adviser -</div>
    </div>
    @endif
  </div>
</div>
@endif
@endforeach

{{-- Words From The Heart Pages (messages added one by one, 10 per page, inside the border frame) --}}
@php
  $wordsHeartPhotos = $wordsHeartPhotos ?? [];
  $wordsHeartBorder = $wordsHeartBorder ?? '';
  $wfthPages = array_chunk($wordsHeartPhotos, 10);
@endphp
@foreach($wfthPages as $wfthPage)
<div class="page wfth-page {{ $pageClass }}">
  @if(!empty($wordsHeartBorder))
    <img src="{{ $wordsHeartBorder }}" class="wfth-border" alt=""/>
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

{{-- Sections Overview (all sections of a strand on one page, 10 per page) --}}
@php
  $secovByStrand = [];
  foreach ($gradGroups as $secovG) {
      if (!empty($secovG['class_photo'])) {
          $secovByStrand[$secovG['strand'] ?: 'Sections'][] = [
              'label' => $secovG['label'],
              'photo' => $secovG['class_photo'],
          ];
      }
  }
@endphp
@foreach($secovByStrand as $secovStrand => $secovSections)
  @foreach(array_chunk($secovSections, 10) as $secovPage)
  <div class="page secov-page {{ $pageClass }}">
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
    <div class="secov-verse">
      &ldquo;For I know the plans I have for you&rdquo;, declares the Lord<br>
      &ldquo;Plans to prosper you and not to harm you, plans to give you hope and a future&rdquo;.<br>
      Jeremiah 29:11
    </div>
    </td></tr></table>
  </div>
  @endforeach
@endforeach

{{-- Memories / Places to Remember / Cover Story Page --}}
@php
  $placesPhotos = $placesPhotos ?? [];
  $placesShown  = array_slice($placesPhotos, 0, 6);
  $coverStory   = trim($aiContent['cover_story'] ?? '');
  if ($coverStory === '') {
      $coverStory = 'Education is a journey where resilience and determination shape who we become. Along the way, students face countless challenges that test their strength, character, and resolve. Graduation stands as a testament to the enduring Filipino spirit that despite every obstacle, students rise, adapt, and overcome. After years of perseverance, the graduates now step beyond the portals of their Alma Mater, equipped with the competencies and values they have gained. The institution looks forward to the day they return, with pride and honour, to the place where their story began.';
  }
  $coverStoryImg = '';
  foreach (['jpg', 'jpeg', 'png', 'webp'] as $csExt) {
      $csPath = public_path('images/yearbook/cover-story.' . $csExt);
      if (file_exists($csPath)) {
          $csMime = $csExt === 'jpg' ? 'jpeg' : $csExt;
          $coverStoryImg = 'data:image/' . $csMime . ';base64,' . base64_encode(file_get_contents($csPath));
          break;
      }
  }
@endphp
<div class="page mem-page {{ $pageClass }}">
  <table class="mem-frame"><tr><td class="mem-frame-cell">
  <table class="mem-grid">
    <tr>
      <td class="mem-left" width="58%">
        <div class="mem-title">Memories</div>
        <div class="mem-line">My Favorite Teachers</div>
        <div class="mem-line">My Favorite Subjects</div>
        <div class="mem-line">Bestfriends</div>
        <div class="mem-line">Best Classmates</div>
        <div class="mem-line">Best Seatmates</div>
        <div class="mem-line">My First HS Crush</div>
        <div class="mem-line">My First dance in our JS Program</div>
        <div class="mem-section-head">Unforgettable Project in:</div>
        <div class="mem-line mem-sub">1st year</div>
        <div class="mem-line mem-sub">2nd year</div>
        <div class="mem-line mem-sub">3rd year</div>
        <div class="mem-line mem-sub">4th year</div>
        <div class="mem-line">Our Favorite Hang-out</div>
        <div class="mem-section-head">My most unforgettable moments</div>
        <div class="mem-line">&nbsp;</div>
        <div class="mem-line">&nbsp;</div>
        <div class="mem-line">&nbsp;</div>
        <div class="mem-section-head">Our section Adviser during:</div>
        <div class="mem-line mem-sub">1st year</div>
        <div class="mem-line mem-sub">2nd year</div>
        <div class="mem-line mem-sub">3rd year</div>
        <div class="mem-line mem-sub">4th year</div>
      </td>
      <td class="mem-right" width="42%">
        <div class="places-title">Places to Remember</div>
        @foreach($placesShown as $ppImg)
        <img src="{{ $ppImg }}" class="places-img" alt="Place"/>
        @endforeach
      </td>
    </tr>
  </table>
  <div class="cover-story">
    <div class="cover-story-title">Cover Story</div>
    <table class="cover-story-tbl">
      <tr>
        @if(!empty($coverStoryImg))
        <td class="cover-story-imgcell"><img src="{{ $coverStoryImg }}" class="cover-story-img" alt="Cover"/></td>
        @endif
        <td class="cover-story-textcell">
          <div class="cover-story-text">{!! nl2br(e($coverStory)) !!}</div>
        </td>
      </tr>
    </table>
  </div>
  </td></tr></table>
</div>

{{-- Staff Page (Handumanan Staff: poem + individual staff photos + moderators) --}}
@php
  $staffList = $staffList ?? [];
  $staffPoem = trim($staffPoem ?? '');
@endphp
@if(!empty($staffList) || $staffPoem !== '' || !empty($staffModerator1) || !empty($staffModerator2))
<div class="page staff-page {{ $pageClass }}">
  <table class="staff-frame"><tr><td class="staff-frame-cell">
  <div class="staff-title">Handumanan {{ $batchYear }}</div>
  <div class="staff-subtitle">Staff</div>
  <table class="staff-body">
    <tr>
      <td class="staff-poem-cell">
        <div class="staff-poem-heading">&ldquo;Thanks To You&rdquo;</div>
        <div class="staff-poem-text">{{ $staffPoem }}</div>
      </td>
      <td class="staff-people-cell">
        <table class="staff-people-grid">
          @foreach($staffList as $staffPerson)
          <tr>
            <td class="staff-person-cell">
              @if(!empty($staffPerson['photo']))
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

  @if(!empty($staffModerator1) || !empty($staffModerator2) || !empty($staffModeratorsPhoto))
  <table class="staff-moderators">
    <tr>
      @if(!empty($staffModeratorsPhoto))
      <td class="staff-mod-photo-cell">
        <img src="{{ $staffModeratorsPhoto }}" class="staff-mod-photo" alt="Moderators"/>
      </td>
      @endif
      <td class="staff-mod-info-cell">
        @if(!empty($staffModerator1))<div class="staff-mod-name">{{ $staffModerator1 }}</div>@endif
        @if(!empty($staffModerator2))<div class="staff-mod-name">{{ $staffModerator2 }}</div>@endif
        <div class="staff-mod-label">{{ $staffModeratorLabel ?? 'Handumanan Moderators' }}</div>
      </td>
    </tr>
  </table>
  @endif
  </td></tr></table>
</div>
@endif

{{-- Verses Page (two side-by-side custom text blocks, admin-authored) --}}
@php
  $versesLeftTitle  = trim($versesLeftTitle  ?? '');
  $versesLeftText   = trim($versesLeftText   ?? '');
  $versesRightTitle = trim($versesRightTitle ?? '');
  $versesRightText  = trim($versesRightText  ?? '');
@endphp
@if($versesLeftText !== '' || $versesRightText !== '')
<div class="page verses-page {{ $pageClass }}">
  <table class="verses-frame"><tr><td class="verses-frame-cell">
  <table class="verses-table">
    <tr>
      <td class="verses-col">
        @if($versesLeftTitle !== '')<div class="verses-title">{{ $versesLeftTitle }}</div>@endif
        <div class="verses-text">{{ $versesLeftText }}</div>
      </td>
      <td class="verses-col">
        @if($versesRightTitle !== '')<div class="verses-title">{{ $versesRightTitle }}</div>@endif
        <div class="verses-text">{{ $versesRightText }}</div>
      </td>
    </tr>
  </table>
  </td></tr></table>
</div>
@endif

{{-- Class Will (optional — only renders if generated/written in Step 3) --}}
@php $classWillText = trim($aiContent['class_will'] ?? ''); @endphp
@if($classWillText !== '')
<div class="page classwill-page {{ $pageClass }}">
  <table class="classwill-frame"><tr><td class="classwill-frame-cell">
    <div class="classwill-title">Class Will</div>
    <div class="classwill-text">{{ $classWillText }}</div>
  </td></tr></table>
</div>
@endif

{{-- Faculty / Administrative Personnel Page --}}
<div class="page {{ $pageClass }}">
  <div class="section-label">Northern Antique Vocational School</div>
  <div class="section-title">Members of Faculty and Administrative Personnel</div>

  <div class="faculty-photo-wrap">
    @if($facultyImage)
      <img src="{{ $facultyImage }}" class="faculty-photo" alt="Faculty"/>
    @else
      <div class="faculty-photo-placeholder">Faculty Photo</div>
    @endif
  </div>

  <div class="faculty-list">{{ $aiContent['faculty_list'] ?? '' }}</div>

  <div class="page-footer">
    <span class="page-footer-left">NAVS Yearbook {{ $batchYear }}</span>
    <span class="page-footer-right">{{ $strand }}</span>
  </div>
</div>

</body>
</html>