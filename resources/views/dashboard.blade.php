@extends('layouts.app')
@section('title', 'Dashboard')
@section('actions')
    @if(auth()->user()->isAdmin() || auth()->user()->canAccess('invoice'))
        <a href="{{ route('invoices.create') }}" class="btn btn-gold btn-sm">+ Invoice Baru</a>
    @endif
@endsection
@section('content')
<div class="relative mb-6 flex flex-wrap items-center justify-between gap-4 overflow-hidden rounded-2xl bg-kraton-950 bg-kawung px-6 py-5 text-white shadow-lg">
    <img src="{{ asset('images/logo-ij-art.png') }}" alt="" aria-hidden="true" class="pointer-events-none absolute -right-6 -top-6 h-44 w-44 select-none rounded-full object-contain opacity-15">
    <div class="relative z-10">
        <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-amber-400">{{ now()->translatedFormat('l, d F Y') }}</p>
        <h2 class="mt-1 font-serif text-2xl font-bold tracking-wide sm:text-3xl">Selamat datang, {{ auth()->user()->name }}</h2>
        <p class="mt-0.5 text-xs text-stone-300">Pantau performa omset, jadwal pertunjukan, dan progres tim dalam satu layar.</p>
    </div>
    <div class="relative z-10 flex flex-wrap gap-2">
        @if(auth()->user()->canAccess('booking'))
            <a href="{{ route('bookings.index') }}" class="rounded-xl border border-white/15 bg-white/10 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-white/20">Booking Masuk</a>
        @endif
        @if(auth()->user()->canAccess('schedule'))
            <a href="{{ route('schedules.index') }}" class="rounded-xl border border-amber-400/30 bg-amber-500/20 px-3.5 py-2 text-xs font-semibold text-amber-200 transition hover:bg-amber-500/30">Lihat Jadwal</a>
        @endif
    </div>
</div>

@isset($stats)
<div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
    @foreach([
        ['Omset 8 Hari', $stats['omset8'], $stats['count8'].' invoice', 'border-t-amber-500', 'text-amber-700 bg-amber-50'],
        ['Diterima 8 Hari', $stats['masuk8'], 'kas masuk', 'border-t-emerald-500', 'text-emerald-700 bg-emerald-50'],
        ['Total Omset', $stats['omsetTotal'], 'seluruh invoice', 'border-t-stone-800', 'text-stone-700 bg-stone-100'],
        ['Piutang', $stats['piutang'], 'belum dibayar klien', 'border-t-red-500', 'text-red-700 bg-red-50'],
    ] as [$l, $v, $s, $borderClass, $pillClass])
        <div class="card border-t-4 {{ $borderClass }} p-5 transition hover:shadow-md">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold uppercase tracking-wider text-stone-500">{{ $l }}</p>
                <span class="rounded-lg px-2 py-0.5 text-[10px] font-bold {{ $pillClass }}">{{ $s }}</span>
            </div>
            <p class="mt-2.5 text-2xl font-extrabold tracking-tight text-stone-900 tabular-nums">@rp($v)</p>
        </div>
    @endforeach
</div>

<div class="card mb-6 p-6">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="h2">Ringkasan 8 Hari Terakhir</h2>
            <p class="mt-0.5 text-xs text-stone-400">Perbandingan nilai omset invoice dan kas diterima per hari.</p>
        </div>
        <div class="flex gap-4 text-xs font-semibold text-stone-600">
            <span class="flex items-center gap-1.5"><i class="h-2.5 w-2.5 rounded-sm bg-amber-500"></i>Omset</span>
            <span class="flex items-center gap-1.5"><i class="h-2.5 w-2.5 rounded-sm bg-emerald-500"></i>Diterima</span>
        </div>
    </div>
    @php $max = max($days->max('omset'), $days->max('masuk'), 1); @endphp
    <div class="grid grid-cols-8 gap-2 rounded-2xl bg-kraton-50/70 p-4">
        @foreach($days as $d)
            <div class="group text-center">
                <div class="flex h-40 items-end justify-center gap-1 border-b border-stone-200 pb-2">
                    <div class="w-3 rounded-t-md bg-gradient-to-t from-amber-600 to-amber-400 transition-all group-hover:opacity-90 sm:w-5" style="height:{{ max($d['omset'] / $max * 100, $d['omset'] ? 4 : 0) }}%" title="Omset @rp($d['omset'])"></div>
                    <div class="w-3 rounded-t-md bg-gradient-to-t from-emerald-600 to-emerald-400 transition-all group-hover:opacity-90 sm:w-5" style="height:{{ max($d['masuk'] / $max * 100, $d['masuk'] ? 4 : 0) }}%" title="Diterima @rp($d['masuk'])"></div>
                </div>
                <p class="mt-2 text-[10px] font-medium text-stone-500 sm:text-xs">{{ $d['label'] }}</p>
                <p class="hidden text-[10px] font-bold text-stone-700 tabular-nums sm:block">{{ $d['omset'] ? number_format($d['omset'] / 1000, 0, ',', '.') . 'k' : '–' }}</p>
            </div>
        @endforeach
    </div>
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="card overflow-hidden lg:col-span-2">
        <div class="flex items-center justify-between border-b border-stone-100 bg-stone-50/60 px-5 py-3.5">
            <h2 class="h2">Invoice Terbaru</h2>
            <a href="{{ route('invoices.index') }}" class="text-xs font-bold text-amber-700 transition hover:text-amber-800">Lihat semua →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                @forelse($recent as $i)
                    <tr class="border-b border-stone-100 transition last:border-0 hover:bg-amber-50/30">
                        <td class="td">
                            <a href="{{ route('invoices.show', $i) }}" class="font-bold text-stone-900 hover:text-amber-700">{{ $i->number }}</a>
                            <p class="text-xs text-stone-500">{{ $i->client_name }}</p>
                        </td>
                        <td class="td text-right font-bold tabular-nums">@rp($i->total)</td>
                        <td class="td text-right"><span class="badge {{ $i->status_class }}">{{ $i->status_label }}</span></td>
                    </tr>
                @empty
                    <tr><td class="td py-10 text-center text-stone-400">Belum ada invoice.</td></tr>
                @endforelse
            </table>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="border-b border-stone-100 bg-stone-50/60 px-5 py-3.5">
            <h2 class="h2">Acara Mendatang</h2>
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
                <li class="px-5 py-8 text-center text-sm text-stone-400">Tidak ada acara mendatang.</li>
            @endforelse
        </ul>
    </div>
</div>
@endisset

@if(isset($editorPending))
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
