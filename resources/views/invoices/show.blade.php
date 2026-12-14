@extends('layouts.app')
@section('title', $invoice->number)
@section('actions')
    <a href="{{ route('invoices.index') }}" class="btn btn-ghost btn-sm">← Daftar</a>
@endsection
@section('content')
<div class="mb-5 flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
    <a href="{{ route('invoices.print', $invoice) }}" target="_blank" class="btn btn-sm w-full sm:w-auto">🖨️ Cetak MOU &amp; Invoice</a>
    @if($invoice->client_phone)
        <a href="{{ $invoice->wa_document_url }}" target="_blank" class="btn btn-gold btn-sm w-full sm:w-auto">📤 Kirim MOU &amp; Invoice ke Client</a>
        <a href="{{ $invoice->wa_url }}" target="_blank" class="btn btn-sm w-full bg-emerald-600 hover:bg-emerald-700 sm:w-auto">💬 Reminder WhatsApp</a>
    @endif
    @if(auth()->user()->isAdmin())
        <div class="flex w-full flex-col gap-2 sm:ml-auto sm:w-auto sm:flex-row sm:items-center">
            <a href="{{ route('invoices.edit', $invoice) }}" class="btn btn-sm w-full bg-yellow-400 text-stone-950 hover:bg-yellow-500 sm:w-auto">✏️ Edit</a>
            <form method="POST" action="{{ route('invoices.destroy', $invoice) }}" onsubmit="return confirm('Hapus invoice, seluruh pembayaran, dan jurnalnya?')" class="w-full sm:w-auto">
                @csrf @method('DELETE')
                <button class="btn btn-danger btn-sm w-full sm:w-auto">Hapus</button>
            </form>
        </div>
    @endif
</div>

