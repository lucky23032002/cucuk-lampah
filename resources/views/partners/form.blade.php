@extends('layouts.app')
@section('title', $partner->exists ? 'Edit Partner' : 'Partner Baru')
@section('content')
<form method="POST" action="{{ $partner->exists ? route('partners.update', $partner) : route('partners.store') }}" class="card max-w-2xl space-y-5 p-6">
    @csrf @if($partner->exists) @method('PUT') @endif
    <input type="hidden" name="fee_type" value="fixed">

    <div class="grid gap-4 sm:grid-cols-2">
        <x-field name="name" label="Nama Partner" :value="$partner->name" placeholder="Contoh: MC Budi / WO Sekar" required />
        <x-field name="type" label="Jenis" type="select" :options="\App\Models\Partner::TYPES" :value="$partner->type" required />
        <x-field name="phone" label="No. WhatsApp" type="tel" :value="$partner->phone" placeholder="08xxxxxxxxxx" />
        <x-field name="fee_value" label="Fee (Rp)" type="rupiah" :value="$partner->exists ? (int) $partner->fee_value : null" placeholder="Contoh: 150.000" hint="Nominal fee partner dalam Rupiah (boleh 0 jika diisi per invoice)" />
    </div>

    <x-field name="address" label="Alamat" type="textarea" :value="$partner->address" placeholder="Alamat domisili atau basecamp partner (opsional)" />

    <div class="flex gap-2">
        <button class="btn btn-gold">Simpan</button>
        <a href="{{ route('partners.index') }}" class="btn btn-ghost">Batal</a>
        @if($partner->exists)
            <button form="del" class="btn btn-danger ml-auto" onclick="return confirm('Hapus partner?')">Hapus</button>
        @endif
    </div>
</form>
@if($partner->exists)<form id="del" method="POST" action="{{ route('partners.destroy', $partner) }}">@csrf @method('DELETE')</form>@endif
@endsection
