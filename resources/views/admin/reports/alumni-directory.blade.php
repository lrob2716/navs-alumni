<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>NAVS Alumni Directory</title>
<style>
  @page { margin: 18mm 14mm 16mm; }
  body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2430; }
  .hd { text-align: center; border-bottom: 2px solid #9b1c1c; padding-bottom: 8px; margin-bottom: 12px; }
  .hd img { width: 46px; height: 46px; }
  .hd h1 { margin: 4px 0 0; font-size: 15px; color: #9b1c1c; letter-spacing: .5px; }
  .hd p { margin: 2px 0 0; font-size: 9.5px; color: #6b7280; }
  h2 { font-size: 11.5px; margin: 14px 0 4px; padding: 5px 8px; background: #f7eded; color: #7f1414; border-left: 3px solid #9b1c1c; }
  table { width: 100%; border-collapse: collapse; }
  th { text-align: left; font-size: 8.5px; text-transform: uppercase; letter-spacing: .4px; color: #6b7280; border-bottom: 1px solid #d1d5db; padding: 4px 6px; }
  td { padding: 4px 6px; border-bottom: 1px solid #eef0f3; }
  td.n { width: 22px; color: #9ca3af; }
  .acct { color: #15803d; font-weight: bold; }
  .ft { position: fixed; bottom: -8mm; left: 0; right: 0; font-size: 8px; color: #9ca3af; text-align: center; }
  .empty { text-align: center; color: #6b7280; padding: 30px; }
</style>
</head>
<body>
  <div class="ft">Digital Archive &amp; NAVS Alumni Communication System · Confidential: contains personal information (RA 10173). Printed {{ now()->format('F d, Y h:i A') }}</div>

  <div class="hd">
    @if(file_exists(public_path('images/navslogo.png')))<img src="{{ public_path('images/navslogo.png') }}" alt="">@endif
    <h1>NORTHERN ANTIQUE VOCATIONAL SCHOOL · ALUMNI DIRECTORY</h1>
    <p>
      {{ $filters['year'] ? 'Batch ' . $filters['year'] : 'All batches' }}
      · {{ $filters['strand'] ?: 'All strands' }}
      @if($filters['q']) · matching “{{ $filters['q'] }}” @endif
      · {{ $total }} graduate{{ $total == 1 ? '' : 's' }}
    </p>
  </div>

  @forelse($groups as $key => $people)
    @php [$year, $strand] = explode('|', $key); @endphp
    <h2>Batch {{ $year }} · {{ $strand }} ({{ $people->count() }})</h2>
    <table>
      <thead><tr><th>#</th><th>Name</th><th>Section</th><th>Email</th><th>Portal</th></tr></thead>
      <tbody>
        @foreach($people as $i => $p)
          <tr>
            <td class="n">{{ $i + 1 }}</td>
            <td>{{ $p->name }}</td>
            <td>{{ $p->section ?: '—' }}</td>
            <td>{{ $p->email }}</td>
            <td>@if($p->user_id)<span class="acct">Registered</span>@else — @endif</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @empty
    <p class="empty">No graduates match these filters.</p>
  @endforelse
</body>
</html>
