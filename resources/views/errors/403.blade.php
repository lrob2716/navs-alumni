@extends('errors.layout')
@section('title', 'Not allowed')
@section('code', '403')
@section('heading', "You don't have access to this page")
@section('message')
{{ $exception?->getMessage() ?: 'This page is for a different kind of account. If you think you should be able to open it, ask the NAVS alumni office or an administrator.' }}
@endsection
