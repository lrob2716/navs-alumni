@extends('errors.layout')
@section('title', 'Too many requests')
@section('code', '429')
@section('heading', 'Please slow down a little')
@section('message')
You did that too many times in a short while. Wait a minute, then try again.
@endsection
