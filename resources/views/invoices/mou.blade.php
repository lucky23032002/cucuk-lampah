@extends('layouts.print')
@section('title', 'MOU ' . $invoice->number)
@section('content')
<div class="text-center"><h1 class="text-lg font-extrabold uppercase underline">Surat Perjanjian Kerja Sama (MOU)</h1><p class="text-xs text-stone-500">No. {{ str_replace('INV', 'MOU', $invoice->number) }}</p></div>

<p class="mt-6">Pada hari ini, <b>{{ $invoice->invoice_date->translatedFormat('l, d F Y') }}</b>, yang bertanda tangan di bawah ini:</p>
<table class="my-3 ml-4 text-sm">
    <tr><td class="pr-3 align-top">1.</td><td class="pr-3 align-top font-semibold">Nama</td><td>: {{ $vendor->signer_name ?: $vendor->name }}</td></tr>
    <tr><td></td><td class="pr-3 align-top font-semibold">Usaha</td><td>: {{ $vendor->name }}</td></tr>
    <tr><td></td><td class="pr-3 align-top font-semibold">Alamat</td><td>: {{ $vendor->address }}</td></tr>
    <tr><td></td><td colspan="2" class="pb-2 italic">selanjutnya disebut <b>PIHAK PERTAMA</b>.</td></tr>
    <tr><td class="pr-3 align-top">2.</td><td class="pr-3 align-top font-semibold">Nama</td><td>: {{ $invoice->client_name }}</td></tr>
    <tr><td></td><td class="pr-3 align-top font-semibold">No. HP</td><td>: {{ $invoice->client_phone }}</td></tr>
    <tr><td></td><td class="pr-3 align-top font-semibold">Alamat</td><td>: {{ $invoice->client_address }}</td></tr>
    <tr><td></td><td colspan="2" class="italic">selanjutnya disebut <b>PIHAK KEDUA</b>.</td></tr>
</table>
<p>Kedua belah pihak sepakat mengadakan kerja sama jasa dokumentasi dengan rincian sebagai berikut:</p>
<table class="my-3 ml-4 text-sm">
    <tr><td class="pr-3 font-semibold">Jenis Acara</td><td>: {{ $invoice->event_type_label }}{{ $invoice->package ? ' — ' . $invoice->package->name : '' }}</td></tr>
    <tr><td class="pr-3 font-semibold">Tanggal / Jam</td><td>: @tgl($invoice->event_date) {{ $invoice->event_time }}</td></tr>
    <tr><td class="pr-3 font-semibold">Lokasi</td><td>: {{ $invoice->event_location ?: '-' }}</td></tr>
    <tr><td class="pr-3 align-top font-semibold">Layanan</td><td>: {{ $invoice->items->pluck('description')->join('; ') }}</td></tr>
    <tr><td class="pr-3 font-semibold">Total Biaya</td><td>: <b>@rp($invoice->total)</b> ({{ ucfirst(\App\Support\Fmt::terbilang((int) $invoice->total)) }} rupiah)</td></tr>
    <tr><td class="pr-3 font-semibold">Pembayaran</td><td>: DP @rp($invoice->payments->first()->amount ?? 0) · Terbayar @rp($invoice->paid) · Sisa @rp($invoice->balance)</td></tr>
</table>

<p class="mt-4 font-bold">Ketentuan:</p>
<ol class="ml-6 list-decimal space-y-1.5 text-justify">
    @foreach(array_filter(array_map('trim', preg_split('/\r?\n/', $invoice->mou_clauses ?: \App\Models\Invoice::defaultMou()))) as $c)<li>{{ $c }}</li>@endforeach
</ol>
<p class="mt-4">Demikian perjanjian ini dibuat dalam keadaan sadar dan tanpa paksaan, serta berlaku sejak ditandatangani kedua belah pihak.</p>

<div class="mt-8 grid grid-cols-2 text-center">
    <div><p class="font-bold">PIHAK PERTAMA</p><div class="flex h-24 items-center justify-center">@if($vendor->signature_url)<img src="{{ $vendor->signature_url }}" class="max-h-20" alt="">@endif</div><p class="font-bold underline">{{ $vendor->signer_name ?: $vendor->name }}</p></div>
    <div><p class="font-bold">PIHAK KEDUA</p><div class="h-24"></div><p class="font-bold underline">{{ $invoice->client_name }}</p></div>
</div>
@endsection
