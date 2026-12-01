@extends('layouts.app')
@section('title', $isManager ? 'Kuitansi Honor Tim & Partner' : 'Kuitansi Honor Saya')
@section('content')
@php
    $tabUrl = fn (string $t) => route('receipts.index', array_filter(['q' => $search ?: null, 'tab' => $t === 'all' ? null : $t]));
@endphp

@if($isManager && ($unpaidTeamCount > 0 || $unpaidPartnerCount > 0))
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50/80 px-5 py-3.5 text-xs text-amber-900">
        <span>
            Terdapat <b>{{ $unpaidTeamCount }}</b> honor tim dan <b>{{ $unpaidPartnerCount }}</b> fee partner yang belum dibayar. Bayar honor/fee di halaman detail invoice agar kuitansinya muncul otomatis di sini.
        </span>
        <a href="{{ route('invoices.index') }}" class="font-bold text-amber-800 hover:underline">Buka Daftar Invoice →</a>
    </div>
@endif

<div x-data="{
    deleteTarget: null,
    openDelete(el) {
        this.deleteTarget = {
            url: el.dataset.url,
            number: el.dataset.number,
            recipient: el.dataset.recipient,
            amount: el.dataset.amount
        };
    }
}" @keydown.escape.window="deleteTarget = null">
<div class="card mb-6 p-4 sm:p-5">
    <form method="GET" action="{{ route('receipts.index') }}" class="flex flex-wrap items-center gap-2">
        @if($tab !== 'all')<input type="hidden" name="tab" value="{{ $tab }}">@endif
        <input name="q" value="{{ $search }}" placeholder="{{ $isManager ? 'Cari no. kuitansi, nama penari / kreator / partner / acara...' : 'Cari no. kuitansi atau nama acara...' }}" class="input mt-0 max-w-md flex-1">
        <button class="btn btn-gold btn-sm">Cari</button>
        @if($search !== '' || $tab !== 'all')
            <a href="{{ route('receipts.index') }}" class="btn btn-ghost btn-sm text-red-600">Reset</a>
        @endif
    </form>

    <div class="mt-3.5 flex flex-wrap items-center gap-2 border-t border-stone-100 pt-3.5 text-xs">
        @foreach([
            ['all', $isManager ? 'Semua Tim & Partner' : 'Semua Kuitansi Saya', $payoutCounts['all']],
            ['penari', 'Penari', $payoutCounts['penari']],
            ['kreator', 'Tim Kreator / Konten', $payoutCounts['kreator']],
            ['partner', 'Partner (MC / WO / dll)', $payoutCounts['partner']],
        ] as [$k, $label, $cnt])
            @if($isManager || $k !== 'partner')
                <a href="{{ $tabUrl($k) }}" class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 font-semibold transition {{ $tab === $k ? 'border-stone-900 bg-stone-900 text-white shadow-sm' : 'border-stone-200 bg-white text-stone-600 hover:border-amber-300 hover:bg-amber-50/40' }}">
                    <span>{{ $label }}</span>
                    <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold {{ $tab === $k ? 'bg-white/20 text-white' : 'bg-stone-100 text-stone-500' }}">{{ $cnt }}</span>
                </a>
            @endif
        @endforeach
    </div>
</div>

