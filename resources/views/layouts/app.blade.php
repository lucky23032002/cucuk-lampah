<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ $vendor->name ?? 'Cucuk Lampah' }}</title>
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('cucuk_nav_theme');
                document.documentElement.dataset.navTheme = (saved === 'dark' || saved === 'light') ? saved : 'light';
            } catch (_) {
                document.documentElement.dataset.navTheme = 'light';
            }
        })();
    </script>
    @include('partials.styles')
</head>
@php
    $u = auth()->user();
    $nav = [
        ['Dashboard', 'dashboard', null, 'home', 'dashboard'],
        ['Booking Masuk', 'bookings.index', 'booking', 'inbox', 'bookings*'],
        ['Jadwal', 'schedules.index', 'schedule', 'calendar', 'schedules*'],
        ['Invoice', 'invoices.index', 'invoice', 'file', 'invoices*'],
        ['Pembayaran', 'payments.index', 'payment', 'wallet', 'payments*'],
        ['Kuitansi Tim', 'receipts.index', 'receipt', 'receipt', 'receipts*'],
        ['Editor Konten', 'editor.index', 'editor', 'spark', 'editor*'],
        ['Price List', 'packages.index', 'package', 'tag', 'packages*'],
        ['Partner', 'partners.index', 'partner', 'handshake', 'partners*'],
        ['Anggota Tim', 'freelance.index', 'freelance', 'users', 'freelance*'],
        ['Notifikasi Tim', 'notifications.index', 'notifications', 'bell', 'notifications*'],
        ['Aktivitas Tim', 'activities.index', 'activity', 'pulse', 'activities*'],
        ['Accounting', 'accounting.index', 'accounting', 'chart', 'accounting*'],
        ['Settings', 'vendor.edit', 'vendor', 'cog', 'vendor*'],
    ];
    $icons = [
        'home' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z"/>',
        'inbox' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 13h4l2 3h6l2-3h4M5 4h14l2 9v6a1 1 0 01-1 1H4a1 1 0 01-1-1v-6l2-9z"/>',
        'calendar' => '<path stroke-linecap="round" stroke-linejoin="round" d="M8 3v3m8-3v3M4 9h16M5 5h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z"/>',
        'file' => '<path stroke-linecap="round" stroke-linejoin="round" d="M7 3h7l5 5v12a1 1 0 01-1 1H7a1 1 0 01-1-1V4a1 1 0 011-1zm7 0v5h5M9 13h6m-6 4h4"/>',
        'wallet' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 012-2h14a1 1 0 011 1v3h-4a2 2 0 000 4h4v4a1 1 0 01-1 1H5a2 2 0 01-2-2V7zm13 4h4v2h-4a1 1 0 010-2z"/>',
        'receipt' => '<path stroke-linecap="round" stroke-linejoin="round" d="M6 3h12v18l-3-2-3 2-3-2-3 2V3zm3 5h6m-6 4h6m-6 4h3"/>',
        'spark' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 3l1.8 4.8L18.5 9.5l-4.7 1.7L12 16l-1.8-4.8L5.5 9.5l4.7-1.7L12 3zm6 12l.9 2.1L21 18l-2.1.9L18 21l-.9-2.1L15 18l2.1-.9L18 15z"/>',
        'tag' => '<path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M3 11l8.5 8.5a2 2 0 002.8 0l5.2-5.2a2 2 0 000-2.8L11 3H4a1 1 0 00-1 1v7z"/>',
        'handshake' => '<path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.3-1.9M9 20H4v-2a3 3 0 015.3-1.9m8.4-6.1a3 3 0 11-6 0 3 3 0 016 0zM9 10a3 3 0 11-6 0 3 3 0 016 0zm6 10v-2a4 4 0 00-8 0v2"/>',
        'users' => '<path stroke-linecap="round" stroke-linejoin="round" d="M16 11a3 3 0 100-6 3 3 0 000 6zm-8 0a3 3 0 100-6 3 3 0 000 6zm8 2c2.8 0 5 1.8 5 4v2H11v-2c0-2.2 2.2-4 5-4zm-8 0c-2.8 0-5 1.8-5 4v2h6"/>',
        'bell' => '<path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/>',
        'pulse' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 12h4l2.5-6 4 12 2.5-6H21"/>',
        'chart' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 19h16M7 15V9m5 6V5m5 10v-4"/>',
        'cog' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 15a3 3 0 100-6 3 3 0 000 6zm7.4-1.5a1.6 1.6 0 00.3 1.8l.1.1a2 2 0 11-2.8 2.8l-.1-.1a1.6 1.6 0 00-1.8-.3 1.6 1.6 0 00-1 1.5V20a2 2 0 11-4 0v-.2a1.6 1.6 0 00-1-1.5 1.6 1.6 0 00-1.8.3l-.1.1a2 2 0 11-2.8-2.8l.1-.1a1.6 1.6 0 00.3-1.8 1.6 1.6 0 00-1.5-1H4a2 2 0 110-4h.2a1.6 1.6 0 001.5-1 1.6 1.6 0 00-.3-1.8l-.1-.1a2 2 0 112.8-2.8l.1.1a1.6 1.6 0 001.8.3h.1a1.6 1.6 0 001-1.5V4a2 2 0 114 0v.2a1.6 1.6 0 001 1.5 1.6 1.6 0 001.8-.3l.1-.1a2 2 0 112.8 2.8l-.1.1a1.6 1.6 0 00-.3 1.8v.1a1.6 1.6 0 001.5 1H20a2 2 0 110 4h-.2a1.6 1.6 0 00-1.5 1z"/>',
    ];
