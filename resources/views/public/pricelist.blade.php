<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Price List · {{ $v->name }}</title>
    @include('partials.styles')
</head>
<body class="relative bg-kraton-50 font-sans text-stone-800">
    <img src="{{ asset('images/logo-ij-art.png') }}" alt="" aria-hidden="true" class="pointer-events-none fixed bottom-6 right-6 z-0 h-56 w-56 select-none rounded-full object-contain opacity-[0.06] sm:h-72 sm:w-72">
    {{-- Top Navigation --}}
    <nav x-data="{ mobileOpen: false, scrolled: false }" @scroll.window="scrolled = window.scrollY > 24" :class="scrolled ? 'bg-kraton-950/95 border-amber-400/20 shadow-2xl shadow-black/40 py-2.5' : 'bg-kraton-950/85 border-white/10 py-3.5'" class="sticky top-0 z-40 border-b text-white backdrop-blur-xl transition-all duration-300">
        <div class="pointer-events-none absolute inset-x-0 top-0 h-0.5 bg-gradient-to-r from-transparent via-amber-400/70 to-transparent"></div>
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
            {{-- Brand --}}
            <a href="{{ route('public.pricelist') }}" class="group flex items-center gap-3">
                <div class="relative">
                    <div class="pointer-events-none absolute -inset-1 rounded-full bg-amber-400/20 opacity-0 blur transition group-hover:opacity-100"></div>
                    <img src="{{ $v?->photo_url ?: asset('images/logo-ij-art.png') }}" class="relative h-10 w-10 rounded-full border border-amber-400/60 bg-kraton-950 object-cover shadow-md transition duration-200 group-hover:scale-105" alt="{{ $v->name }}">
                </div>
                <div>
                    <span class="block font-serif text-lg font-bold leading-none tracking-wide text-white transition group-hover:text-amber-200">{{ $v->name }}</span>
                    <span class="mt-0.5 inline-flex items-center gap-1 text-[10px] font-semibold uppercase tracking-[0.2em] text-amber-400/90">
                        <span class="text-amber-400">✦</span> IJ Art · Ploso Jombang
                    </span>
                </div>
            </a>

            {{-- Center Floating Pill Nav (Desktop) --}}
            <div class="hidden items-center gap-1 rounded-full border border-white/10 bg-white/[0.05] p-1 backdrop-blur-md md:flex">
                <a href="#keunggulan" class="rounded-full px-3.5 py-1.5 text-xs font-semibold text-stone-200 transition hover:bg-white/10 hover:text-amber-300">Keunggulan</a>
                <a href="#paket" class="rounded-full px-3.5 py-1.5 text-xs font-semibold text-stone-200 transition hover:bg-white/10 hover:text-amber-300">Daftar Paket</a>
                <a href="#katalog" class="rounded-full px-3.5 py-1.5 text-xs font-semibold text-stone-200 transition hover:bg-white/10 hover:text-amber-300">Galeri Kostum</a>
                <a href="#alur" class="rounded-full px-3.5 py-1.5 text-xs font-semibold text-stone-200 transition hover:bg-white/10 hover:text-amber-300">Alur Booking</a>
                @if($v->whatsapp)
                    <a href="https://wa.me/{{ \App\Models\Invoice::waNumber($v->whatsapp) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-semibold text-emerald-300 transition hover:bg-emerald-500/15 hover:text-emerald-200">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span> WhatsApp
                    </a>
                @endif
            </div>

            {{-- Right Actions --}}
            <div class="flex items-center gap-2 sm:gap-2.5">
                @auth
                    <a href="{{ route('dashboard') }}" class="hidden items-center gap-1.5 rounded-full border border-white/15 bg-white/5 px-3.5 py-1.5 text-xs font-semibold text-stone-200 transition hover:border-amber-400/40 hover:bg-white/10 hover:text-white sm:inline-flex">
                        Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="hidden items-center gap-1.5 rounded-full border border-white/15 bg-white/5 px-3.5 py-1.5 text-xs font-semibold text-stone-300 transition hover:border-amber-400/40 hover:bg-white/10 hover:text-white lg:inline-flex">
                        <svg class="h-3.5 w-3.5 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                        Portal Tim
                    </a>
                @endauth
                <a href="https://wa.me/6285156268184?text=Halo%20Cucuk%20Lampah%2C%20saya%20ingin%20melakukan%20booking.%20Mohon%20informasi%20lebih%20lanjut."
                target="_blank"
                rel="noopener noreferrer"
                class="btn btn-gold btn-sm rounded-full px-4 py-2 text-xs font-bold shadow-lg shadow-amber-950/40 sm:px-5">
                    Booking Sekarang →
                </a>
                <!-- <a href="{{ route('booking.create') }}" class="btn btn-gold btn-sm rounded-full px-4 py-2 text-xs font-bold shadow-lg shadow-amber-950/40 sm:px-5">
                    Booking Sekarang →
                </a> -->
                <button type="button" @click="mobileOpen = !mobileOpen" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-white/15 bg-white/5 text-stone-200 transition hover:bg-white/15 md:hidden" aria-label="Menu navigasi">
                    <svg x-show="!mobileOpen" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    <svg x-show="mobileOpen" x-cloak class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        {{-- Mobile Dropdown Drawer --}}
        <div x-show="mobileOpen" x-cloak x-transition class="border-t border-white/10 bg-kraton-950/95 px-4 pb-4 pt-3 md:hidden">
            <div class="grid gap-1.5 text-sm font-semibold">
                <a @click="mobileOpen = false" href="#keunggulan" class="rounded-xl px-3.5 py-2.5 text-stone-200 transition hover:bg-white/10 hover:text-amber-300">✦ Keunggulan Layanan</a>
                <a @click="mobileOpen = false" href="#paket" class="rounded-xl px-3.5 py-2.5 text-stone-200 transition hover:bg-white/10 hover:text-amber-300">◈ Daftar Paket &amp; Harga</a>
                <a @click="mobileOpen = false" href="#katalog" class="rounded-xl px-3.5 py-2.5 text-stone-200 transition hover:bg-white/10 hover:text-amber-300">❖ Galeri Kostum &amp; Lakon</a>
                <a @click="mobileOpen = false" href="#alur" class="rounded-xl px-3.5 py-2.5 text-stone-200 transition hover:bg-white/10 hover:text-amber-300">→ Alur Pemesanan</a>
                @if($v->whatsapp)
                    <a href="https://wa.me/{{ \App\Models\Invoice::waNumber($v->whatsapp) }}" target="_blank" class="rounded-xl px-3.5 py-2.5 text-emerald-300 transition hover:bg-emerald-500/10">💬 Konsultasi WhatsApp</a>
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
    <header class="relative overflow-hidden bg-kraton-950 bg-kawung px-4 py-20 text-center text-white sm:py-28">
        <div class="pointer-events-none absolute left-1/2 top-0 h-80 w-[36rem] -translate-x-1/2 rounded-full bg-amber-500/15 blur-3xl"></div>
        <img src="{{ asset('images/logo-ij-art.png') }}" alt="" aria-hidden="true" class="pointer-events-none absolute left-1/2 top-1/2 h-[26rem] w-[26rem] -translate-x-1/2 -translate-y-1/2 select-none rounded-full object-contain opacity-[0.14] drop-shadow-[0_0_60px_rgba(223,177,83,0.3)] sm:h-[34rem] sm:w-[34rem]">
        <div class="relative z-10 mx-auto max-w-3xl">
            <div class="animate-float-slow relative mx-auto mb-5 inline-block">
                <div class="pointer-events-none absolute -inset-3 rounded-full bg-amber-400/20 blur-lg"></div>
            </div>
            <div class="mb-5 inline-flex items-center gap-2 rounded-full border border-amber-400/30 bg-amber-500/10 px-4 py-1.5 text-[11px] font-bold uppercase tracking-[0.25em] text-amber-300">
                <span>✦</span>
                <span>Seni Tari &amp; Kirab Adat Jawa</span>
                <span>✦</span>
            </div>
            <h1 class="font-serif text-5xl font-bold tracking-tight text-white sm:text-6xl lg:text-7xl">Cucuk Lampah</h1>
            <div class="mx-auto mt-4 flex max-w-xs items-center gap-3 text-amber-400/60">
                <span class="h-px flex-1 bg-gradient-to-r from-transparent to-amber-400/60"></span>
                <span class="text-xs">❖</span>
                <span class="h-px flex-1 bg-gradient-to-l from-transparent to-amber-400/60"></span>
            </div>
            <p class="mx-auto mt-4 max-w-xl text-base leading-relaxed text-stone-300 sm:text-lg">
                IJ Art Production
            </p>
            @if($v->city)
                <p class="mt-3 text-xs font-medium uppercase tracking-widest text-stone-400">Berbasis di {{ $v->city }}</p>
            @endif
            <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                <a href="{{ route('booking.create') }}" class="btn btn-gold rounded-full px-7 py-3.5 text-sm font-bold shadow-xl shadow-amber-950/50">
                    Booking Jadwal Sekarang →
                </a>
                <a href="#paket" class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/5 px-6 py-3.5 text-sm font-semibold text-white transition hover:bg-white/10">
                    Lihat Daftar Harga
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

    {{-- Main Pricing Section --}}
    <main id="paket" class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20">
        <div class="mb-12 text-center">
            <p class="text-xs font-bold uppercase tracking-[0.25em] text-amber-700">Pilihan Layanan</p>
            <h2 class="mt-2 font-serif text-4xl font-bold text-stone-900 sm:text-5xl">Daftar Harga Penari</h2>
            <p class="mx-auto mt-2.5 max-w-lg text-sm text-stone-500">Pilih formasi penari sesuai skala acara dan konsep prosesi yang Anda inginkan.</p>
        </div>

        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @if(isset($packages) && $packages->isNotEmpty())
                @foreach($packages as $idx => $pkg)
                    @php $featured = $idx === 1 || str_contains(strtolower($pkg->name), '2 penari'); @endphp
                    <article class="relative flex flex-col rounded-3xl p-6 transition-all duration-200 hover:-translate-y-1 {{ $featured ? 'border-2 border-amber-500 bg-kraton-950 bg-kawung text-white shadow-2xl shadow-amber-950/20' : 'card border-stone-200 bg-white hover:shadow-lg' }}">
                        @if($featured)
                            <span class="absolute -top-3 left-1/2 -translate-x-1/2 rounded-full bg-gradient-to-r from-amber-500 to-amber-400 px-3.5 py-1 text-[10px] font-extrabold uppercase tracking-widest text-stone-950 shadow">Paling Diminati</span>
                        @endif
                        <p class="text-xs font-bold uppercase tracking-[0.2em] {{ $featured ? 'text-amber-400' : 'text-amber-700' }}">{{ $pkg->name }}</p>
                        <p class="mt-4 font-serif text-4xl font-bold tracking-tight {{ $featured ? 'text-white' : 'text-stone-900' }}">@rp($pkg->price)</p>
                        <p class="mt-2 text-xs leading-relaxed {{ $featured ? 'text-stone-300' : 'text-stone-500' }}">{{ $pkg->description ?: 'Paket pertunjukan ' . $pkg->name }}</p>
                        <ul class="my-6 flex-1 space-y-2.5 border-t pt-5 text-xs {{ $featured ? 'border-white/10 text-stone-200' : 'border-stone-100 text-stone-600' }}">
                            @forelse($pkg->item_list as $perk)
                                <li class="flex items-start gap-2">
                                    <span class="mt-0.5 text-amber-500">✓</span>
                                    <span>{{ $perk }}</span>
                                </li>
                            @empty
                                <li class="flex items-start gap-2"><span class="mt-0.5 text-amber-500">✓</span><span>Penampilan profesional sesuai acara</span></li>
                            @endforelse
                        </ul>
                        <a href="{{ route('booking.create', ['package_id' => $pkg->id, 'price' => (int) $pkg->price]) }}" class="btn w-full rounded-xl {{ $featured ? 'btn-gold shadow-lg shadow-amber-950/40' : 'bg-kraton-900 text-white hover:bg-amber-600' }}">Pilih Paket</a>
                    </article>
                @endforeach
            @else
                @foreach([
                    [1, 500000, false, 'Cocok untuk prosesi intim atau kirab sederhana dengan 1 penari utama.', ['1 Penari Cucuk Lampah / Lakon', 'Kostum & rias tradisional', 'Koordinasi rundown acara']],
                    [2, 1000000, true, 'Formasi sepasang penari untuk tampilan kirab yang lebih megah & seimbang.', ['2 Penari tradisional pilihan', 'Kostum adat serasi & properti', 'Koreografi kirab & sambutan']],
                    [3, 1500000, false, 'Formasi tiga penari untuk resepsi besar atau pementasan tamu kehormatan.', ['3 Penari formasi lengkap', 'Kostum & tata rias panggung', 'Penyelarasan musik & tim WO']],
                ] as [$n, $price, $featured, $summary, $perks])
                    <article class="relative flex flex-col rounded-3xl p-6 transition-all duration-200 hover:-translate-y-1 {{ $featured ? 'border-2 border-amber-500 bg-kraton-950 bg-kawung text-white shadow-2xl shadow-amber-950/20' : 'card border-stone-200 bg-white hover:shadow-lg' }}">
                        @if($featured)
                            <span class="absolute -top-3 left-1/2 -translate-x-1/2 rounded-full bg-gradient-to-r from-amber-500 to-amber-400 px-3.5 py-1 text-[10px] font-extrabold uppercase tracking-widest text-stone-950 shadow">Paling Diminati</span>
                        @endif
                        <p class="text-xs font-bold uppercase tracking-[0.2em] {{ $featured ? 'text-amber-400' : 'text-amber-700' }}">{{ $n }} Penari</p>
                        <p class="mt-4 font-serif text-4xl font-bold tracking-tight {{ $featured ? 'text-white' : 'text-stone-900' }}">@rp($price)</p>
                        <p class="mt-2 text-xs leading-relaxed {{ $featured ? 'text-stone-300' : 'text-stone-500' }}">{{ $summary }}</p>
                        <ul class="my-6 flex-1 space-y-2.5 border-t pt-5 text-xs {{ $featured ? 'border-white/10 text-stone-200' : 'border-stone-100 text-stone-600' }}">
                            @foreach($perks as $perk)
                                <li class="flex items-start gap-2"><span class="mt-0.5 text-amber-500">✓</span><span>{{ $perk }}</span></li>
                            @endforeach
                        </ul>
                        <a href="{{ route('booking.create', ['price' => $price]) }}" class="btn w-full rounded-xl {{ $featured ? 'btn-gold shadow-lg shadow-amber-950/40' : 'bg-kraton-900 text-white hover:bg-amber-600' }}">Pilih Paket</a>
                    </article>
                @endforeach
            @endif

            <article class="card flex flex-col border-amber-300/80 bg-gradient-to-b from-amber-50/70 to-white p-6 transition-all duration-200 hover:-translate-y-1 hover:shadow-lg">
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-700">Custom</p>
                <p class="mt-4 font-serif text-4xl font-bold tracking-tight text-stone-900">Request</p>
                <p class="mt-2 text-xs leading-relaxed text-stone-500">Formasi khusus atau konsep lakon kolosal sesuai kebutuhan acara Anda.</p>
                <ul class="my-6 flex-1 space-y-2.5 border-t border-amber-200/60 pt-5 text-xs text-stone-600">
                    <li class="flex items-start gap-2"><span class="mt-0.5 text-amber-600">✓</span><span>Estimasi Rp 500.000 / penari</span></li>
                    <li class="flex items-start gap-2"><span class="mt-0.5 text-amber-600">✓</span><span>Bebas pilih tokoh &amp; lakon</span></li>
                    <li class="flex items-start gap-2"><span class="mt-0.5 text-amber-600">✓</span><span>Penyesuaian durasi &amp; konsep</span></li>
                </ul>
                <a href="{{ route('booking.create') }}" class="btn btn-gold w-full rounded-xl">Request Penari</a>
            </article>
        </div>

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
                                    <div class="flex h-full w-full items-center justify-center bg-kawung text-amber-300/60">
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
                    Galeri foto tokoh, lakon, dan kostum dapat ditambahkan dari menu admin <b>Price List → Katalog Tokoh &amp; Kostum</b>.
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
    </main>

    <footer class="border-t border-stone-200 bg-white py-10 text-center text-xs text-stone-500">
        <div class="mx-auto max-w-5xl px-4">
            <p class="font-serif text-lg font-bold text-stone-900">{{ $v->name }}</p>
            @if($v->address)<p class="mt-1 text-stone-500">{{ $v->address }}</p>@endif
            <div class="mt-4 flex flex-wrap items-center justify-center gap-4">
                <a href="{{ route('booking.create') }}" class="font-semibold text-amber-700 hover:underline">Form Booking</a>
                @if($v->whatsapp)
                    <span>·</span>
                    <a href="https://wa.me/{{ \App\Models\Invoice::waNumber($v->whatsapp) }}" target="_blank" class="font-semibold text-emerald-700 hover:underline">WhatsApp: {{ $v->whatsapp }}</a>
                @endif
            </div>
            <p class="mt-5 text-[11px] text-stone-400">© {{ date('Y') }} {{ $v->name }}. Seluruh hak cipta dilindungi.</p>
        </div>
    </footer>
</body>
</html>
