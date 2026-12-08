@extends('layouts.app')
@section('title', 'Dashboard')
@section('actions')
    @if(auth()->user()->isAdmin() || auth()->user()->canAccess('invoice'))
        <a href="{{ route('invoices.create') }}" class="btn btn-gold btn-sm">+ Invoice Baru</a>
    @endif
@endsection
@section('content')
<div class="bg-batik-kraton relative mb-6 flex flex-wrap items-center justify-between gap-4 overflow-hidden rounded-2xl border border-amber-500/25 px-6 py-5 text-white shadow-lg">
    <img src="{{ asset('images/logo-ij-art.png') }}" alt="" aria-hidden="true" class="pointer-events-none absolute -right-6 -top-6 h-44 w-44 select-none rounded-full object-contain opacity-15">
    <div class="relative z-10">
        <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-amber-400">{{ now()->translatedFormat('l, d F Y') }}</p>
        <h2 class="mt-1 font-serif text-2xl font-bold tracking-wide sm:text-3xl">Selamat datang, {{ auth()->user()->name }}</h2>
        <p class="mt-0.5 text-xs text-stone-300">Pantau performa omset, jadwal pertunjukan, dan progres tim dalam satu layar.</p>
    </div>
    <div class="relative z-10 flex flex-wrap gap-2">
        @if(auth()->user()->canAccess('booking') || auth()->user()->canAccess('booking_read'))
            <a href="{{ route('bookings.index') }}" class="rounded-xl border border-white/15 bg-white/10 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-white/20">Booking Masuk</a>
        @endif
        @if(auth()->user()->canAccess('schedule'))
            <a href="{{ route('schedules.index') }}" class="rounded-xl border border-amber-400/30 bg-amber-500/20 px-3.5 py-2 text-xs font-semibold text-amber-200 transition hover:bg-amber-500/30">Lihat Jadwal</a>
        @endif
    </div>
</div>

@if(auth()->user()->canAccess('booking') && ($pendingBookingCount ?? 0) > 0)
<div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-amber-300 bg-gradient-to-r from-amber-50 via-white to-amber-50/60 px-5 py-4 shadow-sm">
    <div class="flex items-start gap-3">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-500 text-base text-white shadow-sm">🔔</span>
        <div>
            <p class="text-sm font-extrabold text-stone-900">
                {{ $pendingBookingCount }} Booking Masuk Menunggu Verifikasi
            </p>
            <p class="mt-0.5 text-xs text-stone-600">
                Terbaru: <b>{{ $pendingBookings->pluck('client_name')->take(3)->join(', ') }}</b>@if($pendingBookingCount > 3), dll.@endif — mohon segera periksa dan verifikasi jadwal.
            </p>
        </div>
    </div>
    <a href="{{ $pendingBookingCount === 1 && $pendingBookings->first() ? route('bookings.show', $pendingBookings->first()) : route('bookings.index') }}" class="btn btn-gold btn-sm">
        Verifikasi Sekarang →
    </a>
</div>
@endif

@isset($stats)
<div id="dashboardFinancialSection" class="transition-opacity duration-150">
@php
    $monthLabel = $monthStart->translatedFormat('F Y');
    $shortMonth = $monthStart->translatedFormat('M Y');
    $isCurrentMonth = $month === now()->format('Y-m');
@endphp

