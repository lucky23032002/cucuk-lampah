@extends('layouts.app')
@section('title', $invoice->number)
@section('actions')
    <a href="{{ route('invoices.index') }}" class="btn btn-ghost btn-sm">← Daftar</a>
    @if(auth()->user()->isAdmin())<a href="{{ route('invoices.edit', $invoice) }}" class="btn btn-ghost btn-sm">Edit</a>@endif
@endsection
@section('content')
<div class="mb-5 flex flex-wrap gap-2">
    <a href="{{ route('invoices.print', $invoice) }}" target="_blank" class="btn btn-sm">🖨️ Cetak MOU &amp; Invoice</a>
    @if($invoice->client_phone)
        <a href="{{ $invoice->wa_document_url }}" target="_blank" class="btn btn-gold btn-sm">📤 Kirim MOU &amp; Invoice ke Client</a>
        <a href="{{ $invoice->wa_url }}" target="_blank" class="btn btn-sm bg-emerald-600 hover:bg-emerald-700">💬 Reminder WhatsApp</a>
    @endif
    @if(auth()->user()->isAdmin())<form method="POST" action="{{ route('invoices.destroy', $invoice) }}" onsubmit="return confirm('Hapus invoice, seluruh pembayaran, dan jurnalnya?')" class="ml-auto">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Hapus</button></form>@endif
</div>

