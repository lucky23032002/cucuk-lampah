@extends('layouts.app')
@section('title', 'Profil Vendor')
@section('content')
<form method="POST" action="{{ route('vendor.update') }}" enctype="multipart/form-data" class="card max-w-3xl space-y-5 p-6">
    @csrf @method('PUT')
    <div class="grid gap-4 sm:grid-cols-2">
        <x-field name="name" label="Nama Usaha" :value="$v->name" required />
        <x-field name="tagline" label="Tagline" :value="$v->tagline" />
        <x-field name="whatsapp" label="Nomor WhatsApp" :value="$v->whatsapp" hint="Contoh: 081234567890" />
        <x-field name="email" label="Email" type="email" :value="$v->email" />
        <x-field name="city" label="Kota (untuk MOU / kuitansi)" :value="$v->city" />
        <x-field name="signer_name" label="Nama Penandatangan" :value="$v->signer_name" />
        <x-field name="address" label="Alamat" type="textarea" :value="$v->address" class="sm:col-span-2" />
    </div>
    <div class="grid gap-4 border-t border-stone-200 pt-5 sm:grid-cols-2">
        <x-field name="wa_gateway_url" label="URL Gateway WhatsApp (Opsional)" :value="$v->wa_gateway_url" hint="Contoh Fonnte: https://api.fonnte.com/send (untuk kirim otomatis H-1 jam 18:00)" />
        <x-field name="wa_gateway_token" label="Token / API Key Gateway WA" :value="$v->wa_gateway_token" hint="Kosongkan jika menggunakan pengiriman manual lewat wa.me" />
    </div>
    <div class="border-t border-stone-200 pt-5">
        <h2 class="h2 mb-3">Rekening Bank &amp; Pembayaran DANA</h2>
        <div class="grid gap-4 sm:grid-cols-3">
            <x-field name="bank_name" label="Nama Bank" :value="$v->bank_name" placeholder="Contoh: BCA / BRI / Mandiri" />
            <x-field name="bank_account" label="No. Rekening" :value="$v->bank_account" />
            <x-field name="bank_holder" label="Atas Nama Bank" :value="$v->bank_holder" />
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <x-field name="dana_number" label="Nomor DANA" type="tel" :value="$v->dana_number" placeholder="Contoh: 081234567890" hint="Nomor HP akun DANA untuk menerima pembayaran dari client" />
            <x-field name="dana_holder" label="Atas Nama DANA" :value="$v->dana_holder" placeholder="Contoh: Cucuk Lampah / Nama Pemilik" />
        </div>
    </div>
    <div class="grid gap-4 border-t border-stone-200 pt-5 sm:grid-cols-2">
        <div><label class="label">Foto / Logo Vendor</label>@if($v->photo_url)<img src="{{ $v->photo_url }}" class="my-2 h-20 w-20 rounded-lg object-cover">@endif
            <input type="file" name="photo" accept="image/*" class="mt-1 block w-full text-sm">@error('photo')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
        <div><label class="label">Tanda Tangan (PNG transparan disarankan)</label>@if($v->signature_url)<img src="{{ $v->signature_url }}" class="my-2 h-20 rounded-lg border border-stone-200 bg-white p-1">@endif
            <input type="file" name="signature" accept="image/*" class="mt-1 block w-full text-sm">@error('signature')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
    </div>
    <x-field name="invoice_note" label="Catatan Kaki Invoice (syarat pembayaran, dll)" type="textarea" :value="$v->invoice_note" />
    <button class="btn btn-gold">Simpan Profil</button>
</form>
@endsection
