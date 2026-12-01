@extends('layouts.app')
@section('title', 'Laporan Partner: ' . $partner->name)
@section('actions')<a href="{{ route('partners.index') }}" class="btn btn-ghost btn-sm">← Partner</a>@endsection
@section('content')
<form class="mb-4 flex flex-wrap items-end gap-3">
    <x-field name="from" label="Dari" type="date" :value="$from" /><x-field name="to" label="Sampai" type="date" :value="$to" />
    <button class="btn">Filter</button>
</form>
<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
    @foreach([['Invoice', $invoices->count(), false], ['Nilai Invoice', $invoices->sum('total'), true], ['Total Fee', $invoices->sum('partner_fee'), true], ['Fee Belum Dibayar', $invoices->whereNull('partner_fee_paid_at')->sum('partner_fee'), true]] as [$l, $v, $rp])
        <div class="card p-4"><p class="text-xs font-semibold uppercase text-stone-500">{{ $l }}</p><p class="text-lg font-extrabold">{{ $rp ? 'Rp ' . number_format($v, 0, ',', '.') : $v }}</p></div>
    @endforeach
</div>
<div class="card overflow-x-auto"><table class="w-full">
    <thead class="border-b border-stone-200 bg-stone-50"><tr><th class="th">Invoice</th><th class="th">Klien</th><th class="th text-right">Total</th><th class="th text-right">Fee</th><th class="th">Status Fee</th><th class="th"></th></tr></thead>
    @forelse($invoices as $i)
        <tr class="border-b border-stone-100">
            <td class="td"><a href="{{ route('invoices.show', $i) }}" class="font-semibold hover:text-amber-700">{{ $i->number }}</a><br><span class="text-xs text-stone-400">@tgl($i->invoice_date)</span></td>
            <td class="td">{{ $i->client_name }}</td><td class="td text-right">@rp($i->total)</td><td class="td text-right font-semibold">@rp($i->partner_fee)</td>
            <td class="td">@if($i->partner_fee_paid_at)<span class="badge bg-emerald-100 text-emerald-700">Dibayar @tgl($i->partner_fee_paid_at)</span>@else<span class="badge bg-red-100 text-red-700">Belum</span>@endif</td>
            <td class="td whitespace-nowrap text-right">
                <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                    @if($i->partner_fee_paid_at)
                        <a href="{{ route('receipts.partner.show', $i) }}" target="_blank" class="btn btn-ghost btn-sm">🖨️ Kuitansi</a>
                        @if($i->wa_partner_receipt_url)
                            <a href="{{ $i->wa_partner_receipt_url }}" target="_blank" class="btn btn-sm bg-emerald-600 hover:bg-emerald-700">📤 Kirim WA</a>
                        @else
                            <a href="{{ route('partners.edit', $partner) }}" class="text-[11px] font-semibold text-amber-700 hover:underline" title="Isi No. WhatsApp agar bisa kirim kuitansi via WA">Isi No. WA →</a>
                        @endif
                    @endif
                    <form method="POST" action="{{ route('invoices.partnerfee.pay', $i) }}" class="inline-flex gap-1">@csrf
                        @unless($i->partner_fee_paid_at)<select name="method" class="rounded border border-stone-300 px-1 text-xs"><option value="tunai">Kas</option><option value="transfer">Bank</option></select>@endunless
                        <button class="btn btn-ghost btn-sm" @disabled($i->partner_fee <= 0)>{{ $i->partner_fee_paid_at ? 'Batalkan' : 'Bayar Fee' }}</button></form>
                </div>
            </td>
        </tr>
    @empty <tr><td colspan="6" class="td py-8 text-center text-stone-400">Belum ada invoice dari partner ini.</td></tr> @endforelse
</table></div>
@endsection
