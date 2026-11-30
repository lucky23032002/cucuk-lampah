@extends('layouts.app')
@section('title', 'Partner')
@section('actions')<a href="{{ route('partners.create') }}" class="btn btn-gold btn-sm">+ Partner</a>@endsection
@section('content')
<div class="card mb-4 inline-block p-4"><p class="text-xs font-semibold uppercase text-stone-500">Fee partner belum dibayar</p><p class="text-xl font-extrabold text-red-600">@rp($unpaid)</p></div>
<div class="card overflow-x-auto"><table class="w-full">
    <thead class="border-b border-stone-200 bg-stone-50"><tr><th class="th">Partner</th><th class="th">Jenis</th><th class="th">Kontak</th><th class="th">Fee</th><th class="th text-right">Invoice</th><th class="th text-right">Total Fee</th><th class="th"></th></tr></thead>
    @forelse($partners as $p)
        <tr class="border-b border-stone-100">
            <td class="td font-semibold"><a href="{{ route('partners.show', $p) }}" class="hover:text-amber-700">{{ $p->name }}</a></td>
            <td class="td">{{ $p->type }}</td>
            <td class="td">{{ $p->contact_person }}<br><span class="text-xs text-stone-400">{{ $p->phone }}</span></td>
            <td class="td">{{ $p->fee_label }}</td>
            <td class="td text-right">{{ $p->invoices_count }}</td>
            <td class="td text-right">@rp($p->invoices_sum_partner_fee)</td>
            <td class="td whitespace-nowrap text-right"><a href="{{ route('partners.show', $p) }}" class="btn btn-ghost btn-sm">Laporan</a> <a href="{{ route('partners.edit', $p) }}" class="btn btn-ghost btn-sm">Edit</a></td>
        </tr>
    @empty <tr><td colspan="7" class="td py-8 text-center text-stone-400">Belum ada partner.</td></tr> @endforelse
</table></div>
@endsection
