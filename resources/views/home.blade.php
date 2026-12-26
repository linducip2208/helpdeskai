<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ brand_name() }} - {{ __('AI-Powered Customer Support') }}</title>
    <meta name="description" content="{{ \App\Models\Setting::get('site_description') ?: 'Streamline your customer service with intelligent ticket management, automated responses, and real-time AI assistance.' }}">
    <meta name="theme-color" content="{{ brand_primary_color() }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ brand_name() }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="icon" type="image/svg+xml" href="/icons/icon-192.svg">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
    <script>
        try {
            document.documentElement.setAttribute('data-bs-theme', localStorage.getItem('helpdeskai-theme') || 'light');
        } catch (e) {}
    </script>
    <style>:root { --tblr-primary: {{ brand_primary_color() }}; }</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="app-shell app-shell-public d-flex flex-column min-vh-100">

    <a href="#main-content" class="visually-hidden-focusable btn btn-primary public-skip-link">{{ __('Skip to content') }}</a>

    <svg class="public-icon-sprite" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
        <symbol id="icon-spark" viewBox="0 0 24 24"><path d="m12 2 1.8 6.2L20 10l-6.2 1.8L12 18l-1.8-6.2L4 10l6.2-1.8L12 2Zm7 12 .9 3.1L23 18l-3.1.9L19 22l-.9-3.1L15 18l3.1-.9L19 14Z"/></symbol>
        <symbol id="icon-ticket" viewBox="0 0 24 24"><path d="M4 5.5A1.5 1.5 0 0 1 5.5 4H15l5 5v9.5a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 18.5v-13Z"/><path d="M14.5 4v5H20M8 13h8M8 16h6"/></symbol>
        <symbol id="icon-chat" viewBox="0 0 24 24"><path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H7l-4 2 1.5-4A7.5 7.5 0 1 1 20 11.5Z"/><path d="M8 11.5h.01M12 11.5h.01M16 11.5h.01"/></symbol>
        <symbol id="icon-network" viewBox="0 0 24 24"><circle cx="12" cy="5" r="2.5"/><circle cx="5" cy="18" r="2.5"/><circle cx="19" cy="18" r="2.5"/><path d="m10.8 7.2-4.5 8.6m6.9-8.6 4.5 8.6M7.5 18h9"/></symbol>
        <symbol id="icon-bot" viewBox="0 0 24 24"><path d="M12 3v3m-7 2.5A2.5 2.5 0 0 1 7.5 6h9A2.5 2.5 0 0 1 19 8.5v9a2.5 2.5 0 0 1-2.5 2.5h-9A2.5 2.5 0 0 1 5 17.5v-9Z"/><path d="M9 12h.01M15 12h.01M9 16h6M3 11v5m18-5v5"/></symbol>
        <symbol id="icon-book" viewBox="0 0 24 24"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v17H6.5A2.5 2.5 0 0 0 4 22V5.5Zm0 0V22"/><path d="M8 7h8M8 11h7"/></symbol>
        <symbol id="icon-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/></symbol>
        <symbol id="icon-bolt" viewBox="0 0 24 24"><path d="m13 2-9 12h7l-1 8 10-13h-7l1-7Z"/></symbol>
        <symbol id="icon-chart" viewBox="0 0 24 24"><path d="M4 19V9h4v10H4Zm6 0V4h4v15h-4Zm6 0v-7h4v7h-4Z"/></symbol>
        <symbol id="icon-shield" viewBox="0 0 24 24"><path d="M12 3 20 6v5.5c0 4.4-3 7.8-8 9.5-5-1.7-8-5.1-8-9.5V6l8-3Z"/><path d="m8.5 12 2.2 2.2 4.8-5"/></symbol>
        <symbol id="icon-plug" viewBox="0 0 24 24"><path d="M9 7V3m6 4V3M7 7h10v4a5 5 0 0 1-5 5v5m-5-14v4a5 5 0 0 0 5 5"/></symbol>
        <symbol id="icon-mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></symbol>
        <symbol id="icon-phone" viewBox="0 0 24 24"><path d="M7 3h10a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/><path d="M10 6h4m-3 12h2"/></symbol>
        <symbol id="icon-send" viewBox="0 0 24 24"><path d="m3 11 18-8-7 18-3-7-8-3Z"/><path d="m11 14 4-5"/></symbol>
        <symbol id="icon-globe" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></symbol>
        <symbol id="icon-check" viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></symbol>
        <symbol id="icon-play" viewBox="0 0 24 24"><path d="m8 5 12 7-12 7V5Z"/></symbol>
        <symbol id="icon-arrow" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></symbol>
        <symbol id="icon-moon" viewBox="0 0 24 24"><path d="M20.5 14.5A8.5 8.5 0 0 1 9.5 3.5 8.5 8.5 0 1 0 20.5 14.5Z"/><path d="m17 3 .6 1.7L19.5 5l-1.9.4L17 7l-.6-1.6-1.9-.4 1.9-.3L17 3Z"/></symbol>
    </svg>

    <header class="public-navbar" data-bs-theme="light">
        <div class="container-xl public-navbar-inner" x-data="{ open: false }">
            <a href="#home" class="public-brand" aria-label="{{ brand_name() }} {{ __('Home') }}">
                <span class="public-brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 48 48" fill="none"><path d="M10 25v-2a14 14 0 0 1 28 0v2" stroke="currentColor" stroke-width="3.2" stroke-linecap="round"/><rect x="7" y="22" width="8" height="13" rx="4" fill="currentColor"/><rect x="33" y="22" width="8" height="13" rx="4" fill="currentColor"/><path d="M37 32c0 6-5 10-13 10h-1" stroke="currentColor" stroke-width="3" stroke-linecap="round"/><circle cx="21" cy="42" r="2.5" fill="currentColor"/></svg>
                </span>
                <span class="public-brand-name">{{ brand_name() }}</span>
            </a>

            <button type="button" class="public-mobile-toggle" @click="open = !open" :aria-expanded="open.toString()" aria-controls="public-navigation" aria-label="{{ __('Toggle navigation') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>

            <nav id="public-navigation" class="public-nav-links" :class="{ 'is-open': open }" aria-label="{{ __('Main navigation') }}">
                <a class="is-active" href="#home" aria-current="page" @click="open = false">{{ __('Home') }}</a>
                <a href="#features" @click="open = false">{{ __('Fitur') }} <svg class="nav-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg></a>
                <a href="{{ route('docs') }}" @click="open = false">{{ __('Dokumentasi') }}</a>
                <a href="#demo" @click="open = false">{{ __('Demo') }}</a>
                <a href="#tentang" @click="open = false">{{ __('Tentang') }}</a>
                <a href="{{ route('contact') }}" @click="open = false">{{ __('Kontak') }}</a>
            </nav>

            <div class="public-navbar-actions">
                <button type="button" onclick="toggleTheme()" class="public-theme-toggle" title="{{ __('Toggle dark mode') }}" aria-label="{{ __('Toggle dark mode') }}">
                    <svg><use href="#icon-moon"/></svg>
                </button>
                @auth
                    <a href="{{ url('/dashboard') }}" class="public-nav-login">{{ __('Dashboard') }}</a>
                    @if(auth()->user()->hasRole('admin'))
                        <a href="{{ url('/admin') }}" class="public-nav-cta">{{ __('Admin Panel') }} <svg><use href="#icon-arrow"/></svg></a>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="public-nav-login">{{ __('Login') }}</a>
                    <a href="{{ route('register') }}" class="public-nav-cta">{{ __('Coba Demo Gratis') }} <svg><use href="#icon-arrow"/></svg></a>
                @endauth
            </div>
        </div>
    </header>

    <main id="main-content" tabindex="-1">
        <section class="public-hero" id="home" aria-labelledby="landing-title">
            <div class="container-xl public-hero-grid">
                <div class="public-hero-copy">
                    <p class="public-hero-kicker"><svg><use href="#icon-spark"/></svg>{{ __('Enterprise AI Helpdesk') }} <span aria-hidden="true">•</span> Laravel 13</p>
                    <h1 id="landing-title">Customer Support,<span>Powered by AI.</span></h1>
                    <p class="public-hero-description">{{ __('Satu platform untuk mengelola tiket, live chat, email, WhatsApp, Telegram, knowledge base, SLA, dan otomatisasi layanan pelanggan.') }}</p>

                    <div class="public-hero-capabilities" aria-label="{{ __('Platform capabilities') }}">
                        <span><svg><use href="#icon-spark"/></svg>{{ __('AI Copilot') }}</span>
                        <span><svg><use href="#icon-network"/></svg>{{ __('Omnichannel') }}</span>
                        <span><svg><use href="#icon-shield"/></svg>{{ __('Self-hosted') }}</span>
                        <span><svg><use href="#icon-ticket"/></svg>{{ __('White-label') }}</span>
                        <span><svg><use href="#icon-globe"/></svg>{{ __('Indonesia / English') }}</span>
                    </div>

                    <div class="public-hero-actions">
                        <a href="{{ route('register') }}" class="public-button public-button-primary"><svg><use href="#icon-spark"/></svg>{{ __('Mulai Sekarang') }}<svg class="button-arrow"><use href="#icon-arrow"/></svg></a>
                        <a href="{{ route('docs') }}" class="public-button public-button-secondary"><svg class="button-play"><use href="#icon-play"/></svg>{{ __('Lihat Demo') }}</a>
                    </div>
                    <p class="public-hero-proof"><svg><use href="#icon-check"/></svg>{{ __('Self-hosted') }} <span aria-hidden="true">•</span> {{ __('Kontrol penuh atas data') }} <span aria-hidden="true">•</span> {{ __('Keamanan terjamin') }}</p>
                </div>

                <div class="public-hero-visual">
                    <img src="{{ asset('images/helpdesk-hero.svg') }}" alt="{{ __('A HelpDesk AI dashboard preview showing ticket analytics, live chat, and an AI copilot.') }}" width="1000" height="630" fetchpriority="high" decoding="async">
                </div>
            </div>
        </section>

        <section class="public-trust" aria-label="{{ __('Supported customer channels') }}">
            <div class="container-xl public-trust-inner">
                <p class="public-trust-heading">{{ __('Satu platform, semua kanal pelanggan') }}</p>
                <span class="public-trust-divider" aria-hidden="true"></span>
                <div class="public-trust-marks">
                    <span><svg><use href="#icon-mail"/></svg>Email</span>
                    <span><svg><use href="#icon-phone"/></svg>WhatsApp</span>
                    <span><svg><use href="#icon-send"/></svg>Telegram</span>
                    <span><svg><use href="#icon-chat"/></svg>{{ __('Live Chat') }}</span>
                    <span><svg><use href="#icon-book"/></svg>{{ __('Knowledge Base') }}</span>
                </div>
            </div>
        </section>

        <section id="features" class="public-features" aria-labelledby="features-title">
            <div class="container-xl">
                <div class="public-feature-heading">
                    <span class="public-eyebrow">{{ __('Fitur Unggulan') }}</span>
                    <h2 id="features-title">{{ __('Solusi Lengkap untuk') }} <span>{{ __('Customer Experience') }}</span> {{ __('Terbaik') }}</h2>
                    <p>{{ __('Semua yang Anda butuhkan dalam satu platform modern dan powerful.') }}</p>
                </div>

                @php
                    $landingFeatures = [
                        ['icon' => 'icon-ticket', 'tone' => 'blue', 'title' => __('Ticketing System'), 'description' => __('Kelola tiket dengan mudah melalui Kanban dan workflow.')],
                        ['icon' => 'icon-chat', 'tone' => 'green', 'title' => __('Live Chat'), 'description' => __('Chat real-time dengan pelanggan di website.')],
                        ['icon' => 'icon-network', 'tone' => 'violet', 'title' => __('Omnichannel Support'), 'description' => __('Email, WhatsApp, Telegram, dan kanal lainnya.')],
                        ['icon' => 'icon-bot', 'tone' => 'blue', 'title' => __('AI Copilot'), 'description' => __('Balas otomatis, rangkuman, dan analisis cerdas.')],
                        ['icon' => 'icon-book', 'tone' => 'indigo', 'title' => __('Knowledge Base'), 'description' => __('Bangun FAQ dan panduan lengkap untuk pelanggan.')],
                        ['icon' => 'icon-clock', 'tone' => 'blue', 'title' => __('SLA Management'), 'description' => __('Pantau SLA dan prediksi waktu penyelesaian.')],
                        ['icon' => 'icon-bolt', 'tone' => 'amber', 'title' => __('Automation'), 'description' => __('Otomasi assignment, tag, status, dan balasan.')],
                        ['icon' => 'icon-chart', 'tone' => 'blue', 'title' => __('Analytics & Reports'), 'description' => __('Dashboard tim dan laporan performa yang jelas.')],
                        ['icon' => 'icon-shield', 'tone' => 'green', 'title' => __('Security First'), 'description' => __('RBAC, 2FA, audit log, dan self-hosted.')],
                        ['icon' => 'icon-plug', 'tone' => 'violet', 'title' => __('Easy Integration'), 'description' => __('REST API, webhooks, dan integrasi fleksibel.')],
                    ];
                @endphp

                <div class="public-feature-grid" aria-label="{{ __('Platform features') }}">
                    @foreach ($landingFeatures as $feature)
                        <article class="public-feature-card">
                            <span class="public-feature-icon public-feature-icon--{{ $feature['tone'] }}"><svg><use href="#{{ $feature['icon'] }}"/></svg></span>
                            <span class="public-feature-copy"><strong>{{ $feature['title'] }}</strong><small>{{ $feature['description'] }}</small></span>
                        </article>
                    @endforeach
                </div>

                <div class="public-highlight-grid" id="tentang">
                    <article class="public-highlight-card public-highlight-card--ai">
                        <div class="public-highlight-copy">
                            <span class="public-highlight-eyebrow"><svg><use href="#icon-spark"/></svg>{{ __('AI Copilot & AI Knowledge') }}</span>
                            <h3>{{ __('Layanan Pelanggan Lebih Cerdas dengan AI') }}</h3>
                            <p>{{ __('Dapatkan jawaban instan, klasifikasi tiket, analisis sentimen, dan rekomendasi solusi berbasis AI.') }}</p>
                            <a href="{{ route('docs') }}">{{ __('Pelajari Lebih Lanjut') }} <svg><use href="#icon-arrow"/></svg></a>
                        </div>
                        <div class="public-highlight-art public-highlight-art--ai" aria-hidden="true">
                            <svg viewBox="0 0 230 190" fill="none"><defs><linearGradient id="botShell" x1="43" y1="29" x2="176" y2="165" gradientUnits="userSpaceOnUse"><stop stop-color="#B9E8FF"/><stop offset="1" stop-color="#5BA7FF"/></linearGradient><filter id="botShadow" x="18" y="16" width="205" height="184" color-interpolation-filters="sRGB"><feGaussianBlur stdDeviation="9"/></filter></defs><ellipse cx="125" cy="164" rx="74" ry="13" fill="#061B64" fill-opacity=".32" filter="url(#botShadow)"/><path d="M115 14v20" stroke="#BDEBFF" stroke-width="5" stroke-linecap="round"/><circle cx="115" cy="11" r="6" fill="#9EE1FF"/><rect x="50" y="39" width="133" height="99" rx="31" fill="url(#botShell)" stroke="#fff" stroke-opacity=".65" stroke-width="3"/><path d="M39 69a11 11 0 0 0-11 11v21a11 11 0 0 0 11 11h10V69H39Zm155 0h-11v43h11a11 11 0 0 0 11-11V80a11 11 0 0 0-11-11Z" fill="#8FD6FF" stroke="#fff" stroke-opacity=".5" stroke-width="2"/><rect x="68" y="57" width="98" height="61" rx="22" fill="#1046CA"/><circle cx="96" cy="86" r="7" fill="#fff"/><circle cx="138" cy="86" r="7" fill="#fff"/><path d="M98 102c5 7 11 10 19 10s14-3 19-10" stroke="#92F0FF" stroke-width="5" stroke-linecap="round"/><rect x="77" y="142" width="78" height="25" rx="12.5" fill="#EAF8FF" stroke="#A9DBFF" stroke-width="2"/><path d="M93 154h46" stroke="#7EB8F5" stroke-width="4" stroke-linecap="round"/><path d="m40 35 4 11 11 4-11 4-4 11-4-11-11-4 11-4 4-11ZM192 22l3 8 8 3-8 3-3 8-3-8-8-3 8-3 3-8Z" fill="#D8F4FF"/></svg>
                        </div>
                    </article>

                    <article class="public-highlight-card public-highlight-card--channels">
                        <div class="public-highlight-copy">
                            <span class="public-highlight-eyebrow"><svg><use href="#icon-network"/></svg>{{ __('Omnichannel Support') }}</span>
                            <h3>{{ __('Satu Platform, Semua Channel') }}</h3>
                            <p>{{ __('Kelola komunikasi pelanggan dalam satu dashboard: email, WhatsApp, Telegram, live chat, dan lainnya.') }}</p>
                            <a href="{{ route('docs') }}">{{ __('Lihat Semua Channel') }} <svg><use href="#icon-arrow"/></svg></a>
                        </div>
                        <div class="public-highlight-art public-highlight-art--channels" aria-hidden="true">
                            <span class="channel-tile channel-tile--mail"><svg><use href="#icon-mail"/></svg></span>
                            <span class="channel-tile channel-tile--phone"><svg><use href="#icon-phone"/></svg></span>
                            <span class="channel-tile channel-tile--send"><svg><use href="#icon-send"/></svg></span>
                            <span class="channel-tile channel-tile--chat"><svg><use href="#icon-chat"/></svg></span>
                            <span class="channel-tile channel-tile--plus">+</span>
                        </div>
                    </article>

                    <article class="public-highlight-card public-highlight-card--security">
                        <div class="public-highlight-copy">
                            <span class="public-highlight-eyebrow"><svg><use href="#icon-shield"/></svg>{{ __('Keamanan & Kontrol Penuh') }}</span>
                            <h3>{{ __('Data Anda Aman & Self-hosted') }}</h3>
                            <p>{{ __('Kelola data di infrastruktur Anda sendiri dengan akses, audit, dan keamanan yang terkontrol.') }}</p>
                            <a href="{{ route('docs') }}">{{ __('Pelajari Keamanan') }} <svg><use href="#icon-arrow"/></svg></a>
                        </div>
                        <div class="public-highlight-art public-highlight-art--security" aria-hidden="true">
                            <svg viewBox="0 0 220 190" fill="none"><ellipse cx="112" cy="164" rx="82" ry="12" fill="#2DAE92" fill-opacity=".13"/><path d="m133 21 55 20v40c0 33-21 56-55 69-34-13-55-36-55-69V41l55-20Z" fill="#94E5CD" stroke="#fff" stroke-width="4"/><path d="m133 34 42 15v31c0 25-15 43-42 54-27-11-42-29-42-54V49l42-15Z" fill="#1676F2"/><path d="M119 77V68a14 14 0 0 1 28 0v9" stroke="#fff" stroke-width="7" stroke-linecap="round"/><rect x="112" y="75" width="42" height="34" rx="8" fill="#fff"/><circle cx="133" cy="91" r="4" fill="#1676F2"/><path d="M133 95v6" stroke="#1676F2" stroke-width="3" stroke-linecap="round"/><path d="M34 128h58v28H34a9 9 0 0 1-9-9v-10a9 9 0 0 1 9-9Z" fill="#65D2B0"/><path d="M34 117h58v11H34a9 9 0 0 1-9-9v-2Z" fill="#9BEBD5"/><path d="M34 156h58v11H34a9 9 0 0 1-9-9v-2Z" fill="#48BEA0"/><circle cx="40" cy="139" r="3" fill="#087C68"/><circle cx="40" cy="161" r="3" fill="#087C68"/><path d="m59 61 4 10 10 4-10 4-4 10-4-10-10-4 10-4 4-10Z" fill="#B8F4E2"/></svg>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <section id="demo" class="public-cta" aria-labelledby="cta-title">
            <div class="container-xl public-cta-content">
                <div class="public-cta-rocket" aria-hidden="true"><svg viewBox="0 0 48 48" fill="none"><path d="M27 8c5-5 12-5 15-5 0 3 0 10-5 15L25 30l-9-9L27 8Z" fill="#fff"/><path d="m16 21-7 1-5 6 10 1m11 1-1 7-6 6-1-10" fill="#9AD8FF" stroke="#fff" stroke-width="2" stroke-linejoin="round"/><circle cx="33" cy="13" r="3" fill="#1761F5"/><path d="M14 28c-6 1-9 5-9 11 6 0 10-3 11-9" fill="#FFCE68"/></svg></div>
                <div class="public-cta-copy">
                    <h2 id="cta-title">{{ __('Siap Meningkatkan Layanan Pelanggan Anda?') }}</h2>
                    <p>{{ __('Mulai sekarang dan rasakan kemudahan mengelola customer support dengan AI.') }}</p>
                </div>
                <a href="{{ route('register') }}" class="public-cta-button">{{ __('Coba Demo Gratis') }} <svg><use href="#icon-arrow"/></svg></a>
            </div>
        </section>
    </main>
    <!-- Sell Source Code Popup (shown once per visitor via localStorage) -->
    <div x-data="sellPopup()" x-init="maybeOpen()" x-cloak>
        <div x-show="open" x-transition.opacity @keydown.escape.window="close()"
             class="modal modal-blur fade" :class="{ 'show d-block': open }" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="sales-popup-title" style="background-color: rgba(0,0,0,.5);">
            <div class="modal-dialog modal-dialog-centered" role="document" @click.outside="close()">
                <div class="modal-content overflow-hidden public-sales-modal">
                    <button @click="close()" aria-label="{{ __('Close') }}" class="btn-close position-absolute top-0 end-0 m-3"></button>
                    <div class="public-sales-modal-header text-white text-center px-4 py-4" data-bs-theme="dark" style="background-color: var(--tblr-primary);">
                        <h3 id="sales-popup-title" class="fw-bold mb-1">Source Code Dijual</h3>
                        <p class="mb-0 small">HelpDesk AI | Laravel + Tabler + AI</p>
                    </div>
                    <div class="modal-body">
                        <p class="text-center">
                            Mau pakai source code <strong>HelpDesk AI</strong> ini untuk project Anda? Full source, semua fitur, plus dokumentasi. Bisa rebrand &amp; jual ulang.
                        </p>
                        <ul class="list-unstyled text-muted small">
                            <li class="mb-1">&#10003; Laravel 13 + MySQL + Tabler UI</li>
                            <li class="mb-1">&#10003; 24 preset AI provider (BYOK)</li>
                            <li class="mb-1">&#10003; pSEO, 2FA, push notifications, license kit</li>
                        </ul>
                        <a href="https://wa.me/{{ '62'.ltrim(config('helpdesk.sales_contact', '081296052010'), '0') }}?text=Halo,%20saya%20tertarik%20beli%20source%20code%20HelpDesk%20AI%20dari%20website%20ini."
                           target="_blank" rel="noopener" @click="close()"
                           class="btn btn-success w-100">
                            Chat WhatsApp {{ config('helpdesk.sales_contact', '081296052010') }}
                        </a>
                        <button type="button" @click="close()" class="btn btn-link btn-sm w-100 text-muted mt-2">
                            Nanti saja
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer footer-transparent public-footer mt-auto">
        <div class="container-xl">
            <div class="row">
                <div class="col-md-3 mb-3">
                    <h4 class="subheader mb-2">{{ brand_name() }}</h4>
                    <p class="text-muted small">{{ brand_tagline() ?: __('AI-powered customer support platform.') }}</p>
                    @if(brand_footer_text() !== '')<p class="text-muted small mb-0">{{ brand_footer_text() }}</p>@endif
                </div>
                <div class="col-6 col-md-3 mb-3">
                    <h4 class="subheader mb-2">{{ __('Product') }}</h4>
                    <ul class="list-unstyled small">
                        <li><a href="#features">{{ __('Features') }}</a></li>
                        <li><a href="{{ url('/services') }}">{{ __('Services') }}</a></li>
                    </ul>
                </div>
                <div class="col-6 col-md-3 mb-3">
                    <h4 class="subheader mb-2">{{ __('Resources') }}</h4>
                    <ul class="list-unstyled small">
                        <li><a href="{{ url('/knowledge-base') }}">{{ __('Knowledge Base') }}</a></li>
                        <li><a href="{{ url('/blog') }}">{{ __('Blog') }}</a></li>
                        <li><a href="{{ url('/docs') }}">{{ __('Docs') }}</a></li>
                    </ul>
                </div>
                <div class="col-6 col-md-3 mb-3">
                    <h4 class="subheader mb-2">Company</h4>
                    <ul class="list-unstyled small">
                        <li><a href="{{ url('/contact') }}">Contact</a></li>
                        <li><a href="{{ route('support') }}">Support &amp; Licensing</a></li>
                    </ul>
                </div>
            </div>
            <div class="border-top pt-3 text-center text-muted small">
                <p>&copy; {{ date('Y') }} {{ brand_name() }}. {{ __('All rights reserved.') }}</p>
        @if(brand_footer_text() !== '')<p class="mb-0">{{ brand_footer_text() }}</p>@endif
            </div>
        </div>
    </footer>

    <script>
        function sellPopup() {
            return {
                open: false,
                storageKey: 'sellPopupShown_v1',
                maybeOpen() {
                    try {
                        if (localStorage.getItem(this.storageKey)) return;
                    } catch (e) {}
                    setTimeout(() => { this.open = true; }, 1500);
                },
                close() {
                    this.open = false;
                    try { localStorage.setItem(this.storageKey, '1'); } catch (e) {}
                },
            }
        }
    </script>
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
        }
    </script>

</body>
</html>
