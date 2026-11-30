@extends('layouts.app')
@section('title','Booking Masuk')
@section('content')
@php
    $byDate = $calendarBookings->groupBy(fn($b) => $b->event_date->format('Y-m-d'));
    $prevMonth = $start->copy()->subMonth()->format('Y-m');
    $nextMonth = $start->copy()->addMonth()->format('Y-m');
    $todayKey = now()->format('Y-m-d');
@endphp
<div class="card mb-6 p-5">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="h2">Kalender Booking</h2>
            <p class="mt-0.5 text-xs text-stone-500">Warna menunjukkan status pilihan pembayaran dari client.</p>
        </div>
        <div class="flex items-center gap-1.5 rounded-xl border border-stone-200 bg-kraton-50 p-1">
            <a class="btn btn-ghost btn-sm border-0 bg-transparent shadow-none hover:bg-white" href="{{ route('bookings.index',['month'=>$prevMonth]) }}">←</a>
            <strong class="min-w-36 text-center text-sm font-extrabold text-stone-800">{{ $start->translatedFormat('F Y') }}</strong>
            <a class="btn btn-ghost btn-sm border-0 bg-transparent shadow-none hover:bg-white" href="{{ route('bookings.index',['month'=>$nextMonth]) }}">→</a>
            <a class="btn btn-gold btn-sm ml-1" href="{{ route('bookings.index',['month'=>now()->format('Y-m')]) }}">Hari ini</a>
        </div>
    </div>
    <div class="mb-4 flex flex-wrap gap-4 text-xs font-medium text-stone-600">
        <span class="inline-flex items-center gap-2"><i class="h-3 w-3 rounded-full bg-stone-400"></i> Booking saja / tanpa DP</span>
        <span class="inline-flex items-center gap-2"><i class="h-3 w-3 rounded-full bg-amber-400"></i> DP / belum lunas</span>
        <span class="inline-flex items-center gap-2"><i class="h-3 w-3 rounded-full bg-emerald-500"></i> Lunas</span>
    </div>
    <div class="grid grid-cols-7 overflow-hidden rounded-2xl border border-stone-200 text-center text-xs font-semibold">
        @foreach(['Sen','Sel','Rab','Kam','Jum','Sab','Min'] as $wd)
            <div class="bg-stone-100/80 py-2.5 text-[11px] font-bold uppercase tracking-wider text-stone-500">{{ $wd }}</div>
        @endforeach
        @foreach($calendarDays as $day)
            @php $dateKey=$day->format('Y-m-d'); $dayBookings=$byDate->get($dateKey,collect()); $inMonth=$day->month===$start->month; $isToday=$dateKey===$todayKey; @endphp
            <div class="min-h-28 border-t border-r border-stone-200/80 p-1.5 text-left transition {{ $inMonth?'bg-white':'bg-stone-50/70 text-stone-300' }} {{ $isToday ? 'ring-2 ring-inset ring-amber-400 bg-amber-50/20' : '' }}">
                <div class="mb-1.5 flex items-center justify-between">
                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-bold {{ $isToday ? 'bg-amber-600 text-white' : '' }}">{{ $day->day }}</span>
                </div>
                @foreach($dayBookings as $b)
                    @php $color=match($b->payment_status){'lunas'=>'bg-emerald-100 text-emerald-800 border-emerald-400 hover:bg-emerald-200','dp'=>'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100',default=>'bg-stone-100 text-stone-700 border-stone-200 hover:bg-stone-200'}; @endphp
                    <a href="{{ route('bookings.show',$b) }}" title="{{ $b->client_name }} · {{ $b->payment_label }}" class="mb-1 block truncate rounded-lg border px-2 py-1 text-[10px] font-bold transition {{ $color }}">{{ $b->event_time ? $b->event_time.' ' : '' }}{{ $b->client_name }}</a>
                @endforeach
            </div>
        @endforeach
    </div>
</div>

<div class="card overflow-hidden">
    <div class="border-b border-stone-100 bg-stone-50/60 px-5 py-4"><h2 class="h2">Daftar Booking Masuk</h2></div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="border-b border-stone-200 bg-stone-50/80">
                <tr><th class="th">Kode</th><th class="th">Penyewa</th><th class="th">Acara</th><th class="th text-right">Total</th><th class="th">Pembayaran</th><th class="th">Verifikasi</th><th class="th"></th></tr>
            </thead>
            <tbody>
                @forelse($bookings as $b)
                    <tr class="border-b border-stone-100 transition last:border-0 hover:bg-amber-50/30">
                        <td class="td font-mono text-xs font-bold text-stone-900">{{ $b->code }}</td>
                        <td class="td"><span class="font-semibold text-stone-900">{{ $b->client_name }}</span><br><span class="text-xs text-stone-400">{{ $b->client_phone }}</span></td>
                        <td class="td">{{ $b->event_type ?: 'Penyewaan Penari' }}<br><span class="text-xs text-stone-400">@tgl($b->event_date)</span></td>
                        <td class="td text-right font-bold tabular-nums">@rp($b->total)</td>
                        <td class="td"><span class="badge border {{ $b->payment_color }}">{{ $b->payment_label }}</span>@if($b->payment_proof)<span class="ml-1 text-xs text-amber-700" title="Ada bukti transfer">📎</span>@endif</td>
                        <td class="td"><span class="badge {{ $b->verification_color }}">{{ $b->verification_label }}</span></td>
                        <td class="td text-right"><a class="btn btn-ghost btn-sm" href="{{ route('bookings.show',$b) }}">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="td py-10 text-center text-stone-400">Belum ada booking.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $bookings->links() }}</div>
@endsection
