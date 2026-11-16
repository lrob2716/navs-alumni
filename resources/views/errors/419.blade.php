@extends('errors.layout')
@section('title', 'Session expired')
@section('code', '419')
@section('heading', 'Your session has expired')
@section('message')
For your security, pages time out after a while without activity. Sign in again and repeat the last step; anything not saved may need to be entered again.
@endsection
@section('actions')
  <a class="btn primary" href="{{ route('login') }}">Sign in again</a>
  <a class="btn" href="{{ url('/') }}">Home page</a>
@endsection
