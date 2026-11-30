@extends('layouts.app')
@section('title', 'Laporan ' . $title)
@section('actions')<button onclick="window.print()" class="btn btn-ghost btn-sm">🖨️ Cetak</button>@endsection
@section('content')
<div class="print:hidden">@include('accounting._tabs')</div>
@php $single = in_array($type, ['neraca', 'neraca-saldo']); $noDate = $type === 'daftar-aset'; @endphp
@unless($noDate)
<form class="mb-4 flex flex-wrap items-end gap-2 print:hidden">
    @unless($single)<x-field name="from" label="Dari" type="date" :value="$from" />@endunless
    <x-field name="to" :label="$single ? 'Per tanggal' : 'Sampai'" type="date" :value="$to" />
    @if($type === 'buku-besar')<div><label class="label">Akun</label><select name="account_id" class="input"><option value="">Semua akun</option>@foreach($accountOptions as $a)<option value="{{ $a->id }}" @selected((string) request('account_id') === (string) $a->id)>{{ $a->code }} {{ $a->name }}</option>@endforeach</select></div>@endif
    <button class="btn">Tampilkan</button>
</form>
@endunless

<div class="card p-5">
    <div class="mb-4 text-center"><h2 class="text-lg font-extrabold uppercase">{{ $vendor->name ?? '' }}</h2><p class="font-bold">{{ $title }}</p>
        <p class="text-xs text-stone-500">@if($noDate) Per {{ now()->translatedFormat('d F Y') }} @elseif($single) Per @tgl($to) @else Periode @tgl($from) s/d @tgl($to) @endif</p></div>

@switch($type)
@case('laba-rugi')
    <table class="w-full text-sm">
        <tr><td colspan="2" class="pt-2 font-bold">PENDAPATAN</td></tr>
        @foreach($income as $r)<tr><td class="td pl-6">{{ $r['account']->name }}</td><td class="td text-right">@rp($r['amount'])</td></tr>@endforeach
        <tr class="border-t font-bold"><td class="td">Total Pendapatan</td><td class="td text-right">@rp($totalIncome)</td></tr>
        <tr><td colspan="2" class="pt-4 font-bold">BEBAN</td></tr>
        @foreach($expense as $r)<tr><td class="td pl-6">{{ $r['account']->name }}</td><td class="td text-right">@rp($r['amount'])</td></tr>@endforeach
        <tr class="border-t font-bold"><td class="td">Total Beban</td><td class="td text-right">@rp($totalExpense)</td></tr>
        <tr class="border-t-2 border-stone-800 text-base font-extrabold {{ $net >= 0 ? 'text-emerald-700' : 'text-red-600' }}"><td class="td">{{ $net >= 0 ? 'LABA BERSIH' : 'RUGI BERSIH' }}</td><td class="td text-right">@rp($net)</td></tr>
    </table>
@break

@case('neraca')
    <div class="grid gap-8 md:grid-cols-2">
        <table class="h-fit w-full text-sm"><tr><td colspan="2" class="font-bold">ASET</td></tr>
            @foreach($assets as $r)<tr><td class="td pl-4">{{ $r['account']->name }}</td><td class="td text-right">@rp($r['amount'])</td></tr>@endforeach
            <tr class="border-t-2 border-stone-800 font-extrabold"><td class="td">TOTAL ASET</td><td class="td text-right">@rp($totalAssets)</td></tr></table>
        <table class="h-fit w-full text-sm"><tr><td colspan="2" class="font-bold">KEWAJIBAN</td></tr>
            @foreach($liab as $r)<tr><td class="td pl-4">{{ $r['account']->name }}</td><td class="td text-right">@rp($r['amount'])</td></tr>@endforeach
            <tr class="border-t font-bold"><td class="td">Total Kewajiban</td><td class="td text-right">@rp($totalLiab)</td></tr>
            <tr><td colspan="2" class="pt-3 font-bold">EKUITAS</td></tr>
            @foreach($equity as $r)<tr><td class="td pl-4">{{ $r['account']->name }}</td><td class="td text-right">@rp($r['amount'])</td></tr>@endforeach
            <tr><td class="td pl-4">Laba (Rugi) Berjalan</td><td class="td text-right">@rp($net)</td></tr>
            <tr class="border-t font-bold"><td class="td">Total Ekuitas</td><td class="td text-right">@rp($totalEquity)</td></tr>
            <tr class="border-t-2 border-stone-800 font-extrabold"><td class="td">TOTAL KEWAJIBAN + EKUITAS</td><td class="td text-right">@rp($totalLiab + $totalEquity)</td></tr></table>
    </div>
    <p class="mt-4 text-center text-xs {{ $totalAssets === $totalLiab + $totalEquity ? 'text-emerald-600' : 'text-red-600' }}">{{ $totalAssets === $totalLiab + $totalEquity ? '✓ Neraca seimbang' : '⚠ Neraca tidak seimbang' }}</p>
