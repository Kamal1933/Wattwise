@extends('errors.layout')

@section('title', 'Permintaan tidak bisa diproses')
@section('code', $exception->getStatusCode())
@section('heading', 'Permintaan tidak bisa diproses')
@section('message', 'Permintaan Anda tidak valid atau tidak diizinkan. Kembali ke halaman sebelumnya dan coba lagi.')
