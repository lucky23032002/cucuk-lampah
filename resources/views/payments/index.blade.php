@extends('layouts.app')
@section('title', 'Pembayaran')
@section('content')
<form class="mb-5 flex flex-wrap items-center gap-2">
    <input name="q" value="{{ request('q') }}" placeholder="Cari klien / no. invoice" class="input mt-0 max-w-xs">
    <select name="status" class="input mt-0 w-48">
        @foreach(['open' => 'Belum lunas', 'belum' => 'Belum ada DP', 'dp' => 'Sudah DP / cicilan', 'lunas' => 'Lunas', 'all' => 'Semua'] as $k => $l)
            <option value="{{ $k }}" @selected($status === $k)>{{ $l }}</option>
        @endforeach
    </select>
    <button class="btn">Filter</button>
</form>
<div class="space-y-4">
    @forelse($invoices as $i)
        @php $pct = $i->total ? min(round($i->paid / $i->total * 100), 100) : 0; @endphp
        <div class="card p-5 transition hover:shadow-md" x-data="{ open: false }">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('invoices.show', $i) }}" class="text-base font-extrabold text-stone-900 hover:text-amber-700">{{ $i->client_name }}</a>
                        <span class="badge {{ $i->status_class }}">{{ $i->status_label }}</span>
                    </div>
                    <p class="mt-0.5 text-xs text-stone-500">{{ $i->number }} · {{ $i->event_type_label }} · @tgl($i->event_date)</p>
                </div>
                <div class="flex items-center gap-4">
                    <div class="text-right text-sm">
                        <p class="tabular-nums">Total <b>@rp($i->total)</b></p>
                        <p class="text-xs text-stone-500 tabular-nums">Dibayar @rp($i->paid) · Sisa <b class="text-red-600">@rp($i->balance)</b></p>
                    </div>
                    @if($i->balance > 0)
                        <button @click="open = !open" class="btn btn-gold btn-sm">+ Bayar</button>
                    @endif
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
