<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ $vendor->name ?? 'Cucuk Lampah' }}</title>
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
        ['Kuitansi', 'receipts.index', 'receipt', 'receipt', 'receipts*'],
        ['Editor Konten', 'editor.index', 'editor', 'spark', 'editor*'],
        ['Price List', 'packages.index', 'package', 'tag', 'packages*'],
        ['Partner', 'partners.index', 'partner', 'handshake', 'partners*'],
        ['Anggota Tim', 'freelance.index', 'freelance', 'users', 'freelance*'],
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
        'chart' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 19h16M7 15V9m5 6V5m5 10v-4"/>',
        'cog' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 15a3 3 0 100-6 3 3 0 000 6zm7.4-1.5a1.6 1.6 0 00.3 1.8l.1.1a2 2 0 11-2.8 2.8l-.1-.1a1.6 1.6 0 00-1.8-.3 1.6 1.6 0 00-1 1.5V20a2 2 0 11-4 0v-.2a1.6 1.6 0 00-1-1.5 1.6 1.6 0 00-1.8.3l-.1.1a2 2 0 11-2.8-2.8l.1-.1a1.6 1.6 0 00.3-1.8 1.6 1.6 0 00-1.5-1H4a2 2 0 110-4h.2a1.6 1.6 0 001.5-1 1.6 1.6 0 00-.3-1.8l-.1-.1a2 2 0 112.8-2.8l.1.1a1.6 1.6 0 001.8.3h.1a1.6 1.6 0 001-1.5V4a2 2 0 114 0v.2a1.6 1.6 0 001 1.5 1.6 1.6 0 001.8-.3l.1-.1a2 2 0 112.8 2.8l-.1.1a1.6 1.6 0 00-.3 1.8v.1a1.6 1.6 0 001.5 1H20a2 2 0 110 4h-.2a1.6 1.6 0 00-1.5 1z"/>',
    ];
@endphp
<body class="bg-kraton-50 font-sans text-stone-800 antialiased" x-data="{ open: false }">
<div class="flex min-h-screen">
    <div x-show="open" x-cloak @click="open=false" class="fixed inset-0 z-30 bg-black/60 backdrop-blur-sm lg:hidden"></div>
    <aside :class="open ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-40 flex w-64 shrink-0 flex-col bg-kraton-950 bg-kawung text-stone-300 shadow-2xl transition-transform duration-200 lg:static lg:translate-x-0">
        <div class="flex items-center gap-3.5 border-b border-white/10 px-5 py-5">
            <img src="{{ $vendor?->photo_url ?: asset('images/logo-ij-art.png') }}" class="h-12 w-12 rounded-full border border-amber-400/50 bg-kraton-950 object-cover shadow-md" alt="{{ $vendor->name ?? 'Cucuk Lampah' }}">
            <div class="min-w-0">
                <p class="truncate font-serif text-lg font-bold tracking-wide text-white">{{ $vendor->name ?? 'Cucuk Lampah' }}</p>
                <p class="truncate text-[11px] font-medium uppercase tracking-widest text-amber-400/80">IJ Art · Studio</p>
            </div>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
            @foreach($nav as [$label, $route, $mod, $iconKey, $pattern])
                @if(!$mod || $u->canAccess($mod) || ($mod === 'invoice' && $u->canAccess('invoice_read')) || ($mod === 'payment' && $u->canAccess('payment_read')) || ($mod === 'receipt' && $u->canAccess('receipt_read')))
                    @php $active = request()->routeIs($pattern); @endphp
                    <a href="{{ route($route) }}" class="group flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium transition-all {{ $active ? 'bg-gradient-to-r from-amber-600 to-amber-500 text-white shadow-md shadow-amber-950/40' : 'text-stone-300 hover:bg-white/[0.07] hover:text-white' }}">
                        <svg class="h-4 w-4 shrink-0 {{ $active ? 'text-white' : 'text-stone-400 group-hover:text-amber-300' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">{!! $icons[$iconKey] !!}</svg>
                        <span class="truncate">{{ $label }}</span>
                    </a>
                @endif
            @endforeach

            <div class="my-3 border-t border-white/10 pt-3">
                <a href="{{ route('public.pricelist') }}" target="_blank" class="group flex items-center justify-between rounded-xl border border-amber-500/25 bg-amber-500/10 px-3.5 py-2.5 text-xs font-semibold text-amber-200 transition hover:border-amber-400/50 hover:bg-amber-500/20">
                    <span class="flex items-center gap-2.5">
                        <svg class="h-4 w-4 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                        Price List Publik
                    </span>
                    <span class="text-amber-400">↗</span>
                </a>
            </div>
        </nav>

        <div class="border-t border-white/10 bg-black/20 p-4">
            <div class="mb-3 flex items-center gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-500/20 text-xs font-bold text-amber-300 ring-1 ring-amber-400/30">
                    {{ strtoupper(substr($u->name, 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-white">{{ $u->name }}</p>
                    <p class="truncate text-[11px] text-stone-400">{{ $u->role_label }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="flex w-full items-center justify-center gap-2 rounded-xl border border-white/10 bg-white/5 px-3 py-2 text-xs font-semibold text-stone-300 transition hover:bg-white/15 hover:text-white">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/></svg>
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    <div class="relative flex min-w-0 flex-1 flex-col overflow-x-hidden">
        <img src="{{ asset('images/logo-ij-art.png') }}" alt="" aria-hidden="true" class="pointer-events-none fixed bottom-6 right-6 z-0 h-56 w-56 select-none rounded-full object-contain opacity-[0.06] sm:h-72 sm:w-72">
        <header class="sticky top-0 z-20 flex items-center gap-3 border-b border-stone-200/80 bg-kraton-50/85 px-4 py-3.5 backdrop-blur-md lg:px-8">
            <button @click="open=true" class="rounded-xl border border-stone-200 bg-white p-2 text-stone-700 shadow-sm lg:hidden" aria-label="Menu">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <div class="min-w-0">
                <h1 class="truncate text-lg font-extrabold tracking-tight text-stone-900 sm:text-xl">@yield('title', 'Dashboard')</h1>
            </div>
            <div class="ml-auto flex items-center gap-2">@yield('actions')</div>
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
@stack('scripts')
</body>
</html>
