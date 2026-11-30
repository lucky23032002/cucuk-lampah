@extends('layouts.app')
@section('title', 'Transaksi Baru')
@section('content')
@include('accounting._tabs')
<form method="POST" action="{{ route('accounting.store') }}" x-data="{ type: '{{ old('type', 'pengeluaran') }}' }" class="card max-w-2xl space-y-4 p-6">
    @csrf
    <div><label class="label">Jenis Transaksi</label>
        <div class="mt-1 grid grid-cols-2 gap-2 sm:grid-cols-5">
            @foreach(['pemasukan' => 'Pemasukan', 'pengeluaran' => 'Pengeluaran', 'aset' => 'Beli Aset', 'modal' => 'Setor Modal', 'prive' => 'Prive'] as $k => $l)
                <label class="cursor-pointer rounded-lg border px-3 py-2 text-center text-sm font-semibold" :class="type === '{{ $k }}' ? 'border-amber-600 bg-amber-50 text-amber-800' : 'border-stone-300'"><input type="radio" name="type" value="{{ $k }}" x-model="type" class="hidden">{{ $l }}</label>
            @endforeach
        </div></div>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-field name="date" label="Tanggal" type="date" :value="today()->format('Y-m-d')" required />
        <x-field name="amount" label="Nominal (Rp)" type="number" required />
        <x-field name="description" label="Keterangan" class="sm:col-span-2" required />
        <div><label class="label" x-text="type === 'pemasukan' ? 'Masuk ke' : (type === 'prive' || type === 'pengeluaran' || type === 'aset' ? 'Dibayar dari' : 'Masuk ke')"></label>
            <select name="cash_account_id" class="input" required>@foreach($cash as $a)<option value="{{ $a->id }}" @selected(old('cash_account_id') == $a->id)>{{ $a->name }}</option>@endforeach</select></div>
        <div x-show="type === 'pemasukan'"><label class="label">Kategori Pendapatan</label><select name="account_id" class="input" :disabled="type !== 'pemasukan'">@foreach($income as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></div>
        <div x-show="type === 'pengeluaran'" x-cloak><label class="label">Kategori Pengeluaran</label><select name="account_id" class="input" :disabled="type !== 'pengeluaran'">@foreach($expense as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></div>
        <div x-show="type === 'aset'" x-cloak><label class="label">Kelompok Aset</label><select name="account_id" class="input" :disabled="type !== 'aset'">@foreach($assets as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></div>
    </div>
    <div x-show="type === 'aset'" x-cloak class="grid gap-4 sm:grid-cols-2">
        <x-field name="asset_name" label="Nama Aset" hint="Mis. Sony A7 IV + Lensa 24-70" />
        <x-field name="life" label="Umur Manfaat (bulan)" type="number" value="36" />
    </div>
    <div class="flex gap-2"><button class="btn btn-gold">Simpan & Jurnalkan</button><a href="{{ route('accounting.index') }}" class="btn btn-ghost">Batal</a></div>
</form>
@endsection
