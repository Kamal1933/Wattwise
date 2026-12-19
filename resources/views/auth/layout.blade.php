{{--
    Lamp-themed shell for every auth page (login/register, forgot and reset password).
    Pull the lamp cord to switch the light on: the card appears, and every
    further pull changes the light's colour until the lamp switches off again.
    Without JavaScript (no .js class on <html>) the card is always visible.

    Pass ['startLit' => true] to @extends to open the page with the light already on.
--}}
@php
    $startLit = (bool) ($startLit ?? false);
@endphp
<!DOCTYPE html>
<html lang="id" class="auth-html">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — WattWise</title>
    <script>document.documentElement.classList.add('js');</script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    @include('partials.favicons')
    @vite(['resources/css/app.css', 'resources/css/auth.css', 'resources/js/auth.js'])
</head>
<body class="auth-body {{ $startLit ? 'is-lit' : '' }}"
      data-auth
      data-start-lit="{{ $startLit ? '1' : '0' }}"
      data-login-url="{{ route('login') }}"
      data-register-url="{{ route('register') }}">

    <div class="auth-ambient" aria-hidden="true"></div>

    <a href="{{ route('home') }}" class="auth-back">
        <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M17 10a.75.75 0 0 1-.75.75H5.612l4.158 3.96a.75.75 0 1 1-1.04 1.08l-5.5-5.25a.75.75 0 0 1 0-1.08l5.5-5.25a.75.75 0 1 1 1.04 1.08L5.612 9.25H16.25A.75.75 0 0 1 17 10Z" clip-rule="evenodd"/></svg>
        Beranda
    </a>

    <header class="auth-brand">
        <a href="{{ route('home') }}" class="auth-brand-link" title="Kembali ke beranda">
            <img src="{{ asset('images/logo/wattwise-mark.svg') }}" alt="" class="auth-brand-logo">
            <span class="auth-brand-name">WattWise</span>
        </a>
        <p class="auth-brand-tagline">Manajemen energi rumah tangga</p>
    </header>

    <main class="auth-stage">
        {{-- The lamp --}}
        <div class="auth-lamp-wrap">
            <svg class="auth-lamp" viewBox="0 0 340 580" role="img" aria-labelledby="lamp-title">
                <title id="lamp-title">Lampu meja WattWise</title>
                <defs>
                    <linearGradient id="beam" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0" class="beam-stop-a"/>
                        <stop offset="1" class="beam-stop-b"/>
                    </linearGradient>
                    <radialGradient id="bulb" cx="0.5" cy="0.5" r="0.5">
                        <stop offset="0" stop-color="#ffffff"/>
                        <stop offset="0.35" class="bulb-stop-mid"/>
                        <stop offset="1" class="bulb-stop-edge"/>
                    </radialGradient>
                    <linearGradient id="shade" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0" stop-color="#2a3039"/>
                        <stop offset="1" stop-color="#0e1116"/>
                    </linearGradient>
                    <radialGradient id="floor" cx="0.5" cy="0.5" r="0.5">
                        <stop offset="0" class="floor-stop-a"/>
                        <stop offset="1" class="floor-stop-b"/>
                    </radialGradient>
                </defs>

                {{-- Light: beam and the pool it leaves on the floor --}}
                <g class="lamp-light">
                    <polygon class="lamp-beam" points="98,160 252,160 330,560 -14,560" fill="url(#beam)"/>
                    <ellipse cx="160" cy="548" rx="170" ry="26" fill="url(#floor)"/>
                </g>

                {{-- Base and arms --}}
                <ellipse cx="160" cy="536" rx="92" ry="15" fill="#0b0d11"/>
                <ellipse cx="160" cy="530" rx="92" ry="15" fill="#171a21" stroke="#232833" stroke-width="1.5"/>
                <ellipse class="lamp-accent-stroke" cx="160" cy="527" rx="11" ry="3.5" fill="none" stroke-width="2.5"/>

                <line x1="160" y1="524" x2="104" y2="336" stroke="#1d222a" stroke-width="10" stroke-linecap="round"/>
                <line x1="160" y1="524" x2="104" y2="336" stroke="#2b313b" stroke-width="2" stroke-linecap="round" transform="translate(-2 0)"/>
                <line x1="104" y1="336" x2="186" y2="168" stroke="#1d222a" stroke-width="10" stroke-linecap="round"/>
                <line x1="104" y1="336" x2="186" y2="168" stroke="#2b313b" stroke-width="2" stroke-linecap="round" transform="translate(-2 0)"/>
                <circle class="lamp-accent-stroke" cx="104" cy="336" r="11" fill="#0d0f14" stroke-width="3"/>

                {{-- Shade --}}
                <path d="M95 158 C 95 44, 255 44, 255 158 Z" fill="url(#shade)"/>
                <path d="M122 112 C 134 94, 156 86, 184 86" stroke="#ffffff" stroke-opacity="0.06" stroke-width="6" fill="none" stroke-linecap="round"/>
                <ellipse cx="175" cy="158" rx="82" ry="15" fill="#0b0d11"/>
                <ellipse class="lamp-bulb" cx="175" cy="159" rx="70" ry="10" fill="url(#bulb)"/>
                <ellipse class="lamp-accent-stroke" cx="175" cy="158" rx="82" ry="15" fill="none" stroke-width="3"/>

                {{-- Pull cord (keyboard: focus it and press Enter or Space) --}}
                <g class="lamp-cord" data-cord tabindex="0" role="switch" aria-checked="{{ $startLit ? 'true' : 'false' }}"
                   aria-label="Tarik tali lampu untuk menyalakan atau mengganti warna cahaya">
                    <line class="lamp-accent-stroke" data-cord-line x1="236" y1="168" x2="236" y2="300" stroke-width="2"/>
                    <g data-cord-handle>
                        <circle cx="236" cy="312" r="22" fill="transparent"/>
                        <circle class="lamp-accent-stroke" cx="236" cy="312" r="10" fill="#0d0f14" stroke-width="3"/>
                        <circle class="lamp-accent-fill" cx="236" cy="312" r="3.5"/>
                    </g>
                </g>
            </svg>
            <p class="auth-hint" data-hint aria-live="polite">Tarik talinya</p>
        </div>

        {{-- The card --}}
        <section class="auth-card" data-card aria-label="@yield('card_label', 'Formulir akun')">
            <div class="auth-eyebrow">
                <span>Ruang energi Anda</span>
                <span class="auth-eyebrow-dot" aria-hidden="true"></span>
            </div>

            @yield('card')
        </section>
    </main>
</body>
</html>
