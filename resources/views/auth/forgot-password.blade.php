{{-- Lupa kata sandi: ask for the email that receives the reset link. The light is already on here. --}}
@extends('auth.layout', ['startLit' => true])

@section('title', 'Lupa Kata Sandi')
@section('card_label', 'Lupa kata sandi')

@section('card')
    <div data-panel="forgot">
        <h1 class="auth-title">Lupa Kata Sandi?</h1>
        <p class="auth-subtitle">Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat kata sandi baru.</p>

        @if (session('status'))
            <div role="status" class="auth-alert auth-alert-success">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div role="alert" class="auth-alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="auth-form">
            @csrf

            <div>
                <label for="forgot-email" class="auth-label">Email</label>
                <div class="auth-field">
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="2.5" y="4.5" width="15" height="11" rx="2"/><path d="m3 5.5 7 5 7-5"/></svg>
                    <input id="forgot-email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="nama@email.com">
                </div>
            </div>

            <button type="submit" class="auth-submit">Kirim Tautan Reset</button>
        </form>

        <p class="auth-switch">Sudah ingat? <a href="{{ route('login') }}">Kembali ke Masuk</a></p>
    </div>
@endsection