<div class="card mb-6 flex flex-wrap items-center justify-between gap-3 px-5 py-3.5">
    <div>
        <h3 class="text-sm font-extrabold text-stone-900">Laporan Keuangan Bulan {{ $monthLabel }}</h3>
        <p class="text-xs text-stone-500">Omset, kas diterima, piutang, dan pengeluaran honor tim/partner otomatis mengikuti bulan terpilih.</p>
    </div>
    <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-center gap-2">
        <div class="flex items-center rounded-xl border border-stone-200 bg-kraton-50/70 p-1">
            <a href="{{ route('dashboard', ['month' => $prevMonth]) }}" onclick="event.preventDefault(); window.filterDashboardMonth(this.href)" title="Bulan sebelumnya" class="rounded-lg px-2.5 py-1.5 text-xs font-bold text-stone-600 transition hover:bg-white hover:text-stone-900">←</a>
            <input type="month" name="month" value="{{ $month }}" onchange="window.filterDashboardMonth('{{ route('dashboard') }}?month=' + encodeURIComponent(this.value))" aria-label="Pilih bulan dashboard" class="border-0 bg-transparent px-2 py-1 text-xs font-bold text-stone-800 focus:outline-none">
            <a href="{{ route('dashboard', ['month' => $nextMonth]) }}" onclick="event.preventDefault(); window.filterDashboardMonth(this.href)" title="Bulan berikutnya" class="rounded-lg px-2.5 py-1.5 text-xs font-bold text-stone-600 transition hover:bg-white hover:text-stone-900">→</a>
        </div>
        <a href="{{ route('dashboard', ['month' => now()->format('Y-m')]) }}" onclick="event.preventDefault(); window.filterDashboardMonth(this.href)" class="btn btn-sm {{ $isCurrentMonth ? 'btn-gold' : 'btn-ghost' }}">Bulan Ini</a>
    </form>
</div>

<div class="mb-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
    <div class="card border-t-4 border-t-amber-500 p-5 transition hover:shadow-md">
        <div class="flex items-center justify-between gap-2">
            <p class="text-[11px] font-bold uppercase tracking-wider text-stone-500">Total Omset Bulan Ini</p>
            <span class="rounded-lg bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700">{{ $stats['countMonth'] }} invoice</span>
        </div>
        <p class="mt-2.5 text-2xl font-extrabold tracking-tight text-stone-900 tabular-nums">@rp($stats['omsetMonth'])</p>
        <p class="mt-1.5 text-[11px] text-stone-400">Tagihan kotor bulan {{ $monthLabel }}</p>
    </div>

    <div class="card border-t-4 border-t-emerald-500 p-5 transition hover:shadow-md">
        <div class="flex items-center justify-between gap-2">
            <p class="text-[11px] font-bold uppercase tracking-wider text-stone-500">Total Laba Bersih</p>
            <span class="rounded-lg bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">{{ $stats['payoutTotal'] > 0 ? 'setelah tim & partner' : 'bulan ini' }}</span>
        </div>
        <p class="mt-2.5 text-2xl font-extrabold tracking-tight {{ $stats['labaBersih'] < 0 ? 'text-red-600' : 'text-stone-900' }} tabular-nums">@rp($stats['labaBersih'])</p>
        <p class="mt-1.5 text-[11px] text-stone-400">
            @if($stats['payoutTotal'] > 0)
                Omset @rp($stats['omsetMonth']) − Tim/Partner @rp($stats['payoutTotal'])
            @else
                Belum ada potongan honor tim &amp; partner
            @endif
        </p>
    </div>

    <a href="{{ route('payments.index', ['status' => 'open', 'month' => $month]) }}" class="card group block border-t-4 border-t-red-500 p-5 transition hover:-translate-y-0.5 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-red-400 sm:col-span-2 lg:col-span-1">
        <div class="flex items-center justify-between gap-2">
            <p class="text-[11px] font-bold uppercase tracking-wider text-stone-500 group-hover:text-red-700">Sisa Piutang (Belum Lunas)</p>
            <span class="rounded-lg bg-red-50 px-2 py-0.5 text-[10px] font-bold text-red-700">{{ $stats['unpaidCount'] }} belum lunas</span>
        </div>
        <p class="mt-2.5 text-2xl font-extrabold tracking-tight text-stone-900 tabular-nums">@rp($stats['piutang'])</p>
        <p class="mt-1.5 flex items-center justify-between text-[11px] text-stone-400">
            <span>Sisa tagihan klien bulan {{ $shortMonth }}</span>
            <span class="font-bold text-red-600 group-hover:underline">Cek pembayaran →</span>
        </p>
    </a>
</div>

