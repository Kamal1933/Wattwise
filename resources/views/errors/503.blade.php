@extends('errors.layout')

@section('title', 'Sedang dalam pemeliharaan')
@section('code', '503')
@section('heading', 'WattWise sedang dalam pemeliharaan')
@section('message', 'Aplikasi sedang diperbarui dan akan kembali dalam beberapa saat. Silakan muat ulang halaman nanti.')
@section('actions')
    <button type="button" class="btn btn-primary" onclick="location.reload()">Muat ulang</button>
@endsection
