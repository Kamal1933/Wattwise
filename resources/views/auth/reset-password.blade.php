{{-- Choose a new password, opened from the link in the reset email. The light is already on here. --}}
@extends('auth.layout', ['startLit' => true])

@section('title', 'Atur Ulang Kata Sandi')
@section('card_label', 'Atur ulang kata sandi')

@section('card')
    <div data-panel="reset">
        <h1 class="auth-title">Kata Sandi Baru</h1>
        <p class="auth-subtitle">Buat kata sandi baru untuk akun WattWise Anda.</p>

        @if ($errors->any())
            <div role="alert" class="auth-alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" class="auth-form">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label for="reset-email" class="auth-label">Email</label>
                <div class="auth-field">
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="2.5" y="4.5" width="15" height="11" rx="2"/><path d="m3 5.5 7 5 7-5"/></svg>
                    <input id="reset-email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="email" placeholder="nama@email.com">
                </div>
            </div>

            <div>
                <label for="reset-password" class="auth-label">Kata sandi baru</label>
                <div class="auth-field">
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="4" y="9" width="12" height="8" rx="2"/><path d="M7 9V6.5a3 3 0 0 1 6 0V9"/></svg>
                    <input id="reset-password" name="password" type="password" required minlength="8" autofocus autocomplete="new-password" placeholder="Minimal 8 karakter">
                </div>
            </div>

            <div>
                <label for="reset-password-confirmation" class="auth-label">Ulangi kata sandi baru</label>
                <div class="auth-field">
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="4" y="9" width="12" height="8" rx="2"/><path d="M7 9V6.5a3 3 0 0 1 6 0V9"/></svg>
                    <input id="reset-password-confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" placeholder="Ketik ulang kata sandi baru">
                </div>
            </div>

            <button type="submit" class="auth-submit">Simpan Kata Sandi</button>
        </form>

        <p class="auth-switch"><a href="{{ route('password.request') }}">Minta tautan baru</a> · <a href="{{ route('login') }}">Kembali ke Masuk</a></p>
    </div>
@endsection