<div class="mb-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
    <div class="card border-t-4 border-t-stone-800 p-5 transition hover:shadow-md">
        <div class="flex items-center justify-between gap-2">
            <p class="text-[11px] font-bold uppercase tracking-wider text-stone-500">Total Job Bulan Ini</p>
            <span class="rounded-lg bg-stone-100 px-2 py-0.5 text-[10px] font-bold text-stone-700">{{ $shortMonth }}</span>
        </div>
        <p class="mt-2.5 text-2xl font-extrabold tracking-tight text-stone-900 tabular-nums">{{ $stats['totalJobs'] }} Job</p>
        <p class="mt-1.5 text-[11px] text-stone-400">{{ $stats['jobsUpcoming'] }} mendatang · {{ $stats['jobsFinished'] }} selesai acara</p>
    </div>

    <a href="{{ route('schedules.index') }}" class="card group block border-t-4 border-t-amber-600 p-5 transition hover:-translate-y-0.5 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-amber-400">
        <div class="flex items-center justify-between gap-2">
            <p class="text-[11px] font-bold uppercase tracking-wider text-stone-500 group-hover:text-amber-700">Total Job Keseluruhan</p>
            <span class="rounded-lg bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-800">Semua Bulan</span>
        </div>
        <p class="mt-2.5 text-2xl font-extrabold tracking-tight text-stone-900 tabular-nums">{{ $stats['totalJobsAll'] }} Job</p>
        <p class="mt-1.5 flex items-center justify-between text-[11px] text-stone-400">
            <span>{{ $stats['jobsUpcomingAll'] }} mendatang · {{ $stats['jobsFinishedAll'] }} selesai acara</span>
            <span class="font-bold text-amber-700 group-hover:underline">Lihat semua jadwal →</span>
        </p>
    </a>
</div>

<div class="card mb-6 p-4 sm:p-5">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-stone-700">Kas Diterima &amp; Pembayaran Tim / Partner ({{ $monthLabel }})</h3>
            <p class="text-[11px] text-stone-400">Pembayaran honor penari, tim konten, dan fee partner pada bulan ini otomatis menyesuaikan laba bersih &amp; kas diterima.</p>
        </div>
        <span class="badge bg-rose-50 text-rose-700">Total Keluar: @rp($stats['payoutTotal'])</span>
    </div>
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-emerald-200/80 bg-emerald-50/50 px-4 py-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-emerald-900">💵 Diterima Bulan Ini</span>
                <span class="text-[11px] font-bold text-emerald-700">kas bersih</span>
            </div>
            <p class="mt-1 text-base font-extrabold {{ $stats['masukMonth'] < 0 ? 'text-red-600' : 'text-emerald-950' }} tabular-nums">@rp($stats['masukMonth'])</p>
            <p class="mt-0.5 text-[10px] text-emerald-700/80">Masuk klien: @rp($stats['masukGrossMonth'])</p>
        </div>
        <div class="rounded-xl border border-stone-200/80 bg-kraton-50/70 px-4 py-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-stone-600">💃 Tim Penari</span>
                <span class="text-[11px] font-bold text-stone-400">{{ $stats['payoutPenariCount'] }} dibayar</span>
            </div>
            <p class="mt-1 text-base font-extrabold text-stone-900 tabular-nums">@rp($stats['payoutPenari'])</p>
        </div>
        <div class="rounded-xl border border-stone-200/80 bg-kraton-50/70 px-4 py-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-stone-600">🎬 Tim Konten</span>
                <span class="text-[11px] font-bold text-stone-400">{{ $stats['payoutKontenCount'] }} dibayar</span>
            </div>
            <p class="mt-1 text-base font-extrabold text-stone-900 tabular-nums">@rp($stats['payoutKonten'])</p>
        </div>
        <div class="rounded-xl border border-stone-200/80 bg-kraton-50/70 px-4 py-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-stone-600">🤝 Partner</span>
                <span class="text-[11px] font-bold text-stone-400">{{ $stats['payoutPartnerCount'] }} dibayar</span>
            </div>
            <p class="mt-1 text-base font-extrabold text-stone-900 tabular-nums">@rp($stats['payoutPartner'])</p>
        </div>
    </div>
</div>

