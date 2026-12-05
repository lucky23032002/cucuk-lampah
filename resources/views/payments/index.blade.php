@extends('layouts.app')
@section('title', 'Pembayaran')
@section('content')
@php
    $pillUrl = fn (string $st) => route('payments.index', array_filter([
        'q' => $search ?: null,
        'month' => $month ?: null,
        'status' => $st === 'all' ? null : $st,
    ]));
@endphp

@if(($counts['open'] ?? 0) > 0)
<div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-red-200 bg-red-50/80 px-5 py-3.5 text-xs text-red-900">
    <div>
        <span class="font-extrabold">{{ $counts['open'] }} Invoice Belum Lunas</span>
        <span class="ml-1 text-red-800/80">
            ({{ $counts['belum'] }} belum bayar sama sekali · {{ $counts['dp'] }} baru DP/cicilan)
        </span>
    </div>
    <div class="font-extrabold text-red-700 tabular-nums">
        Total Sisa Piutang: @rp($totalPiutang)
    </div>
</div>
@endif

<div class="card mb-5 p-4 sm:p-5">
    <form class="flex flex-wrap items-center gap-2">
        <input name="q" value="{{ $search }}" placeholder="Cari klien / no. invoice" class="input mt-0 max-w-xs flex-1">
        <input type="month" name="month" value="{{ $month }}" aria-label="Filter bulan invoice" class="input mt-0 w-44">
        <select name="status" class="input mt-0 w-48">
            @foreach(['all' => 'Semua', 'open' => 'Belum lunas (Piutang)', 'belum' => 'Belum ada DP', 'dp' => 'Sudah DP / cicilan', 'lunas' => 'Lunas'] as $k => $l)
                <option value="{{ $k }}" @selected($status === $k)>{{ $l }}</option>
            @endforeach
        </select>
        <button class="btn btn-gold btn-sm">Filter</button>
        @if($search !== '' || $month !== '' || $status !== 'all')
            <a href="{{ route('payments.index') }}" class="btn btn-ghost btn-sm text-red-600">Reset</a>
        @endif
    </form>

    <div class="mt-3.5 flex flex-wrap items-center gap-2 border-t border-stone-100 pt-3.5 text-xs">
        @foreach([
            ['all', 'Semua', 'bg-stone-700', $counts['all']],
            ['open', 'Belum Lunas (Piutang)', 'bg-red-500', $counts['open']],
            ['belum', 'Belum Bayar (0 DP)', 'bg-red-600', $counts['belum']],
            ['dp', 'Sudah DP / Cicilan', 'bg-amber-400', $counts['dp']],
            ['lunas', 'Lunas', 'bg-emerald-500', $counts['lunas']],
        ] as [$k, $label, $dot, $cnt])
            @php $active = $status === $k; @endphp
            <a href="{{ $pillUrl($k) }}" class="inline-flex items-center gap-2 rounded-full border px-3 py-1.5 font-semibold transition {{ $active ? 'border-stone-900 bg-stone-900 text-white shadow-sm' : 'border-stone-200 bg-white text-stone-600 hover:border-amber-300 hover:bg-amber-50/40' }}">
                <i class="h-2.5 w-2.5 rounded-full {{ $dot }}"></i>
                <span>{{ $label }}</span>
                <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold {{ $active ? 'bg-white/20 text-white' : 'bg-stone-100 text-stone-500' }}">{{ $cnt }}</span>
            </a>
        @endforeach
    </div>
</div>

<div class="space-y-4">
    @forelse($invoices as $i)
        @php
            $pct = $i->total ? min(round($i->paid / $i->total * 100), 100) : 0;
            $cardAccent = $i->balance <= 0
                ? 'border-l-4 border-l-emerald-500'
                : ($i->paid <= 0 ? 'border-l-4 border-l-red-500 bg-red-50/15' : 'border-l-4 border-l-amber-400');
        @endphp
        <div class="card p-5 transition hover:shadow-md {{ $cardAccent }}" x-data="{ open: false }">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('invoices.show', $i) }}" class="text-base font-extrabold text-stone-900 hover:text-amber-700">{{ $i->client_name }}</a>
                        <span class="badge {{ $i->status_class }}">{{ $i->status_label }}</span>
                        @if($i->paid <= 0 && $i->balance > 0)
                            <span class="badge bg-red-600 text-white">Belum Bayar</span>
                        @elseif($i->balance > 0)
                            <span class="badge bg-amber-100 text-amber-800">Sisa @rp($i->balance)</span>
                        @else
                            <span class="badge bg-emerald-100 text-emerald-700">Lunas ✓</span>
                        @endif
                    </div>
                    <p class="mt-0.5 text-xs text-stone-500">{{ $i->number }} · {{ $i->event_type_label }} · Acara @tgl($i->event_date)</p>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 sm:justify-end sm:gap-4">
                    <div class="text-left text-sm sm:text-right">
                        <p class="tabular-nums">Total <b>@rp($i->total)</b></p>
                        <p class="text-xs text-stone-500 tabular-nums">Dibayar @rp($i->paid) · Sisa <b class="{{ $i->balance > 0 ? 'text-red-600' : 'text-emerald-700' }}">@rp($i->balance)</b></p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        @if(auth()->user()->canAccess('invoice'))
                            <a href="{{ route('invoices.show', $i) }}" class="btn btn-ghost btn-sm">Detail Invoice →</a>
                        @endif
                        @if($i->balance > 0)
                            <button @click="open = !open" class="btn btn-gold btn-sm">+ Bayar</button>
                        @endif
                    </div>
                </div>
            </div>
            <div class="mt-4 flex items-center gap-3">
                <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-stone-100">
                    <div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-emerald-400 transition-all" style="width:{{ $pct }}%"></div>
                </div>
                <span class="w-10 text-right text-xs font-bold text-stone-500 tabular-nums">{{ $pct }}%</span>
            </div>
            @if($i->balance > 0)
                <div x-show="open" x-cloak class="mt-4 border-t border-stone-100 pt-4">@include('invoices._payment_form', ['invoice' => $i])</div>
            @endif
        </div>
    @empty
        <div class="card py-12 text-center text-stone-400">Tidak ada data pembayaran.</div>
    @endforelse
</div>
<div class="mt-4">{{ $invoices->links() }}</div>
@endsection
