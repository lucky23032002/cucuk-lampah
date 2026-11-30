@extends('layouts.app')
@section('title', $user->exists ? 'Edit Anggota' : 'Anggota Baru')
@section('content')
<form method="POST" action="{{ $user->exists ? route('freelance.update', $user) : route('freelance.store') }}" class="card max-w-2xl space-y-4 p-6">
    @csrf @if($user->exists) @method('PUT') @endif
    <div class="grid gap-4 sm:grid-cols-2">
        <x-field name="name" label="Nama" :value="$user->name" required />
        <x-field name="email" label="Email (untuk login)" type="email" :value="$user->email" required />
        <x-field name="phone" label="No. WhatsApp" :value="$user->phone" />
        <x-field name="password" label="Password" type="password" :hint="$user->exists ? 'Kosongkan bila tidak diganti' : 'Minimal 6 karakter'" :required="!$user->exists" />
    </div>
    <div><p class="mb-2 text-sm font-semibold">Peran anggota (boleh memilih lebih dari satu)</p><div class="grid grid-cols-2 gap-2">
    @foreach(['penari'=>'Tim Penari','konten'=>'Tim Konten','fotografer'=>'Fotografer','videografer'=>'Videografer','editor_foto'=>'Editor Foto','editor_video'=>'Editor Video','asisten'=>'Asisten'] as $key=>$label)
      <label class="flex items-center gap-2 rounded-lg border border-stone-200 p-3 text-sm"><input type="checkbox" name="roles[]" value="{{ $key }}" @checked(in_array($key, old('roles', $user->exists ? $user->roles : ['penari'])))> {{ $label }}</label>
    @endforeach
    </div></div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active)) class="rounded"> Akun aktif (boleh login)</label>
    <div class="rounded-lg bg-stone-50 p-3 text-xs text-stone-500">Anggota dapat memiliki peran Tim Penari dan Tim Konten sekaligus. Owner/Admin dan pengaturan akun admin tidak dikelola dari form anggota.</div>
    <div class="flex gap-2"><button class="btn btn-gold">Simpan</button><a href="{{ route('freelance.index') }}" class="btn btn-ghost">Batal</a></div>
</form>
@endsection
