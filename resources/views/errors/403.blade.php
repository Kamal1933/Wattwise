@extends('errors.layout')

@section('title', 'Akses ditolak')
@section('code', '403')
@section('heading', 'Anda tidak punya akses ke halaman ini')
@section('message', 'Data ini milik rumah tangga atau pengguna lain, atau halaman ini khusus administrator.')
@section('hint', 'Jika Anda merasa seharusnya bisa membukanya, pastikan Anda masuk dengan akun yang benar.')
