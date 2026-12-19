@extends('errors.layout')

@section('title', 'Terjadi kesalahan')
@section('code', $exception->getStatusCode())
@section('heading', 'Terjadi kesalahan pada sistem')
@section('message', 'Permintaan Anda tidak bisa diproses saat ini. Data Anda tidak berubah. Coba lagi beberapa saat lagi.')
