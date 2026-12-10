@extends('layouts.app')
@section('title', 'Notifikasi & Pengumuman Tim')
@section('content')
<div class="mb-6 grid gap-4 sm:grid-cols-3">
    <div class="card p-5">
        <p class="label">Total Kru Aktif</p>
        <p class="mt-1 text-2xl font-extrabold text-stone-900">{{ $crew->count() }}</p>
        <p class="mt-0.5 text-xs text-stone-400">Penari &amp; Tim Konten</p>
    </div>
    <div class="card p-5">
        <p class="label">Kru Sudah Aktifkan Notif HP</p>
        <p class="mt-1 text-2xl font-extrabold text-emerald-700">{{ $activeCrewCount }}</p>
        <p class="mt-0.5 text-xs text-stone-400">Dari {{ $crew->count() }} kru aktif</p>
    </div>
    <div class="card p-5">
        <p class="label">Total Perangkat Terdaftar</p>
        <p class="mt-1 text-2xl font-extrabold text-amber-700">{{ $totalDeviceCount }}</p>
        <p class="mt-0.5 text-xs text-stone-400">HP &amp; browser aktif</p>
    </div>
</div>

<div class="grid gap-6 lg:grid-cols-12">
    <div class="space-y-6 lg:col-span-5">
        <div class="card p-6" x-data="{ targetGroup: '{{ old('target_group', 'all') }}' }">
            <h2 class="h2 mb-1">Kirim Pengumuman ke HP Tim</h2>
            <p class="mb-5 border-b border-stone-100 pb-3 text-xs text-stone-500">Kirim pesan bebas ke layar notifikasi HP Penari &amp; Tim Konten yang sudah mengaktifkan notifikasi.</p>

            <form method="POST" action="{{ route('notifications.send') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="label">Target Penerima *</label>
                    <select name="target_group" x-model="targetGroup" class="input" required>
                        <option value="all">Semua Tim (Penari &amp; Konten)</option>
                        <option value="penari">Semua Tim Penari</option>
                        <option value="konten">Semua Tim Konten</option>
                        <option value="selected">Pilih Anggota Tertentu</option>
                    </select>
                </div>

                <div x-show="targetGroup === 'selected'" x-cloak class="rounded-xl border border-stone-200 bg-stone-50 p-3">
                    <p class="label mb-2">Pilih Anggota Tim:</p>
                    <div class="max-h-48 space-y-1.5 overflow-y-auto pr-1">
                        @foreach($crew as $member)
                            @php $subCount = (int) ($member->push_subscriptions_count ?? 0); @endphp
                            <label class="flex cursor-pointer items-center justify-between gap-2 rounded-lg bg-white px-2.5 py-2 text-xs hover:bg-amber-50/50">
                                <span class="flex items-center gap-2">
                                    <input type="checkbox" name="user_ids[]" value="{{ $member->id }}" @checked(in_array($member->id, old('user_ids', []))) class="rounded border-stone-300 text-amber-600 focus:ring-amber-500">
                                    <span class="font-semibold text-stone-800">{{ $member->name }}</span>
                                    <span class="text-stone-400">({{ $member->role_label }})</span>
                                </span>
                                @if($subCount > 0)
                                    <span class="badge bg-emerald-100 text-emerald-800">🔔 {{ $subCount }}</span>
                                @else
                                    <span class="badge bg-stone-100 text-stone-400">Off</span>
                                @endif
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="label">Judul Notifikasi *</label>
                    <input name="title" value="{{ old('title') }}" required maxlength="120" class="input" placeholder="Contoh: Info Briefing Acara Besok">
                </div>

                <div>
                    <label class="label">Isi Pesan *</label>
                    <textarea name="body" rows="4" required maxlength="500" class="input" placeholder="Tulis pesan pengumuman yang akan muncul di HP tim...">{{ old('body') }}</textarea>
                </div>

                <div>
                    <label class="label">Buka Halaman Saat Notif Diklik</label>
                    <select name="url" class="input">
                        <option value="/dashboard" @selected(old('url') === '/dashboard')>Dashboard</option>
                        <option value="/jadwal" @selected(old('url') === '/jadwal')>Jadwal Acara</option>
                        <option value="/bookings" @selected(old('url') === '/bookings')>Booking Masuk &amp; Kalender</option>
                        <option value="/editor?tab=available" @selected(old('url') === '/editor?tab=available')>Editor Konten (Job Tersedia)</option>
                        <option value="/receipts" @selected(old('url') === '/receipts')>Kuitansi Tim</option>
                    </select>
                </div>

                <button class="btn btn-gold w-full">🔔 Kirim Notifikasi Sekarang</button>
            </form>
        </div>

        <div class="card p-6">
            <h2 class="h2 mb-3">Status Notifikasi per Kru</h2>
            <div class="max-h-72 space-y-2 overflow-y-auto pr-1 text-xs">
                @forelse($crew as $member)
                    @php $subCount = (int) ($member->push_subscriptions_count ?? 0); @endphp
                    <div class="flex items-center justify-between gap-2 rounded-xl border border-stone-100 bg-stone-50/70 px-3 py-2">
                        <div class="min-w-0">
                            <p class="truncate font-bold text-stone-800">{{ $member->name }}</p>
                            <p class="truncate text-[11px] text-stone-500">{{ $member->role_label }}</p>
                        </div>
                        @if($subCount > 0)
                            <span class="badge bg-emerald-100 text-emerald-800">🔔 Aktif ({{ $subCount }})</span>
                        @else
                            <span class="badge bg-stone-200/70 text-stone-500">Belum Aktif</span>
                        @endif
                    </div>
                @empty
                    <p class="text-stone-400">Belum ada anggota tim.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="lg:col-span-7">
        <div class="card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-stone-100 bg-stone-50/60 px-5 py-4">
                <div>
                    <h2 class="h2">Riwayat Pengumuman Terkirim</h2>
                    <p class="mt-0.5 text-xs text-stone-500">Daftar pengumuman manual yang dikirim ke HP anggota tim.</p>
                </div>
                @if($logs->total() > 0)
                    <span class="badge bg-stone-200/80 text-stone-700">Hal. {{ $logs->currentPage() }} / {{ $logs->lastPage() }} · {{ $logs->total() }} total</span>
                @endif
            </div>
            <div class="divide-y divide-stone-100">
                @forelse($logs as $log)
                    <div class="p-4 text-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="font-extrabold text-stone-900">{{ $log->title }}</p>
                            <span class="badge bg-amber-100 text-amber-800">
                                {{ ['all' => 'Semua Tim', 'penari' => 'Tim Penari', 'konten' => 'Tim Konten', 'selected' => 'Anggota Terpilih'][$log->target_group] ?? $log->target_group }}
                            </span>
                        </div>
                        <p class="mt-1 whitespace-pre-line text-xs text-stone-600">{{ $log->body }}</p>
                        <div class="mt-2 flex flex-wrap items-center gap-3 text-[11px] text-stone-400">
                            <span>{{ $log->created_at?->translatedFormat('d M Y H:i') }} WIB</span>
                            @if($log->sender)<span>· Oleh {{ $log->sender->name }}</span>@endif
                            <span>· {{ $log->delivered_count }} perangkat terkirim ({{ $log->recipients_count }} target user)</span>
                        </div>
                    </div>
                @empty
                    <div class="p-10 text-center text-sm text-stone-400">
                        Belum ada pengumuman manual yang dikirim.
                    </div>
                @endforelse
            </div>
            @if($logs->hasPages())
                <div class="border-t border-stone-100 bg-stone-50/60 px-5 py-3.5">
                    {{ $logs->onEachSide(1)->links('partials.pagination-numbers') }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
