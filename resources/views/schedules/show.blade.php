@extends('layouts.app')
@section('title', 'Detail Jadwal · ' . $invoice->client_name)
@section('actions')
    <a href="{{ route('schedules.index') }}" class="btn btn-ghost btn-sm">← Kembali ke Jadwal</a>
    @if(auth()->user()->isAdmin())
        <a href="{{ route('invoices.show', $invoice) }}" class="btn btn-gold btn-sm">Buka Invoice &amp; Penugasan →</a>
    @endif
@endsection
@section('content')
@php
    $schedStatus = $invoice->schedule_status;
    [$badgeTone, $schedLabel] = match($schedStatus) {
        'selesai_lunas' => ['border border-red-400 bg-red-100 text-red-800', 'Selesai Acara & Lunas'],
        'lunas' => ['border border-emerald-400 bg-emerald-100 text-emerald-800', 'Lunas'],
        'dp' => ['border border-amber-200 bg-amber-50 text-amber-800', 'DP / Belum Lunas'],
        default => ['border border-stone-200 bg-stone-100 text-stone-700', $invoice->status_label],
    };
    $gmapsUrl = trim((string) ($invoice->gmaps_url ?: ($invoice->booking?->gmaps_url ?? '')));
    $loc = trim((string) ($invoice->event_location ?? ''));
    $t = $invoice->editorTask;
@endphp

<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-5 lg:col-span-2">
        <div class="card p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-stone-100 pb-4">
                <div>
                    <span class="inline-block rounded-lg bg-amber-50 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-amber-800">
                        {{ $invoice->booking?->tokoh_lakon ?: $invoice->event_type_label }}
                    </span>
                    <h2 class="mt-2 text-xl font-extrabold text-stone-900">{{ $invoice->client_name }}</h2>
                    <p class="mt-0.5 text-xs text-stone-400">{{ $invoice->number }} @if($invoice->booking)· Kode Booking: {{ $invoice->booking->code }}@endif</p>
                </div>
                <span class="badge {{ $badgeTone }}">{{ $schedLabel }}</span>
            </div>

            <div class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                <div>
                    <p class="label">Tanggal &amp; Jam Acara</p>
                    <p class="mt-1 font-semibold text-stone-800">@tgl($invoice->event_date) · {{ $invoice->event_time ?: 'Menyesuaikan' }}</p>
                </div>
                <div>
                    <p class="label">Jenis / Tokoh Lakon</p>
                    <p class="mt-1 font-semibold text-stone-800">{{ $invoice->booking?->tokoh_lakon ?: $invoice->event_type_label }}</p>
                </div>
                <div class="sm:col-span-2">
                    <p class="label">Lokasi Acara</p>
                    <p class="mt-1 break-words text-stone-700 [overflow-wrap:anywhere]">
                        @if($loc !== '' && preg_match('~^https?://~i', $loc))
                            <a href="{{ $loc }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-amber-700 underline">{{ $loc }} ↗</a>
                        @else
                            {{ $loc !== '' ? $loc : '-' }}
                        @endif
                    </p>
                    @if($gmapsUrl !== '')
                        <a href="{{ $gmapsUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm mt-2.5 border border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100">📍 Buka Google Maps ↗</a>
                    @endif
                </div>
                @if($invoice->booking?->team_vendor)
                    <div>
                        <p class="label">Tim / Vendor / WO</p>
                        <p class="mt-1 text-stone-700">{{ $invoice->booking->team_vendor }}</p>
                    </div>
                @endif
                @if($invoice->partner)
                    <div>
                        <p class="label">Partner</p>
                        <p class="mt-1 text-stone-700">{{ $invoice->partner->name }} ({{ $invoice->partner->type }})</p>
                    </div>
                @endif
            </div>

            @if($invoice->notes || $invoice->booking?->notes)
                <div class="mt-4 border-t border-stone-100 pt-4">
                    <p class="label">Catatan Acara</p>
                    <p class="mt-1 whitespace-pre-line text-sm text-stone-600">{{ $invoice->notes ?: $invoice->booking?->notes }}</p>
                </div>
            @endif
        </div>

        @if($invoice->booking && auth()->user()->canAccess('booking_read'))
            <div class="card flex flex-wrap items-center justify-between gap-3 p-4 sm:p-5">
                <div>
                    <p class="text-sm font-bold text-stone-800">Data Booking Terkait ({{ $invoice->booking->code }})</p>
                    <p class="text-xs text-stone-500">Lihat detail formulir pengajuan client dan referensi Instagram pengantin.</p>
                </div>
                <a href="{{ route('bookings.show', $invoice->booking) }}" class="btn btn-ghost btn-sm">Lihat Data Booking →</a>
            </div>
        @endif
    </div>

    <div class="space-y-5">
        <div class="card p-5">
            <h2 class="h2 mb-3">Tim Bertugas</h2>
            @forelse($invoice->team as $m)
                @php $isMe = $m->user_id === auth()->id(); @endphp
                <div class="flex items-center justify-between gap-2 border-b border-stone-100 py-2.5 text-sm first:pt-0 last:border-0 last:pb-0">
                    <div class="min-w-0">
                        <p class="truncate font-semibold text-stone-900">
                            {{ $m->user?->name ?? '-' }}
                            @if($isMe)<span class="ml-1 badge bg-amber-100 text-amber-800">Anda</span>@endif
                        </p>
                        @if($isMe)
                            <p class="text-[11px] text-stone-500">Honor Anda: <b class="text-stone-700">@rp($m->fee)</b> · {{ $m->paid_at ? 'Dibayar ' . $m->paid_at->translatedFormat('d M Y') : 'Belum dibayar' }}</p>
                        @endif
                    </div>
                    <span class="badge shrink-0 bg-stone-100 text-stone-700">{{ $m->role_label }}</span>
                </div>
            @empty
                <p class="text-sm text-stone-400">Belum ada tim ditugaskan.</p>
            @endforelse
        </div>

        <div class="card p-5">
            <h2 class="h2 mb-2">Progres Konten</h2>
            <p class="break-words text-sm">📷 Foto: <b>{{ $t?->photo_status ?? 'belum' }}</b>
                @if($t?->link_foto) · <a class="font-semibold text-amber-700" target="_blank" href="{{ $t->link_foto }}">Drive ↗</a>@endif
                @if($t?->foto_file) · <a class="font-semibold text-amber-700" target="_blank" href="{{ asset('storage/'.$t->foto_file) }}">SS IG ↗</a>@endif
            </p>
            <p class="mt-1.5 break-words text-sm">🎬 Video: <b>{{ $t?->video_status ?? 'belum' }}</b>
                @if($t?->link_video) · <a class="font-semibold text-amber-700" target="_blank" href="{{ $t->link_video }}">Drive ↗</a>@endif
                @if($t?->video_file) · <a class="font-semibold text-amber-700" target="_blank" href="{{ asset('storage/'.$t->video_file) }}">SS IG ↗</a>@endif
            </p>
            @if($t && auth()->user()->canAccess('editor'))
                <a href="{{ route('editor.edit', $t) }}" class="btn btn-ghost btn-sm mt-3">Update Konten →</a>
            @endif
        </div>
    </div>
</div>
@endsection