@endphp
<body class="bg-kraton-50 font-sans text-stone-800 antialiased" x-data="{ open: false }">
<div class="flex min-h-screen">
    <div x-show="open" x-cloak @click="open=false" class="fixed inset-0 z-30 bg-black/60 backdrop-blur-sm lg:hidden"></div>
    <aside :class="open ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-40 flex w-64 shrink-0 flex-col border-r border-amber-500/25 bg-batik-sidebar text-stone-200 shadow-2xl transition-transform duration-200 lg:static lg:translate-x-0">
        <div class="relative flex items-center gap-3.5 px-5 py-5">
            <div class="relative shrink-0">
                <span class="batik-brand-glow pointer-events-none absolute -inset-1 rounded-full bg-amber-400/25 blur-sm"></span>
                <img src="{{ $vendor?->photo_url ?: asset('images/logo-ij-art.png') }}" class="batik-brand-logo relative h-12 w-12 rounded-full border-2 border-amber-400/60 bg-kraton-950 object-cover shadow-lg shadow-black/50" alt="{{ $vendor->name ?? 'Cucuk Lampah' }}">
            </div>
            <div class="min-w-0">
                <p class="batik-brand-title truncate font-serif text-lg font-bold tracking-wide text-amber-50 drop-shadow-sm">{{ $vendor->name ?? 'Cucuk Lampah' }}</p>
                <p class="batik-brand-subtitle truncate text-[10px] font-bold uppercase tracking-[0.2em] text-amber-400/90">IJ Art Production</p>
            </div>
        </div>
        <div class="batik-tumpal-divider mx-3 opacity-80"></div>

        <nav class="flex-1 space-y-1.5 overflow-y-auto px-3 py-4">
            @foreach($nav as [$label, $route, $mod, $iconKey, $pattern])
                @if(!$mod || $u->canAccess($mod) || ($mod === 'booking' && $u->canAccess('booking_read')) || ($mod === 'invoice' && $u->canAccess('invoice_read')) || ($mod === 'receipt' && $u->canAccess('receipt_read')))
                    @php $active = request()->routeIs($pattern); @endphp
                    <a href="{{ route($route) }}" class="group relative flex items-center gap-3 overflow-hidden rounded-xl border px-3 py-2.5 text-sm font-medium transition-all duration-200 {{ $active ? 'bg-batik-menu-active border-amber-300/60 text-white shadow-lg shadow-black/45' : 'batik-nav-idle bg-batik-menu-hover border-amber-500/10 bg-black/25 text-stone-200 hover:border-amber-400/40 hover:text-amber-50 hover:shadow-md hover:shadow-black/30' }}">
                        @if($active)
                            <span class="absolute inset-y-1.5 left-1 w-1 rounded-full bg-amber-100 shadow-sm shadow-amber-200"></span>
                        @endif
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg transition-colors {{ $active ? 'bg-black/25 text-amber-100 ring-1 ring-amber-200/40' : 'batik-nav-icon-idle bg-white/[0.06] text-amber-300/80 ring-1 ring-white/10 group-hover:bg-amber-500/20 group-hover:text-amber-200 group-hover:ring-amber-400/40' }}">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">{!! $icons[$iconKey] !!}</svg>
                        </span>
                        <span class="truncate {{ $active ? 'font-bold tracking-wide' : '' }}">{{ $label }}</span>
                        @if($route === 'bookings.index')
                            <span id="sidebarPendingBadge" data-active="{{ $active ? '1' : '0' }}" class="ml-auto inline-flex min-w-5 items-center justify-center rounded-full px-1.5 py-0.5 text-[10px] font-extrabold {{ ($pendingBookingCount ?? 0) > 0 ? ($active ? 'bg-white text-amber-800 shadow-sm' : 'bg-red-500 text-white') : 'hidden' }}">{{ $pendingBookingCount ?? 0 }}</span>
                        @endif
                    </a>
                @endif
            @endforeach

            <div class="my-3 pt-1">
                <div class="batik-tumpal-divider mb-3 opacity-70"></div>
                <a href="{{ route('public.profile') }}" target="_blank" class="batik-profile-link bg-batik-menu-hover group flex items-center justify-between rounded-xl border border-amber-400/35 bg-amber-950/40 px-3.5 py-2.5 text-xs font-semibold text-amber-200 shadow-inner transition hover:border-amber-300/60 hover:text-amber-100">
                    <span class="flex items-center gap-2.5">
                        <svg class="h-4 w-4 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                        Company Profile
                    </span>
                    <span class="batik-profile-arrow text-amber-400 transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5">↗</span>
                </a>
                <button type="button" id="sidebarPwaInstallBtn" class="batik-profile-link bg-batik-menu-hover mt-2 hidden w-full items-center justify-between rounded-xl border border-amber-400/35 bg-amber-950/40 px-3.5 py-2.5 text-left text-xs font-semibold text-amber-200 shadow-inner transition hover:border-amber-300/60 hover:text-amber-100">
                    <span class="flex items-center gap-2.5">
                        <svg class="h-4 w-4 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3"/></svg>
                        Install Aplikasi HP
                    </span>
                    <span class="batik-profile-arrow text-amber-400">📲</span>
                </button>
                <button type="button" id="sidebarPushBtn" class="batik-profile-link bg-batik-menu-hover mt-2 hidden w-full items-center justify-between rounded-xl border border-emerald-400/35 bg-emerald-950/35 px-3.5 py-2.5 text-left text-xs font-semibold text-emerald-200 shadow-inner transition hover:border-emerald-300/60 hover:text-emerald-100">
                    <span id="sidebarPushBtnLabel" class="flex items-center gap-2.5">
                        <svg class="h-4 w-4 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/></svg>
                        Aktifkan Notifikasi HP
                    </span>
                    <span id="sidebarPushBtnBadge" class="text-emerald-300">🔔</span>
                </button>
            </div>
        </nav>

        <div class="batik-tumpal-divider mx-3 opacity-75"></div>
        <div class="batik-sidebar-footer bg-black/35 p-4 backdrop-blur-[2px]">
            <div class="batik-theme-switch mb-3 flex items-center justify-between gap-2 rounded-xl border px-2.5 py-1.5">
                <span class="batik-theme-label text-[11px] font-bold uppercase tracking-wider">Tema</span>
                <div class="inline-flex items-center gap-1" role="group" aria-label="Pilih tema menu">
                    <button type="button" onclick="window.setNavTheme('light')" class="batik-theme-btn batik-theme-btn-light rounded-lg px-2.5 py-1 text-[11px] font-bold transition">☀ Terang</button>
                    <button type="button" onclick="window.setNavTheme('dark')" class="batik-theme-btn batik-theme-btn-dark rounded-lg px-2.5 py-1 text-[11px] font-bold transition">☾ Gelap</button>
                </div>
            </div>
            <a href="{{ route('profile.edit') }}" class="batik-user-card mb-3 flex items-center gap-3 rounded-xl border border-amber-500/20 bg-white/[0.04] px-3 py-2.5 transition hover:border-amber-400/50 hover:bg-white/[0.08]" title="Kelola Profil &amp; Ganti Password">
                <div class="batik-user-avatar flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-amber-500/30 to-amber-700/30 text-xs font-bold text-amber-200 ring-1 ring-amber-400/45">
                    {{ strtoupper(substr($u->name, 0, 1)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="batik-user-name truncate text-sm font-semibold text-amber-50">{{ $u->name }}</p>
                    <p class="batik-user-role truncate text-[11px] text-amber-300/75">{{ $u->role_label }} · Profil</p>
                </div>
                <span class="batik-user-role shrink-0 text-xs opacity-75">⚙</span>
            </a>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="batik-logout-btn flex w-full items-center justify-center gap-2 rounded-xl border border-amber-400/25 bg-white/[0.05] px-3 py-2 text-xs font-semibold text-stone-200 transition hover:border-amber-400/50 hover:bg-amber-500/15 hover:text-amber-100">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/></svg>
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    <div class="bg-batik-canvas relative flex min-w-0 flex-1 flex-col overflow-x-hidden">
        <img src="{{ asset('images/logo-ij-art.png') }}" alt="" aria-hidden="true" class="pointer-events-none fixed left-1/2 top-1/2 z-0 h-72 w-72 -translate-x-1/2 -translate-y-1/2 select-none rounded-full object-contain opacity-[0.06] sm:h-[26rem] sm:w-[26rem] lg:left-[calc(50%+8rem)]">
        <header class="sticky top-0 z-20 flex flex-wrap items-center gap-2 border-b border-stone-200/80 bg-kraton-50/85 px-4 py-3 backdrop-blur-md sm:gap-3 sm:py-3.5 lg:px-8">
            <button @click="open=true" class="shrink-0 rounded-xl border border-stone-200 bg-white p-2 text-stone-700 shadow-sm lg:hidden" aria-label="Menu">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <div class="min-w-0 flex-1">
                <h1 class="truncate text-base font-extrabold tracking-tight text-stone-900 sm:text-xl">@yield('title', 'Dashboard')</h1>
            </div>
            <div class="ml-auto flex shrink-0 flex-wrap items-center justify-end gap-1.5 sm:gap-2.5">
                @if($u->canAccess('booking'))
                    <div class="relative" x-data="{ notifOpen: false }" @click.outside="notifOpen = false">
                        <button type="button" @click="notifOpen = !notifOpen" class="relative inline-flex h-9 w-9 items-center justify-center rounded-xl border border-stone-200 bg-white text-stone-700 shadow-sm transition hover:border-amber-300 hover:text-amber-700" aria-label="Notifikasi Booking Masuk">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/></svg>
                            <span id="headerPendingBadge" class="absolute -right-1.5 -top-1.5 inline-flex min-w-5 items-center justify-center rounded-full bg-red-600 px-1.5 py-0.5 text-[10px] font-extrabold text-white shadow {{ ($pendingBookingCount ?? 0) > 0 ? '' : 'hidden' }}">{{ $pendingBookingCount ?? 0 }}</span>
                        </button>

                        <div x-show="notifOpen" x-cloak x-transition class="absolute right-0 z-50 mt-2 w-80 overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-2xl sm:w-96">
                            <div class="flex items-center justify-between border-b border-stone-100 bg-kraton-50 px-4 py-3">
                                <div>
                                    <p class="text-xs font-extrabold uppercase tracking-wider text-stone-800">Notifikasi Booking</p>
                                    <p class="text-[11px] text-stone-500">Menunggu verifikasi admin</p>
                                </div>
                                <span id="dropdownPendingBadge" class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ ($pendingBookingCount ?? 0) > 0 ? 'bg-red-100 text-red-700' : 'bg-stone-100 text-stone-500' }}">
                                    {{ $pendingBookingCount ?? 0 }} perlu verifikasi
                                </span>
                            </div>

                            <div id="headerNotifList" class="max-h-80 divide-y divide-stone-100 overflow-y-auto">
                                @forelse($pendingBookings ?? [] as $pb)
                                    <a href="{{ route('bookings.show', $pb) }}" class="flex items-start justify-between gap-3 px-4 py-3 transition hover:bg-amber-50/50">
                                        <div class="min-w-0">
                                            <p class="truncate text-xs font-bold text-stone-900">{{ $pb->client_name }} <span class="font-mono text-[10px] font-semibold text-amber-700">· {{ $pb->code }}</span></p>
                                            <p class="mt-0.5 text-[11px] text-stone-500">@tgl($pb->event_date) {{ $pb->event_time ? '· '.$pb->event_time : '' }} · {{ $pb->payment_label }}</p>
                                            <p class="mt-0.5 text-[10px] text-stone-400">{{ $pb->created_at?->diffForHumans() }}</p>
                                        </div>
                                        <span class="shrink-0 rounded-lg bg-amber-100 px-2 py-1 text-[10px] font-bold text-amber-800">Verifikasi →</span>
                                    </a>
                                @empty
                                    <div class="px-4 py-6 text-center text-xs text-stone-400">Semua booking masuk sudah diverifikasi ✓</div>
                                @endforelse
                            </div>

                            <div class="border-t border-stone-100 bg-stone-50 px-4 py-2.5 text-center">
                                <a href="{{ route('bookings.index') }}" class="text-xs font-bold text-amber-700 hover:text-amber-800">Lihat Semua Booking Masuk →</a>
                            </div>
                        </div>
                    </div>
                @endif
                @yield('actions')
            </div>
        </header>

        <main class="relative z-10 flex-1 p-4 lg:p-8">
            @if(session('ok'))
                <div x-data="{s:true}" x-show="s" x-transition class="mb-5 flex items-center justify-between gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/90 px-4 py-3 text-sm font-medium text-emerald-800 shadow-sm">
                    <span class="flex items-center gap-2"><span class="flex h-5 w-5 items-center justify-center rounded-full bg-emerald-600 text-[11px] text-white">✓</span>{{ session('ok') }}</span>
                    <button @click="s=false" class="rounded-lg p-1 text-emerald-600 hover:bg-emerald-100">✕</button>
                </div>
            @endif
            @if($errors->any())
                <div class="mb-5 rounded-2xl border border-red-200 bg-red-50/90 px-4 py-3.5 text-sm text-red-700 shadow-sm">
                    <p class="mb-1 font-bold text-red-800">Terjadi kesalahan input:</p>
                    <ul class="list-disc space-y-0.5 pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
@if($u->canAccess('booking'))
    <div id="bookingLiveToast" class="fixed bottom-5 right-5 z-50 hidden max-w-sm rounded-2xl border border-amber-300 bg-kraton-950 p-4 text-white shadow-2xl">
        <div class="flex items-start gap-3">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-amber-500 text-sm text-stone-950">🔔</span>
            <div class="min-w-0 flex-1">
                <p class="text-xs font-extrabold uppercase tracking-wider text-amber-300">Booking Baru Masuk!</p>
                <p id="toastBookingInfo" class="mt-1 text-xs text-stone-200"></p>
                <div class="mt-2.5 flex items-center gap-2">
                    <a id="toastBookingLink" href="{{ route('bookings.index') }}" class="rounded-lg bg-amber-500 px-3 py-1 text-[11px] font-bold text-stone-950 hover:bg-amber-400">Verifikasi Sekarang →</a>
                    <button type="button" id="toastBookingClose" class="text-[11px] font-semibold text-stone-400 hover:text-white">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <script>
    (() => {
        const endpoint = @json(route('bookings.pending-notifications'));
        let lastTopId = {{ ($pendingBookings ?? collect())->first()?->id ?? 0 }};

        const toast = document.getElementById('bookingLiveToast');
        const toastInfo = document.getElementById('toastBookingInfo');
        const toastLink = document.getElementById('toastBookingLink');
        const toastClose = document.getElementById('toastBookingClose');
        if (toastClose && toast) {
            toastClose.addEventListener('click', () => toast.classList.add('hidden'));
        }

        function renderNotifications(data) {
            const count = Number(data.count || 0);
            const items = Array.isArray(data.items) ? data.items : [];

            const headerBadge = document.getElementById('headerPendingBadge');
            if (headerBadge) {
                headerBadge.textContent = count;
                headerBadge.classList.toggle('hidden', count <= 0);
            }

            const dropdownBadge = document.getElementById('dropdownPendingBadge');
            if (dropdownBadge) {
                dropdownBadge.textContent = count + ' perlu verifikasi';
                dropdownBadge.className = 'rounded-full px-2.5 py-0.5 text-[11px] font-bold ' + (count > 0 ? 'bg-red-100 text-red-700' : 'bg-stone-100 text-stone-500');
            }

            const sidebarBadge = document.getElementById('sidebarPendingBadge');
            if (sidebarBadge) {
                const active = sidebarBadge.dataset.active === '1';
                sidebarBadge.textContent = count;
                sidebarBadge.className = 'ml-auto inline-flex min-w-5 items-center justify-center rounded-full px-1.5 py-0.5 text-[10px] font-extrabold ' + (count > 0 ? (active ? 'bg-white text-amber-700' : 'bg-red-500 text-white') : 'hidden');
            }

            const list = document.getElementById('headerNotifList');
            if (list) {
                list.innerHTML = '';
                if (items.length === 0) {
                    const empty = document.createElement('div');
                    empty.className = 'px-4 py-6 text-center text-xs text-stone-400';
                    empty.textContent = 'Semua booking masuk sudah diverifikasi ✓';
                    list.appendChild(empty);
                } else {
                    items.forEach(item => {
                        const a = document.createElement('a');
                        a.href = item.url;
                        a.className = 'flex items-start justify-between gap-3 px-4 py-3 transition hover:bg-amber-50/50';

                        const left = document.createElement('div');
                        left.className = 'min-w-0';

                        const p1 = document.createElement('p');
                        p1.className = 'truncate text-xs font-bold text-stone-900';
                        p1.textContent = item.client_name + ' ';
                        const codeSpan = document.createElement('span');
                        codeSpan.className = 'font-mono text-[10px] font-semibold text-amber-700';
                        codeSpan.textContent = '· ' + item.code;
                        p1.appendChild(codeSpan);

                        const p2 = document.createElement('p');
                        p2.className = 'mt-0.5 text-[11px] text-stone-500';
                        p2.textContent = item.event_date + (item.event_time ? ' · ' + item.event_time : '') + ' · ' + item.payment_label;

                        const p3 = document.createElement('p');
                        p3.className = 'mt-0.5 text-[10px] text-stone-400';
                        p3.textContent = item.created_human || '';

                        left.append(p1, p2, p3);

                        const badge = document.createElement('span');
                        badge.className = 'shrink-0 rounded-lg bg-amber-100 px-2 py-1 text-[10px] font-bold text-amber-800';
                        badge.textContent = 'Verifikasi →';

                        a.append(left, badge);
                        list.appendChild(a);
                    });
                }
            }

            if (items.length > 0 && Number(items[0].id) > lastTopId) {
                lastTopId = Number(items[0].id);
                if (toast && toastInfo && toastLink) {
                    toastInfo.textContent = items[0].client_name + ' (' + items[0].code + ') · ' + items[0].event_date + ' — Menunggu verifikasi';
                    toastLink.href = items[0].url;
                    toast.classList.remove('hidden');
                }
            } else if (items.length === 0) {
                lastTopId = 0;
            }
        }

        setInterval(async () => {
            if (document.visibilityState !== 'visible') return;
            try {
                const res = await fetch(endpoint, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                if (!res.ok) return;
                const data = await res.json();
                renderNotifications(data);
            } catch (_) {
            }
        }, 15000);
    })();
    </script>
@endif
<script>
window.setNavTheme = function (theme) {
    var mode = (theme === 'dark' || theme === 'light') ? theme : 'light';
    document.documentElement.dataset.navTheme = mode;
    try {
        localStorage.setItem('cucuk_nav_theme', mode);
    } catch (_) {}
};
</script>
@stack('scripts')
@include('partials.pwa')
</body>
</html>
