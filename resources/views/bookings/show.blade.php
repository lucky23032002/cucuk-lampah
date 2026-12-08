@extends('layouts.app')
@section('title','Detail Booking '.$booking->code)
@section('actions')<a href="{{ route('bookings.index') }}" class="btn btn-ghost btn-sm">← Kembali</a>@endsection
@section('content')
@php
    $hasAnyConflicts = (isset($conflicts) && $conflicts->isNotEmpty()) || (isset($invoiceConflicts) && $invoiceConflicts->isNotEmpty());
@endphp
@if($hasAnyConflicts)
    <div class="mb-5 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 shadow-sm">
        <p class="font-extrabold">⚠ Peringatan Jadwal Bersamaan</p>
        <p class="mt-1 text-xs">Ada jadwal lain pada tanggal @tgl($booking->event_date) dan jam yang sama. Booking tetap dapat diterima jika tersedia tim penari berbeda:</p>
        <ul class="mt-1.5 list-disc pl-5 text-xs">
            @foreach($conflicts ?? [] as $c)
                <li><a href="{{ route('bookings.show', $c) }}" class="font-bold underline">{{ $c->code }} — {{ $c->client_name }}</a> ({{ $c->event_time ?: 'Jam fleksibel' }} · {{ $c->verification_label }})</li>
            @endforeach
            @foreach($invoiceConflicts ?? [] as $ic)
                <li><b>{{ $ic->number }} — {{ $ic->client_name }}</b> ({{ $ic->event_time ?: 'Jam fleksibel' }} · Invoice Manual)</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid gap-6 lg:grid-cols-3">
    <div class="card p-6 lg:col-span-2">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-stone-100 pb-4">
            <div>
                <p class="font-mono text-xs font-bold text-amber-700">{{ $booking->code }}</p>
                <h2 class="mt-1 text-xl font-extrabold text-stone-900">{{ $booking->client_name }}</h2>
                <p class="text-sm text-stone-500">WhatsApp: {{ $booking->client_phone }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <span class="badge border {{ $booking->payment_color }}">{{ $booking->payment_label }}</span>
                <span class="badge {{ $booking->verification_color }}">{{ $booking->verification_label }}</span>
            </div>
        </div>

        @php
            $igPengantin = $booking->ig_pengantin ?: ($booking->invoice?->editorTask?->vendor_instagrams['ig_pengantin'] ?? null);
            $igUrl = \App\Models\EditorTask::instagramUrl($igPengantin);
            $gmapsUrl = trim((string) ($booking->gmaps_url ?: ($booking->invoice?->gmaps_url ?? '')));
        @endphp
        <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2">
            <div><dt class="label">Tanggal &amp; Jam</dt><dd class="mt-1 font-semibold">@tgl($booking->event_date) · {{ $booking->event_time ?: '-' }}</dd></div>
            <div class="min-w-0">
                <dt class="label">Lokasi</dt>
                <dd class="mt-1 break-words [overflow-wrap:anywhere] font-semibold">{{ $booking->event_location }}</dd>
                @if($gmapsUrl !== '')
                    <a href="{{ $gmapsUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm mt-1.5 border border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100">📍 Buka Google Maps ↗</a>
                @endif
            </div>
            <div><dt class="label">IG Pengantin</dt><dd class="mt-1">@if($igUrl)<a href="{{ $igUrl }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-amber-700 hover:underline">{{ $igPengantin }} ↗</a>@else{{ $igPengantin ?: '-' }}@endif</dd></div>
            <div><dt class="label">Paket</dt><dd class="mt-1">{{ $booking->package?->name ?: 'Custom / Input Nominal' }}</dd></div>
            <div><dt class="label">Tokoh / Lakon</dt><dd class="mt-1">{{ $booking->tokoh_lakon ?: '-' }}</dd></div>
            <div><dt class="label">Tim / Vendor</dt><dd class="mt-1">{{ $booking->team_vendor ?: '-' }}</dd></div>
        </dl>

        <div class="mt-6 grid gap-3 rounded-2xl bg-kraton-50 p-4 sm:grid-cols-3">
            <div><p class="label">Jumlah Tokoh</p><p class="mt-1 text-lg font-extrabold text-stone-900">{{ $booking->tokoh_lakon ? count(\App\Models\Booking::parseTokohList($booking->tokoh_lakon)) : $booking->dancer_count }}</p></div>
            <div><p class="label">Total Paket</p><p class="mt-1 text-lg font-extrabold text-stone-900 tabular-nums">@rp($booking->total)</p></div>
            <div><p class="label">{{ $booking->status === 'diterima' ? 'Sudah Dibayar' : 'Klaim Pembayaran Client' }}</p><p class="mt-1 text-lg font-extrabold {{ $booking->payment_status === 'lunas' ? 'text-emerald-700' : 'text-amber-700' }} tabular-nums">@rp($booking->status === 'diterima' ? ($booking->invoice?->paid ?? ($booking->payment_status === 'booking' ? 0 : $booking->transfer_amount)) : ($booking->payment_choice === 'booking' ? 0 : $booking->transfer_amount))</p></div>
        </div>

        @if($booking->proof_url)
            <div class="mt-5 rounded-xl border border-stone-200 bg-stone-50 p-4">
                <div class="flex items-center justify-between gap-2">
                    <p class="label">Bukti Transfer dari Client</p>
                    <a href="{{ $booking->proof_url }}" target="_blank" class="btn btn-ghost btn-sm">Buka File ↗</a>
                </div>
                @if(Str::endsWith(strtolower($booking->payment_proof), ['.jpg', '.jpeg', '.png', '.webp']))
                    <a href="{{ $booking->proof_url }}" target="_blank" class="mt-3 block max-w-xs overflow-hidden rounded-xl border border-stone-200 bg-white">
                        <img src="{{ $booking->proof_url }}" alt="Bukti transfer {{ $booking->code }}" class="max-h-60 w-full object-contain">
                    </a>
                @endif
            </div>
        @elseif($booking->payment_choice !== 'booking')
            <div class="mt-5 rounded-xl border border-stone-200 bg-stone-50 px-4 py-3 text-xs text-stone-500">
                Client memilih <b>{{ $booking->payment_label }}</b> tanpa mengunggah file bukti transfer (opsional). Silakan cek mutasi rekening sebelum klik <b>Terima booking</b>.
            </div>
        @endif

        @if($booking->notes)
            <div class="mt-5 rounded-xl border border-stone-200 bg-stone-50 p-4 text-sm">
                <p class="label">Catatan Client</p>
                <p class="mt-1 whitespace-pre-line text-stone-700">{{ $booking->notes }}</p>
            </div>
        @endif

        @if($booking->invoice && $booking->status === 'diterima' && ($booking->invoice->paid > 0 || $booking->payment_choice !== 'booking') && auth()->user()->isAdmin())
            <div class="mt-5 flex items-center justify-between border-t border-stone-100 pt-4 text-sm">
                <span class="text-stone-500">Terhubung ke Invoice:</span>
                <a class="btn btn-ghost btn-sm font-bold text-amber-700" href="{{ route('invoices.show',$booking->invoice) }}">{{ $booking->invoice->number }} →</a>
            </div>
        @endif
    </div>

    <div class="space-y-6">
        @if(auth()->user()->canAccess('booking'))
            <div class="card h-fit p-6">
                <h2 class="h2 mb-2 border-b border-stone-100 pb-3">Verifikasi Booking &amp; Pembayaran</h2>
                <p class="mb-4 text-xs text-stone-500">Untuk DP / Lunas, uang baru masuk ke Dashboard, Kas, Jadwal, Invoice, dan Pembayaran setelah admin menyetujui booking ini.</p>
                <form method="POST" action="{{ route('bookings.update',$booking) }}" class="space-y-4">
                    @csrf @method('PUT')
                    <div>
                        <label class="label">Status Verifikasi</label>
                        <select name="status" class="input">
                            <option value="diterima" @selected($booking->status==='diterima')>Terima booking &amp; verifikasi</option>
                            <option value="ditolak" @selected($booking->status==='ditolak')>Tolak booking</option>
                        </select>
                    </div>
                    <div>
                        <label class="label">Catatan Admin</label>
                        <textarea name="admin_note" rows="4" class="input" placeholder="Catatan internal verifikasi...">{{ $booking->admin_note }}</textarea>
                    </div>
                    <button class="btn btn-gold w-full">Simpan Verifikasi</button>
                </form>
            </div>
        @else
            <div class="card h-fit p-6">
                <h2 class="h2 mb-2 border-b border-stone-100 pb-3">Status Verifikasi</h2>
                <div class="space-y-3 text-sm">
                    <div>
                        <span class="label">Status Saat Ini</span>
                        <div class="mt-1.5"><span class="badge {{ $booking->verification_color }}">{{ $booking->verification_label }}</span></div>
                    </div>
                    @if($booking->admin_note)
                        <div>
                            <span class="label">Catatan Admin</span>
                            <p class="mt-1 whitespace-pre-line rounded-xl bg-stone-50 p-3 text-xs text-stone-600">{{ $booking->admin_note }}</p>
                        </div>
                    @endif
                    <p class="rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-xs text-stone-500">
                        Akses Anda bersifat <b>hanya melihat informasi</b>. Perubahan atau verifikasi booking hanya dapat dilakukan oleh Admin/Owner.
                    </p>
                </div>
            </div>
        @endif

        @if($booking->invoice && $booking->invoice->balance > 0 && $booking->status !== 'ditolak' && auth()->user()->isAdmin())
            <div class="card h-fit p-6">
                <h2 class="h2 mb-1">Catat Pembayaran</h2>
                <p class="mb-4 text-xs text-stone-500">Catat DP atau pelunasan manual agar booking langsung masuk ke Dashboard, Jadwal, Invoice, dan Pembayaran.</p>
                @include('invoices._payment_form', ['invoice' => $booking->invoice])
            </div>
        @endif

        @if($booking->settlements->isNotEmpty())
            <div class="card h-fit p-6">
                <h2 class="h2 mb-3 border-b border-stone-100 pb-3">Upload Pelunasan dari Client</h2>
                <div class="space-y-4">
                    @foreach($booking->settlements as $s)
                        <div class="rounded-xl border border-stone-200 bg-stone-50 p-3.5 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-sm font-extrabold text-stone-900 tabular-nums">@rp($s->amount)</span>
                                <span class="badge {{ $s->status_color }}">{{ $s->status_label }}</span>
                            </div>
                            <p class="mt-1 text-stone-500">Tanggal transfer: @tgl($s->paid_at)</p>
                            @if($s->client_note)
                                <p class="mt-1 text-stone-600">Catatan client: “{{ $s->client_note }}”</p>
                            @endif
                            <div class="mt-2">
                                <a href="{{ $s->proof_url }}" target="_blank" class="btn btn-ghost btn-sm">Buka Bukti Transfer ↗</a>
                            </div>

                            @if($s->status === 'menunggu_verifikasi' && auth()->user()->canAccess('booking'))
                                <form method="POST" action="{{ route('bookings.settlements.verify', [$booking, $s]) }}" class="mt-3 space-y-2 border-t border-stone-200 pt-3">
                                    @csrf
                                    <input name="admin_note" class="input mt-0 py-1.5 text-xs" placeholder="Catatan admin (opsional)...">
                                    <div class="grid grid-cols-2 gap-2">
                                        <button name="action" value="diterima" class="btn btn-gold btn-sm w-full">✓ Terima &amp; Catat</button>
                                        <button name="action" value="ditolak" class="btn btn-sm w-full border border-red-200 bg-red-50 text-red-700 hover:bg-red-100">✕ Tolak</button>
                                    </div>
                                </form>
                            @elseif($s->admin_note || $s->verifier)
                                <p class="mt-2 border-t border-stone-200 pt-2 text-[11px] text-stone-500">
                                    @if($s->verifier)Oleh {{ $s->verifier->name }} · @endif{{ $s->admin_note ?: '-' }}
                                </p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if($booking->testimonial)
            <div class="card h-fit border-amber-200 bg-amber-50/40 p-6">
                <h2 class="h2 mb-2">Testimoni Client</h2>
                <p class="text-base text-amber-500">{{ str_repeat('★', $booking->testimonial->rating) }}{{ str_repeat('☆', max(0, 5 - $booking->testimonial->rating)) }}</p>
                <p class="mt-2 text-xs italic leading-relaxed text-stone-700">“{{ $booking->testimonial->message }}”</p>
            </div>
        @endif
    </div>
</div>
@endsection
