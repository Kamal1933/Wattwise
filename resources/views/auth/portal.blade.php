{{-- Login and register: one card with two tabs, on the lamp page. --}}
@php
    $tab = old('_tab', $initialTab ?? 'login') === 'register' ? 'register' : 'login';
    // Start with the light on after a failed submit or a status message (e.g. password reset done).
    $startLit = $errors->any() || old('_tab') !== null || session()->has('status');
@endphp
@extends('auth.layout', ['startLit' => $startLit])

@section('title', $tab === 'register' ? 'Daftar' : 'Masuk')
@section('card_label', 'Masuk atau daftar')

@section('card')
            <div class="auth-tabs" role="tablist" aria-label="Pilih formulir">
                <button type="button" role="tab" id="tab-login" class="auth-tab" data-tab="login"
                        aria-controls="panel-login" aria-selected="{{ $tab === 'login' ? 'true' : 'false' }}">Masuk</button>
                <button type="button" role="tab" id="tab-register" class="auth-tab" data-tab="register"
                        aria-controls="panel-register" aria-selected="{{ $tab === 'register' ? 'true' : 'false' }}">Daftar</button>
            </div>

            {{-- Login --}}
            <div role="tabpanel" id="panel-login" aria-labelledby="tab-login" data-panel="login" @if ($tab !== 'login') hidden @endif>
                <h1 class="auth-title">Selamat Datang</h1>
                <p class="auth-subtitle">Masuk untuk mengelola konsumsi listrik rumah Anda.</p>

                @if (session('status') && $tab === 'login')
                    <div role="status" class="auth-alert auth-alert-success">{{ session('status') }}</div>
                @endif

                @if ($tab === 'login' && $errors->any())
                    <div role="alert" class="auth-alert">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('login.attempt') }}" class="auth-form">
                    @csrf
                    <input type="hidden" name="_tab" value="login">

                    <div>
                        <label for="login-email" class="auth-label">Email</label>
                        <div class="auth-field">
                            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="2.5" y="4.5" width="15" height="11" rx="2"/><path d="m3 5.5 7 5 7-5"/></svg>
                            <input id="login-email" name="email" type="email" value="{{ $tab === 'login' ? old('email') : '' }}"
                                   required autocomplete="email" placeholder="nama@email.com" @if ($tab === 'login') autofocus @endif>
                        </div>
                    </div>

                    <div>
                        <div class="auth-label-row">
                            <label for="login-password" class="auth-label">Kata sandi</label>
                            <a href="{{ route('password.request') }}" class="auth-link">Lupa kata sandi?</a>
                        </div>
                        <div class="auth-field">
                            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="4" y="9" width="12" height="8" rx="2"/><path d="M7 9V6.5a3 3 0 0 1 6 0V9"/></svg>
                            <input id="login-password" name="password" type="password" required autocomplete="current-password" placeholder="Kata sandi Anda">
                        </div>
                    </div>

                    <label class="auth-check">
                        <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                        Ingat saya
                    </label>

                    <button type="submit" class="auth-submit">Masuk</button>
                </form>

                <p class="auth-switch">Belum punya akun? <button type="button" data-tab="register">Daftar sekarang</button></p>
            </div>

            {{-- Register --}}
            <div role="tabpanel" id="panel-register" aria-labelledby="tab-register" data-panel="register" @if ($tab !== 'register') hidden @endif>
                <h1 class="auth-title">Buat Akun</h1>
                <p class="auth-subtitle">Mulai catat dan hemat pemakaian listrik di rumah.</p>

                @if ($tab === 'register' && $errors->any())
                    <div role="alert" class="auth-alert">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('register.store') }}" class="auth-form">
                    @csrf
                    <input type="hidden" name="_tab" value="register">

                    <div>
                        <label for="register-name" class="auth-label">Nama</label>
                        <div class="auth-field">
                            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="10" cy="7" r="3.25"/><path d="M3.5 17a6.5 6.5 0 0 1 13 0"/></svg>
                            <input id="register-name" name="name" type="text" value="{{ $tab === 'register' ? old('name') : '' }}"
                                   required autocomplete="name" placeholder="Nama Anda" @if ($tab === 'register') autofocus @endif>
                        </div>
                    </div>

                    <div>
                        <label for="register-email" class="auth-label">Email</label>
                        <div class="auth-field">
                            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="2.5" y="4.5" width="15" height="11" rx="2"/><path d="m3 5.5 7 5 7-5"/></svg>
                            <input id="register-email" name="email" type="email" value="{{ $tab === 'register' ? old('email') : '' }}"
                                   required autocomplete="email" placeholder="nama@email.com">
                        </div>
                    </div>

                    <div>
                        <label for="register-password" class="auth-label">Kata sandi</label>
                        <div class="auth-field">
                            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="4" y="9" width="12" height="8" rx="2"/><path d="M7 9V6.5a3 3 0 0 1 6 0V9"/></svg>
                            <input id="register-password" name="password" type="password" required minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter">
                        </div>
                    </div>

                    <div>
                        <label for="register-password-confirmation" class="auth-label">Ulangi kata sandi</label>
                        <div class="auth-field">
                            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="4" y="9" width="12" height="8" rx="2"/><path d="M7 9V6.5a3 3 0 0 1 6 0V9"/></svg>
                            <input id="register-password-confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" placeholder="Ketik ulang kata sandi">
                        </div>
                    </div>

                    <button type="submit" class="auth-submit">Buat Akun</button>
                </form>

                <p class="auth-switch">Sudah punya akun? <button type="button" data-tab="login">Masuk</button></p>
            </div>
@endsection
