@extends('errors.layout')

@section('title', 'Sesi berakhir')
@section('code', '419')
@section('heading', 'Sesi Anda sudah berakhir')
@section('message', 'Halaman terlalu lama dibiarkan terbuka sehingga formulir tidak bisa dikirim demi keamanan. Muat ulang halaman, lalu isi dan kirim formulir sekali lagi.')
@section('actions')
    <button type="button" class="btn btn-primary" onclick="history.length > 1 ? history.back() : location.assign('{{ url('/dashboard') }}')">Kembali ke formulir</button>
    <a href="{{ url('/login') }}" class="btn btn-secondary">Masuk lagi</a>
@endsection