<div class="grid gap-5 lg:grid-cols-3">
    <div class="space-y-5 lg:col-span-2">
        <div class="card p-5">
            <div class="flex flex-wrap items-start justify-between gap-2"><div><h2 class="text-xl font-extrabold">{{ $invoice->client_name }}</h2><p class="text-sm text-stone-500">{{ $invoice->client_phone }} {{ $invoice->client_address ? '· ' . $invoice->client_address : '' }}</p></div>
                <span class="badge {{ $invoice->status_class }} text-sm">{{ $invoice->status_label }}</span></div>
            <dl class="mt-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                <div><dt class="label">Tgl Invoice</dt><dd>@tgl($invoice->invoice_date)</dd></div>
                <div><dt class="label">Acara</dt><dd>{{ $invoice->event_type_label }}</dd></div>
                <div><dt class="label">Tanggal Acara</dt><dd>@tgl($invoice->event_date) {{ $invoice->event_time }}</dd></div>
                <div><dt class="label">Lokasi</dt><dd>{{ $invoice->event_location ?: '-' }}</dd></div>
            </dl>
        </div>

        <div class="card overflow-x-auto">
            <table class="w-full">
                <thead class="border-b border-stone-200 bg-stone-50"><tr><th class="th">Item</th><th class="th text-right">Qty</th><th class="th text-right">Harga</th><th class="th text-right">Subtotal</th></tr></thead>
                @foreach($invoice->items as $it)<tr class="border-b border-stone-100"><td class="td">{{ $it->description }}</td><td class="td text-right">{{ $it->qty }}</td><td class="td text-right">@rp($it->price)</td><td class="td text-right">@rp($it->subtotal)</td></tr>@endforeach
                <tr><td colspan="3" class="td text-right">Subtotal</td><td class="td text-right">@rp($invoice->subtotal)</td></tr>
                @if($invoice->discount)<tr><td colspan="3" class="td text-right">Diskon</td><td class="td text-right text-red-600">− @rp($invoice->discount)</td></tr>@endif
                <tr class="font-bold"><td colspan="3" class="td text-right">Total</td><td class="td text-right">@rp($invoice->total)</td></tr>
                <tr><td colspan="3" class="td text-right">Sudah dibayar</td><td class="td text-right text-emerald-700">@rp($invoice->paid)</td></tr>
                <tr class="font-bold"><td colspan="3" class="td text-right">Sisa</td><td class="td text-right text-red-600">@rp($invoice->balance)</td></tr>
            </table>
        </div>

        <div class="card p-5">
            <h2 class="h2 mb-3">Riwayat Pembayaran</h2>
            <div class="overflow-x-auto"><table class="w-full">
                @forelse($invoice->payments as $p)
                    <tr class="border-b border-stone-100">
                        <td class="td">@tgl($p->paid_at)<br><span class="text-xs text-stone-400">{{ $p->receipt_number }}</span></td>
                        <td class="td"><span class="badge bg-stone-100 text-stone-700">{{ $p->type_label }}</span> <span class="text-xs text-stone-400">{{ $p->method }}</span>@if($p->note)<br><span class="text-xs text-stone-400">{{ $p->note }}</span>@endif</td>
                        <td class="td text-right font-semibold">@rp($p->amount)</td>
                        <td class="td whitespace-nowrap text-right">
                            @if($p->proof_url)<a href="{{ $p->proof_url }}" target="_blank" class="btn btn-ghost btn-sm">Bukti</a>@endif
                            @if($invoice->status === 'lunas')<a href="{{ route('receipts.show', $p) }}" target="_blank" class="btn btn-ghost btn-sm">Kuitansi</a>@endif
                            @if(auth()->user()->isAdmin())<form method="POST" action="{{ route('payments.destroy', $p) }}" class="inline" onsubmit="return confirm('Hapus pembayaran ini?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">✕</button></form>@endif</td>
                    </tr>
                @empty <tr><td class="td text-center text-stone-400">Belum ada pembayaran.</td></tr> @endforelse
            </table></div>
            @if($invoice->balance > 0 && auth()->user()->isAdmin())<div class="mt-5 border-t border-stone-200 pt-4"><h3 class="mb-3 text-sm font-bold">Tambah Pembayaran (DP / cicilan / pelunasan)</h3>@include('invoices._payment_form')</div>@endif
        </div>
    </div>

    <div class="space-y-5">
        <div class="card p-5">
            <h2 class="h2 mb-3">Tim Bertugas</h2>
            @forelse($invoice->team as $m)
                <div class="mb-3 border-b border-stone-100 pb-3 last:border-0">
                    <p class="font-semibold">{{ $m->user->name }} <span class="badge bg-stone-100 text-stone-600">{{ $m->role_label }}</span></p>
                    <p class="text-xs text-stone-500">Honor: @rp($m->fee) @if($m->paid_at)· <span class="font-semibold text-emerald-700">dibayar @tgl($m->paid_at)</span>@endif</p>
                    @if(auth()->user()->isAdmin())<div class="mt-1.5 flex flex-wrap items-center gap-1"><form method="POST" action="{{ route('invoices.team.pay', [$invoice, $m]) }}" class="flex gap-1">@csrf
                        @unless($m->paid_at)<select name="method" class="rounded border border-stone-300 px-1 text-xs"><option value="tunai">Kas</option><option value="transfer">Bank</option></select>@endunless
                        <button class="btn btn-ghost btn-sm" @disabled(!$m->paid_at && $m->fee <= 0)>{{ $m->paid_at ? 'Batalkan' : 'Bayar honor' }}</button></form>
                        @if($m->paid_at)<a href="{{ route('receipts.team.show', $m) }}" target="_blank" class="btn btn-ghost btn-sm">🖨️ Kuitansi</a>@if($m->wa_receipt_url)<a href="{{ $m->wa_receipt_url }}" target="_blank" class="btn btn-sm bg-emerald-600 hover:bg-emerald-700">📤 Kirim WA</a>@endif @endif
                    </div>@endif
                </div>
            @empty <p class="text-sm text-stone-400">Belum ada tim. <a href="{{ route('invoices.edit', $invoice) }}" class="font-semibold text-amber-700">Tugaskan</a></p> @endforelse
        </div>

        @if($invoice->partner)
        @php
            $partnerItem = $invoice->items->first(fn ($it) => str_starts_with((string) $it->description, 'Jasa Partner:'));
            $partnerClientPrice = $partnerItem ? (int) $partnerItem->subtotal : 0;
            $partnerMargin = $partnerClientPrice > 0 ? ($partnerClientPrice - (int) $invoice->partner_fee) : null;
        @endphp
        <div class="card p-5"><h2 class="h2 mb-2">Partner</h2>
            <p class="font-semibold">{{ $invoice->partner->name }} <span class="badge bg-purple-100 text-purple-800">{{ $invoice->partner->type }}</span></p>
            <p class="text-sm text-stone-500">Biaya asli Partner: <b>@rp($invoice->partner_fee)</b> @if($invoice->partner_fee_paid_at)· <span class="font-semibold text-emerald-700">dibayar @tgl($invoice->partner_fee_paid_at)</span>@endif</p>
            @if($partnerClientPrice > 0)
                <p class="text-xs text-stone-500">Harga ke Client: <b>@rp($partnerClientPrice)</b> · Margin Owner: <b class="{{ $partnerMargin >= 0 ? 'text-emerald-700' : 'text-red-600' }}">@rp($partnerMargin)</b></p>
            @endif
            @if(auth()->user()->isAdmin())<div class="mt-2 flex flex-wrap items-center gap-1"><form method="POST" action="{{ route('invoices.partnerfee.pay', $invoice) }}" class="flex gap-1">@csrf
                @unless($invoice->partner_fee_paid_at)<select name="method" class="rounded border border-stone-300 px-1 text-xs"><option value="tunai">Kas</option><option value="transfer">Bank</option></select>@endunless
                <button class="btn btn-ghost btn-sm" @disabled($invoice->partner_fee <= 0)>{{ $invoice->partner_fee_paid_at ? 'Batalkan pembayaran fee' : 'Bayar fee' }}</button></form>
                @if($invoice->partner_fee_paid_at)<a href="{{ route('receipts.partner.show', $invoice) }}" target="_blank" class="btn btn-ghost btn-sm">🖨️ Kuitansi</a>@if($invoice->wa_partner_receipt_url)<a href="{{ $invoice->wa_partner_receipt_url }}" target="_blank" class="btn btn-sm bg-emerald-600 hover:bg-emerald-700">📤 Kirim WA</a>@endif @endif
            </div>@endif
        </div>
        @endif

        <div class="card p-5"><h2 class="h2 mb-2">Hasil Editing</h2>
            @php $t = $invoice->editorTask; @endphp
            <p class="text-sm">📷 Foto: <b>{{ $t?->photo_status }}</b> @if($t?->link_foto)· <a class="font-semibold text-amber-700" target="_blank" href="{{ $t->link_foto }}">Drive ↗</a>@endif @if($t?->foto_file)· <a class="font-semibold text-amber-700" target="_blank" href="{{ asset('storage/'.$t->foto_file) }}">File foto ↗</a>@endif</p>
            <p class="text-sm">🎬 Video: <b>{{ $t?->video_status }}</b> @if($t?->link_video)· <a class="font-semibold text-amber-700" target="_blank" href="{{ $t->link_video }}">Drive ↗</a>@endif @if($t?->video_file)· <a class="font-semibold text-amber-700" target="_blank" href="{{ asset('storage/'.$t->video_file) }}">File video ↗</a>@endif</p>
            @if($t && auth()->user()->canAccess('editor'))<a href="{{ route('editor.edit', $t) }}" class="btn btn-ghost btn-sm mt-2">Update</a>@endif
        </div>
        @if($invoice->notes)<div class="card p-5"><h2 class="h2 mb-2">Catatan</h2><p class="whitespace-pre-line text-sm text-stone-600">{{ $invoice->notes }}</p></div>@endif
    </div>
</div>
@endsection
