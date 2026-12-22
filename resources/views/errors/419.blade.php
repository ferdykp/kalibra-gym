@extends('errors.layout')
@section('code', '419')
@section('title', 'Sesi kedaluwarsa')
@section('message', 'Halaman terlalu lama terbuka. Muat ulang lalu coba lagi; data latihan yang sudah dicatat tetap aman.')
@section('actions')<button onclick="location.reload()" class="btn-ghost">Muat ulang</button>@endsection
