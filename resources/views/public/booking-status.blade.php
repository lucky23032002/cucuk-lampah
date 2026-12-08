@php
    $vendorName = $v->name ?? 'Cucuk Lampah';
    $pageTitle = 'Cek Status Booking · ' . $vendorName;
    $pageDesc = 'Pantau status verifikasi jadwal, rincian tagihan, unggah bukti pelunasan, dan kirim testimoni pertunjukan ' . $vendorName . '.';
    $pageImage = $v?->photo_url ?: asset('images/logo-ij-art.png');
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDesc }}">
    <meta name="robots" content="index, follow">
    @include('partials.styles')
</head>
<body class="relative min-h-screen bg-kraton-50 font-sans text-stone-800 antialiased">
    <img src="{{ asset('images/logo-ij-art.png') }}" alt="" aria-hidden="true" class="pointer-events-none fixed left-1/2 top-1/2 z-0 h-72 w-72 -translate-x-1/2 -translate-y-1/2 select-none rounded-full object-contain opacity-[0.06] sm:h-[26rem] sm:w-[26rem]">

    <nav class="sticky top-0 z-30 border-b border-amber-400/15 bg-kraton-950/95 text-white backdrop-blur-md">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3 sm:px-6">
            <a href="{{ route('public.profile') }}" class="group flex shrink-0 items-center gap-3">
                <img src="{{ $v?->photo_url ?: asset('images/logo-ij-art.png') }}" class="h-10 w-10 rounded-full border border-amber-400/60 bg-kraton-950 object-cover shadow transition group-hover:scale-105" alt="{{ $vendorName }}">
                <div>
                    <span class="block whitespace-nowrap font-serif text-lg font-bold leading-none tracking-wide text-white">{{ $vendorName }}</span>
                    <span class="whitespace-nowrap text-[10px] font-semibold uppercase tracking-[0.2em] text-amber-400/90">IJ Art · Ploso Jombang</span>
                </div>
            </a>
            <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                <a href="{{ route('public.profile') }}" class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border border-white/15 bg-white/5 px-3.5 py-1.5 text-xs font-semibold text-stone-200 transition hover:border-amber-400/40 hover:bg-white/10 hover:text-amber-300">
                    ← Company Profile
                </a>
                <a href="{{ route('booking.create') }}" class="btn btn-gold btn-sm whitespace-nowrap rounded-full px-4">Form Booking</a>
            </div>
        </div>
    </nav>

    <header class="relative overflow-hidden border-b-2 border-amber-500/30 bg-kraton-950 bg-kawung px-4 pb-20 pt-10 text-white sm:px-6 sm:pb-24 sm:pt-14">
        <div class="pointer-events-none absolute -left-24 -top-10 h-80 w-80 rounded-full bg-amber-500/20 blur-3xl"></div>
        <div class="pointer-events-none absolute right-0 top-0 h-96 w-96 rounded-full bg-amber-600/15 blur-3xl"></div>
        <div class="relative z-10 mx-auto max-w-5xl">
            <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-amber-400/35 bg-amber-500/15 px-3.5 py-1 text-[11px] font-bold uppercase tracking-[0.22em] text-amber-300">
                <span>✦</span> Portal Client Resmi <span>✦</span>
            </div>
            <h1 class="font-serif text-3xl font-bold leading-tight text-white sm:text-5xl">
                Cek Status <span class="italic text-amber-300">Booking &amp; Pelunasan</span>
            </h1>
            <p class="mt-2.5 max-w-2xl text-sm text-stone-300">
                Masukkan <b>Kode Booking</b> dan <b>Nomor WhatsApp</b> yang Anda daftarkan untuk melihat status verifikasi, mengunduh dokumen invoice/MoU, mengunggah bukti pelunasan, serta memberikan testimoni.
            </p>
        </div>
    </header>

    <main class="relative z-20 mx-auto -mt-12 max-w-5xl space-y-6 px-4 pb-16 sm:px-6">
        @if(session('ok'))
            <div class="flex items-start gap-3 rounded-2xl border border-emerald-300 bg-emerald-50 p-4 text-sm font-medium text-emerald-900 shadow-lg">
                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-xs font-bold text-white">✓</span>
                <span>{{ session('ok') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 shadow-lg">
                <p class="mb-1 font-bold text-red-800">Mohon periksa kembali:</p>
                <ul class="list-disc space-y-0.5 pl-5">
                    @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                </ul>
            </div>
        @endif

        <div class="card p-6 shadow-xl">
            <h2 class="h2 mb-4">Cari Data Pemesanan Anda</h2>
            <form method="GET" action="{{ route('booking.status') }}" class="grid items-end gap-4 sm:grid-cols-12">
                <div class="sm:col-span-5">
                    <label class="label">Kode Booking *</label>
                    <input name="code" value="{{ old('code', $code) }}" required class="input font-mono uppercase" placeholder="Contoh: CLB-261208-001">
                </div>
                <div class="sm:col-span-5">
                    <label class="label">No. WhatsApp Pemesan *</label>
                    <input name="phone" value="{{ old('phone', $phone) }}" required class="input" placeholder="Contoh: 0812xxxxxxxx">
                </div>
                <div class="sm:col-span-2">
                    <button class="btn btn-gold w-full">Cek Status</button>
                </div>
            </form>
            @if($lookupError)
                <p class="mt-3 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-semibold text-red-700">{{ $lookupError }}</p>
            @endif
        </div>

        @if($booking)
            @php
                $inv = $booking->invoice;
                $totalTagihan = (int) ($inv?->total ?? $booking->total);
                $sudahBayar = (int) ($inv?->paid ?? ($booking->status === 'diterima' && $booking->payment_choice !== 'booking' ? $booking->transfer_amount : 0));
                $sisaTagihan = max(0, $totalTagihan - $sudahBayar);
                $pendingSettlement = $booking->settlements->firstWhere('status', 'menunggu_verifikasi');
                $gmapsUrl = trim((string) ($booking->gmaps_url ?: ($inv?->gmaps_url ?? '')));
            @endphp

            <div class="grid gap-6 lg:grid-cols-3">
                <div class="space-y-6 lg:col-span-2">
                    <div class="card p-6">
                        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-stone-100 pb-4">
                            <div>
                                <p class="font-mono text-xs font-bold text-amber-700">{{ $booking->code }}</p>
                                <h2 class="mt-1 text-xl font-extrabold text-stone-900">{{ $booking->client_name }}</h2>
                                <p class="text-xs text-stone-500">{{ $booking->event_type ?: 'Pertunjukan Tari / Cucuk Lampah' }}</p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <span class="badge border {{ $booking->payment_color }}">{{ $booking->payment_label }}</span>
                                <span class="badge {{ $booking->verification_color }}">{{ $booking->verification_label }}</span>
                            </div>
                        </div>

                        <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                            <div>
                                <dt class="label">Tanggal &amp; Jam Acara</dt>
                                <dd class="mt-1 font-semibold">@tgl($booking->event_date) · {{ $booking->event_time ?: 'Menyesuaikan rundown' }}</dd>
                            </div>
                            <div class="min-w-0">
                                <dt class="label">Lokasi Acara</dt>
                                <dd class="mt-1 break-words [overflow-wrap:anywhere] font-semibold">{{ $booking->event_location }}</dd>
                                @if($gmapsUrl !== '')
                                    <a href="{{ $gmapsUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm mt-1.5 border border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100">📍 Buka Google Maps ↗</a>
                                @endif
                            </div>
                            <div>
                                <dt class="label">Paket</dt>
                                <dd class="mt-1">{{ $booking->package?->name ?: 'Custom / Input Nominal' }}</dd>
                            </div>
                            <div>
                                <dt class="label">Tokoh / Lakon</dt>
                                <dd class="mt-1">{{ $booking->tokoh_lakon ?: '-' }}</dd>
                            </div>
                        </dl>

                        <div class="mt-5 grid gap-3 rounded-2xl bg-kraton-50 p-4 sm:grid-cols-3">
                            <div>
                                <p class="label">Total Tagihan</p>
                                <p class="mt-1 text-lg font-extrabold text-stone-900 tabular-nums">@rp($totalTagihan)</p>
                            </div>
                            <div>
                                <p class="label">Sudah Dibayar</p>
                                <p class="mt-1 text-lg font-extrabold text-emerald-700 tabular-nums">@rp($sudahBayar)</p>
                            </div>
                            <div>
                                <p class="label">Sisa Tagihan</p>
                                <p class="mt-1 text-lg font-extrabold {{ $sisaTagihan > 0 ? 'text-amber-700' : 'text-emerald-700' }} tabular-nums">@rp($sisaTagihan)</p>
                            </div>
                        </div>

                        @if($booking->admin_note)
                            <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50/70 px-4 py-3 text-xs text-amber-950">
                                <p class="font-bold">Catatan Admin:</p>
                                <p class="mt-0.5 whitespace-pre-line">{{ $booking->admin_note }}</p>
                            </div>
                        @endif

                        @if($documentUrl)
                            <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 pt-4">
                                <span class="text-xs text-stone-500">Dokumen Invoice &amp; Surat Perjanjian (MoU) resmi tersedia untuk dicetak / simpan PDF.</span>
                                <a href="{{ $documentUrl }}" target="_blank" class="btn btn-gold btn-sm">Lihat Invoice &amp; MoU ↗</a>
                            </div>
                        @endif
                    </div>

                    @if($inv && ($inv->payments->isNotEmpty() || $booking->settlements->isNotEmpty()))
                        <div class="card p-6">
                            <h2 class="h2 mb-4">Riwayat Pembayaran &amp; Bukti Pelunasan</h2>
                            @if($inv->payments->isNotEmpty())
                                <div class="mb-4 space-y-2">
                                    @foreach($inv->payments as $p)
                                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-emerald-200 bg-emerald-50/60 px-4 py-2.5 text-xs">
                                            <div>
                                                <span class="font-mono font-bold text-emerald-900">{{ $p->receipt_number }}</span>
                                                <span class="text-stone-500"> · @tgl($p->paid_at) · {{ ucfirst($p->type) }}</span>
                                            </div>
                                            <span class="font-extrabold text-emerald-800 tabular-nums">@rp($p->amount)</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            @if($booking->settlements->isNotEmpty())
                                <div class="space-y-2.5">
                                    @foreach($booking->settlements as $s)
                                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-stone-200 bg-stone-50 px-4 py-3 text-xs">
                                            <div>
                                                <div class="flex items-center gap-2">
                                                    <span class="font-bold text-stone-900 tabular-nums">@rp($s->amount)</span>
                                                    <span class="badge {{ $s->status_color }}">{{ $s->status_label }}</span>
                                                </div>
                                                <p class="mt-0.5 text-stone-500">Tanggal transfer: @tgl($s->paid_at)@if($s->client_note) · "{{ $s->client_note }}"@endif</p>
                                                @if($s->admin_note)
                                                    <p class="mt-1 font-medium text-stone-700">Catatan admin: {{ $s->admin_note }}</p>
                                                @endif
                                            </div>
                                            <a href="{{ $s->proof_url }}" target="_blank" class="btn btn-ghost btn-sm">Lihat Bukti ↗</a>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="space-y-6">
                    @if($booking->status !== 'ditolak' && $sisaTagihan > 0)
                        <div class="card p-6">
                            <h2 class="h2 mb-1">Upload Pelunasan / Cicilan</h2>
                            <p class="mb-4 text-xs text-stone-500">Sisa tagihan Anda saat ini: <b class="text-amber-800">@rp($sisaTagihan)</b>.</p>

                            @if($v?->bank_account || $v?->dana_number)
                                <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50/70 p-3 text-xs text-stone-700">
                                    <p class="font-bold text-amber-950">Rekening / Tujuan Transfer:</p>
                                    @if($v?->bank_account)
                                        <p class="mt-1">{{ $v->bank_name }} · <b class="font-mono">{{ $v->bank_account }}</b> a.n. {{ $v->bank_holder }}</p>
                                    @endif
                                    @if($v?->dana_number)
                                        <p class="mt-1">DANA · <b class="font-mono">{{ $v->dana_number }}</b> a.n. {{ $v->dana_holder ?: ($v->bank_holder ?: $vendorName) }}</p>
                                    @endif
                                </div>
                            @endif

                            @if($pendingSettlement)
                                <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-xs text-amber-900">
                                    <p class="font-bold">Bukti sebesar @rp($pendingSettlement->amount) sedang diverifikasi admin.</p>
                                    <p class="mt-1">Anda dapat menunggu konfirmasi admin sebelum mengunggah bukti tambahan.</p>
                                </div>
                            @else
                                <form method="POST" action="{{ route('booking.settlement.store') }}" enctype="multipart/form-data" class="space-y-3.5">
                                    @csrf
                                    <input type="hidden" name="code" value="{{ $booking->code }}">
                                    <input type="hidden" name="phone" value="{{ $phone }}">
                                    <div>
                                        <label class="label">Nominal Transfer (Rp) *</label>
                                        <input name="amount" type="number" min="1" max="{{ $sisaTagihan }}" value="{{ old('amount', $sisaTagihan) }}" required class="input">
                                    </div>
                                    <div>
                                        <label class="label">Tanggal Transfer *</label>
                                        <input name="paid_at" type="date" value="{{ old('paid_at', today()->toDateString()) }}" required class="input">
                                    </div>
                                    <div>
                                        <label class="label">Bukti Transfer (JPG/PNG/PDF, maks 5MB) *</label>
                                        <input name="proof" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" required class="input">
                                    </div>
                                    <div>
                                        <label class="label">Catatan (Opsional)</label>
                                        <textarea name="client_note" rows="2" class="input" placeholder="Misal: Transfer a.n. Budi">{{ old('client_note') }}</textarea>
                                    </div>
                                    <button class="btn btn-gold w-full">Kirim Bukti Pelunasan</button>
                                </form>
                            @endif
                        </div>
                    @elseif($booking->status === 'diterima' && $sisaTagihan <= 0)
                        <div class="card border-emerald-200 bg-emerald-50/70 p-5 text-sm text-emerald-900">
                            <p class="font-extrabold">✓ Pembayaran Sudah Lunas</p>
                            <p class="mt-1 text-xs">Terima kasih! Seluruh tagihan untuk booking ini telah terbayar lunas.</p>
                        </div>
                    @endif

                    @if($booking->status === 'diterima')
                        <div class="card p-6">
                            <h2 class="h2 mb-1">Testimoni &amp; Ulasan Acara</h2>
                            <p class="mb-4 text-xs text-stone-500">Bagikan kesan Anda atas penampilan {{ $vendorName }} untuk ditampilkan di halaman Company Profile.</p>

                            @if($booking->testimonial)
                                <div class="rounded-2xl border border-amber-200 bg-amber-50/60 p-4 text-sm">
                                    <p class="text-base text-amber-500">{{ str_repeat('★', $booking->testimonial->rating) }}{{ str_repeat('☆', max(0, 5 - $booking->testimonial->rating)) }}</p>
                                    <p class="mt-2 italic text-stone-700">“{{ $booking->testimonial->message }}”</p>
                                    <p class="mt-2 text-[11px] font-semibold text-emerald-700">✓ Testimoni Anda sudah dipublikasikan</p>
                                </div>
                            @else
                                <form method="POST" action="{{ route('booking.testimonial.store') }}" class="space-y-3.5">
                                    @csrf
                                    <input type="hidden" name="code" value="{{ $booking->code }}">
                                    <input type="hidden" name="phone" value="{{ $phone }}">
                                    <div>
                                        <label class="label">Rating Kepuasan *</label>
                                        <select name="rating" required class="input">
                                            <option value="5" @selected(old('rating', 5) == 5)>★★★★★ (5 - Sangat Puas)</option>
                                            <option value="4" @selected(old('rating') == 4)>★★★★☆ (4 - Puas)</option>
                                            <option value="3" @selected(old('rating') == 3)>★★★☆☆ (3 - Cukup)</option>
                                            <option value="2" @selected(old('rating') == 2)>★★☆☆☆ (2 - Kurang)</option>
                                            <option value="1" @selected(old('rating') == 1)>★☆☆☆☆ (1 - Tidak Puas)</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="label">Testimoni Anda *</label>
                                        <textarea name="message" rows="4" required minlength="5" maxlength="1000" class="input" placeholder="Ceritakan pengalaman Anda bersama tim kami...">{{ old('message') }}</textarea>
                                    </div>
                                    <button class="btn w-full">Kirim Testimoni</button>
                                </form>
                            @endif
                        </div>
                    @endif

                    @if($waNumber !== '')
                        <a href="https://wa.me/{{ $waNumber }}?text={{ rawurlencode("Halo {$vendorName}, saya ingin menanyakan status booking {$booking->code}.") }}" target="_blank" class="btn btn-ghost w-full">
                            💬 Hubungi Admin via WhatsApp ↗
                        </a>
                    @endif
                </div>
            </div>
        @endif
    </main>
</body>
</html>
