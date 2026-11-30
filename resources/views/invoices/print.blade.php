@extends('layouts.print')
@section('title', 'Invoice ' . $invoice->number)
@section('content')
<div class="flex items-start justify-between gap-4 border-b-2 border-stone-800 pb-5">
    <div class="flex items-center gap-3">
        @if($vendor?->photo_url)<img src="{{ $vendor->photo_url }}" class="h-16 w-16 rounded object-cover" alt="">@endif
        <div><h1 class="text-xl font-extrabold">{{ $vendor->name }}</h1><p class="text-xs text-stone-500">{{ $vendor->tagline }}</p>
            <p class="max-w-xs text-xs text-stone-500">{{ $vendor->address }}</p><p class="text-xs text-stone-500">{{ $vendor->whatsapp }} {{ $vendor->email ? '· ' . $vendor->email : '' }}</p></div>
    </div>
    <div class="text-right"><p class="text-3xl font-extrabold tracking-wide text-amber-700">INVOICE</p><p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Tagihan Client / Penyewa</p><p class="font-semibold">{{ $invoice->number }}</p><p class="text-xs text-stone-500">Tanggal: @tgl($invoice->invoice_date)</p>
        @if($invoice->due_date)<p class="text-xs text-stone-500">Jatuh tempo: @tgl($invoice->due_date)</p>@endif</div>
</div>

<div class="my-5 grid grid-cols-2 gap-6">
    <div><p class="text-xs font-bold uppercase text-stone-400">Ditagihkan kepada</p><p class="font-bold">{{ $invoice->client_name }}</p><p class="text-xs text-stone-600">{{ $invoice->client_phone }}</p><p class="text-xs text-stone-600">{{ $invoice->client_address }}</p></div>
    <div><p class="text-xs font-bold uppercase text-stone-400">Acara</p><p class="font-bold">{{ $invoice->event_type_label }}</p><p class="text-xs text-stone-600">@tgl($invoice->event_date) {{ $invoice->event_time }}</p><p class="text-xs text-stone-600">{{ $invoice->event_location }}</p></div>
</div>

<table class="w-full">
    <thead><tr class="bg-stone-800 text-white"><th class="px-3 py-2 text-left text-xs">Deskripsi</th><th class="px-3 py-2 text-right text-xs">Qty</th><th class="px-3 py-2 text-right text-xs">Harga</th><th class="px-3 py-2 text-right text-xs">Jumlah</th></tr></thead>
    @foreach($invoice->items as $it)<tr class="border-b border-stone-200"><td class="px-3 py-2">{{ $it->description }}</td><td class="px-3 py-2 text-right">{{ $it->qty }}</td><td class="px-3 py-2 text-right">@rp($it->price)</td><td class="px-3 py-2 text-right">@rp($it->subtotal)</td></tr>@endforeach
</table>

<div class="ml-auto mt-3 w-64 space-y-1 text-sm">
    <div class="flex justify-between"><span>Subtotal</span><span>@rp($invoice->subtotal)</span></div>
    @if($invoice->discount)<div class="flex justify-between"><span>Diskon</span><span>− @rp($invoice->discount)</span></div>@endif
    <div class="flex justify-between border-t border-stone-300 pt-1 font-bold"><span>Total</span><span>@rp($invoice->total)</span></div>
    @foreach($invoice->payments as $p)<div class="flex justify-between text-xs text-stone-500"><span>{{ $p->type_label }} @tgl($p->paid_at)</span><span>− @rp($p->amount)</span></div>@endforeach
    <div class="flex justify-between rounded bg-amber-100 px-2 py-1 text-base font-extrabold"><span>Sisa Tagihan</span><span>@rp($invoice->balance)</span></div>
</div>
@if($invoice->status === 'lunas')<p class="mt-4 inline-block -rotate-6 rounded border-4 border-emerald-600 px-4 py-1 text-2xl font-extrabold text-emerald-600">LUNAS</p>@endif

<div class="mt-8 grid grid-cols-2 gap-6 text-xs">
    <div>
        @if($vendor->bank_account)<p class="font-bold uppercase text-stone-400">Pembayaran ke</p><p class="font-semibold">{{ $vendor->bank_name }} — {{ $vendor->bank_account }}</p><p>a.n. {{ $vendor->bank_holder }}</p>@endif
        @if($invoice->notes)<p class="mt-3 whitespace-pre-line text-stone-600">{{ $invoice->notes }}</p>@endif
        @if($vendor->invoice_note)<p class="mt-3 whitespace-pre-line text-stone-500">{{ $vendor->invoice_note }}</p>@endif
    </div>
    <div class="text-center">
        <p>{{ $vendor->city ? $vendor->city . ', ' : '' }}@tgl($invoice->invoice_date)</p>
        <div class="flex h-20 items-center justify-center">@if($vendor->signature_url)<img src="{{ $vendor->signature_url }}" class="max-h-20" alt="">@endif</div>
        <p class="font-bold underline">{{ $vendor->signer_name ?: $vendor->name }}</p><p class="text-stone-500">{{ $vendor->name }}</p>
    </div>
</div>
@endsection
