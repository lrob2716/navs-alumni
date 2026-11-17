@extends('legal.layout')

@section('title', 'Privacy Notice')
@section('description', 'How the NAVS alumni portal collects, uses and protects personal information under the Data Privacy Act of 2012 (RA 10173).')

@php
  $contact = \App\Models\Setting::contact();
  $dpoName  = trim((string) \App\Models\Setting::get('dpo_name', ''));
  $dpoEmail = trim((string) \App\Models\Setting::get('dpo_email', ''));
  $aiOn     = \App\Models\Setting::alumniAiEnabled() && config('services.gemini.key');
@endphp

@section('content')
  <h1>Privacy Notice</h1>
  <p class="updated">Effective November 16, 2026 · Northern Antique Vocational School, Culasi, Antique</p>

  <p class="box">In short: we collect only what is needed to keep the school's yearbooks and alumni records and to talk with alumni. Your yearbook, classmates' details and photos are shown only to approved alumni of your own batch. You can ask to see, correct or delete your information at any time.</p>

  <h2>1. Who is responsible for your information</h2>
  <p>Northern Antique Vocational School (NAVS) is the personal information controller for this portal, the <em>Digital Archive &amp; NAVS Alumni Communication System</em>.
    @if($dpoName || $dpoEmail)
      Our Data Protection Officer is <strong>{{ $dpoName ?: 'the school\'s Data Protection Officer' }}</strong>@if($dpoEmail), reachable at <a href="mailto:{{ $dpoEmail }}">{{ $dpoEmail }}</a>@endif.
    @else
      Questions go to the school's Data Protection Officer through the NAVS alumni office.
    @endif
    @if($contact['email'] || $contact['phone'])
      You can also contact the alumni office at
      @if($contact['email'])<a href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a>@endif
      @if($contact['email'] && $contact['phone']) or @endif
      @if($contact['phone']){{ $contact['phone'] }}@endif.
    @endif
  </p>

  <h2>2. What we collect</h2>
  <ul>
    <li><strong>Account details:</strong> name, email address, password (stored only as a one-way hash), strand and year of graduation.</li>
    <li><strong>Profile details you choose to add:</strong> photo, section, student ID, birth date, address, mobile number, parent or guardian, motto, ambition, and employment details. All of these are optional.</li>
    <li><strong>Yearbook and archive content:</strong> graduates' names, photos, sections, honors, captions and school event photos prepared by the school.</li>
    <li><strong>Messages</strong> you send in the support chat, including photos you attach.</li>
    <li><strong>Technical records:</strong> sign-in times and, for administrative actions, the IP address, kept in a security log.</li>
  </ul>

  <h2>3. Why we use it</h2>
  <ul>
    <li>To verify that you are a NAVS graduate and give you access to your batch's yearbook and events album.</li>
    <li>To prepare, print and preserve the school's yearbooks and annual event records.</li>
    <li>To answer your questions and send you notices about your yearbook through the portal.</li>
    <li>To keep the portal secure, for example by recording who published or deleted official records.</li>
  </ul>
  <p>The legal bases are your consent when you register, the school's legitimate interest in keeping its official records, and the school's functions as an educational institution.</p>

  <h2>4. Who can see it</h2>
  <ul>
    <li><strong>Approved alumni of your batch</strong> can see your batch's yearbook and the graduates list (name and photo). Strand editions are shown only to that strand.</li>
    <li><strong>School administrators and authorised yearbook editors</strong> can see the records needed for their work. Editors cannot see alumni records, contact details or private messages.</li>
    <li><strong>The public</strong> sees only the titles and years of published yearbooks and the names and dates of published events, never personal details.</li>
    @if($aiOn)
    <li><strong>Service providers:</strong> when you use the chat, your message and basic profile (first name, strand and batch) are sent to Google's Gemini service to draft an automatic reply. Your email, address, phone and ID numbers are not sent. The school can switch this off at any time. We do not sell or share personal information for marketing.</li>
    @else
    <li><strong>Service providers:</strong> automatic AI replies are switched off, so chat messages stay on the school's server and are answered by staff. We do not sell or share personal information for marketing.</li>
    @endif
  </ul>

  <h2>5. Where your information is kept</h2>
  <p>The portal and its database, files and backups are hosted with a reputable cloud or hosting provider in the Philippines or the nearest Asia-Pacific region (Singapore). A weekly backup copy is kept in the school's own Google Drive.
    @if($aiOn) Chat messages sent for an automatic reply are processed by Google outside the Philippines; the school remains responsible for them under the Data Privacy Act and sends only the minimum described above. @endif
  </p>

  <h2>6. Graduates under 18</h2>
  <p>Some graduates are still 17 when their yearbook comes out. A graduate under 18 can register only with a parent or guardian's consent, recorded with the account. Their photo is not shown in their batch's graduates list unless they (with their parent or guardian) turn it on in <em>My Profile</em>, and staff follow the school's child protection policy. A parent or guardian may contact the Data Protection Officer to see, correct or delete the minor's information.</p>

  <h2>7. How we protect it</h2>
  <p>Passwords are hashed; yearbook files and chat attachments are stored privately and only opened for permitted accounts; access is limited by role; new registrations are reviewed; sensitive actions are logged; and the database and files are backed up regularly. In production the portal runs over an encrypted (HTTPS) connection.</p>

  <h2>8. How long we keep it</h2>
  <ul>
    <li>Yearbooks and event records are kept permanently as part of the school's archive.</li>
    <li>Alumni accounts and profiles are kept while the account is active, and deleted when you ask us to or when an administrator removes the record.</li>
    <li>Support chat messages are kept for up to five (5) years, then deleted.</li>
    <li>Security logs are kept for up to five (5) years. Backups are kept for thirty (30) days.</li>
  </ul>

  <h2>9. Your rights</h2>
  <p>Under the Data Privacy Act of 2012 you have the right to be informed, to access, to object, to correct, to erasure or blocking, to data portability, to damages, and to file a complaint with the National Privacy Commission (<a href="https://privacy.gov.ph" rel="noopener" target="_blank" rel="noopener noreferrer">privacy.gov.ph</a>). You can correct most profile details yourself under <em>My Profile</em>. For anything else, including deleting your account, message the school in the portal chat or contact the Data Protection Officer.</p>

  <h2>10. If something goes wrong</h2>
  <p>If a breach affects your personal information, the school will notify you and the National Privacy Commission within seventy-two (72) hours of knowing about it, as the law requires, and tell you what we are doing about it.</p>

  <h2>11. Changes to this notice</h2>
  <p>If we change this notice, we will update the date above and, for important changes, tell alumni in the portal.</p>
@endsection
