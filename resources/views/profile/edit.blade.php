@extends('layouts.app')
@section('title', 'Profil Saya & Keamanan')
@section('content')
<div class="grid gap-6 lg:grid-cols-2">
    <div class="card p-6">
        <div class="mb-5 flex items-center gap-3.5 border-b border-stone-100 pb-4">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-amber-500 to-amber-700 text-base font-extrabold text-white shadow">
                {{ strtoupper(substr($user->name, 0, 1)) }}
            </div>
            <div class="min-w-0">
                <h2 class="text-base font-extrabold text-stone-900">{{ $user->name }}</h2>
                <p class="mt-0.5 text-xs font-semibold text-amber-700">{{ $user->role_label }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="label">Nama Lengkap *</label>
                <input name="name" value="{{ old('name', $user->name) }}" required class="input" placeholder="Nama lengkap Anda">
            </div>
            <div>
                <label class="label">Email Login *</label>
                <input name="email" type="email" value="{{ old('email', $user->email) }}" required class="input" placeholder="email@contoh.com">
            </div>
            <div>
                <label class="label">No. WhatsApp (untuk Pengingat Jadwal &amp; Kuitansi)</label>
                <input name="phone" value="{{ old('phone', $user->phone) }}" class="input" placeholder="08xxxxxxxxxx">
            </div>
            <div class="rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-xs text-stone-500">
                Role akun Anda: <b class="text-stone-700">{{ $user->role_label }}</b>. Hubungi Owner/Admin jika perlu perubahan hak akses role.
            </div>
            <button class="btn btn-gold w-full sm:w-auto">Simpan Profil</button>
        </form>
    </div>

    <div class="card h-fit p-6">
        <h2 class="h2 mb-1">Ganti Password</h2>
        <p class="mb-5 border-b border-stone-100 pb-3 text-xs text-stone-500">Ubah password secara berkala untuk menjaga keamanan akun Anda.</p>

        <form method="POST" action="{{ route('profile.password') }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="label">Password Saat Ini *</label>
                <input name="current_password" type="password" required autocomplete="current-password" class="input" placeholder="Masukkan password lama">
            </div>
            <div>
                <label class="label">Password Baru *</label>
                <input name="password" type="password" required minlength="6" autocomplete="new-password" class="input" placeholder="Minimal 6 karakter">
            </div>
            <div>
                <label class="label">Ulangi Password Baru *</label>
                <input name="password_confirmation" type="password" required minlength="6" autocomplete="new-password" class="input" placeholder="Ketik ulang password baru">
            </div>
            <button class="btn w-full sm:w-auto">Perbarui Password</button>
        </form>
    </div>
</div>
@endsection
