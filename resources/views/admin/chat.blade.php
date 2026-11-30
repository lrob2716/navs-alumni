@extends('layouts.admin')

@section('title', 'Messages')
@section('page-title', 'Messages')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/chat.css') }}?v={{ filemtime(public_path('css/admin/chat.css')) }}">
@endpush

@section('content')

<div class="chat-layout">

  @include('admin.partials.chat-list')

  <div class="chat-main" id="chatMain">
    <div class="chat-main-placeholder">
      <div class="big-icon"><i class="fa fa-comments"></i></div>
      <h3>Select a conversation</h3>
      <p>Choose a conversation on the left. It opens here, next to the list.</p>
    </div>
  </div>

</div>

@endsection