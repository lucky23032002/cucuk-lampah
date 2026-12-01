@extends('layouts.app')
@section('title', $package->exists ? 'Edit Paket' : 'Paket Baru')
@section('content')
<form method="POST" action="{{ $package->exists ? route('packages.update', $package) : route('packages.store') }}" class="card max-w-2xl space-y-4 p-6">
    @csrf @if($package->exists) @method('PUT') @endif
    <div class="grid gap-4 sm:grid-cols-2">
        <x-field name="name" label="Nama Paket" :value="$package->name" required />
        <x-field name="category" label="Kategori" type="select" :options="\App\Models\Package::CATEGORIES" :value="$package->category" required />
        <x-field name="price" label="Harga (Rp)" type="number" :value="$package->price" required />
        <x-field name="sort" label="Urutan" type="number" :value="$package->sort" />
    </div>
    <x-field name="description" label="Deskripsi singkat" type="textarea" :value="$package->description" />
    <x-field name="items" label="Fasilitas (satu per baris)" type="textarea" :value="$package->items" />
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $package->is_published)) class="rounded"> Tampilkan di Company Profile publik</label>
    <div class="flex gap-2"><button class="btn btn-gold">Simpan</button><a href="{{ route('packages.index') }}" class="btn btn-ghost">Batal</a></div>
</form>
@endsection
