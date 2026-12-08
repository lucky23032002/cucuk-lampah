@php
    $vendorName = $v->name ?? 'Cucuk Lampah';
    $bookingTitle = 'Booking Jadwal Cucuk Lampah · ' . $vendorName;
    $bookingDesc = 'Formulir pemesanan jadwal pertunjukan Cucuk Lampah dan tari adat Jawa ' . $vendorName
        . ($v?->city ? ' (' . $v->city . ')' : '')
        . '. Pilih tanggal acara, tokoh lakon, dan cek ketersediaan slot secara langsung.';
    $bookingImage = $v?->photo_url ?: asset('images/logo-ij-art.png');
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $bookingTitle }}</title>
    <meta name="description" content="{{ $bookingDesc }}">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ route('booking.create') }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="{{ $vendorName }}">
    <meta property="og:title" content="{{ $bookingTitle }}">
    <meta property="og:description" content="{{ $bookingDesc }}">
    <meta property="og:url" content="{{ route('booking.create') }}">
    <meta property="og:image" content="{{ $bookingImage }}">
    @include('partials.styles')
</head>
<body class="relative min-h-screen bg-kraton-50 font-sans text-stone-800 antialiased">
    {{-- Background Logo Watermark --}}
    <img src="{{ asset('images/logo-ij-art.png') }}" alt="" aria-hidden="true" class="pointer-events-none fixed left-1/2 top-1/2 z-0 h-72 w-72 -translate-x-1/2 -translate-y-1/2 select-none rounded-full object-contain opacity-[0.06] sm:h-[26rem] sm:w-[26rem]">

    {{-- Top Navigation Bar --}}
    <nav class="bg-batik-kraton sticky top-0 z-30 border-b border-amber-400/20 text-white backdrop-blur-md">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3 sm:px-6">
            <a href="{{ route('public.profile') }}" class="group flex shrink-0 items-center gap-3">
                <img src="{{ $v?->photo_url ?: asset('images/logo-ij-art.png') }}" class="h-10 w-10 rounded-full border border-amber-400/60 bg-kraton-950 object-cover shadow transition group-hover:scale-105" alt="{{ $v->name ?? 'Cucuk Lampah' }}">
                <div>
                    <span class="block whitespace-nowrap font-serif text-lg font-bold leading-none tracking-wide text-white">{{ $v->name ?? 'Cucuk Lampah' }}</span>
                    <span class="whitespace-nowrap text-[10px] font-semibold uppercase tracking-[0.2em] text-amber-400/90">IJ Art Production</span>
                </div>
            </a>
            <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                <a href="{{ route('booking.status') }}" class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border border-amber-400/35 bg-amber-500/15 px-3.5 py-1.5 text-xs font-semibold text-amber-200 transition hover:bg-amber-500/25">
                    Cek Status Booking
                </a>
                <a href="{{ route('public.profile') }}" class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border border-white/15 bg-white/5 px-3.5 py-1.5 text-xs font-semibold text-stone-200 transition hover:border-amber-400/40 hover:bg-white/10 hover:text-amber-300">
                    ← Company Profile
                </a>
                @auth
                    <a href="{{ route('dashboard') }}" class="hidden whitespace-nowrap rounded-full border border-amber-400/30 bg-amber-500/20 px-3.5 py-1.5 text-xs font-semibold text-amber-200 transition hover:bg-amber-500/30 sm:inline-flex">Dashboard</a>
                @endauth
            </div>
        </div>
    </nav>

    {{-- Hero Header Banner --}}
    <header class="bg-batik-kraton relative overflow-hidden border-b-2 border-amber-500/30 px-4 pb-24 pt-10 text-white sm:px-6 sm:pb-28 sm:pt-14">
        <div class="pointer-events-none absolute -left-24 -top-10 h-80 w-80 rounded-full bg-amber-500/20 blur-3xl"></div>
        <div class="pointer-events-none absolute right-0 top-0 h-96 w-96 rounded-full bg-amber-600/15 blur-3xl"></div>
        <img src="{{ asset('images/logo-ij-art.png') }}" alt="" aria-hidden="true" class="pointer-events-none absolute -right-12 top-1/2 h-80 w-80 -translate-y-1/2 select-none rounded-full object-contain opacity-[0.13] sm:right-6 sm:h-96 sm:w-96">

        <div class="relative z-10 mx-auto max-w-5xl">
            <div class="flex flex-col items-start justify-between gap-8 md:flex-row md:items-center">
                <div class="max-w-2xl">
                    <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-amber-400/35 bg-gradient-to-r from-amber-500/15 to-amber-400/5 px-4 py-1.5 text-[11px] font-bold uppercase tracking-[0.24em] text-amber-300 shadow-sm">
                        <span>✦</span>
                        <span>Reservasi Pertunjukan Resmi</span>
                        <span>✦</span>
                    </div>
                    <h1 class="font-serif text-4xl font-bold leading-[1.08] tracking-tight text-white sm:text-5xl lg:text-6xl">
                        Wujudkan Prosesi <span class="italic text-amber-300">Sakral &amp; Berkesan</span>
                    </h1>
                    <p class="mt-3 max-w-xl text-sm leading-relaxed text-stone-300 sm:text-base">
                        Lengkapi detail acara, pilih formasi penari, dan tentukan status pembayaran untuk menjadwalkan penampilan {{ $v->name ?? 'Cucuk Lampah' }}.
                    </p>

                    <div class="mt-6 flex flex-wrap items-center gap-2.5 text-xs font-semibold">
                        <span class="inline-flex items-center gap-2 rounded-full border border-amber-400/30 bg-amber-500/15 px-3.5 py-1.5 text-amber-200">
                            <span class="flex h-4 w-4 items-center justify-center rounded-full bg-amber-400 text-[10px] font-extrabold text-stone-950">1</span>
                            Data Acara
                        </span>
                        <span class="text-amber-500/60">→</span>
                        <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-3.5 py-1.5 text-stone-200">
                            <span class="flex h-4 w-4 items-center justify-center rounded-full bg-white/20 text-[10px] font-bold text-white">2</span>
                            Paket &amp; Pembayaran
                        </span>
                        <span class="text-amber-500/60">→</span>
                        <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-3.5 py-1.5 text-stone-200">
                            <span class="flex h-4 w-4 items-center justify-center rounded-full bg-white/20 text-[10px] font-bold text-white">3</span>
                            Verifikasi Admin
                        </span>
                    </div>
                </div>

                <div class="animate-float-slow hidden shrink-0 flex-col items-center rounded-3xl border border-amber-400/30 bg-gradient-to-b from-white/[0.08] to-white/[0.02] p-6 text-center shadow-2xl shadow-black/50 backdrop-blur-md md:flex">
                    <div class="relative">
                        <div class="pointer-events-none absolute -inset-2 rounded-full bg-amber-400/20 blur-md"></div>
                        <img src="{{ $v?->photo_url ?: asset('images/logo-ij-art.png') }}" class="relative h-24 w-24 rounded-full border-2 border-amber-300/70 bg-kraton-950 object-cover shadow-xl" alt="{{ $v->name ?? 'Cucuk Lampah' }}">
                    </div>
                    <p class="mt-3.5 font-serif text-lg font-bold tracking-wide text-white">{{ $v->name ?? 'Cucuk Lampah' }}</p>
                    <p class="text-[11px] font-semibold uppercase tracking-widest text-amber-300/90">{{ $v?->city ?: 'Ploso, Jombang' }}</p>
                    @if($v?->whatsapp)
                        <a href="https://wa.me/{{ \App\Models\Invoice::waNumber($v->whatsapp) }}" target="_blank" class="mt-3 inline-flex items-center gap-1.5 rounded-full border border-emerald-400/30 bg-emerald-500/15 px-3 py-1 text-[11px] font-semibold text-emerald-300 transition hover:bg-emerald-500/25">
                            Konsultasi WA ↗
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </header>

    {{-- Main Form Content --}}
    <main class="relative z-20 mx-auto -mt-12 max-w-5xl px-4 pb-16 sm:px-6">
        @if(session('booking_success'))
            <div class="mb-6 flex items-start gap-3 rounded-2xl border border-emerald-300 bg-emerald-50 p-5 text-emerald-900 shadow-lg">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-sm font-bold text-white">✓</span>
                <div>
                    <p class="font-extrabold">Permintaan booking berhasil dikirim!</p>
                    <p class="mt-1 text-sm">Kode booking Anda: <span class="rounded-lg bg-emerald-200/70 px-2 py-0.5 font-mono font-bold text-emerald-950">{{ session('booking_success') }}</span>. Tim kami akan memverifikasi jadwal dan pembayaran Anda sebelum mengunci jadwal resmi.</p>
                    @if(session('booking_warning'))
                        <p class="mt-2 rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-900">⚠ {{ session('booking_warning') }}</p>
                    @endif
                    <div class="mt-3">
                        <a href="{{ route('booking.status', ['code' => session('booking_success')]) }}" class="btn btn-gold btn-sm">Cek Status &amp; Upload Pelunasan →</a>
                    </div>
                </div>
            </div>
        @endif

        @if($errors->any())
            <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 shadow-sm">
                <p class="mb-1 font-bold text-red-800">Periksa kembali data Anda:</p>
                <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" enctype="multipart/form-data" action="{{ route('booking.store') }}" class="grid gap-6 lg:grid-cols-3">
            @csrf
            <input type="hidden" id="packageId" name="package_id" value="{{ old('package_id', request('package_id')) }}">

            {{-- Left Column: Form Sections --}}
            <div class="space-y-6 lg:col-span-2">
                {{-- Section 1 --}}
                <section class="card overflow-hidden border-t-4 border-t-amber-500 p-6 sm:p-7">
                    <div class="mb-5 flex items-center gap-3.5 border-b border-stone-100 pb-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-amber-500 to-amber-600 text-xs font-extrabold text-white shadow-sm">01</span>
                        <div>
                            <h2 class="text-base font-extrabold text-stone-900">Data Pengantin / Client &amp; Acara</h2>
                            <p class="text-xs text-stone-500">Informasi utama kontak, tanggal, dan lokasi acara.</p>
                        </div>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="label" for="client_name">Nama pengantin / client <span class="text-red-500">*</span></label>
                            <input id="client_name" name="client_name" value="{{ old('client_name') }}" required maxlength="255" placeholder="Contoh: Raka &amp; Dinda" class="input">
                        </div>
                        <div>
                            <label class="label" for="client_phone">WhatsApp <span class="text-red-500">*</span></label>
                            <input id="client_phone" name="client_phone" value="{{ old('client_phone') }}" required maxlength="30" type="tel" placeholder="08xxxxxxxxxx" class="input">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="label" for="ig_pengantin">IG Pengantin</label>
                            <input id="ig_pengantin" name="ig_pengantin" value="{{ old('ig_pengantin') }}" maxlength="150" placeholder="Contoh: @raka_dinda atau link Instagram pengantin (opsional)" class="input">
                        </div>
                        <div>
                            <label class="label" for="event_date">Tanggal acara <span class="text-red-500">*</span></label>
                            <input id="event_date" name="event_date" value="{{ old('event_date', now()->format('Y-m-d')) }}" required type="date" min="{{ now()->toDateString() }}" class="input">
                        </div>
                        <div>
                            <label class="label" for="event_time">Jam acara</label>
                            <input id="event_time" name="event_time" value="{{ old('event_time') }}" type="time" class="input">
                        </div>
                        <div id="conflictAlert" class="hidden rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs font-medium text-amber-900 sm:col-span-2"></div>
                        <div class="sm:col-span-2">
                            <label class="label" for="event_location">Lokasi acara <span class="text-red-500">*</span></label>
                            <input id="event_location" name="event_location" value="{{ old('event_location') }}" required maxlength="255" placeholder="Gedung, hotel, atau alamat lengkap" class="input">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="label" for="gmaps_url">URL Google Maps (Opsional)</label>
                            <input id="gmaps_url" name="gmaps_url" type="url" value="{{ old('gmaps_url') }}" maxlength="500" placeholder="Contoh: https://maps.app.goo.gl/..." class="input">
                        </div>
                    </div>
                </section>

                {{-- Section 2 --}}
                <section class="card overflow-hidden border-t-4 border-t-kraton-900 p-6 sm:p-7">
                    <div class="mb-5 flex items-center gap-3.5 border-b border-stone-100 pb-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-kraton-900 text-xs font-extrabold text-amber-300 shadow-sm">02</span>
                        <div>
                            <h2 class="text-base font-extrabold text-stone-900">Pertunjukan &amp; Paket</h2>
                            <p class="text-xs text-stone-500">Isi tokoh / lakon, nominal paket kesepakatan, dan status pembayaran.</p>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="label" for="tokoh_lakon">Tokoh / lakon</label>
                            <input id="tokoh_lakon" name="tokoh_lakon" value="{{ old('tokoh_lakon', request('lakon')) }}" placeholder="Contoh: Gatotkaca, Anoman, Rama..." maxlength="255" class="input">
                            @if(isset($costumes) && $costumes->isNotEmpty())
                                <div id="tokohChips" class="mt-2 flex flex-wrap gap-1.5">
                                    @foreach($costumes as $c)
                                        <button type="button" data-tokoh="{{ $c->name }}" onclick="toggleTokohChip(this)" class="rounded-full border border-stone-200 bg-stone-50 px-2.5 py-0.5 text-[11px] font-semibold text-stone-600 transition hover:border-amber-400 hover:bg-amber-50 hover:text-amber-800">
                                            {{ $c->name }}
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                            <p id="tokohPreview" class="mt-1.5 hidden text-[11px] font-semibold text-amber-800"></p>
                        </div>
                        <div>
                            <label class="label" for="team_vendor">Tim / vendor</label>
                            <input id="team_vendor" name="team_vendor" value="{{ old('team_vendor') }}" placeholder="Nama WO / pihak terkait (opsional)" maxlength="255" class="input">
                        </div>
                        <div>
                            <label class="label" for="packagePrice">Paket / harga (Rp) <span class="text-red-500">*</span></label>
                            <input id="packagePrice" name="package_price" value="{{ old('package_price', request('price', 0)) }}" required type="text" inputmode="numeric" data-rupiah data-zero-on-blur="1" placeholder="Contoh: 1.000.000" class="input font-bold">
                        </div>
                        <div>
                            <label class="label" for="paymentChoice">Status Pembayaran <span class="text-red-500">*</span></label>
                            <select id="paymentChoice" name="payment_choice" required class="input font-semibold">
                                <option value="booking" @selected(old('payment_choice','booking')==='booking')>Booking (Tanpa DP)</option>
                                <option value="dp" @selected(old('payment_choice')==='dp')>DP (Uang Muka)</option>
                                <option value="lunas" @selected(old('payment_choice')==='lunas')>Lunas</option>
                            </select>
                        </div>
                        <div id="dpField" class="sm:col-span-2">
                            <label class="label" for="dpAmount">Nominal DP / Dibayar (Rp)</label>
                            <input id="dpAmount" name="dp_amount" value="{{ old('dp_amount', 0) }}" type="text" inputmode="numeric" data-rupiah data-zero-on-blur="1" placeholder="Contoh: 500.000" class="input font-bold">
                            <p id="dpHint" class="mt-1.5 text-xs text-stone-500"></p>
                        </div>
                        <div id="proofField" class="hidden sm:col-span-2">
                            <label class="label" for="proof">Upload Bukti Transfer (Opsional · JPG, PNG, WEBP, PDF maks. 5 MB)</label>
                            <input id="proof" type="file" name="proof" accept=".jpg,.jpeg,.png,.webp,.pdf" class="input p-2 text-xs">
                            <p class="mt-1.5 text-xs text-stone-500">Boleh diunggah sekarang agar mempercepat verifikasi admin, atau dikosongkan dan kirim lewat WhatsApp.</p>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="label" for="notes">Catatan</label>
                            <textarea id="notes" name="notes" rows="3" placeholder="Permintaan khusus kostum, durasi, atau catatan acara..." class="input">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </section>
            </div>

            {{-- Right Column: Live Summary --}}
            <aside class="lg:col-span-1">
                <div class="sticky top-20 space-y-4">
                    <div class="bg-batik-kraton rounded-3xl border border-amber-400/25 p-6 text-white shadow-2xl shadow-black/25">
                        <div class="flex items-center justify-between border-b border-white/10 pb-4">
                            <span class="text-xs font-bold uppercase tracking-widest text-amber-300">Ringkasan Booking</span>
                            <span id="statusBadge" class="rounded-full px-3 py-1 text-[11px] font-bold">BOOKING</span>
                        </div>

                        <div class="mt-5 space-y-3 text-sm">
                            <div class="flex items-center justify-between">
                                <span class="text-stone-300">Total paket</span>
                                <strong id="totalPreview" class="text-lg font-extrabold text-white">Rp 0</strong>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-stone-300">DP / Dibayar</span>
                                <strong id="dpPreview" class="font-bold text-amber-300">Rp 0</strong>
                            </div>
                            <div class="flex items-center justify-between border-t border-white/10 pt-3">
                                <span class="text-stone-300">Sisa tagihan</span>
                                <strong id="balancePreview" class="font-extrabold text-emerald-300">Rp 0</strong>
                            </div>
                        </div>

                        @if($v && (($v->bank_name && $v->bank_account) || $v->dana_number))
                            <div class="mt-5 space-y-3 rounded-2xl border border-amber-400/30 bg-white/[0.06] p-4 text-xs">
                                <p class="font-bold uppercase tracking-wider text-amber-300">Pembayaran Resmi</p>
                                @if($v->bank_name && $v->bank_account)
                                    <div>
                                        <p class="text-stone-200">{{ $v->bank_name }}</p>
                                        <p class="mt-0.5 font-mono text-base font-extrabold tracking-wide text-white">{{ $v->bank_account }}</p>
                                        <p class="mt-0.5 text-stone-300">a.n. {{ $v->bank_holder ?: $v->name }}</p>
                                    </div>
                                @endif
                                @if($v->dana_number)
                                    <div @class(['border-t border-white/10 pt-3' => $v->bank_name && $v->bank_account])>
                                        <p class="font-semibold text-sky-300">DANA (Dompet Digital)</p>
                                        <p class="mt-0.5 font-mono text-base font-extrabold tracking-wide text-white">{{ $v->dana_number }}</p>
                                        <p class="mt-0.5 text-stone-300">a.n. {{ $v->dana_holder ?: ($v->bank_holder ?: $v->name) }}</p>
                                    </div>
                                @endif
                            </div>
                        @endif

                        <p class="mt-4 text-[11px] leading-relaxed text-stone-300">
                            Pengajuan DP / Lunas akan diperiksa dan diverifikasi admin terlebih dahulu sebelum masuk ke kas &amp; jadwal resmi.
                        </p>

                        <button type="submit" class="btn btn-gold mt-5 w-full rounded-xl py-3.5 text-sm font-bold shadow-lg shadow-amber-950/50">
                            Simpan Booking →
                        </button>
                    </div>
                </div>
            </aside>
        </form>
    </main>

    <script>
    const price = document.getElementById('packagePrice');
    const packageIdInput = document.getElementById('packageId');
    const dp = document.getElementById('dpAmount');
    const choice = document.getElementById('paymentChoice');
    const dpField = document.getElementById('dpField');
    const proofField = document.getElementById('proofField');
    const dpHint = document.getElementById('dpHint');
    const badge = document.getElementById('statusBadge');
    const dateInput = document.getElementById('event_date');
    const timeInput = document.getElementById('event_time');
    const conflictAlert = document.getElementById('conflictAlert');
    const bookedSlots = @json($bookedSlots ?? []);
    const rupiah = value => new Intl.NumberFormat('id-ID', {style:'currency', currency:'IDR', maximumFractionDigits:0}).format(Number(value || 0));
    const parseNum = value => Number(String(value || '').replace(/\D/g, '')) || 0;

    function normTime(t) {
        return String(t || '').trim().replace(/\./g, ':').toLowerCase();
    }

    function checkConflict() {
        const d = dateInput.value;
        const t = normTime(timeInput.value);
        const matches = bookedSlots.filter(s => s.date === d);
        const conflict = matches.some(s => {
            const st = normTime(s.time);
            return st === '' || t === '' || st === t;
        });
        if (conflict) {
            const times = matches.map(s => s.time || 'Jam fleksibel').join(', ');
            conflictAlert.textContent = '⚠ Peringatan: Tanggal ' + d + ' sudah memiliki jadwal lain (' + times + '). Anda tetap dapat mengirim booking apabila tersedia tim penari lain.';
            conflictAlert.classList.remove('hidden');
        } else {
            conflictAlert.classList.add('hidden');
        }
    }

    function updatePreview() {
        const total = parseNum(price.value);
        if (choice.value === 'booking') {
            dp.value = 0;
            dpField.classList.add('hidden');
            proofField.classList.add('hidden');
            dp.readOnly = true;
            dpHint.textContent = '';
            dp.dispatchEvent(new Event('rupiah:sync'));
        } else if (choice.value === 'lunas') {
            dp.value = total;
            dpField.classList.remove('hidden');
            proofField.classList.remove('hidden');
            dp.readOnly = true;
            dp.classList.add('bg-emerald-50', 'text-emerald-900', 'border-emerald-200');
            dp.classList.remove('bg-white', 'text-stone-900');
            dpHint.textContent = 'Nominal otomatis mengikuti total harga paket (Lunas).';
            dp.dispatchEvent(new Event('rupiah:sync'));
        } else {
            dpField.classList.remove('hidden');
            proofField.classList.remove('hidden');
            dp.readOnly = false;
            dp.classList.remove('bg-emerald-50', 'text-emerald-900', 'border-emerald-200');
            dp.classList.add('bg-white', 'text-stone-900');
            dpHint.textContent = 'Masukkan nominal DP (lebih dari Rp 0 dan kurang dari total harga).';
        }

        const paidVal = choice.value === 'booking' ? 0 : parseNum(dp.value);
        const balance = Math.max(total - paidVal, 0);

        badge.textContent = choice.value === 'lunas' ? 'LUNAS' : (choice.value === 'dp' ? 'DP / BELUM LUNAS' : 'BOOKING');
        badge.className = 'rounded-full px-3 py-1 text-[11px] font-bold ' + (choice.value === 'lunas' ? 'bg-emerald-500/20 text-emerald-300 ring-1 ring-emerald-400/30' : (choice.value === 'dp' ? 'bg-amber-500/20 text-amber-300 ring-1 ring-amber-400/30' : 'bg-white/10 text-stone-200'));
        document.getElementById('totalPreview').textContent = rupiah(total);
        document.getElementById('dpPreview').textContent = rupiah(paidVal);
        document.getElementById('balancePreview').textContent = rupiah(balance);
    }

    const tokohInput = document.getElementById('tokoh_lakon');
    const tokohPreview = document.getElementById('tokohPreview');

    function parseTokohInput(val) {
        const parts = String(val || '').split(/\s*(?:,|\+|&|\bdan\b)\s*/i).map(s => s.trim()).filter(Boolean);
        const seen = new Set();
        return parts.filter(item => {
            const key = item.toLowerCase();
            if (seen.has(key)) return false;
            seen.add(key);
            return true;
        });
    }

    function syncTokohUi() {
        if (!tokohInput) return;
        const list = parseTokohInput(tokohInput.value);
        const lowerSet = new Set(list.map(s => s.toLowerCase()));

        document.querySelectorAll('#tokohChips [data-tokoh]').forEach(btn => {
            const active = lowerSet.has(String(btn.dataset.tokoh || '').trim().toLowerCase());
            btn.className = 'rounded-full border px-2.5 py-0.5 text-[11px] font-semibold transition ' + (active
                ? 'border-amber-500 bg-amber-100 text-amber-900'
                : 'border-stone-200 bg-stone-50 text-stone-600 hover:border-amber-400 hover:bg-amber-50 hover:text-amber-800');
        });

        if (tokohPreview) {
            if (list.length === 0) {
                tokohPreview.classList.add('hidden');
                tokohPreview.textContent = '';
            } else {
                const names = list.length === 1
                    ? list[0]
                    : (list.length === 2 ? `${list[0]} dan ${list[1]}` : `${list.slice(0, -1).join(', ')} dan ${list[list.length - 1]}`);
                tokohPreview.textContent = `Di invoice: ${list.length} tokoh - ${names}`;
                tokohPreview.classList.remove('hidden');
            }
        }
    }

    window.toggleTokohChip = function (btn) {
        if (!tokohInput) return;
        const name = String(btn.dataset.tokoh || '').trim();
        if (!name) return;
        const list = parseTokohInput(tokohInput.value);
        const idx = list.findIndex(s => s.toLowerCase() === name.toLowerCase());
        if (idx >= 0) {
            list.splice(idx, 1);
        } else {
            list.push(name);
        }
        tokohInput.value = list.join(', ');
        syncTokohUi();
    };

    if (tokohInput) {
        tokohInput.addEventListener('input', syncTokohUi);
        syncTokohUi();
    }

    price.addEventListener('input', () => { packageIdInput.value = ''; updatePreview(); });
    dp.addEventListener('input', updatePreview);
    choice.addEventListener('change', updatePreview);
    dateInput.addEventListener('change', checkConflict);
    timeInput.addEventListener('change', checkConflict);
    updatePreview();
    checkConflict();
    </script>
</body>
</html>
