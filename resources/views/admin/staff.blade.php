@extends('layouts.admin')

@section('title', 'Staff & Roles')
@section('page-title', 'Staff & Roles')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/staff.css') }}?v={{ filemtime(public_path('css/admin/staff.css')) }}">
@endpush

@section('content')

  <div class="page-header">
    <div class="page-title-wrap">
      <h1 class="page-title">Staff &amp; Roles</h1>
      <p class="page-subtitle">Who can use the admin portal, and what each person may do.</p>
    </div>
  </div>

  <div class="stf-roles">
    <div class="stf-role">
      <span class="stf-role-icon admin"><i class="fa fa-user-shield"></i></span>
      <div><strong>Administrator</strong><p>Everything: alumni records, account approvals, settings, staff, the activity log, and publishing.</p></div>
    </div>
    <div class="stf-role">
      <span class="stf-role-icon editor"><i class="fa fa-pen-ruler"></i></span>
      <div><strong>Yearbook Editor</strong><p>Builds yearbooks, records events and writes announcements. Can only <em>publish, unpublish or delete</em> when “Can publish” is on; otherwise their work stays a draft for an admin to publish.</p></div>
    </div>
  </div>

  <div class="stf-grid">
    <div class="panel">
      <div class="panel-header"><h2 class="panel-title"><i class="fa fa-users-gear"></i> Staff accounts <span class="panel-badge">{{ $staff->count() }}</span></h2></div>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Name</th><th>Role &amp; permission</th><th>Last sign-in</th><th>Status</th><th>Actions</th></tr></thead>
          <tbody>
          @foreach($staff as $u)
            @php $me = $u->id === auth()->id(); @endphp
            <tr class="{{ $u->status === 'inactive' ? 'stf-off' : '' }}">
              <td>
                <div class="stf-name">
                  <span class="stf-avatar">{{ strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                  <span><strong>{{ $u->name }}</strong>@if($me) <em class="stf-you">you</em>@endif<br><small>{{ $u->email }}</small></span>
                </div>
              </td>
              <td>
                <form method="POST" action="{{ route('staff.update', $u->id) }}" class="stf-perm">
                  @csrf @method('PUT')
                  <label class="sr-only" for="role{{ $u->id }}">Role of {{ $u->name }}</label>
                  <select name="role" id="role{{ $u->id }}" onchange="this.form.requestSubmit()" @disabled($me)>
                    <option value="admin" @selected($u->role === 'admin')>Administrator</option>
                    <option value="editor" @selected($u->role === 'editor')>Yearbook Editor</option>
                  </select>
                  @if($u->isEditor())
                    <label class="stf-check">
                      <input type="hidden" name="can_publish" value="0">
                      <input type="checkbox" name="can_publish" value="1" @checked($u->can_publish) onchange="this.form.requestSubmit()">
                      Can publish
                    </label>
                  @endif
                </form>
              </td>
              <td><small>{{ $u->last_login_at?->diffForHumans() ?? 'Never' }}</small><br>
                @if($u->hasTwoFactor())<small class="stf-2fa on"><i class="fa fa-mobile-screen"></i> Two-step on</small>
                @else<small class="stf-2fa off"><i class="fa fa-triangle-exclamation"></i> Two-step off</small>@endif</td>
              <td>
                @if($u->status === 'active')<span class="badge badge-success">Active</span>
                @else<span class="badge badge-rejected">Deactivated</span>@endif
              </td>
              <td>
                <div class="stf-actions">
                  <form method="POST" action="{{ route('staff.password', $u->id) }}" onsubmit="return confirm('Give ' + @js($u->name) + ' a new temporary password?')">
                    @csrf
                    <button class="btn btn-outline btn-sm" title="Make a new temporary password"><i class="fa fa-key"></i><span class="sr-only"> Reset password of {{ $u->name }}</span></button>
                  </form>
                  @if($u->hasTwoFactor() && !$me)
                  <form method="POST" action="{{ route('staff.two-factor.reset', $u->id) }}" onsubmit="return confirm(@js('Remove two-step sign-in for ' . $u->name . '? Only do this after confirming in person that they lost their phone.'))">
                    @csrf
                    <button class="btn btn-outline btn-sm" title="Lost phone: remove two-step sign-in"><i class="fa fa-mobile-screen"></i><span class="sr-only"> Remove two-step sign-in for {{ $u->name }}</span></button>
                  </form>
                  @endif
                  @unless($me)
                  <form method="POST" action="{{ route('staff.toggle', $u->id) }}" onsubmit="return confirm(@js($u->status === 'active' ? 'Deactivate ' . $u->name . '? They will not be able to sign in.' : 'Reactivate ' . $u->name . '?'))">
                    @csrf @method('PATCH')
                    <button class="btn btn-outline btn-sm" title="{{ $u->status === 'active' ? 'Deactivate' : 'Reactivate' }}">
                      <i class="fa {{ $u->status === 'active' ? 'fa-user-slash' : 'fa-user-check' }}"></i><span class="sr-only"> {{ $u->status === 'active' ? 'Deactivate' : 'Reactivate' }} {{ $u->name }}</span>
                    </button>
                  </form>
                  @endunless
                </div>
              </td>
            </tr>
          @endforeach
          </tbody>
        </table>
      </div>
    </div>

    <form method="POST" action="{{ route('staff.store') }}" class="panel stf-add">
      @csrf
      <div class="panel-header"><h2 class="panel-title"><i class="fa fa-user-plus"></i> Add a staff member</h2></div>
      <div class="stf-add-body">
        <label class="form-label" for="stfName">Full name <span aria-hidden="true">*</span></label>
        <input class="form-control" id="stfName" name="name" required maxlength="120" value="{{ old('name') }}" autocomplete="off">
        <label class="form-label" for="stfEmail">Email <span aria-hidden="true">*</span></label>
        <input class="form-control" id="stfEmail" name="email" type="email" required value="{{ old('email') }}" autocomplete="off">
        <label class="form-label" for="stfRole">Role</label>
        <select class="form-control" id="stfRole" name="role">
          <option value="editor" @selected(old('role', 'editor') === 'editor')>Yearbook Editor</option>
          <option value="admin" @selected(old('role') === 'admin')>Administrator</option>
        </select>
        <label class="stf-check stf-check-block">
          <input type="checkbox" name="can_publish" value="1" @checked(old('can_publish'))>
          Can publish, unpublish and delete (editors)
        </label>
        <button type="submit" class="btn btn-primary"><i class="fa fa-user-plus"></i> Add and show first password</button>
        <p class="stf-hint">A temporary password is shown once. They change it under Settings → Security.</p>
      </div>
    </form>
  </div>

@endsection
