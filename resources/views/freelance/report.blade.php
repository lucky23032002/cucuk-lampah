@extends('layouts.app')
@section('title', 'Honor & Kuitansi: ' . $user->name)
@section('actions')<a href="{{ route('freelance.index') }}" class="btn btn-ghost btn-sm">← Anggota Tim</a>@endsection
@section('content')
<form class="mb-4 flex flex-wrap items-end gap-3">
    <x-field name="from" label="Dari" type="date" :value="$from" />
    <x-field name="to" label="Sampai" type="date" :value="$to" />
    <button class="btn">Filter</button>
</form>

<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
    @foreach([
        ['Jumlah Tugas', $assignments->count(), false],
        ['Total Honor', $assignments->sum('fee'), true],
        ['Sudah Dibayar', $assignments->whereNotNull('paid_at')->sum('fee'), true],
        ['Belum Dibayar', $assignments->whereNull('paid_at')->sum('fee'), true],
    ] as [$l, $v, $rp])
        <div class="card p-4">
            <p class="text-xs font-semibold uppercase text-stone-500">{{ $l }}</p>
            <p class="text-lg font-extrabold">{{ $rp ? 'Rp ' . number_format($v, 0, ',', '.') : $v }}</p>
        </div>
    @endforeach
</div>

<div class="card mb-4 p-4">
    <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2">
        <p class="text-xs font-bold uppercase tracking-wider text-stone-500">Info Rekening &amp; E-Wallet Transfer Honor</p>
        <a href="{{ route('freelance.edit', $user) }}" class="text-xs font-semibold text-amber-700 hover:underline">Edit Rekening / E-Wallet →</a>
    </div>
    @if($user->has_payment_accounts)
        @include('partials.payment-accounts-summary', ['user' => $user])
    @else
        <p class="text-xs text-stone-400">Anggota ini belum menambahkan nomor rekening bank maupun e-wallet.</p>
    @endif
</div>

<div class="card overflow-x-auto"><table class="w-full">
    <thead class="border-b border-stone-200 bg-stone-50">
        <tr>
            <th class="th">Invoice</th>
            <th class="th">Klien / Acara</th>
            <th class="th">Peran</th>
            <th class="th text-right">Honor</th>
            <th class="th">Status</th>
            <th class="th text-right">Pembayaran &amp; Kuitansi</th>
        </tr>
    </thead>
    @forelse($assignments as $m)
        @php $inv = $m->invoice; @endphp
        <tr class="border-b border-stone-100">
            <td class="td">
                <a href="{{ route('invoices.show', $inv) }}" class="font-semibold hover:text-amber-700">{{ $inv->number }}</a>
                <br><span class="text-xs text-stone-400">@tgl($inv->event_date) {{ $inv->event_time }}</span>
            </td>
            <td class="td">
                <span class="font-medium text-stone-900">{{ $inv->client_name }}</span>
                <br><span class="text-xs text-stone-400">{{ $inv->event_type_label }}</span>
            </td>
            <td class="td"><span class="badge bg-stone-100 text-stone-700">{{ $m->role_label }}</span></td>
            <td class="td text-right font-semibold tabular-nums">@rp($m->fee)</td>
            <td class="td">
                @if($m->paid_at)
                    <span class="badge bg-emerald-100 text-emerald-700">Dibayar @tgl($m->paid_at)</span>
                @else
                    <span class="badge bg-red-100 text-red-700">Belum</span>
                @endif
            </td>
            <td class="td whitespace-nowrap text-right">
                <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                    @if($m->paid_at)
                        <a href="{{ route('receipts.team.show', $m) }}" target="_blank" class="btn btn-ghost btn-sm">🖨️ Kuitansi</a>
                        @if($m->wa_receipt_url)
                            <a href="{{ $m->wa_receipt_url }}" target="_blank" class="btn btn-sm bg-emerald-600 hover:bg-emerald-700">📤 Kirim WA</a>
                        @else
                            <a href="{{ route('freelance.edit', $user) }}" class="text-[11px] font-semibold text-amber-700 hover:underline" title="Isi No. WhatsApp agar bisa kirim kuitansi via WA">Isi No. WA →</a>
                        @endif
                    @endif
                    <form method="POST" action="{{ route('invoices.team.pay', [$inv, $m]) }}" class="inline-flex gap-1">
                        @csrf
                        @unless($m->paid_at)
                            <select name="method" class="rounded border border-stone-300 px-1 text-xs">
                                <option value="tunai">Kas</option>
                                <option value="transfer">Bank</option>
                            </select>
                        @endunless
                        <button class="btn btn-ghost btn-sm" @disabled(!$m->paid_at && $m->fee <= 0)>{{ $m->paid_at ? 'Batalkan' : 'Bayar Honor' }}</button>
                    </form>
                </div>
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="td py-8 text-center text-stone-400">Belum ada tugas untuk anggota tim ini.</td></tr>
    @endforelse
</table></div>
@endsection