<div class="grid gap-5 lg:grid-cols-3">
    <div class="min-w-0 space-y-5 lg:col-span-2">
        <div class="card p-4 sm:p-5">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <h2 class="break-words text-lg font-extrabold sm:text-xl">{{ $invoice->client_name }}</h2>
                    <p class="mt-0.5 break-words text-sm text-stone-500">{{ $invoice->client_phone }} {{ $invoice->client_address ? '· ' . $invoice->client_address : '' }}</p>
                </div>
                <span class="badge {{ $invoice->status_class }} shrink-0 text-xs sm:text-sm">{{ $invoice->status_label }}</span>
            </div>
            @php $gmapsUrl = trim((string) ($invoice->gmaps_url ?: ($invoice->booking?->gmaps_url ?? ''))); @endphp
            <dl class="mt-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                <div class="min-w-0"><dt class="label">Tgl Invoice</dt><dd class="mt-0.5">@tgl($invoice->invoice_date)</dd></div>
                <div class="min-w-0"><dt class="label">Acara</dt><dd class="mt-0.5 break-words">{{ $invoice->event_type_label }}</dd></div>
                <div class="min-w-0"><dt class="label">Tanggal Acara</dt><dd class="mt-0.5">@tgl($invoice->event_date) {{ $invoice->event_time }}</dd></div>
                <div class="col-span-2 min-w-0 sm:col-span-1">
                    <dt class="label">Lokasi</dt>
                    <dd class="mt-0.5 break-words [overflow-wrap:anywhere]">{{ $invoice->event_location ?: '-' }}</dd>
                    @if($gmapsUrl !== '')
                        <a href="{{ $gmapsUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm mt-1.5 border border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100">📍 Buka Google Maps ↗</a>
                    @endif
                </div>
            </dl>
        </div>

        {{-- Rincian Item Invoice --}}
        <div class="card overflow-hidden">
            {{-- Mobile Stacked View --}}
            <div class="divide-y divide-stone-100 sm:hidden">
                <div class="bg-stone-50 px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider text-stone-500">Rincian Item</div>
                @foreach($invoice->items as $it)
                    <div class="px-4 py-3 text-sm">
                        <p class="break-words font-semibold text-stone-900">{{ $it->description }}</p>
                        <div class="mt-1 flex items-center justify-between gap-2 text-xs text-stone-500">
                            <span>{{ $it->qty }} × @rp($it->price)</span>
                            <span class="font-bold text-stone-900 tabular-nums">@rp($it->subtotal)</span>
                        </div>
                    </div>
                @endforeach
                <div class="space-y-1.5 bg-kraton-50/60 px-4 py-3 text-sm">
                    <div class="flex items-center justify-between gap-2 text-stone-600">
                        <span>Subtotal</span>
                        <span class="tabular-nums">@rp($invoice->subtotal)</span>
                    </div>
                    @if($invoice->discount)
                        <div class="flex items-center justify-between gap-2 text-red-600">
                            <span>Diskon</span>
                            <span class="tabular-nums">− @rp($invoice->discount)</span>
                        </div>
                    @endif
                    <div class="flex items-center justify-between gap-2 border-t border-stone-200/80 pt-1.5 font-bold text-stone-900">
                        <span>Total</span>
                        <span class="tabular-nums">@rp($invoice->total)</span>
                    </div>
                    <div class="flex items-center justify-between gap-2 text-emerald-700">
                        <span>Sudah dibayar</span>
                        <span class="tabular-nums">@rp($invoice->paid)</span>
                    </div>
                    <div class="flex items-center justify-between gap-2 font-bold text-red-600">
                        <span>Sisa</span>
                        <span class="tabular-nums">@rp($invoice->balance)</span>
                    </div>
                </div>
            </div>

            {{-- Desktop Table View --}}
            <div class="hidden overflow-x-auto sm:block">
                <table class="w-full">
                    <thead class="border-b border-stone-200 bg-stone-50"><tr><th class="th">Item</th><th class="th text-right">Qty</th><th class="th text-right">Harga</th><th class="th text-right">Subtotal</th></tr></thead>
                    @foreach($invoice->items as $it)<tr class="border-b border-stone-100"><td class="td break-words">{{ $it->description }}</td><td class="td text-right tabular-nums">{{ $it->qty }}</td><td class="td text-right tabular-nums">@rp($it->price)</td><td class="td text-right tabular-nums">@rp($it->subtotal)</td></tr>@endforeach
                    <tr><td colspan="3" class="td text-right">Subtotal</td><td class="td text-right tabular-nums">@rp($invoice->subtotal)</td></tr>
                    @if($invoice->discount)<tr><td colspan="3" class="td text-right">Diskon</td><td class="td text-right text-red-600 tabular-nums">− @rp($invoice->discount)</td></tr>@endif
                    <tr class="font-bold"><td colspan="3" class="td text-right">Total</td><td class="td text-right tabular-nums">@rp($invoice->total)</td></tr>
                    <tr><td colspan="3" class="td text-right">Sudah dibayar</td><td class="td text-right text-emerald-700 tabular-nums">@rp($invoice->paid)</td></tr>
                    <tr class="font-bold"><td colspan="3" class="td text-right">Sisa</td><td class="td text-right text-red-600 tabular-nums">@rp($invoice->balance)</td></tr>
                </table>
            </div>
        </div>

        <div class="card p-4 sm:p-5">
            <h2 class="h2 mb-3">Riwayat Pembayaran</h2>

            {{-- Mobile Stacked Payments --}}
            <div class="divide-y divide-stone-100 sm:hidden">
                @forelse($invoice->payments as $p)
                    <div class="py-3 first:pt-0 last:pb-0">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-stone-900">@tgl($p->paid_at)</p>
                                <p class="text-xs text-stone-400">{{ $p->receipt_number }}</p>
                            </div>
                            <p class="shrink-0 text-sm font-extrabold text-stone-900 tabular-nums">@rp($p->amount)</p>
                        </div>
                        <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                            <span class="badge bg-stone-100 text-stone-700">{{ $p->type_label }}</span>
                            <span class="text-xs text-stone-400">{{ $p->method }}</span>
                        </div>
                        @if($p->note)
                            <p class="mt-1 break-words text-xs text-stone-500">{{ $p->note }}</p>
                        @endif
                        @if($p->proof_url || $invoice->status === 'lunas' || auth()->user()->isAdmin())
                            <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                                @if($p->proof_url)<a href="{{ $p->proof_url }}" target="_blank" class="btn btn-ghost btn-sm">Bukti</a>@endif
                                @if($invoice->status === 'lunas')<a href="{{ route('receipts.show', $p) }}" target="_blank" class="btn btn-ghost btn-sm">Kuitansi</a>@endif
                                @if(auth()->user()->isAdmin())
                                    <form method="POST" action="{{ route('payments.destroy', $p) }}" class="ml-auto inline" onsubmit="return confirm('Hapus pembayaran ini?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="py-3 text-center text-sm text-stone-400">Belum ada pembayaran.</p>
                @endforelse
            </div>

            {{-- Desktop Payments Table --}}
            <div class="hidden overflow-x-auto sm:block"><table class="w-full">
                @forelse($invoice->payments as $p)
                    <tr class="border-b border-stone-100">
                        <td class="td">@tgl($p->paid_at)<br><span class="text-xs text-stone-400">{{ $p->receipt_number }}</span></td>
                        <td class="td"><span class="badge bg-stone-100 text-stone-700">{{ $p->type_label }}</span> <span class="text-xs text-stone-400">{{ $p->method }}</span>@if($p->note)<br><span class="text-xs text-stone-400">{{ $p->note }}</span>@endif</td>
                        <td class="td text-right font-semibold tabular-nums">@rp($p->amount)</td>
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

    <div class="min-w-0 space-y-5">
        <div class="card p-4 sm:p-5">
            <h2 class="h2 mb-3">Tim Bertugas</h2>
            @forelse($invoice->team as $m)
                <div class="mb-3 border-b border-stone-100 pb-3 last:mb-0 last:border-0 last:pb-0">
                    <p class="flex flex-wrap items-center gap-1.5 font-semibold"><span class="break-words">{{ $m->user->name }}</span> <span class="badge bg-stone-100 text-stone-600">{{ $m->role_label }}</span></p>
                    <p class="mt-0.5 text-xs text-stone-500">Honor: <span class="tabular-nums">@rp($m->fee)</span> @if($m->paid_at)· <span class="font-semibold text-emerald-700">dibayar @tgl($m->paid_at)</span>@endif</p>
                    @if(auth()->user()->isAdmin() && $m->user->has_payment_accounts)
                        @include('partials.payment-accounts-summary', ['user' => $m->user, 'compact' => true])
                    @endif
                    @if(auth()->user()->isAdmin())<div class="mt-2 flex flex-wrap items-center gap-1.5"><form method="POST" action="{{ route('invoices.team.pay', [$invoice, $m]) }}" class="flex flex-wrap items-center gap-1.5">@csrf
                        @unless($m->paid_at)<select name="method" class="rounded-lg border border-stone-300 bg-white px-2 py-1 text-xs"><option value="tunai">Kas</option><option value="transfer">Bank</option></select>@endunless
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
        <div class="card p-4 sm:p-5"><h2 class="h2 mb-2">Partner</h2>
            <p class="flex flex-wrap items-center gap-1.5 font-semibold"><span class="break-words">{{ $invoice->partner->name }}</span> <span class="badge bg-purple-100 text-purple-800">{{ $invoice->partner->type }}</span></p>
            <p class="mt-1 text-sm text-stone-500">Biaya asli Partner: <b class="tabular-nums">@rp($invoice->partner_fee)</b> @if($invoice->partner_fee_paid_at)· <span class="font-semibold text-emerald-700">dibayar @tgl($invoice->partner_fee_paid_at)</span>@endif</p>
            @if($partnerClientPrice > 0)
                <p class="mt-0.5 text-xs text-stone-500">Harga ke Client: <b class="tabular-nums">@rp($partnerClientPrice)</b> · Margin Owner: <b class="tabular-nums {{ $partnerMargin >= 0 ? 'text-emerald-700' : 'text-red-600' }}">@rp($partnerMargin)</b></p>
            @endif
            @if(auth()->user()->isAdmin())<div class="mt-2.5 flex flex-wrap items-center gap-1.5"><form method="POST" action="{{ route('invoices.partnerfee.pay', $invoice) }}" class="flex flex-wrap items-center gap-1.5">@csrf
                @unless($invoice->partner_fee_paid_at)<select name="method" class="rounded-lg border border-stone-300 bg-white px-2 py-1 text-xs"><option value="tunai">Kas</option><option value="transfer">Bank</option></select>@endunless
                <button class="btn btn-ghost btn-sm" @disabled($invoice->partner_fee <= 0)>{{ $invoice->partner_fee_paid_at ? 'Batalkan pembayaran fee' : 'Bayar fee' }}</button></form>
                @if($invoice->partner_fee_paid_at)<a href="{{ route('receipts.partner.show', $invoice) }}" target="_blank" class="btn btn-ghost btn-sm">🖨️ Kuitansi</a>@if($invoice->wa_partner_receipt_url)<a href="{{ $invoice->wa_partner_receipt_url }}" target="_blank" class="btn btn-sm bg-emerald-600 hover:bg-emerald-700">📤 Kirim WA</a>@endif @endif
            </div>@endif
        </div>
        @endif

        <div class="card p-4 sm:p-5"><h2 class="h2 mb-2">Hasil Editing</h2>
            @php $t = $invoice->editorTask; @endphp
            <p class="break-words text-sm">📷 Foto: <b>{{ $t?->photo_status }}</b> @if($t?->link_foto)· <a class="font-semibold text-amber-700" target="_blank" href="{{ $t->link_foto }}">Drive ↗</a>@endif @if($t?->foto_file)· <a class="font-semibold text-amber-700" target="_blank" href="{{ asset('storage/'.$t->foto_file) }}">SS IG Foto ↗</a>@endif</p>
            <p class="mt-1 break-words text-sm">🎬 Video: <b>{{ $t?->video_status }}</b> @if($t?->link_video)· <a class="font-semibold text-amber-700" target="_blank" href="{{ $t->link_video }}">Drive ↗</a>@endif @if($t?->video_file)· <a class="font-semibold text-amber-700" target="_blank" href="{{ asset('storage/'.$t->video_file) }}">SS IG Video ↗</a>@endif</p>
            @if($t && auth()->user()->canAccess('editor'))<a href="{{ route('editor.edit', $t) }}" class="btn btn-ghost btn-sm mt-2.5">Update</a>@endif
        </div>
        @if($invoice->notes)<div class="card p-4 sm:p-5"><h2 class="h2 mb-2">Catatan</h2><p class="break-words whitespace-pre-line text-sm text-stone-600">{{ $invoice->notes }}</p></div>@endif
    </div>
</div>
@endsection
