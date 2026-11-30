@extends('layouts.app')
@section('title', 'Kuitansi')
@section('content')
<form class="mb-4 flex gap-2"><input name="q" value="{{ request('q') }}" placeholder="Cari no. kuitansi / klien" class="input mt-0 max-w-xs"><button class="btn">Cari</button></form>
<div class="card overflow-x-auto"><table class="w-full">
    <thead class="border-b border-stone-200 bg-stone-50"><tr><th class="th">No. Kuitansi</th><th class="th">Tanggal</th><th class="th">Klien</th><th class="th">Untuk</th><th class="th text-right">Jumlah</th><th class="th"></th></tr></thead>
    @forelse($payments as $p)
        <tr class="border-b border-stone-100">
            <td class="td font-semibold">{{ $p->receipt_number }}</td><td class="td">@tgl($p->paid_at)</td><td class="td">{{ $p->invoice->client_name }}</td>
            <td class="td">{{ $p->type_label }} · <a class="text-amber-700" href="{{ route('invoices.show', $p->invoice) }}">{{ $p->invoice->number }}</a></td>
            <td class="td text-right font-semibold">@rp($p->amount)</td>
            <td class="td text-right"><a target="_blank" href="{{ route('receipts.show', $p) }}" class="btn btn-ghost btn-sm">🖨️ Cetak</a></td>
        </tr>
    @empty <tr><td colspan="6" class="td py-10 text-center text-stone-400">Belum ada kuitansi.</td></tr> @endforelse
</table></div>
<div class="mt-4">{{ $payments->links() }}</div>
@endsection
