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
            @include('partials.payment-accounts-fields', ['user' => $user])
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

    <div class="card p-6 lg:col-span-2">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-stone-100 pb-4">
            <div>
                <h2 class="h2">Notifikasi HP (Push Notification)</h2>
                <p class="mt-1 text-xs text-stone-500">Aktifkan notifikasi agar jadwal tugas, booking terverifikasi, pengingat H-1, honor, dan pengumuman admin langsung muncul di layar HP perangkat ini.</p>
            </div>
            <span id="profilePushStatusBadge" class="badge bg-stone-100 text-stone-600">Memeriksa perangkat...</span>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1 text-xs text-stone-600">
                <p>Perangkat terdaftar untuk akun Anda: <b id="profilePushDeviceCount" class="text-stone-900">{{ \Illuminate\Support\Facades\Schema::hasTable('push_subscriptions') ? $user->pushSubscriptions()->count() : 0 }}</b> perangkat</p>
                <p id="profilePushHint" class="text-stone-400">Khusus pengguna iPhone/iPad (iOS 16.4+), pasang dulu aplikasi lewat Safari → Bagikan (↑) → Tambah ke Layar Utama, lalu buka dari ikonnya.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="profilePushEnableBtn" class="btn btn-gold btn-sm">🔔 Aktifkan di Perangkat Ini</button>
                <button type="button" id="profilePushDisableBtn" class="btn btn-ghost btn-sm hidden text-red-600 hover:border-red-200 hover:bg-red-50">Nonaktifkan Perangkat Ini</button>
                <form method="POST" action="{{ route('push.test') }}" class="inline">
                    @csrf
                    <button type="submit" class="btn btn-ghost btn-sm">Kirim Notif Tes</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