<div class="card mb-6 p-6">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="h2">Ringkasan Harian {{ $monthLabel }}</h2>
            <p class="mt-0.5 text-xs text-stone-400">Perbandingan omset invoice, kas diterima bersih, dan pembayaran tim/partner setiap tanggal di bulan terpilih.</p>
        </div>
        <div class="flex flex-wrap gap-4 text-xs font-semibold text-stone-600">
            <span class="flex items-center gap-1.5"><i class="h-2.5 w-2.5 rounded-sm bg-amber-500"></i>Omset</span>
            <span class="flex items-center gap-1.5"><i class="h-2.5 w-2.5 rounded-sm bg-emerald-500"></i>Diterima</span>
            <span class="flex items-center gap-1.5"><i class="h-2.5 w-2.5 rounded-sm bg-rose-500"></i>Bayar Tim/Partner</span>
        </div>
    </div>
    @php $max = max($days->max('omset'), $days->max('masuk'), $days->max('keluar'), 1); @endphp
    <div class="overflow-x-auto rounded-2xl bg-kraton-50/70 p-4">
        <div class="grid min-w-[680px] gap-1.5" style="grid-template-columns: repeat({{ $days->count() }}, minmax(16px, 1fr));">
            @foreach($days as $d)
                <div class="group text-center">
                    <div class="flex h-40 items-end justify-center gap-0.5 border-b border-stone-200 pb-2">
                        <div class="w-1.5 rounded-t bg-gradient-to-t from-amber-600 to-amber-400 transition-all group-hover:opacity-90 sm:w-2" style="height:{{ max($d['omset'] / $max * 100, $d['omset'] ? 4 : 0) }}%" title="{{ $d['label'] }} · Omset @rp($d['omset'])"></div>
                        <div class="w-1.5 rounded-t bg-gradient-to-t from-emerald-600 to-emerald-400 transition-all group-hover:opacity-90 sm:w-2" style="height:{{ max($d['masuk'] / $max * 100, $d['masuk'] ? 4 : 0) }}%" title="{{ $d['label'] }} · Diterima Bersih @rp($d['masuk_net']) (Masuk klien @rp($d['masuk_gross']))"></div>
                        <div class="w-1.5 rounded-t bg-gradient-to-t from-rose-600 to-rose-400 transition-all group-hover:opacity-90 sm:w-2" style="height:{{ max($d['keluar'] / $max * 100, $d['keluar'] ? 4 : 0) }}%" title="{{ $d['label'] }} · Tim & Partner @rp($d['keluar'])"></div>
                    </div>
                    <p class="mt-2 text-[10px] font-medium text-stone-500">{{ $d['day'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="card overflow-hidden lg:col-span-2">
        <div class="flex items-center justify-between border-b border-stone-100 bg-stone-50/60 px-5 py-3.5">
            <h2 class="h2">Invoice Bulan {{ $monthLabel }}</h2>
            <a href="{{ route('invoices.index') }}" class="text-xs font-bold text-amber-700 transition hover:text-amber-800">Lihat semua →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                @forelse($recent as $i)
                    <tr class="border-b border-stone-100 transition last:border-0 hover:bg-amber-50/30">
                        <td class="td">
                            <a href="{{ route('invoices.show', $i) }}" class="font-bold text-stone-900 hover:text-amber-700">{{ $i->number }}</a>
                            <p class="text-xs text-stone-500">{{ $i->client_name }} · @tgl($i->invoice_date)</p>
                        </td>
                        <td class="td text-right font-bold tabular-nums">@rp($i->total)</td>
                        <td class="td text-right"><span class="badge {{ $i->status_class }}">{{ $i->status_label }}</span></td>
                    </tr>
                @empty
                    <tr><td class="td py-10 text-center text-stone-400">Belum ada invoice di bulan {{ $monthLabel }}.</td></tr>
                @endforelse
            </table>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="border-b border-stone-100 bg-stone-50/60 px-5 py-3.5">
            <h2 class="h2">Acara Bulan {{ $monthLabel }}</h2>
        </div>
        <ul class="divide-y divide-stone-100">
            @forelse($upcoming as $i)
                <li class="px-5 py-3.5 transition hover:bg-amber-50/30">
                    <div class="flex items-start justify-between gap-2">
                        <a href="{{ route('invoices.show', $i) }}" class="font-bold text-stone-900 hover:text-amber-700">{{ $i->client_name }}</a>
                        <span class="rounded-md bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-800">@tgl($i->event_date)</span>
                    </div>
                    <p class="mt-0.5 text-xs text-stone-500">{{ $i->event_type_label }}</p>
                    <p class="mt-1 text-xs text-stone-400">Tim: {{ $i->team->map(fn($m) => $m->user->name)->join(', ') ?: 'Belum ditugaskan' }}</p>
                </li>
            @empty
                <li class="px-5 py-8 text-center text-sm text-stone-400">Tidak ada acara di bulan {{ $monthLabel }}.</li>
            @endforelse
        </ul>
    </div>
</div>
</div>
@endisset

@if(isset($editorPending))
@if(($availableEditorTasksCount ?? 0) > 0)
<div class="mt-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-amber-300 bg-amber-50/90 px-5 py-4 shadow-sm">
    <div>
        <p class="text-sm font-extrabold text-amber-950">🎬 {{ $availableEditorTasksCount }} Job Konten Tersedia Sebelum Hari H</p>
        <p class="mt-0.5 text-xs text-amber-900/80">Pilih dan ambil job yang ingin Anda kerjakan sebelum tanggal acara berlangsung.</p>
    </div>
    <a href="{{ route('editor.index', ['tab' => 'available']) }}" class="btn btn-gold btn-sm">Pilih &amp; Ambil Job →</a>
</div>
@endif
<div class="card mt-6 overflow-hidden">
    <div class="border-b border-stone-100 bg-stone-50/60 px-5 py-3.5"><h2 class="h2">Editan Belum Selesai</h2></div>
    <ul class="divide-y divide-stone-100">
        @forelse($editorPending as $t)
            <li class="flex items-center justify-between gap-3 px-5 py-3.5 transition hover:bg-stone-50">
                <div>
                    <p class="font-bold text-stone-900">{{ $t->invoice->client_name }}</p>
                    <p class="text-xs text-stone-500">Foto: <span class="font-semibold">{{ $t->photo_status }}</span> · Video: <span class="font-semibold">{{ $t->video_status }}</span></p>
                </div>
                <a class="btn btn-ghost btn-sm" href="{{ route('editor.edit', $t) }}">Buka</a>
            </li>
        @empty
            <li class="px-5 py-8 text-center text-sm text-stone-400">Semua editan beres 🎉</li>
        @endforelse
    </ul>
</div>
@endif

@if($mine->isNotEmpty())
<div class="card mt-6 overflow-hidden">
    <div class="border-b border-stone-100 bg-stone-50/60 px-5 py-3.5"><h2 class="h2">Tugas Saya</h2></div>
    <ul class="divide-y divide-stone-100">
        @foreach($mine as $m)
            <li class="px-5 py-3.5">
                <div class="flex flex-wrap items-center gap-2">
                    <p class="font-bold text-stone-900">{{ $m->invoice->client_name }}</p>
                    <span class="badge bg-amber-100 text-amber-800">{{ $m->role_label }}</span>
                </div>
                <p class="mt-1 text-xs text-stone-500">{{ $m->invoice->event_type_label }} · @tgl($m->invoice->event_date) {{ $m->invoice->event_time }} · {{ $m->invoice->event_location }}</p>
            </li>
        @endforeach
    </ul>
</div>
@elseif(!auth()->user()->canAccess('invoice') && !auth()->user()->isEditor())
<div class="card p-10 text-center text-stone-400">Belum ada tugas yang ditugaskan kepada Anda.</div>
@endif
@endsection
@push('scripts')
<script>
window.filterDashboardMonth = async function (url) {
    const section = document.getElementById('dashboardFinancialSection');
    if (!section) {
        window.location.href = url;
        return;
    }
    section.classList.add('opacity-60');
    try {
        const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        if (!res.ok) {
            window.location.href = url;
            return;
        }
        const html = await res.text();
        const doc = new DOMParser().parseFromString(html, 'text/html');
        const next = doc.getElementById('dashboardFinancialSection');
        if (next) {
            section.replaceWith(next);
            window.history.replaceState({}, '', url);
        } else {
            window.location.href = url;
        }
    } catch (_) {
        window.location.href = url;
    }
};
</script>
@endpush
