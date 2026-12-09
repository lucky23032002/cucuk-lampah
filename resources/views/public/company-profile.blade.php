@php
    $seoTitle = 'Jasa Cucuk Lampah & Tari Adat Jawa · ' . $v->name . ($v->city ? ' · ' . $v->city : '');
    $seoCharacters = isset($costumes) && $costumes->isNotEmpty() ? $costumes->take(4)->pluck('name')->join(', ') : 'Gatotkaca, Anoman, Rama Sinta';
    $seoDesc = 'Layanan jasa Cucuk Lampah dan seni tari tradisional Jawa profesional oleh ' . $v->name
        . ($v->city ? ' (' . $v->city . ')' : '')
        . '. Melayani kirab pengantin, panggih adat, dan penyambutan tamu agung dengan tokoh ' . $seoCharacters . '.';
    $seoImage = $v?->photo_url ?: ($costumes->first()?->photo_url ?? null) ?: asset('images/logo-ij-art.png');
    $seoSchema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'PerformingGroup',
        'name' => $v->name,
        'description' => $seoDesc,
        'url' => route('home'),
        'image' => $seoImage,
        'logo' => $v?->photo_url ?: asset('images/logo-ij-art.png'),
        'telephone' => !empty($waNumber) ? '+' . $waNumber : null,
        'email' => $v->email ?: null,
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => $v->address ?: ($v->city ?: 'Ploso, Jombang'),
            'addressLocality' => $v->city ?: 'Ploso, Jombang',
            'addressCountry' => 'ID',
        ],
        'areaServed' => 'Jawa Timur, Indonesia',
    ]);
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDesc }}">
    <meta name="keywords" content="cucuk lampah, jasa cucuk lampah, tari adat jawa, kirab pengantin jawa, wayang orang, {{ $seoCharacters }}, {{ $v->city ?: 'jombang' }}, {{ $v->name }}">
    <meta name="robots" content="index, follow">
    <meta name="google-site-verification" content="AP-9I9yfK-Vwsb5pCHxAEYqEyzTk8rXMpDwJFpmVu6Y" />
    <link rel="canonical" href="{{ route('home') }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="{{ $v->name }}">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDesc }}">
    <meta property="og:url" content="{{ route('home') }}">
    <meta property="og:image" content="{{ $seoImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDesc }}">
    <meta name="twitter:image" content="{{ $seoImage }}">
    @include('partials.styles')
    <script type="application/ld+json">@json($seoSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)</script>
    <style>
        @keyframes spinSlow { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
        @keyframes spinReverse { from { transform: rotate(360deg); } to { transform: rotate(0deg); } }
        @keyframes goldShimmer { 0% { transform: translateX(-120%) skewX(-20deg); } 100% { transform: translateX(220%) skewX(-20deg); } }
        @keyframes heroFadeUp {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes goldTextFlow {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }
        .animate-spin-slow { animation: spinSlow 26s linear infinite; }
        .animate-spin-reverse { animation: spinReverse 38s linear infinite; }
        .animate-hero-up { animation: heroFadeUp 0.75s cubic-bezier(0.22, 1, 0.36, 1) both; }
        .animate-hero-delay-1 { animation-delay: 0.08s; }
        .animate-hero-delay-2 { animation-delay: 0.16s; }
        .animate-hero-delay-3 { animation-delay: 0.24s; }
        .text-gold-flow {
            background: linear-gradient(120deg, #ffffff 15%, #f6d58e 48%, #ffffff 82%);
            background-size: 200% auto;
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            animation: goldTextFlow 7s ease-in-out infinite;
        }
        .btn-shimmer { position: relative; overflow: hidden; }
        .btn-shimmer::after {
            content: ''; position: absolute; inset: 0 auto 0 0; width: 45%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.35), transparent);
            animation: goldShimmer 3.6s ease-in-out infinite;
        }
        @media (prefers-reduced-motion: reduce) {
            .animate-spin-slow, .animate-spin-reverse, .animate-hero-up, .text-gold-flow, .btn-shimmer::after {
                animation: none !important;
            }
        }
    </style>
</head>
<body class="relative bg-kraton-50 font-sans text-stone-800">
    <img src="{{ asset('images/logo-ij-art.png') }}" alt="" aria-hidden="true" class="pointer-events-none fixed left-1/2 top-1/2 z-0 h-72 w-72 -translate-x-1/2 -translate-y-1/2 select-none rounded-full object-contain opacity-[0.06] sm:h-[26rem] sm:w-[26rem]">
    {{-- Top Navigation --}}
    <nav x-data="{ mobileOpen: false, scrolled: false }" @scroll.window="scrolled = window.scrollY > 24" :class="scrolled ? 'border-amber-400/30 shadow-2xl shadow-black/50 py-2.5' : 'border-amber-500/15 py-3.5'" class="bg-batik-kraton sticky top-0 z-40 border-b text-white backdrop-blur-xl transition-all duration-300">
        <div class="pointer-events-none absolute inset-x-0 top-0 h-0.5 bg-gradient-to-r from-transparent via-amber-400/75 to-transparent"></div>
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
            {{-- Brand --}}
            <a href="{{ route('public.profile') }}" class="group flex shrink-0 items-center gap-3">
                <div class="relative shrink-0">
                    <div class="animate-spin-slow pointer-events-none absolute -inset-1 rounded-full border border-dashed border-amber-400/40 opacity-70 transition group-hover:opacity-100"></div>
                    <img src="{{ $v?->photo_url ?: asset('images/logo-ij-art.png') }}" class="relative h-10 w-10 rounded-full border border-amber-400/60 bg-kraton-950 object-cover shadow-md transition duration-300 group-hover:scale-105" alt="{{ $v->name }}">
                </div>
                <div class="min-w-0">
                    <span class="block whitespace-nowrap font-serif text-lg font-bold leading-none tracking-wide text-white transition group-hover:text-amber-200">{{ $v->name }}</span>
                    <span class="mt-0.5 flex items-center gap-1 whitespace-nowrap text-[10px] font-semibold uppercase tracking-[0.18em] text-amber-400/90">
                        <span class="text-amber-400">✦</span> {{ 'IJ Art Production' }}
                    </span>
                </div>
            </a>

            {{-- Center Floating Pill Nav (Desktop) --}}
            <div class="hidden items-center gap-0.5 rounded-full border border-white/10 bg-white/[0.05] p-1 backdrop-blur-md lg:flex xl:gap-1">
                <a href="#keunggulan" class="whitespace-nowrap rounded-full px-3 py-1.5 text-xs font-semibold text-stone-200 transition duration-200 hover:bg-white/10 hover:text-amber-300 xl:px-3.5">Keunggulan</a>
                <a href="#visi-misi" class="whitespace-nowrap rounded-full px-3 py-1.5 text-xs font-semibold text-stone-200 transition duration-200 hover:bg-white/10 hover:text-amber-300 xl:px-3.5">Visi &amp; Misi</a>
                <a href="#katalog" class="whitespace-nowrap rounded-full px-3 py-1.5 text-xs font-semibold text-stone-200 transition duration-200 hover:bg-white/10 hover:text-amber-300 xl:px-3.5">Galeri Kostum</a>
                <a href="#alur" class="whitespace-nowrap rounded-full px-3 py-1.5 text-xs font-semibold text-stone-200 transition duration-200 hover:bg-white/10 hover:text-amber-300 xl:px-3.5">Alur Booking</a>
                <a href="{{ route('booking.status') }}" class="whitespace-nowrap rounded-full px-3 py-1.5 text-xs font-semibold text-amber-200 transition duration-200 hover:bg-white/10 hover:text-amber-300 xl:px-3.5">Cek Booking</a>
                @if(!empty($waNumber))
                    <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-3 py-1.5 text-xs font-semibold text-emerald-300 transition duration-200 hover:bg-emerald-500/15 hover:text-emerald-200 xl:px-3.5">
                        <span class="relative flex h-2 w-2 shrink-0">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-400"></span>
                        </span>
                        WhatsApp
                    </a>
                @endif
            </div>

            {{-- Right Actions --}}
            <div class="flex shrink-0 items-center gap-2 sm:gap-2.5">
                @auth
                    <a href="{{ route('dashboard') }}" class="hidden items-center gap-1.5 whitespace-nowrap rounded-full border border-white/15 bg-white/5 px-3.5 py-1.5 text-xs font-semibold text-stone-200 transition hover:border-amber-400/40 hover:bg-white/10 hover:text-white sm:inline-flex">
                        Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="hidden items-center gap-1.5 whitespace-nowrap rounded-full border border-white/15 bg-white/5 px-3.5 py-1.5 text-xs font-semibold text-stone-300 transition hover:border-amber-400/40 hover:bg-white/10 hover:text-white lg:inline-flex">
                        <svg class="h-3.5 w-3.5 shrink-0 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                        Portal Tim
                    </a>
                @endauth
                <a href="{{ route('booking.create') }}" class="btn btn-gold btn-sm btn-shimmer whitespace-nowrap rounded-full px-3.5 py-2 text-xs font-bold shadow-lg shadow-amber-950/40 sm:px-5">
                    <span class="hidden sm:inline">Booking Sekarang</span>
                    <span class="sm:hidden">Booking</span>
                    <span>→</span>
                </a>
                <button type="button" @click="mobileOpen = !mobileOpen" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-white/15 bg-white/5 text-stone-200 transition hover:border-amber-400/40 hover:bg-white/15 lg:hidden" aria-label="Menu navigasi">
                    <svg x-show="!mobileOpen" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    <svg x-show="mobileOpen" x-cloak class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        {{-- Mobile Dropdown Drawer --}}
        <div x-show="mobileOpen" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-2" class="bg-batik-kraton border-t border-white/10 px-4 pb-4 pt-3 backdrop-blur-xl lg:hidden">
            <div class="grid gap-1.5 text-sm font-semibold">
                <a @click="mobileOpen = false" href="#keunggulan" class="rounded-xl px-3.5 py-2.5 text-stone-200 transition hover:bg-white/10 hover:text-amber-300">✦ Keunggulan Layanan</a>
                <a @click="mobileOpen = false" href="#visi-misi" class="rounded-xl px-3.5 py-2.5 text-stone-200 transition hover:bg-white/10 hover:text-amber-300">◈ Visi &amp; Misi</a>
                <a @click="mobileOpen = false" href="#katalog" class="rounded-xl px-3.5 py-2.5 text-stone-200 transition hover:bg-white/10 hover:text-amber-300">❖ Galeri Kostum &amp; Lakon</a>
                <a @click="mobileOpen = false" href="#alur" class="rounded-xl px-3.5 py-2.5 text-stone-200 transition hover:bg-white/10 hover:text-amber-300">→ Alur Pemesanan</a>
                <a href="{{ route('booking.status') }}" class="rounded-xl px-3.5 py-2.5 text-amber-200 transition hover:bg-white/10 hover:text-amber-300">🔎 Cek Status Booking</a>
                @if(!empty($waNumber))
                    <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener noreferrer" class="rounded-xl px-3.5 py-2.5 text-emerald-300 transition hover:bg-emerald-500/10">💬 Konsultasi WhatsApp</a>
                @endif
                @auth
                    <a href="{{ route('dashboard') }}" class="rounded-xl border border-white/10 bg-white/5 px-3.5 py-2.5 text-amber-200">Masuk ke Dashboard →</a>
                @else
                    <a href="{{ route('login') }}" class="rounded-xl border border-white/10 bg-white/5 px-3.5 py-2.5 text-stone-300">Portal Tim / Login</a>
                @endauth
            </div>
        </div>
    </nav>

    {{-- Hero Section --}}
    <header class="bg-batik-kraton relative overflow-hidden px-4 pb-20 pt-14 text-center text-white sm:px-6 sm:pb-28 sm:pt-20">
        {{-- Ambient Radial Glows --}}
        <div class="pointer-events-none absolute left-1/2 top-0 h-80 w-[36rem] -translate-x-1/2 rounded-full bg-amber-500/15 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 left-1/4 h-56 w-56 rounded-full bg-amber-600/10 blur-3xl"></div>

        {{-- Rotating Mandala Halo Backdrop --}}
        <div class="pointer-events-none absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2">
            <div class="animate-spin-slow h-72 w-72 rounded-full border border-dashed border-amber-400/15 sm:h-[28rem] sm:w-[28rem]"></div>
        </div>
        <div class="pointer-events-none absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2">
            <div class="animate-spin-reverse h-56 w-56 rounded-full border border-dotted border-amber-300/20 sm:h-[22rem] sm:w-[22rem]"></div>
        </div>
        <img src="{{ asset('images/logo-ij-art.png') }}" alt="" aria-hidden="true" class="pointer-events-none absolute left-1/2 top-1/2 h-64 w-64 -translate-x-1/2 -translate-y-1/2 select-none rounded-full object-contain opacity-[0.13] drop-shadow-[0_0_60px_rgba(223,177,83,0.3)] sm:h-[26rem] sm:w-[26rem]">

        <div class="relative z-10 mx-auto max-w-3xl">
            {{-- Floating Emblem Crest --}}
            <div class="animate-hero-up relative mx-auto mb-5 inline-flex items-center justify-center">
                <div class="animate-float-slow relative">
                    <div class="animate-spin-slow pointer-events-none absolute -inset-2.5 rounded-full border border-dashed border-amber-400/45"></div>
                    <div class="pointer-events-none absolute -inset-1.5 rounded-full bg-amber-400/20 blur-md"></div>
                    <img src="{{ $v?->photo_url ?: asset('images/logo-ij-art.png') }}" alt="{{ $v->name }}" class="relative h-16 w-16 rounded-full border-2 border-amber-300/80 bg-kraton-950 object-cover shadow-2xl sm:h-20 sm:w-20">
                </div>
            </div>

            <div class="animate-hero-up animate-hero-delay-1 mb-4 flex justify-center">
                <span class="inline-flex items-center gap-2 rounded-full border border-amber-400/35 bg-amber-500/10 px-4 py-1.5 text-[10px] font-bold uppercase tracking-[0.24em] text-amber-300 backdrop-blur-sm sm:text-[11px]">
                    <span>✦</span>
                    <span>Seni Tari &amp; Kirab Adat Jawa</span>
                    <span>✦</span>
                </span>
            </div>

            <h1 class="animate-hero-up animate-hero-delay-2 text-gold-flow font-serif text-4xl font-bold tracking-tight sm:text-6xl lg:text-7xl">
                {{ $v->name }}
            </h1>

            <div class="animate-hero-up animate-hero-delay-2 mx-auto mt-4 flex max-w-xs items-center gap-3 text-amber-400/65">
                <span class="h-px flex-1 bg-gradient-to-r from-transparent to-amber-400/70"></span>
                <span class="text-xs">❖</span>
                <span class="h-px flex-1 bg-gradient-to-l from-transparent to-amber-400/70"></span>
            </div>

            <p class="animate-hero-up animate-hero-delay-3 mx-auto mt-3 max-w-xl text-sm font-medium leading-relaxed text-stone-200 sm:text-lg">
                {{ $v->tagline ?: 'IJ Art Production' }}
            </p>
            @if($v->city)
                <p class="animate-hero-up animate-hero-delay-3 mt-1.5 text-[11px] font-semibold uppercase tracking-[0.22em] text-amber-300/75">
                    Berbasis di {{ $v->city }}
                </p>
            @endif

            <div class="animate-hero-up animate-hero-delay-3 mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                <a href="{{ route('booking.create') }}" class="btn btn-gold btn-shimmer w-full rounded-full px-7 py-3.5 text-sm font-bold shadow-xl shadow-amber-950/50 sm:w-auto">
                    Booking Jadwal Sekarang →
                </a>
                <a href="#visi-misi" class="inline-flex w-full items-center justify-center gap-2 rounded-full border border-white/20 bg-white/5 px-6 py-3.5 text-sm font-semibold text-white backdrop-blur-sm transition duration-200 hover:-translate-y-0.5 hover:border-amber-400/40 hover:bg-white/10 sm:w-auto">
                    Lihat Visi &amp; Misi ↓
                </a>
            </div>
        </div>
    </header>

    {{-- Value Propositions --}}
    <section id="keunggulan" class="relative z-10 mx-auto -mt-8 max-w-5xl scroll-mt-24 px-4 sm:px-6">
        <div class="grid gap-4 sm:grid-cols-3">
            @foreach([
                ['✦', 'Prosesi Terarah & Sakral', 'Mengiringi kirab pengantin atau tamu agung dengan tata gerak klasik yang khidmat dan berwibawa.'],
                ['◈', 'Busana & Tata Rias Autentik', 'Kostum tradisi pilihan, properti lengkap, serta penampilan prima sesuai karakter lakon acara.'],
                ['❖', 'Koordinasi Tim Profesional', 'Sinergi rapi bersama WO, MC, dan tim dokumentasi agar momen puncak berjalan tepat waktu.'],
            ] as [$sym, $title, $desc])
                <div class="card border-stone-200/90 bg-white/95 p-5 backdrop-blur-sm">
                    <div class="mb-2.5 flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-base font-bold text-amber-700 ring-1 ring-amber-200/70">{{ $sym }}</div>
                    <h3 class="text-sm font-extrabold text-stone-900">{{ $title }}</h3>
                    <p class="mt-1 text-xs leading-relaxed text-stone-500">{{ $desc }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Main Visi & Misi Section --}}
    <main class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20">
        <section id="visi-misi" class="scroll-mt-24">
            <div class="mb-12 text-center">
                <p class="text-xs font-bold uppercase tracking-[0.25em] text-amber-700">✦ Jati Diri &amp; Komitmen ✦</p>
                <h2 class="mt-2 font-serif text-4xl font-bold text-stone-900 sm:text-5xl">Visi &amp; Misi</h2>
                <div class="mx-auto mt-3.5 flex max-w-[14rem] items-center gap-3 text-amber-500/70">
                    <span class="h-px flex-1 bg-gradient-to-r from-transparent to-amber-500/60"></span>
                    <span class="text-xs">❖</span>
                    <span class="h-px flex-1 bg-gradient-to-l from-transparent to-amber-500/60"></span>
                </div>
                <p class="mx-auto mt-3 max-w-xl text-sm leading-relaxed text-stone-500">
                    Dedikasi {{ $v->name }} dalam menjaga keluhuran tradisi Jawa serta menghadirkan prosesi kirab yang sakral, anggun, dan berkesan.
                </p>
            </div>

            <div class="grid items-stretch gap-6 lg:grid-cols-12">
                {{-- Visi Utama Card (Dark Kraton Editorial) --}}
                <article class="bg-batik-kraton relative flex flex-col justify-between overflow-hidden rounded-3xl border border-amber-500/40 p-8 text-white shadow-2xl shadow-amber-950/20 sm:p-10 lg:col-span-5">
                    <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-amber-500/20 blur-3xl"></div>
                    <div class="pointer-events-none absolute -bottom-20 -left-16 h-56 w-56 rounded-full bg-amber-600/15 blur-3xl"></div>

                    <div class="relative z-10">
                        <div class="inline-flex items-center gap-2 rounded-full border border-amber-400/35 bg-amber-500/10 px-3.5 py-1 text-[11px] font-bold uppercase tracking-[0.22em] text-amber-300">
                            <span>✦</span>
                            <span>Visi Utama</span>
                        </div>

                        <div class="mt-6 font-serif text-6xl font-bold leading-none text-amber-400/25 select-none">“</div>

                        <h3 class="-mt-4 font-serif text-2xl font-bold leading-snug tracking-tight text-white sm:text-3xl">
                            Menjadi pelopor seni tari tradisi dan cucuk lampah yang memadukan <span class="italic text-amber-300">keluhuran budaya Jawa</span> dengan tata kelola pertunjukan profesional.
                        </h3>

                        <p class="mt-5 text-sm leading-relaxed text-stone-300/90">
                            Menghadirkan kehormatan, kesakralan, dan pesona seni klasik di setiap momen berharga—mulai dari prosesi kirab pengantin hingga penyambutan tamu kehormatan.
                        </p>
                    </div>

                    <div class="relative z-10 mt-8 flex items-center justify-between border-t border-white/10 pt-5 text-xs">
                        <div>
                            <p class="font-serif text-base font-bold text-amber-200">{{ $v->name }}</p>
                            <p class="text-[11px] uppercase tracking-widest text-stone-400">IJ Art · {{ $v->city ?: 'Ploso, Jombang' }}</p>
                        </div>
                        <span class="rounded-full border border-amber-400/30 bg-amber-500/10 px-3 py-1 text-[11px] font-semibold text-amber-300">
                            Warisan &amp; Prestise
                        </span>
                    </div>
                </article>

                {{-- 4 Pilar Misi --}}
                <div class="flex flex-col justify-between gap-4 lg:col-span-7">
                    <div class="grid flex-1 gap-4 sm:grid-cols-2">
                        @foreach([
                            [
                                '01',
                                'Pelestarian Seni Tari Tradisi',
                                'Menghadirkan keindahan seni tari tradisional melalui gerakan yang harmonis, iringan musik yang khas, serta nuansa budaya Jawa dalam setiap prosesi adat.',
                                'M12 3v18m0-18c-2.5 3-6 4.5-9 5 1 4.5 3.5 8 9 10m0-15c2.5 3 6 4.5 9 5-1 4.5-3.5 8-9 10',
                            ],
                            [
                                '02',
                                'Busana & Tata Rias Autentik',
                                'Menyajikan kostum tokoh pewayangan dan properti panggung yang terawat, detail, dan memukau sesuai karakter tokoh acara.',
                                'M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z',
                            ],
                            [
                                '03',
                                'Sinergi Tim Profesional',
                                'Berkoordinasi rapi bersama keluarga, Wedding Organizer, MC, tim dokumentasi, serta semua vendor agar puncak prosesi berjalan tepat waktu.',
                                'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z',
                            ],
                            [
                                '04',
                                'Layanan Modern & Transparan',
                                'Menghadirkan kemudahan konsultasi, penjadwalan digital, dan pelayanan ramah agar seni tradisi dekat dengan generasi kini.',
                                'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5',
                            ],
                        ] as [$misiNum, $misiTitle, $misiDesc, $misiIcon])
                            <article class="group relative flex flex-col justify-between overflow-hidden rounded-2xl border border-stone-200/90 bg-white p-6 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:border-amber-400/70 hover:shadow-xl hover:shadow-amber-950/10">
                                <span class="pointer-events-none absolute right-4 top-3 font-serif text-4xl font-bold text-stone-100 transition-colors duration-300 group-hover:text-amber-100">{{ $misiNum }}</span>
                                <div>
                                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-amber-50 to-amber-100/80 text-amber-700 ring-1 ring-amber-200/80 transition duration-300 group-hover:scale-105 group-hover:from-amber-500 group-hover:to-amber-600 group-hover:text-white group-hover:ring-amber-500">
                                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $misiIcon }}"/>
                                        </svg>
                                    </div>
                                    <h3 class="mt-4 font-serif text-xl font-bold text-stone-900">{{ $misiTitle }}</h3>
                                    <p class="mt-1.5 text-xs leading-relaxed text-stone-500">{{ $misiDesc }}</p>
                                </div>
                                <div class="mt-4 h-0.5 w-10 rounded-full bg-amber-200 transition-all duration-300 group-hover:w-16 group-hover:bg-amber-500"></div>
                            </article>
                        @endforeach
                    </div>

                    {{-- Callout Banner --}}
                    <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-amber-200/80 bg-gradient-to-r from-amber-50 via-kraton-50 to-white px-6 py-4 shadow-sm">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-amber-800">Siap Merancang Prosesi Anda?</p>
                            <p class="mt-0.5 text-xs text-stone-600">Konsultasikan konsep lakon, formasi penari, dan jadwal acara bersama tim kami.</p>
                        </div>
                        <a href="{{ route('booking.create') }}" class="btn btn-gold btn-sm rounded-full px-5 py-2.5 text-xs font-bold shadow-md">
                            Booking Sekarang →
                        </a>
                    </div>
                </div>
            </div>
        </section>

        {{-- Katalog Tokoh / Lakon & Galeri Kostum --}}
        <section id="katalog" class="mt-20 scroll-mt-24 border-t border-stone-200 pt-16">
            <div class="mb-10 text-center">
                <p class="text-xs font-bold uppercase tracking-[0.25em] text-amber-700">Galeri &amp; Karakter</p>
                <h2 class="mt-2 font-serif text-4xl font-bold text-stone-900 sm:text-5xl">Katalog Tokoh, Lakon &amp; Kostum</h2>
                <p class="mx-auto mt-2.5 max-w-xl text-sm text-stone-500">Pilihan tokoh pewayangan, lakon tari, dan busana adat autentik untuk memeriahkan prosesi acara Anda.</p>
            </div>

            @if(isset($costumes) && $costumes->isNotEmpty())
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($costumes as $c)
                        <article class="card group flex flex-col overflow-hidden transition duration-200 hover:-translate-y-1 hover:shadow-xl">
                            <div class="relative aspect-[4/3] overflow-hidden bg-kraton-950">
                                @if($c->photo_url)
                                    <img src="{{ $c->photo_url }}" alt="{{ $c->name }}" class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                                @else
                                    <div class="bg-batik-kraton flex h-full w-full items-center justify-center text-amber-300/60">
                                        <span class="font-serif text-4xl">✦</span>
                                    </div>
                                @endif
                                <span class="badge absolute left-3 top-3 bg-kraton-950/85 text-amber-300 backdrop-blur-sm">{{ $c->category_label }}</span>
                            </div>
                            <div class="flex flex-1 flex-col p-6">
                                <h3 class="font-serif text-2xl font-bold text-stone-900">{{ $c->name }}</h3>
                                @if($c->description)<p class="mt-1.5 flex-1 text-xs leading-relaxed text-stone-500">{{ $c->description }}</p>@else<div class="flex-1"></div>@endif
                                <a href="{{ route('booking.create', ['lakon' => $c->name]) }}" class="btn btn-ghost btn-sm mt-5 w-full">Booking dengan Tokoh Ini →</a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="rounded-3xl border border-dashed border-stone-300 bg-white/80 p-10 text-center text-sm text-stone-500">
                    Galeri foto tokoh, lakon, dan kostum dapat ditambahkan dari menu admin <b>Company Profile / Price List → Katalog Tokoh &amp; Kostum</b>.
                </div>
            @endif
        </section>

        {{-- Booking Flow --}}
        <section id="alur" class="mt-16 rounded-3xl border border-stone-200 bg-white p-6 shadow-sm sm:p-10">
            <div class="grid items-center gap-8 lg:grid-cols-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-700">Proses Mudah</p>
                    <h3 class="mt-1 font-serif text-3xl font-bold text-stone-900">Alur Pemesanan</h3>
                    <p class="mt-2 text-xs leading-relaxed text-stone-500">Pengajuan jadwal hanya butuh beberapa menit melalui formulir online.</p>
                </div>
                @foreach([
                    ['01', 'Pilih Paket & Tanggal', 'Tentukan jumlah penari, tanggal acara, serta tokoh/lakon yang diinginkan.'],
                    ['02', 'Kirim Form Booking', 'Isi kontak WhatsApp aktif agar tim kami dapat langsung memproses jadwal Anda.'],
                    ['03', 'Konfirmasi & DP', 'Tim kami memverifikasi ketersediaan dan mengunci jadwal acara Anda.'],
                ] as [$num, $stepTitle, $stepDesc])
                    <div class="rounded-2xl bg-kraton-50 p-5">
                        <span class="font-serif text-2xl font-bold text-amber-600">{{ $num }}</span>
                        <h4 class="mt-2 text-sm font-extrabold text-stone-900">{{ $stepTitle }}</h4>
                        <p class="mt-1 text-xs leading-relaxed text-stone-500">{{ $stepDesc }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        @if(isset($testimonials) && $testimonials->isNotEmpty())
            <section id="testimoni" class="mt-16">
                <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-700">Kepercayaan Client</p>
                        <h2 class="mt-1 font-serif text-3xl font-bold text-stone-900 sm:text-4xl">Testimoni &amp; Ulasan</h2>
                    </div>
                    <a href="{{ route('booking.status') }}" class="btn btn-ghost btn-sm">Cek Booking &amp; Tulis Ulasan →</a>
                </div>
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($testimonials as $t)
                        <article class="card flex flex-col justify-between p-6">
                            <div>
                                <p class="text-base text-amber-500">{{ str_repeat('★', $t->rating) }}{{ str_repeat('☆', max(0, 5 - $t->rating)) }}</p>
                                <p class="mt-3 text-sm italic leading-relaxed text-stone-600">“{{ $t->message }}”</p>
                            </div>
                            <div class="mt-5 border-t border-stone-100 pt-3">
                                <p class="text-sm font-extrabold text-stone-900">{{ $t->client_name }}</p>
                                <p class="text-[11px] text-stone-400">
                                    {{ $t->event_type ?: 'Pertunjukan Cucuk Lampah' }}@if($t->event_date) · @tgl($t->event_date)@endif
                                </p>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </main>

    <footer class="bg-batik-kraton relative mt-10 border-t border-amber-400/25 text-stone-300">
        <div class="pointer-events-none absolute inset-x-0 top-0 h-0.5 bg-gradient-to-r from-transparent via-amber-400/70 to-transparent"></div>
        <div class="mx-auto max-w-6xl px-4 py-7 sm:px-6">
            <div class="flex flex-col items-center justify-between gap-5 text-center sm:flex-row sm:text-left">
                <a href="{{ route('public.profile') }}" class="group flex items-center gap-3">
                    <div class="relative shrink-0">
                        <div class="animate-spin-slow pointer-events-none absolute -inset-1 rounded-full border border-dashed border-amber-400/40"></div>
                        <img src="{{ $v?->photo_url ?: asset('images/logo-ij-art.png') }}" alt="{{ $v->name }}" class="relative h-9 w-9 rounded-full border border-amber-400/60 bg-kraton-900 object-cover transition group-hover:scale-105">
                    </div>
                    <div>
                        <p class="font-serif text-lg font-bold leading-none text-white">{{ $v->name }}</p>
                        <p class="mt-0.5 text-[11px] text-stone-400">{{ $v->address ?: ($v->city ?: 'IJ Art Production') }}</p>
                    </div>
                </a>

                <div class="flex flex-wrap items-center justify-center gap-3 text-xs">
                    <a href="{{ route('booking.create') }}" class="font-semibold text-amber-300 transition hover:text-amber-200">Form Booking</a>
                    <span class="text-white/20">·</span>
                    <a href="{{ route('booking.status') }}" class="font-semibold text-stone-200 transition hover:text-amber-300">Cek Status Booking</a>
                    @if(!empty($waNumber))
                        <span class="text-white/20">·</span>
                        <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 font-semibold text-emerald-300 transition hover:text-emerald-200">
                            <span class="relative flex h-2 w-2">
                                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                                <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-400"></span>
                            </span>
                            WhatsApp{{ $waDisplay ? ' · ' . $waDisplay : '' }}
                        </a>
                    @endif
                    <span class="text-white/20">·</span>
                    @auth
                        <a href="{{ route('dashboard') }}" class="text-stone-300 transition hover:text-white">Dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="text-stone-400 transition hover:text-white">Portal Tim</a>
                    @endauth
                    <button type="button" onclick="window.scrollTo({ top: 0, behavior: 'smooth' })" title="Ke atas" aria-label="Kembali ke atas" class="inline-flex h-7 w-7 items-center justify-center rounded-full border border-white/15 bg-white/5 text-stone-300 transition hover:-translate-y-0.5 hover:border-amber-400/50 hover:text-amber-300">↑</button>
                </div>
            </div>

            <div class="mt-5 border-t border-white/10 pt-4 text-center text-[11px] text-stone-400 sm:text-left">
                © {{ date('Y') }} {{ $v->name }}. Seluruh hak cipta dilindungi.
            </div>
        </div>
    </footer>
@include('partials.pwa', ['silentInstall' => true])
</body>
</html>
