@extends('layouts.admin')

@section('title', 'Import Alumni')
@section('page-title', 'Import Alumni')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/import.css') }}?v={{ filemtime(public_path('css/admin/import.css')) }}">
@endpush

@section('content')

  <div class="page-header">
    <div class="page-title-wrap">
      <h1 class="page-title">Import alumni from a spreadsheet</h1>
      <p class="page-subtitle">Bring in graduate lists from Excel. You see every row first; nothing is saved until you confirm.</p>
    </div>
    <a href="{{ route('alumni.index') }}" class="btn btn-outline"><i class="fa fa-arrow-left"></i> Back to Alumni</a>
  </div>

  @if(!$preview)
  <div class="imp-grid">
    <form method="POST" action="{{ route('alumni.import.preview') }}" enctype="multipart/form-data" class="panel imp-upload" data-turbo="false">
      @csrf
      <div class="panel-header"><h2 class="panel-title"><i class="fa fa-file-arrow-up"></i> 1. Choose the file</h2></div>
      <label class="imp-drop" for="impFile">
        <i class="fa fa-file-excel"></i>
        <strong>Choose an Excel (.xlsx, .xls) or CSV file</strong>
        <span id="impFileName">Up to 2,000 graduates, 5 MB</span>
        <input type="file" name="file" id="impFile" accept=".xlsx,.xls,.csv" required
               onchange="document.getElementById('impFileName').textContent = this.files[0]?.name || ''">
      </label>
      <button type="submit" class="btn btn-primary imp-submit"><i class="fa fa-magnifying-glass"></i> Check the rows</button>
    </form>

    <div class="panel imp-help">
      <div class="panel-header"><h2 class="panel-title"><i class="fa fa-circle-info"></i> How the file should look</h2></div>
      <div class="imp-help-body">
        <p>The first row holds the column names. These are recognised (any order):</p>
        <table class="imp-cols">
          <tr><td><code>first_name</code>, <code>last_name</code></td><td>or one <code>name</code> column ("Dela Cruz, Juan" works)</td></tr>
          <tr><td><code>email</code></td><td>required; it is how graduates are matched when they register</td></tr>
          <tr><td><code>strand</code></td><td>one of: {{ implode(', ', $strands) }}</td></tr>
          <tr><td><code>year_graduated</code></td><td>e.g. {{ date('Y') - 1 }}</td></tr>
          <tr><td><code>section</code></td><td>optional</td></tr>
        </table>
        <a href="{{ route('alumni.import.template') }}" class="btn btn-outline" data-turbo="false"><i class="fa fa-download"></i> Download the template</a>
        <p class="imp-note"><i class="fa fa-shield-halved"></i> Emails already on record are skipped, never overwritten. Imported graduates can register and sign in without waiting for approval.</p>
      </div>
    </div>
  </div>
  @else
  <div class="panel">
    <div class="panel-header imp-summary">
      <h2 class="panel-title"><i class="fa fa-list-check"></i> 2. Check the rows <small>{{ $preview['file'] }}</small></h2>
      <div class="imp-counts">
        <span class="imp-count ok"><i class="fa fa-circle-check"></i> {{ $preview['counts']['new'] }} to add</span>
        <span class="imp-count skip"><i class="fa fa-forward"></i> {{ $preview['counts']['skip'] }} skipped</span>
        <span class="imp-count err"><i class="fa fa-circle-exclamation"></i> {{ $preview['counts']['error'] }} with problems</span>
      </div>
    </div>

    <div class="table-wrap imp-table-wrap">
      <table class="data-table imp-table">
        <thead><tr><th>Row</th><th>Name</th><th>Email</th><th>Strand</th><th>Year</th><th>Section</th><th>Result</th></tr></thead>
        <tbody>
          @foreach($preview['rows'] as $row)
          <tr class="imp-row-{{ $row['status'] }}">
            <td>{{ $row['line'] }}</td>
            <td>{{ trim($row['first_name'] . ' ' . $row['last_name']) ?: '—' }}</td>
            <td>{{ $row['email'] ?: '—' }}</td>
            <td>{{ $row['strand'] ?: '—' }}</td>
            <td>{{ $row['year_graduated'] ?: '—' }}</td>
            <td>{{ $row['section'] ?: '—' }}</td>
            <td>
              @if($row['status'] === 'new')
                <span class="badge badge-success">Will be added</span>
              @elseif($row['status'] === 'skip')
                <span class="badge badge-pending">{{ $row['note'] }}</span>
              @else
                <span class="imp-errors">{{ implode('; ', $row['errors']) }}</span>
              @endif
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <div class="imp-actions">
      <a href="{{ route('alumni.import') }}" class="btn btn-outline"><i class="fa fa-rotate-left"></i> Choose another file</a>
      @if($preview['counts']['new'] > 0)
        <form method="POST" action="{{ route('alumni.import.confirm') }}" data-turbo="false"
              onsubmit="this.querySelector('button').disabled = true">
          @csrf
          <input type="hidden" name="token" value="{{ $preview['token'] }}">
          <button type="submit" class="btn btn-primary"><i class="fa fa-file-import"></i> Add {{ $preview['counts']['new'] }} graduate{{ $preview['counts']['new'] == 1 ? '' : 's' }}</button>
        </form>
      @else
        <span class="imp-note">Nothing new to add. Fix the rows with problems in the file and upload it again.</span>
      @endif
    </div>
  </div>
  @endif

@endsection