<div class="card overflow-hidden">
    <div class="flex items-center justify-between border-b border-stone-100 bg-stone-50/70 px-5 py-3.5">
        <div>
            <h2 class="h2">{{ $isManager ? 'Kuitansi Honor Penari, Tim Kreator & Partner' : 'Kuitansi Honor Tim Saya' }}</h2>
            <p class="mt-0.5 text-xs text-stone-500">
                @if($isManager)
                    Cetak PDF atau kirim langsung tautan kuitansi ke WhatsApp penerima.
                @else
                    Menampilkan kuitansi honor Anda yang sudah dibayarkan oleh admin.
                @endif
            </p>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="border-b border-stone-200 bg-stone-50/80">
                <tr>
                    <th class="th">No. Kuitansi</th>
                    <th class="th">Tgl Bayar</th>
                    <th class="th">Penerima</th>
                    <th class="th">Acara / Client</th>
                    <th class="th text-right">Nominal</th>
                    <th class="th text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payoutReceipts as $r)
                    @php
                        $roleBadge = match($r->category) {
                            'penari' => 'bg-amber-100 text-amber-800',
                            'partner' => 'bg-purple-100 text-purple-800',
                            default => 'bg-sky-100 text-sky-800',
                        };
                    @endphp
                    <tr class="border-b border-stone-100 transition last:border-0 hover:bg-amber-50/30">
                        <td class="td font-mono text-xs font-bold text-stone-900">{{ $r->receipt_number }}</td>
                        <td class="td whitespace-nowrap">@tgl($r->paid_at)</td>
                        <td class="td">
                            <span class="font-bold text-stone-900">{{ $r->recipient_name }}</span>
                            <span class="ml-1 badge {{ $roleBadge }}">{{ $r->recipient_role }}</span>
                            @if($r->phone)<br><span class="text-xs text-stone-400">{{ $r->phone }}</span>@endif
                        </td>
                        <td class="td">
                            <span class="font-medium text-stone-800">{{ $r->invoice?->client_name }}</span>
                            <br><span class="text-xs text-stone-400">{{ $r->invoice?->event_type_label }} · @tgl($r->invoice?->event_date)</span>
                        </td>
                        <td class="td text-right font-extrabold tabular-nums text-stone-900">@rp($r->amount)</td>
                        <td class="td whitespace-nowrap text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <a target="_blank" href="{{ $r->print_url }}" class="btn btn-ghost btn-sm">🖨️ Cetak</a>
                                @if($isManager && $r->wa_url)
                                    <a target="_blank" href="{{ $r->wa_url }}" class="btn btn-sm bg-emerald-600 hover:bg-emerald-700">📤 Kirim WA</a>
                                @endif
                                @if($isManager && !empty($r->delete_url))
                                    <button
                                        type="button"
                                        @click="openDelete($el)"
                                        data-url="{{ $r->delete_url }}"
                                        data-number="{{ $r->receipt_number }}"
                                        data-recipient="{{ $r->recipient_name }}"
                                        data-amount="Rp {{ number_format((int) $r->amount, 0, ',', '.') }}"
                                        class="btn btn-danger btn-sm"
                                    >
                                        🗑️ Hapus
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="td py-10 text-center text-stone-400">
                            {{ $isManager ? 'Belum ada kuitansi honor penari, tim kreator, atau partner yang dibayarkan.' : 'Belum ada kuitansi honor Anda yang dibayarkan oleh admin.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($isManager)
<div x-show="deleteTarget" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-sm">
    <div @click.outside="deleteTarget = null" class="w-full max-w-md overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-2xl">
        <div class="border-b border-stone-100 bg-red-50/70 px-6 py-4">
            <h3 class="text-base font-extrabold text-stone-900">Verifikasi Hapus Kuitansi</h3>
            <p class="mt-0.5 text-xs text-stone-500">Pastikan Anda yakin ingin menghapus kuitansi pembayaran ini.</p>
        </div>
        <div class="space-y-3 px-6 py-5 text-sm">
            <div class="rounded-xl border border-stone-200 bg-kraton-50/70 p-3.5 text-xs">
                <p><span class="font-semibold text-stone-500">No. Kuitansi:</span> <span class="font-mono font-bold text-stone-900" x-text="deleteTarget?.number"></span></p>
                <p class="mt-1"><span class="font-semibold text-stone-500">Penerima:</span> <span class="font-bold text-stone-900" x-text="deleteTarget?.recipient"></span></p>
                <p class="mt-1"><span class="font-semibold text-stone-500">Nominal:</span> <span class="font-extrabold text-red-700" x-text="deleteTarget?.amount"></span></p>
            </div>
            <p class="text-xs text-stone-600">
                Jika memilih <b>Yes</b>, kuitansi akan dihapus, status pembayaran kembali menjadi belum dibayar, dan jurnal terkait otomatis dibatalkan.
            </p>
        </div>
        <form method="POST" :action="deleteTarget?.url" class="flex items-center justify-end gap-2 border-t border-stone-100 bg-stone-50 px-6 py-3.5">
            @csrf
            @method('DELETE')
            <button type="button" @click="deleteTarget = null" class="btn btn-ghost btn-sm">No</button>
            <button type="submit" class="btn btn-danger btn-sm">Yes, Hapus</button>
        </form>
    </div>
</div>
@endif
</div>
@endsection
