@extends('errors.layout')
@section('code', '419')
@section('title', 'Session expired')
@section('message', 'This page was open too long. Reload and try again; workouts you already logged are safe.')
@section('actions')<button onclick="location.reload()" class="btn-ghost">Reload</button>@endsection
