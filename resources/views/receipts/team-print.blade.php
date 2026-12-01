@extends('layouts.print')
@section('title', 'Kuitansi ' . $receiptNumber)
@section('content')
<div class="border-b border-stone-200 pb-5">
    <div class="flex items-start justify-between gap-4">
        <div class="flex items-center gap-3.5">
            @if($vendor?->photo_url)
                <img src="{{ $vendor->photo_url }}" class="h-14 w-14 rounded-full border border-amber-400/60 object-cover" alt="">
            @endif
            <div>
                <h2 class="font-serif text-2xl font-bold leading-tight text-stone-900">{{ $vendor?->name ?? 'Cucuk Lampah' }}</h2>
                @if($vendor?->tagline)<p class="text-xs text-stone-500">{{ $vendor->tagline }}</p>@endif
                <p class="mt-0.5 max-w-xs text-[11px] text-stone-500">{{ $vendor?->address }}</p>
            </div>
        </div>
        <div class="text-right">
            <h1 class="font-serif text-3xl font-bold tracking-wider text-amber-700">KUITANSI</h1>
            <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-stone-500">Bukti Pembayaran Honor / Fee</p>
            <p class="mt-1 text-xs font-bold text-stone-900">{{ $receiptNumber }}</p>
            <p class="text-[11px] text-stone-500">Tanggal: @tgl($paidAt)</p>
        </div>
    </div>
    <div class="mt-4 h-0.5 w-16 rounded-full bg-amber-500"></div>
</div>

<div class="my-6 space-y-4">
    <table class="w-full text-xs sm:text-sm">
        <tr class="border-b border-stone-100">
            <td class="w-44 py-2.5 font-semibold text-stone-500">Sudah dibayarkan kepada</td>
            <td class="py-2.5 font-bold text-stone-900">
                : {{ $recipientName }}
                <span class="ml-1.5 inline-block rounded-full border border-amber-300 bg-amber-50 px-2.5 py-0.5 text-[10px] font-bold text-amber-800">{{ $recipientRole }}</span>
            </td>
        </tr>
        <tr class="border-b border-stone-100">
            <td class="py-2.5 align-top font-semibold text-stone-500">Uang sejumlah</td>
            <td class="py-2.5 italic text-stone-800">: # {{ ucfirst(\App\Support\Fmt::terbilang((int) $amount)) }} rupiah #</td>
        </tr>
        <tr class="border-b border-stone-100">
            <td class="py-2.5 align-top font-semibold text-stone-500">Untuk pembayaran</td>
            <td class="py-2.5 text-stone-800">: {{ $purpose }}</td>
        </tr>
        <tr class="border-b border-stone-100">
            <td class="py-2.5 font-semibold text-stone-500">Tanggal &amp; Lokasi Acara</td>
            <td class="py-2.5 text-stone-700">: @tgl($invoice->event_date) {{ $invoice->event_time ? '· '.$invoice->event_time : '' }}{{ $invoice->event_location ? ' · '.$invoice->event_location : '' }}</td>
        </tr>
    </table>
</div>

<div class="mt-8 flex flex-wrap items-end justify-between gap-6">
    <div class="space-y-2.5">
        <div class="inline-block -rotate-2 rounded-lg border-2 border-emerald-600 px-3 py-0.5 text-xs font-extrabold tracking-widest text-emerald-700">
            LUNAS DIBAYAR
        </div>
        <div class="rounded-xl border border-amber-300 bg-amber-50 px-6 py-3">
            <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-amber-800">Nominal Diterima</p>
            <p class="mt-0.5 text-2xl font-extrabold tabular-nums text-stone-900">@rp($amount)</p>
        </div>
    </div>

    <div class="w-52 text-center text-xs">
        <p class="text-stone-500">{{ $vendor?->city ? $vendor->city . ', ' : '' }}@tgl($paidAt)</p>
        <div class="flex h-20 items-center justify-center">
            @if($vendor?->signature_url)<img src="{{ $vendor->signature_url }}" class="max-h-16" alt="">@endif
        </div>
        <p class="border-t border-stone-300 pt-1.5 font-bold text-stone-900">{{ $vendor?->signer_name ?: ($vendor?->name ?? 'Cucuk Lampah') }}</p>
        <p class="text-[11px] text-stone-500">{{ $vendor?->name ?? 'Cucuk Lampah' }}</p>
    </div>
</div>

@if(!empty($waUrl))
<div class="no-print mt-8 flex justify-end border-t border-stone-200 pt-4">
    <a href="{{ $waUrl }}" target="_blank" class="inline-flex items-center gap-2 rounded-full bg-emerald-600 px-5 py-2.5 text-xs font-bold text-white shadow transition hover:bg-emerald-700">
        📤 Kirim Kuitansi ke WhatsApp {{ $recipientName }} →
    </a>
</div>
@endif
@endsection