@break

@case('arus-kas')
    <p class="mb-2 text-sm font-semibold">Saldo kas & bank awal: @rp($open)</p>
    <table class="w-full text-sm">
    @foreach(['operasi' => 'Aktivitas Operasi', 'investasi' => 'Aktivitas Investasi (pembelian aset)', 'pendanaan' => 'Aktivitas Pendanaan (modal / prive)'] as $k => $l)
        <tr><td colspan="3" class="pt-4 font-bold">{{ $l }}</td></tr>
        @forelse($sections[$k] as $r)<tr class="border-b border-stone-100"><td class="td w-28">@tgl($r['date'])</td><td class="td">{{ $r['description'] }}</td><td class="td text-right {{ $r['amount'] < 0 ? 'text-red-600' : '' }}">@rp($r['amount'])</td></tr>
        @empty <tr><td colspan="3" class="td pl-6 text-stone-400">–</td></tr> @endforelse
        <tr class="font-bold"><td colspan="2" class="td text-right">Arus kas bersih</td><td class="td text-right">@rp($tot[$k])</td></tr>
    @endforeach
        <tr class="border-t-2 border-stone-800 text-base font-extrabold"><td colspan="2" class="td text-right">SALDO KAS & BANK AKHIR</td><td class="td text-right">@rp($close)</td></tr>
    </table>
@break

@case('jurnal-umum')
    <div class="overflow-x-auto"><table class="w-full text-sm">
        <thead class="border-b border-stone-300"><tr><th class="th">Tanggal</th><th class="th">Akun / Keterangan</th><th class="th text-right">Debit</th><th class="th text-right">Kredit</th></tr></thead>
        @forelse($entries as $e)
            <tr class="border-t border-stone-200 bg-stone-50"><td class="td">@tgl($e->date)</td><td class="td font-semibold" colspan="3">{{ $e->description }} <span class="text-xs font-normal text-stone-400">{{ $e->ref }}</span></td></tr>
            @foreach($e->lines as $l)<tr><td></td><td class="td {{ $l->credit ? 'pl-8' : '' }}">{{ $l->account->code }} {{ $l->account->name }}</td><td class="td text-right">{{ $l->debit ? number_format($l->debit, 0, ',', '.') : '' }}</td><td class="td text-right">{{ $l->credit ? number_format($l->credit, 0, ',', '.') : '' }}</td></tr>@endforeach
        @empty <tr><td colspan="4" class="td py-8 text-center text-stone-400">Tidak ada jurnal.</td></tr> @endforelse
    </table></div>
@break

@case('buku-besar')
    @forelse($ledgers as $g)
        <h3 class="mt-5 font-bold">{{ $g['account']->code }} — {{ $g['account']->name }}</h3>
        <div class="overflow-x-auto"><table class="w-full text-sm">
            <thead class="border-b border-stone-300"><tr><th class="th">Tanggal</th><th class="th">Keterangan</th><th class="th text-right">Debit</th><th class="th text-right">Kredit</th><th class="th text-right">Saldo</th></tr></thead>
            <tr class="text-stone-500"><td class="td" colspan="4">Saldo awal</td><td class="td text-right">@rp($g['opening'])</td></tr>
            @foreach($g['rows'] as $r)<tr class="border-t border-stone-100"><td class="td whitespace-nowrap">@tgl($r['date'])</td><td class="td">{{ $r['description'] }}</td><td class="td text-right">{{ $r['debit'] ? number_format($r['debit'], 0, ',', '.') : '' }}</td><td class="td text-right">{{ $r['credit'] ? number_format($r['credit'], 0, ',', '.') : '' }}</td><td class="td text-right">@rp($r['balance'])</td></tr>@endforeach
            <tr class="border-t-2 border-stone-300 font-bold"><td class="td" colspan="4">Saldo akhir</td><td class="td text-right">@rp($g['closing'])</td></tr>
        </table></div>
    @empty <p class="py-8 text-center text-stone-400">Tidak ada pergerakan pada periode ini.</p> @endforelse
