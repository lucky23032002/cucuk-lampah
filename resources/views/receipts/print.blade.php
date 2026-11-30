@extends('layouts.print')
@section('title', 'Kuitansi ' . $payment->receipt_number)
@section('content')
@php $inv = $payment->invoice; @endphp
<div class="flex items-center justify-between border-b-2 border-stone-800 pb-4">
    <div class="flex items-center gap-3">@if($vendor?->photo_url)<img src="{{ $vendor->photo_url }}" class="h-14 w-14 rounded object-cover" alt="">@endif<div><p class="text-lg font-extrabold">{{ $vendor?->name ?? 'Cucuk Lampah' }}</p><p class="text-xs text-stone-500">{{ $vendor?->address }}</p></div></div>
    <div class="text-right"><p class="text-2xl font-extrabold tracking-widest text-amber-700">KUITANSI</p><p class="font-semibold">{{ $payment->receipt_number }}</p></div>
</div>
<table class="my-6 w-full text-sm">
    <tr><td class="w-40 py-2 font-semibold text-stone-500">Telah terima dari</td><td>: <b>{{ $inv->client_name }}</b></td></tr>
    <tr><td class="py-2 align-top font-semibold text-stone-500">Uang sejumlah</td><td class="italic">: # {{ ucfirst(\App\Support\Fmt::terbilang((int) $payment->amount)) }} rupiah #</td></tr>
    <tr><td class="py-2 align-top font-semibold text-stone-500">Untuk pembayaran</td><td>: {{ $payment->type_label }} jasa {{ $inv->event_type_label }} ({{ $inv->number }}), acara @tgl($inv->event_date)</td></tr>
    <tr><td class="py-2 font-semibold text-stone-500">Metode</td><td>: {{ ucfirst($payment->method) }}</td></tr>
    <tr><td class="py-2 font-semibold text-stone-500">Sisa tagihan</td><td>: @rp(max($inv->total - $inv->payments->where('id', '<=', $payment->id)->sum('amount'), 0))</td></tr>
</table>
<div class="flex items-end justify-between">
    <div class="rounded-lg border-2 border-stone-800 px-6 py-3 text-2xl font-extrabold">@rp($payment->amount)</div>
    <div class="text-center text-xs"><p>{{ $vendor?->city ? $vendor->city . ', ' : '' }}@tgl($payment->paid_at)</p>
        <div class="flex h-20 items-center justify-center">@if($vendor?->signature_url)<img src="{{ $vendor->signature_url }}" class="max-h-20" alt="">@endif</div>
        <p class="font-bold underline">{{ $vendor?->signer_name ?: ($vendor?->name ?? 'Cucuk Lampah') }}</p></div>
</div>
@endsection
