@extends('layouts.app')
@section('title', $costume->exists ? 'Edit Tokoh / Kostum' : 'Tambah Tokoh / Kostum')
@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $costume->exists ? route('costumes.update', $costume) : route('costumes.store') }}" class="card max-w-2xl space-y-5 p-6">
    @csrf @if($costume->exists) @method('PUT') @endif
    <div class="grid gap-4 sm:grid-cols-2">
        <x-field name="name" label="Nama Tokoh / Lakon / Kostum" :value="$costume->name" required />
        <x-field name="category" label="Kategori" type="select" :options="\App\Models\Costume::CATEGORIES" :value="$costume->category" required />
        <x-field name="sort" label="Urutan Tampil" type="number" :value="$costume->sort ?? 0" />
    </div>
    <x-field name="description" label="Deskripsi" type="textarea" :value="$costume->description" />
    <div>
        <label class="label">Foto Kostum / Penampilan (JPG, PNG, WEBP · maks. 5 MB)</label>
        @if($costume->photo_url)
            <img src="{{ $costume->photo_url }}" alt="{{ $costume->name }}" class="my-2 h-40 w-56 rounded-xl border border-stone-200 object-cover">
        @endif
        <input type="file" name="photo" accept="image/*" class="input p-2">
        @error('photo')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </div>
    <label class="flex items-center gap-2 text-sm font-medium text-stone-700">
        <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $costume->is_published)) class="h-4 w-4 rounded border-stone-300 text-amber-600">
        Tampilkan di Company Profile publik
    </label>
    <div class="flex gap-2">
        <button class="btn btn-gold">Simpan</button>
        <a href="{{ route('costumes.index') }}" class="btn btn-ghost">Batal</a>
    </div>
</form>
@endsection