@break

@case('neraca-saldo')
    <table class="w-full text-sm">
        <thead class="border-b border-stone-300"><tr><th class="th">Kode</th><th class="th">Akun</th><th class="th text-right">Debit</th><th class="th text-right">Kredit</th></tr></thead>
        @foreach($rows as $r)<tr class="border-b border-stone-100"><td class="td font-mono">{{ $r['account']->code }}</td><td class="td">{{ $r['account']->name }}</td><td class="td text-right">{{ $r['debit'] ? number_format($r['debit'], 0, ',', '.') : '' }}</td><td class="td text-right">{{ $r['credit'] ? number_format($r['credit'], 0, ',', '.') : '' }}</td></tr>@endforeach
        <tr class="border-t-2 border-stone-800 font-extrabold"><td class="td" colspan="2">TOTAL</td><td class="td text-right">@rp($totalD)</td><td class="td text-right">@rp($totalC)</td></tr>
    </table>
@break

@case('daftar-aset')
    <div class="overflow-x-auto"><table class="w-full text-sm">
        <thead class="border-b border-stone-300"><tr><th class="th">Aset</th><th class="th">Tgl Beli</th><th class="th text-right">Harga Perolehan</th><th class="th text-right">Umur (bln)</th><th class="th text-right">Akum. Penyusutan</th><th class="th text-right">Nilai Buku</th></tr></thead>
        @forelse($assets as $a)<tr class="border-b border-stone-100"><td class="td font-semibold">{{ $a->name }}<br><span class="text-xs font-normal text-stone-400">{{ $a->account->name }}</span></td><td class="td">@tgl($a->purchase_date)</td><td class="td text-right">@rp($a->cost)</td><td class="td text-right">{{ $a->useful_life_months }}</td><td class="td text-right">@rp($a->accumulated())</td><td class="td text-right font-semibold">@rp($a->bookValue())</td></tr>
        @empty <tr><td colspan="6" class="td py-8 text-center text-stone-400">Belum ada aset.</td></tr> @endforelse
        @if($assets->count())<tr class="border-t-2 border-stone-800 font-extrabold"><td class="td" colspan="2">TOTAL</td><td class="td text-right">@rp($assets->sum('cost'))</td><td></td><td class="td text-right">@rp($assets->sum(fn($a) => $a->accumulated()))</td><td class="td text-right">@rp($assets->sum(fn($a) => $a->bookValue()))</td></tr>@endif
    </table></div>
    <p class="mt-3 text-xs text-stone-400">Penyusutan garis lurus bersifat informatif (belum dijurnal otomatis).</p>
@break

@default
    <div class="overflow-x-auto"><table class="w-full text-sm">
        <thead class="border-b border-stone-300"><tr><th class="th">Tanggal</th><th class="th">Keterangan</th><th class="th">Kategori</th><th class="th text-right">Jumlah</th></tr></thead>
        @forelse($rows as $r)<tr class="border-b border-stone-100"><td class="td whitespace-nowrap">@tgl($r['date'])</td><td class="td">{{ $r['description'] }}</td><td class="td">{{ $r['account'] }}</td><td class="td text-right">@rp($r['amount'])</td></tr>
        @empty <tr><td colspan="4" class="td py-8 text-center text-stone-400">Tidak ada data.</td></tr> @endforelse
        <tr class="border-t-2 border-stone-800 font-extrabold"><td class="td" colspan="3">TOTAL</td><td class="td text-right">@rp($total)</td></tr>
    </table></div>
    @if($byAccount->count())<div class="mt-5"><p class="mb-1 text-xs font-bold uppercase text-stone-500">Per kategori</p>@foreach($byAccount as $n => $v)<div class="flex justify-between border-b border-stone-100 py-1 text-sm"><span>{{ $n }}</span><span>@rp($v)</span></div>@endforeach</div>@endif
@endswitch
</div>
@endsection
