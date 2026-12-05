@extends('layouts.app')
@section('title', $isManager ? 'Kuitansi Honor Tim & Partner' : 'Kuitansi Honor Saya')
@section('content')
@php
    $tabUrl = fn (string $t) => route('receipts.index', array_filter([
        'q' => $search ?: null,
        'tab' => $t === 'all' ? null : $t,
        'status' => $payStatus === 'all' ? null : $payStatus,
    ]));
    $statusUrl = fn (string $st) => route('receipts.index', array_filter([
        'q' => $search ?: null,
        'tab' => $tab === 'all' ? null : $tab,
        'status' => $st === 'all' ? null : $st,
    ]));
@endphp

@if($isManager && ($unpaidTeamCount > 0 || $unpaidPartnerCount > 0))
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50/80 px-5 py-3.5 text-xs text-amber-900">
        <span>
            Terdapat <b>{{ $unpaidTeamCount }}</b> honor tim dan <b>{{ $unpaidPartnerCount }}</b> fee partner yang <b>belum dibayar</b>. Anda dapat langsung menandai bayar di tabel bawah atau membuka detail invoice.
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
        @if($payStatus !== 'all')<input type="hidden" name="status" value="{{ $payStatus }}">@endif
        <input name="q" value="{{ $search }}" placeholder="{{ $isManager ? 'Cari no. kuitansi, nama penari / kreator / partner / acara...' : 'Cari no. kuitansi atau nama acara...' }}" class="input mt-0 max-w-md flex-1">
        <button class="btn btn-gold btn-sm">Cari</button>
        @if($search !== '' || $tab !== 'all' || $payStatus !== 'all')
            <a href="{{ route('receipts.index') }}" class="btn btn-ghost btn-sm text-red-600">Reset</a>
        @endif
    </form>

    <div class="mt-3.5 flex flex-wrap items-center gap-2 border-t border-stone-100 pt-3.5 text-xs">
        @foreach([
            ['all', $isManager ? 'Semua Tim & Partner' : 'Semua Honor Saya', $payoutCounts['all']],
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

    <div class="mt-2.5 flex flex-wrap items-center gap-2 text-xs">
        @foreach([
            ['all', 'Semua Status', 'bg-stone-500', $statusCounts['all']],
            ['unpaid', 'Belum Dibayar', 'bg-red-500', $statusCounts['unpaid']],
            ['paid', 'Sudah Dibayar', 'bg-emerald-500', $statusCounts['paid']],
        ] as [$stKey, $stLabel, $dot, $stCount])
            <a href="{{ $statusUrl($stKey) }}" class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 font-semibold transition {{ $payStatus === $stKey ? 'border-amber-600 bg-amber-50 text-amber-900 shadow-sm' : 'border-stone-200 bg-white text-stone-600 hover:border-amber-300' }}">
                <i class="h-2 w-2 rounded-full {{ $dot }}"></i>
                <span>{{ $stLabel }}</span>
                <span class="rounded-full bg-stone-100 px-1.5 py-0.5 text-[10px] font-bold text-stone-600">{{ $stCount }}</span>
            </a>
        @endforeach
    </div>
</div>

<div class="card overflow-hidden">
    <div class="flex items-center justify-between border-b border-stone-100 bg-stone-50/70 px-5 py-3.5">
        <div>
            <h2 class="h2">{{ $isManager ? 'Daftar Kuitansi & Penugasan Honor Tim / Partner' : 'Daftar Honor & Kuitansi Saya' }}</h2>
            <p class="mt-0.5 text-xs text-stone-500">
                @if($isManager)
                    Setiap penugasan tim &amp; partner otomatis tercatat di sini dengan status <b>Sudah Dibayar</b> atau <b>Belum Dibayar</b>.
                @else
                    Menampilkan seluruh penugasan honor Anda beserta status pembayarannya.
                @endif
            </p>
        </div>
    </div>

    {{-- Mobile Stacked Cards --}}
    <div class="divide-y divide-stone-100 md:hidden">
        @forelse($payoutReceipts as $r)
            @php
                $roleBadge = match($r->category) {
                    'penari' => 'bg-amber-100 text-amber-800',
                    'partner' => 'bg-purple-100 text-purple-800',
                    default => 'bg-sky-100 text-sky-800',
                };
            @endphp
            <div class="space-y-2.5 p-4 {{ !$r->is_paid ? 'bg-red-50/15' : '' }}">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="font-bold text-stone-900">{{ $r->recipient_name }}</p>
                        <div class="mt-0.5 flex flex-wrap items-center gap-1.5">
                            <span class="badge {{ $roleBadge }}">{{ $r->recipient_role }}</span>
                            @if($r->is_paid)
                                <span class="badge bg-emerald-100 text-emerald-700">✓ Sudah Dibayar</span>
                            @else
                                <span class="badge bg-red-100 text-red-700">Belum Dibayar</span>
                            @endif
                        </div>
                    </div>
                    <p class="shrink-0 text-sm font-extrabold tabular-nums text-stone-900">@rp($r->amount)</p>
                </div>

                <div class="text-xs text-stone-500">
                    <p class="font-semibold text-stone-800">{{ $r->invoice?->client_name }} <span class="font-normal text-stone-400">({{ $r->invoice?->number }})</span></p>
                    <p>{{ $r->invoice?->event_type_label }} · Acara @tgl($r->invoice?->event_date)</p>
                    <p class="mt-0.5">
                        @if($r->is_paid)
                            No: <span class="font-mono font-semibold text-stone-700">{{ $r->receipt_number }}</span> · Dibayar @tgl($r->paid_at)
                        @elseif($r->needs_content_upload)
                            <span class="text-amber-700">Menunggu unggah hasil konten sebelum dibayar.</span>
                        @elseif($r->amount <= 0)
                            <span class="text-stone-400">Nominal honor masih Rp 0.</span>
                        @else
                            <span class="text-stone-400">Kuitansi terbit otomatis setelah dibayar.</span>
                        @endif
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-1.5 pt-1">
                    @if($r->is_paid)
                        <a target="_blank" href="{{ $r->print_url }}" class="btn btn-ghost btn-sm">🖨️ Cetak</a>
                        @if($isManager && $r->wa_url)
                            <a target="_blank" href="{{ $r->wa_url }}" class="btn btn-sm bg-emerald-600 hover:bg-emerald-700">📤 Kirim WA</a>
                        @endif
                        @if($isManager && !empty($r->delete_url))
                            <button type="button" @click="openDelete($el)" data-url="{{ $r->delete_url }}" data-number="{{ $r->receipt_number }}" data-recipient="{{ $r->recipient_name }}" data-amount="Rp {{ number_format((int) $r->amount, 0, ',', '.') }}" class="btn btn-danger btn-sm">🗑️ Hapus</button>
                        @endif
                    @elseif($isManager && auth()->user()->canAccess('invoice'))
                        @if(!$r->needs_content_upload && $r->amount > 0)
                            <form method="POST" action="{{ $r->pay_url }}" class="inline-flex items-center gap-1.5">@csrf
                                <select name="method" class="rounded-lg border border-stone-300 bg-white px-2 py-1 text-xs"><option value="tunai">Kas</option><option value="transfer">Bank</option></select>
                                <button class="btn btn-gold btn-sm">Bayar</button>
                            </form>
                        @endif
                        <a href="{{ $r->invoice_url }}" class="btn btn-ghost btn-sm">Detail Invoice →</a>
                    @endif
                </div>
            </div>
        @empty
            <div class="p-10 text-center text-sm text-stone-400">
                {{ $isManager ? 'Belum ada data penugasan tim atau partner yang sesuai filter.' : 'Belum ada penugasan honor Anda saat ini.' }}
            </div>
        @endforelse
    </div>

    {{-- Desktop Table --}}
    <div class="hidden overflow-x-auto md:block">
        <table class="w-full">
            <thead class="border-b border-stone-200 bg-stone-50/80">
                <tr>
                    <th class="th">No. Kuitansi</th>
                    <th class="th">Status &amp; Tgl Bayar</th>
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
                    <tr class="border-b border-stone-100 transition last:border-0 hover:bg-amber-50/30 {{ !$r->is_paid ? 'bg-red-50/10' : '' }}">
                        <td class="td font-mono text-xs font-bold {{ $r->is_paid ? 'text-stone-900' : 'text-stone-400' }}">{{ $r->receipt_number }}</td>
                        <td class="td whitespace-nowrap">
                            @if($r->is_paid)
                                <span class="badge bg-emerald-100 text-emerald-700">✓ Sudah Dibayar</span>
                                <br><span class="text-xs text-stone-500">@tgl($r->paid_at)</span>
                            @else
                                <span class="badge bg-red-100 text-red-700">Belum Dibayar</span>
                                @if($r->needs_content_upload)
                                    <br><span class="text-[11px] text-amber-700">Menunggu upload konten</span>
                                @elseif($r->amount <= 0)
                                    <br><span class="text-[11px] text-stone-400">Honor masih Rp 0</span>
                                @endif
                            @endif
                        </td>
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
                                @if($r->is_paid)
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
                                @else
                                    @if($isManager && auth()->user()->canAccess('invoice'))
                                        @if(!$r->needs_content_upload && $r->amount > 0)
                                            <form method="POST" action="{{ $r->pay_url }}" class="inline-flex items-center gap-1">@csrf
                                                <select name="method" class="rounded-lg border border-stone-300 bg-white px-1.5 py-1 text-xs"><option value="tunai">Kas</option><option value="transfer">Bank</option></select>
                                                <button class="btn btn-gold btn-sm">Bayar</button>
                                            </form>
                                        @endif
                                        <a href="{{ $r->invoice_url }}" class="btn btn-ghost btn-sm">Detail →</a>
                                    @else
                                        <span class="text-xs text-stone-400">Menunggu pembayaran</span>
                                    @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="td py-10 text-center text-stone-400">
                            {{ $isManager ? 'Belum ada data penugasan tim atau partner yang sesuai filter.' : 'Belum ada penugasan honor Anda saat ini.' }}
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
