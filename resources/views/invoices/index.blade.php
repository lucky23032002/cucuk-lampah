@extends('layouts.app')
@section('title', 'Invoice Client / Penyewa')
@section('actions')<a href="{{ route('invoices.create') }}" class="btn btn-gold btn-sm">+ Invoice Penyewa Baru</a>@endsection
@section('content')
<form class="mb-5 flex flex-wrap items-center gap-2">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama penyewa / no. invoice" class="input mt-0 max-w-xs">
    <select name="status" class="input mt-0 w-44">
        <option value="">Semua status</option>
        @foreach(['booking' => 'Booking saja', 'belum' => 'Belum bayar', 'dp' => 'DP / cicilan', 'lunas' => 'Lunas'] as $k => $l)
            <option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>
        @endforeach
    </select>
    <select name="type" class="input mt-0 w-44">
        <option value="">Semua jenis</option>
        @foreach(\App\Models\Package::CATEGORIES as $k => $l)
            <option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option>
        @endforeach
    </select>
    <button class="btn">Filter</button>
</form>
<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="border-b border-stone-200 bg-stone-50/80">
                <tr><th class="th">Invoice</th><th class="th">Client / Penyewa</th><th class="th">Acara</th><th class="th text-right">Total</th><th class="th text-right">Sisa</th><th class="th">Status</th><th class="th"></th></tr>
            </thead>
            <tbody>
                @forelse($invoices as $i)
                    <tr class="border-b border-stone-100 transition last:border-0 hover:bg-amber-50/30">
                        <td class="td"><a href="{{ route('invoices.show', $i) }}" class="font-bold text-stone-900 hover:text-amber-700">{{ $i->number }}</a><br><span class="text-xs text-stone-400">@tgl($i->invoice_date)</span></td>
                        <td class="td font-medium">{{ $i->client_name }}@if($i->partner)<br><span class="text-xs text-stone-400">via {{ $i->partner->name }}</span>@endif</td>
                        <td class="td">{{ $i->event_type_label }}<br><span class="text-xs text-stone-400">@tgl($i->event_date)</span></td>
                        <td class="td text-right font-bold tabular-nums">@rp($i->total)</td>
                        <td class="td text-right tabular-nums">@rp($i->balance)</td>
                        <td class="td"><span class="badge {{ $i->status_class }}">{{ $i->status_label }}</span></td>
                        <td class="td whitespace-nowrap text-right">
                            <div class="inline-flex items-center gap-1.5">
                                @if(auth()->user()->isAdmin())
                                    <a href="{{ route('invoices.edit', $i) }}" class="btn btn-ghost btn-sm border-amber-200 text-amber-700 hover:border-amber-400 hover:bg-amber-50">Edit</a>
                                @endif
                                <a href="{{ route('invoices.show', $i) }}" class="btn btn-ghost btn-sm">Detail</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="td py-12 text-center text-stone-400">Belum ada invoice untuk client / penyewa.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $invoices->links() }}</div>
@endsection
