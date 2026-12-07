<div class="border-b border-stone-200 pb-5">
    <div class="flex items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            @if($vendor?->photo_url)
                <img src="{{ $vendor->photo_url }}" class="h-12 w-12 rounded-full border border-amber-400/60 object-cover" alt="">
            @endif
            <div>
                <h2 class="font-serif text-xl font-bold leading-tight text-stone-900">{{ $vendor->name }}</h2>
                <p class="text-[11px] text-stone-500">{{ $vendor->tagline ?: $vendor->address }}</p>
            </div>
        </div>
        <div class="text-right">
            <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-amber-700">Surat Perjanjian Kerja Sama</p>
            <h1 class="font-serif text-2xl font-bold tracking-wide text-stone-900">MOU</h1>
            <p class="text-xs text-stone-500">No. {{ str_replace('INV', 'MOU', $invoice->number) }}</p>
        </div>
    </div>
    <div class="mt-4 h-0.5 w-16 rounded-full bg-amber-500"></div>
</div>

<p class="mt-5 text-xs leading-relaxed text-stone-600">
    Pada hari ini, <span class="font-semibold text-stone-900">{{ $invoice->invoice_date->translatedFormat('l, d F Y') }}</span>, kedua belah pihak di bawah ini sepakat mengadakan kerja sama dengan ketentuan berikut:
</p>

<div class="mt-4 grid grid-cols-2 gap-6 text-xs">
    <div class="border-l-2 border-stone-800 pl-3.5">
        <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-stone-500">Pihak Pertama</p>
        <p class="mt-1 font-bold text-stone-900">{{ $vendor->signer_name ?: $vendor->name }}</p>
        <p class="text-stone-600">{{ $vendor->name }}</p>
        <p class="text-stone-500">{{ $vendor->address ?: '-' }}</p>
    </div>
    <div class="border-l-2 border-amber-500 pl-3.5">
        <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-amber-700">Pihak Kedua</p>
        <p class="mt-1 font-bold text-stone-900">{{ $invoice->client_name }}</p>
        <p class="text-stone-600">{{ $invoice->client_phone ?: '-' }}</p>
        <p class="text-stone-500">{{ $invoice->client_address ?: ($invoice->event_location ?: '-') }}</p>
    </div>
</div>

<div class="mt-6">
    <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-stone-500">Ketentuan Kerja Sama</p>
    <ol class="ml-4 mt-2 list-decimal space-y-1.5 text-justify text-xs leading-relaxed text-stone-700">
        @foreach(array_filter(array_map('trim', preg_split('/\r?\n/', $invoice->mou_clauses ?: \App\Models\Invoice::defaultMou()))) as $c)
            <li>{{ preg_replace('/^\d+\.\s*/', '', $c) }}</li>
        @endforeach
    </ol>
</div>

<p class="mt-4 text-xs text-stone-500">
    Demikian perjanjian ini dibuat dengan sadar dan tanpa paksaan, berlaku sejak ditandatangani kedua belah pihak.
</p>

<div class="mt-8 grid grid-cols-2 gap-12 text-center text-xs">
    <div>
        <p class="font-semibold uppercase tracking-wider text-stone-500">Pihak Pertama</p>
        <div class="flex h-20 items-center justify-center">
            @if($vendor->signature_url)<img src="{{ $vendor->signature_url }}" class="max-h-16" alt="">@endif
        </div>
        <p class="mx-auto w-44 border-t border-stone-300 pt-1.5 font-bold text-stone-900">{{ $vendor->signer_name ?: $vendor->name }}</p>
    </div>
    <div>
        <p class="font-semibold uppercase tracking-wider text-stone-500">Pihak Kedua</p>
        <div class="h-20"></div>
        <p class="mx-auto w-44 border-t border-stone-300 pt-1.5 font-bold text-stone-900">{{ $invoice->client_name }}</p>
    </div>
</div>
