@extends('layouts.app')
@section('title', $partner->exists ? 'Edit Partner' : 'Partner Baru')
@section('content')
<form method="POST" action="{{ $partner->exists ? route('partners.update', $partner) : route('partners.store') }}" class="card max-w-2xl space-y-4 p-6">
    @csrf @if($partner->exists) @method('PUT') @endif
    <div class="grid gap-4 sm:grid-cols-2">
        <x-field name="name" label="Nama Partner / Perusahaan" :value="$partner->name" required />
        <x-field name="type" label="Jenis" type="select" :options="\App\Models\Partner::TYPES" :value="$partner->type" required />
        <x-field name="contact_person" label="Contact Person" :value="$partner->contact_person" />
        <x-field name="phone" label="No. WhatsApp" :value="$partner->phone" />
        <x-field name="email" label="Email" type="email" :value="$partner->email" />
        <x-field name="fee_type" label="Tipe Fee / Komisi" type="select" :options="['percent' => 'Persen dari total invoice', 'fixed' => 'Nominal tetap (Rp)']" :value="$partner->fee_type" required />
        <x-field name="fee_value" label="Nilai Fee" type="number" :value="$partner->fee_value" hint="Mis. 10 (untuk 10%) atau 500000" required />
    </div>
    <x-field name="address" label="Alamat" type="textarea" :value="$partner->address" />
    <x-field name="notes" label="Catatan" type="textarea" :value="$partner->notes" />
    <div class="flex gap-2"><button class="btn btn-gold">Simpan</button><a href="{{ route('partners.index') }}" class="btn btn-ghost">Batal</a>
    @if($partner->exists)<button form="del" class="btn btn-danger ml-auto" onclick="return confirm('Hapus partner?')">Hapus</button>@endif</div>
</form>
@if($partner->exists)<form id="del" method="POST" action="{{ route('partners.destroy', $partner) }}">@csrf @method('DELETE')</form>@endif
@endsection
