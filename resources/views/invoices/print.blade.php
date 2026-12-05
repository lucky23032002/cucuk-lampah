@extends('layouts.print')
@section('title', 'MOU & Invoice ' . $invoice->number)
@section('content')
{{-- Halaman 1: MOU --}}
<section>
    @include('invoices._mou_content')
</section>

{{-- Halaman 2: Invoice --}}
<section class="mt-12 border-t border-dashed border-stone-300 pt-10 print:mt-0 print:border-0 print:pt-0" style="break-before: page; page-break-before: always;">
    <div class="border-b border-stone-200 pb-5">
        <div class="flex items-start justify-between gap-4">
            <div class="flex items-center gap-3.5">
                @if($vendor?->photo_url)
                    <img src="{{ $vendor->photo_url }}" class="h-14 w-14 rounded-full border border-amber-400/60 object-cover" alt="">
                @endif
                <div>
                    <h2 class="font-serif text-2xl font-bold leading-tight text-stone-900">{{ $vendor->name }}</h2>
                    @if($vendor->tagline)<p class="text-xs text-stone-500">{{ $vendor->tagline }}</p>@endif
                    <p class="mt-0.5 max-w-xs text-[11px] text-stone-500">{{ $vendor->address }}</p>
                    <p class="text-[11px] text-stone-500">{{ $vendor->whatsapp }} {{ $vendor->email ? '· ' . $vendor->email : '' }}</p>
                </div>
            </div>
            <div class="text-right">
                <h1 class="font-serif text-4xl font-bold tracking-wide text-amber-700">INVOICE</h1>
                <p class="text-xs font-bold text-stone-900">{{ $invoice->number }}</p>
                <p class="mt-1 text-[11px] text-stone-500">Tanggal: @tgl($invoice->invoice_date)</p>
                @if($invoice->due_date)<p class="text-[11px] text-stone-500">Jatuh tempo: @tgl($invoice->due_date)</p>@endif
            </div>
        </div>
        <div class="mt-4 h-0.5 w-16 rounded-full bg-amber-500"></div>
    </div>

    <div class="my-6 grid grid-cols-2 gap-6 text-xs">
        <div class="border-l-2 border-amber-500 pl-3.5">
            <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-amber-700">Ditagihkan Kepada</p>
            <p class="mt-1 text-sm font-bold text-stone-900">{{ $invoice->client_name }}</p>
            @if($invoice->client_phone)<p class="text-stone-600">{{ $invoice->client_phone }}</p>@endif
            @if($invoice->client_address)<p class="text-stone-500">{{ $invoice->client_address }}</p>@endif
        </div>
        <div class="border-l-2 border-stone-800 pl-3.5">
            <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-stone-500">Detail Acara</p>
            <p class="mt-1 text-sm font-bold text-stone-900">{{ $invoice->event_type_label }}</p>
            <p class="text-stone-600">@tgl($invoice->event_date) {{ $invoice->event_time }}</p>
            @if($invoice->event_location)<p class="text-stone-500">{{ $invoice->event_location }}</p>@endif
        </div>
    </div>

    <table class="w-full text-xs sm:text-sm">
        <thead>
            <tr class="border-y border-stone-300 bg-stone-50 text-stone-600">
                <th class="px-3 py-2.5 text-left text-[10px] font-bold uppercase tracking-wider">Deskripsi</th>
                <th class="px-3 py-2.5 text-right text-[10px] font-bold uppercase tracking-wider">Qty</th>
                <th class="px-3 py-2.5 text-right text-[10px] font-bold uppercase tracking-wider">Harga</th>
                <th class="px-3 py-2.5 text-right text-[10px] font-bold uppercase tracking-wider">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $it)
                <tr class="border-b border-stone-200/70">
                    <td class="px-3 py-2.5 font-medium text-stone-900">{{ $it->description }}</td>
                    <td class="px-3 py-2.5 text-right tabular-nums text-stone-600">{{ $it->qty }}</td>
                    <td class="px-3 py-2.5 text-right tabular-nums text-stone-600">@rp($it->price)</td>
                    <td class="px-3 py-2.5 text-right font-semibold tabular-nums text-stone-900">@rp($it->subtotal)</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="mt-6 grid grid-cols-2 items-start gap-8">
        <div class="space-y-3 text-xs">
            @if($invoice->status === 'lunas')
                <div class="inline-block -rotate-3 rounded-lg border-2 border-emerald-600 px-3.5 py-1 text-lg font-extrabold tracking-widest text-emerald-700">
                    LUNAS
                </div>
            @endif

            @if($vendor->bank_account || $vendor->dana_number)
                <div class="space-y-2 border-l-2 border-amber-500 pl-3.5">
                    <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-amber-700">Pembayaran Ke</p>
                    @if($vendor->bank_account)
                        <div>
                            <p class="font-bold text-stone-900">{{ $vendor->bank_name }} — {{ $vendor->bank_account }}</p>
                            <p class="text-stone-600">a.n. {{ $vendor->bank_holder ?: $vendor->name }}</p>
                        </div>
                    @endif
                    @if($vendor->dana_number)
                        <div>
                            <p class="font-bold text-stone-900">DANA — {{ $vendor->dana_number }}</p>
                            <p class="text-stone-600">a.n. {{ $vendor->dana_holder ?: ($vendor->bank_holder ?: $vendor->name) }}</p>
                        </div>
                    @endif
                </div>
            @endif

            @if($invoice->notes)<p class="whitespace-pre-line text-stone-600">{{ $invoice->notes }}</p>@endif
            @if($vendor->invoice_note)<p class="whitespace-pre-line text-stone-500">{{ $vendor->invoice_note }}</p>@endif
        </div>

        <div class="space-y-1.5 text-xs sm:text-sm">
            <div class="flex justify-between text-stone-600"><span>Subtotal</span><span class="tabular-nums">@rp($invoice->subtotal)</span></div>
            @if($invoice->discount)<div class="flex justify-between text-red-600"><span>Diskon</span><span class="tabular-nums">− @rp($invoice->discount)</span></div>@endif
            <div class="flex justify-between border-t border-stone-300 pt-2 font-bold text-stone-900"><span>Total</span><span class="tabular-nums">@rp($invoice->total)</span></div>
            @foreach($invoice->payments as $p)
                <div class="flex justify-between text-xs text-emerald-700"><span>{{ $p->type_label }} · @tgl($p->paid_at)</span><span class="tabular-nums">− @rp($p->amount)</span></div>
            @endforeach
            <div class="mt-2 flex items-center justify-between rounded-lg border border-amber-300 bg-amber-50 px-3.5 py-2 font-extrabold text-stone-900">
                <span>Sisa Tagihan</span>
                <span class="tabular-nums text-amber-800">@rp($invoice->balance)</span>
            </div>
        </div>
    </div>

    <div class="mt-10 flex justify-end text-xs">
        <div class="w-52 text-center">
            <p class="text-stone-500">{{ $vendor->city ? $vendor->city . ', ' : '' }}@tgl($invoice->invoice_date)</p>
            <div class="flex h-20 items-center justify-center">
                @if($vendor->signature_url)<img src="{{ $vendor->signature_url }}" class="max-h-16" alt="">@endif
            </div>
            <p class="border-t border-stone-300 pt-1.5 font-bold text-stone-900">{{ $vendor->signer_name ?: $vendor->name }}</p>
            <p class="text-[11px] text-stone-500">{{ $vendor->name }}</p>
        </div>
    </div>
</section>
@endsection
