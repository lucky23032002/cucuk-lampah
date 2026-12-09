<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Masuk · {{ $vendor->name ?? 'Cucuk Lampah' }}</title>
    @include('partials.styles')
</head>
<body class="min-h-screen bg-kraton-50 font-sans text-stone-800 antialiased">
<div class="grid min-h-screen lg:grid-cols-12">
    {{-- Left Editorial Showcase (Desktop) --}}
    <aside class="relative hidden flex-col justify-between overflow-hidden bg-kraton-950 bg-kawung p-10 text-white lg:col-span-7 lg:flex xl:p-14">
        {{-- Ambient Golden Glows --}}
        <div class="pointer-events-none absolute -left-24 -top-24 h-96 w-96 rounded-full bg-amber-500/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-32 right-0 h-[28rem] w-[28rem] rounded-full bg-amber-600/15 blur-3xl"></div>

        {{-- Decorative Logo Overlay Watermark --}}
        <img src="{{ asset('images/logo-ij-art.png') }}" alt="" aria-hidden="true" class="pointer-events-none absolute left-1/2 top-1/2 h-[28rem] w-[28rem] -translate-x-1/2 -translate-y-1/2 select-none rounded-full object-contain opacity-[0.14] drop-shadow-[0_0_50px_rgba(223,177,83,0.25)]">

        {{-- Brand Header --}}
        <div class="relative z-10 flex items-center justify-between">
            <a href="{{ route('public.profile') }}" class="group flex items-center gap-3.5">
                <img src="{{ $vendor?->photo_url ?: asset('images/logo-ij-art.png') }}" class="h-14 w-14 rounded-full border border-amber-400/50 bg-kraton-950 object-cover shadow-lg shadow-black/50 transition group-hover:scale-105" alt="{{ $vendor->name ?? 'Cucuk Lampah' }}">
                <div>
                    <p class="font-serif text-xl font-bold tracking-wide text-white">{{ $vendor->name ?? 'Cucuk Lampah' }}</p>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.25em] text-amber-400/90">IJ Art Production</p>
                </div>
            </a>
            <a href="{{ route('public.profile') }}" class="rounded-full border border-white/15 bg-white/5 px-4 py-1.5 text-xs font-semibold text-stone-200 backdrop-blur-sm transition hover:border-amber-400/40 hover:bg-white/10 hover:text-amber-300">
                Company Profile ↗
            </a>
        </div>

        {{-- Editorial Copy --}}
        <div class="relative z-10 my-auto max-w-xl py-10">
            <div class="mb-5 inline-flex items-center gap-2 rounded-full border border-amber-400/25 bg-amber-500/10 px-3.5 py-1 text-[11px] font-bold uppercase tracking-[0.22em] text-amber-300">
                <span>✦</span>
                <span>Sistem Manajemen Terpadu</span>
            </div>
            <h1 class="font-serif text-5xl font-bold leading-[1.1] tracking-tight text-white xl:text-6xl">
                Harmoni Tradisi dalam <span class="italic text-amber-300">Setiap Prosesi</span> Acara.
            </h1>
            <p class="mt-5 max-w-lg text-sm leading-relaxed text-stone-300/90">
                Kelola reservasi client, kalender pertunjukan, invoice &amp; pembayaran DP/pelunasan, kuitansi resmi, hingga penugasan tim penari dan konten dalam satu dasbor elegan.
            </p>

            {{-- Highlights --}}
            <div class="mt-9 grid grid-cols-3 gap-3.5">
                @foreach([
                    ['Jadwal & Kalender', 'Pantau status booking DP dan Lunas secara visual.'],
                    ['Keuangan Akurat', 'Otomatisasi omset, piutang, dan kuitansi lunas.'],
                    ['Koordinasi Tim', 'Atur penari, dokumentasi, dan partner dengan rapi.'],
                ] as [$featTitle, $featDesc])
                    <div class="rounded-2xl border border-white/10 bg-white/[0.04] p-4 backdrop-blur-sm">
                        <p class="text-xs font-bold text-amber-300">{{ $featTitle }}</p>
                        <p class="mt-1.5 text-[11px] leading-relaxed text-stone-400">{{ $featDesc }}</p>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Footer Meta --}}
        <div class="relative z-10 flex items-center justify-between border-t border-white/10 pt-5 text-xs text-stone-400">
            <span>IJ Art Production</span>
            <span>© {{ date('Y') }} {{ $vendor->name ?? 'Cucuk Lampah' }}</span>
        </div>
    </aside>

    {{-- Right Login Panel --}}
    <main class="relative flex flex-col justify-between bg-kraton-50 px-5 py-8 sm:px-10 lg:col-span-5 lg:px-12 xl:px-16">
        {{-- Mobile Brand Bar --}}
        <div class="flex items-center justify-between lg:hidden">
            <a href="{{ route('public.profile') }}" class="flex items-center gap-2.5">
                <img src="{{ $vendor?->photo_url ?: asset('images/logo-ij-art.png') }}" class="h-11 w-11 rounded-full border border-amber-500/50 bg-kraton-950 object-cover shadow" alt="{{ $vendor->name ?? 'Cucuk Lampah' }}">
                <div>
                    <p class="font-serif text-lg font-bold leading-none text-stone-900">{{ $vendor->name ?? 'Cucuk Lampah' }}</p>
                    <p class="text-[10px] font-bold uppercase tracking-widest text-amber-700">Portal Internal</p>
                </div>
            </a>
            <a href="{{ route('public.profile') }}" class="text-xs font-semibold text-amber-700 hover:underline">Company Profile ↗</a>
        </div>

        {{-- Centered Form Card --}}
        <div class="mx-auto my-auto w-full max-w-md py-8">
            <div class="mb-7">
                <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-amber-700">Akses Sistem</p>
                <h2 class="mt-1.5 font-serif text-4xl font-bold tracking-tight text-stone-900">Selamat Datang</h2>
                <p class="mt-1.5 text-sm text-stone-500">Masuk menggunakan akun admin atau anggota tim Anda.</p>
            </div>

            @if($errors->any())
                <div class="mb-5 flex items-start gap-2.5 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-700 shadow-sm">
                    <span class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-red-600 text-[10px] font-bold text-white">!</span>
                    <div>@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" x-data="{ showPwd: false, loading: false }" @submit="loading = true" class="rounded-3xl border border-stone-200/90 bg-white p-6 shadow-[0_12px_40px_-12px_rgba(27,21,18,0.12)] sm:p-8">
                @csrf
                <div class="space-y-5">
                    <div>
                        <label class="label" for="email">Email <span class="text-red-500">*</span></label>
                        <div class="relative mt-1.5">
                            <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-stone-400">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            </span>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="nama@cucuklampah.test" class="input mt-0 pl-10">
                        </div>
                        @error('email')<p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="label" for="password">Password <span class="text-red-500">*</span></label>
                        <div class="relative mt-1.5">
                            <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-stone-400">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                            </span>
                            <input id="password" :type="showPwd ? 'text' : 'password'" name="password" required autocomplete="current-password" placeholder="Masukkan password" class="input mt-0 pl-10 pr-11">
                            <button type="button" @click="showPwd = !showPwd" class="absolute inset-y-0 right-2 flex items-center rounded-lg px-2 text-stone-400 transition hover:text-stone-700" aria-label="Tampilkan password">
                                <svg x-show="!showPwd" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <svg x-show="showPwd" x-cloak class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between">
                        <label class="flex cursor-pointer items-center gap-2 text-xs font-medium text-stone-600">
                            <input type="checkbox" name="remember" class="h-4 w-4 rounded border-stone-300 text-amber-600 focus:ring-amber-500">
                            Ingat saya di perangkat ini
                        </label>
                    </div>

                    <button type="submit" :disabled="loading" class="btn btn-gold w-full rounded-xl py-3.5 text-sm font-bold shadow-lg shadow-amber-600/25">
                        <span x-show="!loading">Masuk ke Dashboard →</span>
                        <span x-show="loading" x-cloak>Memproses...</span>
                    </button>
                </div>
            </form>

            <div class="mt-6 flex flex-wrap items-center justify-center gap-3 text-xs text-stone-500">
                <a href="{{ route('public.profile') }}" class="font-semibold text-stone-600 transition hover:text-amber-700">Lihat Company Profile</a>
                <span class="text-stone-300">·</span>
                <a href="{{ route('booking.create') }}" class="font-semibold text-amber-700 transition hover:text-amber-800">Buat Booking Client →</a>
            </div>
        </div>

        <p class="text-center text-[11px] text-stone-400 lg:text-left">
            Khusus akses internal {{ $vendor->name ?? 'Cucuk Lampah' }}.
        </p>
    </main>
</div>
@include('partials.pwa')
</body>
</html>
