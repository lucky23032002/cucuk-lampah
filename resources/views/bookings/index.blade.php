@extends('layouts.app')
@section('title','Booking Masuk')
@section('content')
@php
    $byDate = $calendarBookings->groupBy('date_key');
    $prevMonth = $start->copy()->subMonth()->format('Y-m');
    $nextMonth = $start->copy()->addMonth()->format('Y-m');
    $todayKey = now()->format('Y-m-d');
@endphp
@if(auth()->user()->canAccess('booking') && ($pendingBookingCount ?? 0) > 0)
<div class="mb-5 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-amber-300 bg-amber-50/90 px-5 py-4 shadow-sm">
    <div class="flex items-start gap-3">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-500 text-base text-white shadow-sm">🔔</span>
        <div>
            <p class="text-sm font-extrabold text-amber-950">{{ $pendingBookingCount }} Booking Menunggu Verifikasi</p>
            <p class="mt-0.5 text-xs text-amber-900/80">
                Perlu dicek: <b>{{ $pendingBookings->pluck('client_name')->take(3)->join(', ') }}</b>@if($pendingBookingCount > 3), dll.@endif
            </p>
        </div>
    </div>
    <div class="flex flex-wrap gap-2">
        @if($pendingBookings->first())
            <a href="{{ route('bookings.show', $pendingBookings->first()) }}" class="btn btn-gold btn-sm">Verifikasi Terbaru →</a>
        @endif
    </div>
</div>
@endif
<div class="card mb-6 p-5">
    <div id="calendarHeader" class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="h2">Kalender Booking</h2>
                @unless(auth()->user()->canAccess('booking'))
                    <span class="badge bg-stone-100 text-stone-600">Hanya Lihat (Informasi)</span>
                @endunless
            </div>
            <p class="mt-0.5 text-xs text-stone-500">Warna menunjukkan status pilihan pembayaran dari client &amp; info partner terkait.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <select onchange="window.filterBookingDate(this.value)" aria-label="Filter partner di kalender" class="input mt-0 w-48 py-1.5 text-xs font-semibold">
                <option value="{{ route('bookings.index', array_filter(['month'=>$month, 'date'=>$dateFilter ?: null])) }}">Semua Partner</option>
                @foreach($partners as $p)
                    <option value="{{ route('bookings.index', array_filter(['month'=>$month, 'date'=>$dateFilter ?: null, 'partner_id'=>$p->id])) }}" @selected((string)$partnerFilter === (string)$p->id)>
                        {{ $p->name }} ({{ $p->type }})
                    </option>
                @endforeach
            </select>
            <div class="flex items-center gap-1.5 rounded-xl border border-stone-200 bg-kraton-50 p-1">
                <a class="btn btn-ghost btn-sm border-0 bg-transparent shadow-none hover:bg-white" href="{{ route('bookings.index', array_filter(['month'=>$prevMonth, 'date'=>$dateFilter ?: null, 'partner_id'=>$partnerFilter ?: null])) }}">←</a>
                <strong class="min-w-36 text-center text-sm font-extrabold text-stone-800">{{ $start->translatedFormat('F Y') }}</strong>
                <a class="btn btn-ghost btn-sm border-0 bg-transparent shadow-none hover:bg-white" href="{{ route('bookings.index', array_filter(['month'=>$nextMonth, 'date'=>$dateFilter ?: null, 'partner_id'=>$partnerFilter ?: null])) }}">→</a>
                <a class="btn btn-gold btn-sm ml-1" href="{{ route('bookings.index', array_filter(['month'=>now()->format('Y-m'), 'partner_id'=>$partnerFilter ?: null])) }}">Hari ini</a>
            </div>
        </div>
    </div>
    <div class="mb-4 flex flex-wrap items-center gap-x-4 gap-y-2 text-xs font-medium text-stone-600">
        <span class="inline-flex items-center gap-2"><i class="h-3 w-3 rounded-full bg-stone-400"></i> Booking saja / belum bayar</span>
        <span class="inline-flex items-center gap-2"><i class="h-3 w-3 rounded-full bg-amber-400"></i> DP / belum lunas</span>
        <span class="inline-flex items-center gap-2"><i class="h-3 w-3 rounded-full bg-emerald-500"></i> Lunas</span>
        <span class="inline-flex items-center gap-2"><i class="h-3 w-3 rounded-full bg-red-500"></i> Selesai acara &amp; lunas</span>
        <span class="hidden h-3.5 w-px bg-stone-200 sm:inline-block"></span>
        <span class="inline-flex items-center gap-2 font-semibold text-blue-800"><i class="h-3 w-3 rounded bg-blue-100 ring-2 ring-blue-500"></i> Tanggal Tugas Penari Saya</span>
        <span class="inline-flex items-center gap-2 font-semibold text-purple-800"><i class="h-3 w-3 rounded bg-purple-100 ring-2 ring-purple-500"></i> Tanggal Tugas Konten Saya</span>
    </div>
    <div id="calendarGrid" class="grid grid-cols-7 overflow-hidden rounded-2xl border border-stone-200 text-center text-xs font-semibold">
        @foreach(['Sen','Sel','Rab','Kam','Jum','Sab','Min'] as $wd)
            <div class="bg-stone-100/80 py-2.5 text-[11px] font-bold uppercase tracking-wider text-stone-500">{{ $wd }}</div>
        @endforeach
        @foreach($calendarDays as $day)
            @php
                $dateKey = $day->format('Y-m-d');
                $dayBookings = $byDate->get($dateKey, collect());
                $inMonth = $day->month === $start->month;
                $isToday = $dateKey === $todayKey;
                $isSelected = $dateFilter === $dateKey;
                $dayRoles = $dayBookings->flatMap(fn ($ev) => $ev->my_roles ?? [])->unique()->values()->all();
                $hasPenari = in_array('penari', $dayRoles, true);
                $hasKonten = in_array('konten', $dayRoles, true);

                if ($hasPenari && $hasKonten) {
                    $cellClass = 'bg-gradient-to-br from-blue-100/85 via-indigo-50/75 to-purple-100/85 hover:from-blue-100 hover:to-purple-100 ' . ($isSelected ? 'ring-2 ring-inset ring-stone-900' : 'ring-2 ring-inset ring-indigo-500');
                } elseif ($hasPenari) {
                    $cellClass = 'bg-blue-50/90 hover:bg-blue-100/75 ' . ($isSelected ? 'ring-2 ring-inset ring-stone-900' : 'ring-2 ring-inset ring-blue-500');
                } elseif ($hasKonten) {
                    $cellClass = 'bg-purple-50/90 hover:bg-purple-100/75 ' . ($isSelected ? 'ring-2 ring-inset ring-stone-900' : 'ring-2 ring-inset ring-purple-500');
                } else {
                    $cellClass = ($inMonth ? 'bg-white hover:bg-amber-50/35' : 'bg-stone-50/70 text-stone-300 hover:bg-stone-100/70') . ' ' . ($isSelected ? 'ring-2 ring-inset ring-stone-900 bg-amber-50/60' : ($isToday ? 'ring-2 ring-inset ring-amber-400 bg-amber-50/20' : ''));
                }

                $toggleUrl = route('bookings.index', array_filter([
                    'month' => $day->format('Y-m'),
                    'date' => $isSelected ? null : $dateKey,
                    'partner_id' => $partnerFilter ?: null,
                ]));
            @endphp
            <div data-date-url="{{ $toggleUrl }}" onclick="if(!event.target.closest('a')) window.filterBookingDate(this.dataset.dateUrl)" class="min-h-28 cursor-pointer border-t border-r border-stone-200/80 p-1.5 text-left transition {{ $cellClass }}">
                <div class="mb-1.5 flex flex-wrap items-center justify-between gap-1">
                    <div class="flex flex-wrap items-center gap-1">
                        <a href="{{ $toggleUrl }}" onclick="event.preventDefault(); window.filterBookingDate(this.href)" title="{{ $isSelected ? 'Klik lagi untuk menampilkan semua booking' : 'Tampilkan booking tanggal ' . $day->translatedFormat('d M Y') }}" class="inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-bold transition {{ $isSelected ? 'bg-stone-900 text-amber-300 shadow-sm' : ($isToday ? 'bg-amber-600 text-white' : 'hover:bg-stone-200/70') }}">{{ $day->day }}</a>
                        @if($hasPenari)
                            <span class="rounded bg-blue-600 px-1 py-0.5 text-[8px] font-extrabold uppercase tracking-tight text-white sm:px-1.5 sm:text-[9px]" title="Tanggal penugasan Penari Anda">Penari</span>
                        @endif
                        @if($hasKonten)
                            <span class="rounded bg-purple-600 px-1 py-0.5 text-[8px] font-extrabold uppercase tracking-tight text-white sm:px-1.5 sm:text-[9px]" title="Tanggal penugasan Konten Anda">Konten</span>
                        @endif
                    </div>
                    @if($dayBookings->isNotEmpty())
                        <span class="text-[10px] font-bold {{ $isSelected ? 'text-stone-900' : 'text-stone-400' }}">{{ $dayBookings->count() }}</span>
                    @endif
                </div>
                @foreach($dayBookings as $b)
                    @php
                        $color = match($b->calendar_status) {
                            'selesai_lunas' => 'bg-red-100 text-red-800 border-red-400 hover:bg-red-200',
                            'lunas' => 'bg-emerald-100 text-emerald-800 border-emerald-400 hover:bg-emerald-200',
                            'dp' => 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100',
                            default => 'bg-stone-100 text-stone-700 border-stone-200 hover:bg-stone-200',
                        };
                        $evRoles = $b->my_roles ?? [];
                        $evHasPenari = in_array('penari', $evRoles, true);
                        $evHasKonten = in_array('konten', $evRoles, true);
                        $roleAccent = $evHasPenari ? 'border-l-4 border-l-blue-600' : ($evHasKonten ? 'border-l-4 border-l-purple-600' : '');
                    @endphp
                    @if($b->url)
                        <a href="{{ $b->url }}" title="{{ $b->client_name }} · {{ $b->status_title }}{{ $b->partner_label ? ' · Partner: ' . $b->partner_label : '' }}{{ !empty($evRoles) ? ' · Tugas Anda: ' . collect($evRoles)->map(fn ($r) => ucfirst($r))->join(' & ') : '' }}" class="mb-1 block rounded-lg border px-2 py-1 text-[10px] font-bold transition {{ $color }} {{ $roleAccent }}">
                            <span class="block truncate">{{ $b->event_time ? $b->event_time.' ' : '' }}{{ $b->client_name }}</span>
                            @if($evHasPenari || $evHasKonten)
                                <span class="mt-0.5 flex flex-wrap gap-1">
                                    @if($evHasPenari)<span class="rounded bg-blue-600 px-1 py-px text-[8px] font-extrabold text-white">Penari</span>@endif
                                    @if($evHasKonten)<span class="rounded bg-purple-600 px-1 py-px text-[8px] font-extrabold text-white">Konten</span>@endif
                                </span>
                            @endif
                            @if($b->partner_label)
                                <span class="block truncate text-[9px] font-semibold opacity-80">Partner: {{ $b->partner_label }}</span>
                            @endif
                        </a>
                    @else
                        <div title="{{ $b->client_name }} · {{ $b->status_title }}{{ $b->partner_label ? ' · Partner: ' . $b->partner_label : '' }}{{ !empty($evRoles) ? ' · Tugas Anda: ' . collect($evRoles)->map(fn ($r) => ucfirst($r))->join(' & ') : '' }}" class="mb-1 block rounded-lg border px-2 py-1 text-[10px] font-bold {{ $color }} {{ $roleAccent }}">
                            <span class="block truncate">{{ $b->event_time ? $b->event_time.' ' : '' }}{{ $b->client_name }}</span>
                            @if($evHasPenari || $evHasKonten)
                                <span class="mt-0.5 flex flex-wrap gap-1">
                                    @if($evHasPenari)<span class="rounded bg-blue-600 px-1 py-px text-[8px] font-extrabold text-white">Penari</span>@endif
                                    @if($evHasKonten)<span class="rounded bg-purple-600 px-1 py-px text-[8px] font-extrabold text-white">Konten</span>@endif
                                </span>
                            @endif
                            @if($b->partner_label)
                                <span class="block truncate text-[9px] font-semibold opacity-80">Partner: {{ $b->partner_label }}</span>
                            @endif
                        </div>
                    @endif
                @endforeach
            </div>
        @endforeach
    </div>
</div>

@if(auth()->user()->isEditor())
<div class="card mb-6 overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 bg-amber-50/40 px-5 py-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="h2">Job Konten yang Diambil</h2>
                <span class="badge bg-amber-100 text-amber-800">{{ $claimedJobs->count() }} job</span>
            </div>
            <p class="mt-0.5 text-xs text-stone-500">Daftar job konten yang sudah Anda ambil atau ditugaskan beserta progres foto &amp; video.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if(($availableJobsCount ?? 0) > 0)
                <a href="{{ route('editor.index', ['tab' => 'available']) }}" class="btn btn-gold btn-sm">
                    Ambil Job Tersedia ({{ $availableJobsCount }}) →
                </a>
            @endif
            <a href="{{ route('editor.index') }}" class="btn btn-ghost btn-sm">Buka Editor Konten</a>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="border-b border-stone-200 bg-stone-50/80">
                <tr>
                    <th class="th">Invoice / Kode</th>
                    <th class="th">Klien &amp; Acara</th>
                    <th class="th">Jadwal &amp; Lokasi</th>
                    <th class="th">Progres Konten</th>
                    <th class="th text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $jobSt = ['belum' => 'bg-red-100 text-red-700', 'proses' => 'bg-amber-100 text-amber-700', 'selesai' => 'bg-emerald-100 text-emerald-700'];
                @endphp
                @forelse($claimedJobs as $t)
                    @php
                        $inv = $t->invoice;
                        if (!$inv) continue;
                        $myKontenMember = $inv->team->first(fn ($m) => $m->user_id === auth()->id() && $m->role === 'konten');
                    @endphp
                    <tr class="border-b border-stone-100 transition last:border-0 hover:bg-amber-50/40">
                        <td class="td">
                            <span class="font-mono text-xs font-bold text-amber-800">{{ $inv->number }}</span>
                            @if($inv->booking)
                                <br><span class="font-mono text-[11px] text-stone-500">{{ $inv->booking->code }}</span>
                            @endif
                        </td>
                        <td class="td">
                            <span class="font-semibold text-stone-900">{{ $inv->client_name }}</span>
                            <br><span class="text-xs text-stone-500">{{ $inv->booking?->tokoh_lakon ?: $inv->event_type_label }}</span>
                            @if($inv->partner)
                                <br><span class="text-[11px] font-semibold text-purple-700">Partner: {{ $inv->partner->name }} ({{ $inv->partner->type }})</span>
                            @endif
                        </td>
                        <td class="td">
                            <span class="text-xs font-semibold text-stone-800">
                                @if($inv->event_date)@tgl($inv->event_date)@else - @endif {{ $inv->event_time }}
                            </span>
                            @if($inv->event_location)
                                <br><span class="text-xs text-stone-500">{{ $inv->event_location }}</span>
                            @endif
                            <div class="mt-1">
                                @if($inv->is_event_finished)
                                    <span class="badge bg-stone-100 text-stone-600">Acara Selesai</span>
                                @else
                                    <span class="badge bg-emerald-100 text-emerald-700">Sebelum / Hari H</span>
                                @endif
                            </div>
                        </td>
                        <td class="td">
                            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                <span class="badge {{ $jobSt[$t->photo_status] ?? 'bg-stone-100 text-stone-700' }}">📷 {{ $t->photo_status }}</span>
                                <span class="badge {{ $jobSt[$t->video_status] ?? 'bg-stone-100 text-stone-700' }}">🎬 {{ $t->video_status }}</span>
                            </div>
                            @if($t->deadline)
                                <p class="mt-1 text-[11px] {{ $t->deadline->isPast() ? 'font-bold text-red-600' : 'text-stone-500' }}">
                                    Deadline: @tgl($t->deadline)
                                </p>
                            @endif
                        </td>
                        <td class="td text-right">
                            <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                <a href="{{ route('editor.edit', $t) }}" class="btn btn-gold btn-sm">Update</a>
                                @if($inv->booking)
                                    <a href="{{ route('bookings.show', $inv->booking) }}" class="btn btn-ghost btn-sm">Detail</a>
                                @endif
                                @if($myKontenMember && !$myKontenMember->paid_at && !$inv->is_event_finished)
                                    <form method="POST" action="{{ route('editor.release', $t) }}" onsubmit="return confirm('Lepas job ini agar bisa diambil anggota tim konten lain?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-ghost btn-sm text-red-600 hover:border-red-200 hover:bg-red-50">Lepas</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="td py-8 text-center text-stone-400">
                            Belum ada job konten yang Anda ambil.
                            @if(($availableJobsCount ?? 0) > 0)
                                <div class="mt-3">
                                    <a href="{{ route('editor.index', ['tab' => 'available']) }}" class="btn btn-gold btn-sm">Pilih &amp; Ambil Job →</a>
                                </div>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif

<div id="bookingListSection" class="transition-opacity duration-150">
<div class="card overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-stone-100 bg-stone-50/60 px-5 py-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="h2">Daftar Booking Masuk</h2>
                @if($dateFilter)
                    <span class="badge bg-stone-900 text-amber-300">
                        Tanggal {{ \Illuminate\Support\Carbon::parse($dateFilter)->translatedFormat('d M Y') }}
                    </span>
                @endif
            </div>
            <p class="mt-0.5 text-xs text-stone-500">
                @if($dateFilter)
                    Menampilkan booking untuk tanggal acara terpilih. Klik ulang tanggal di kalender atau tombol reset untuk melihat semua data terbaru.
                @else
                    Menampilkan semua booking masuk dari yang terbaru. Klik tanggal pada kalender di atas untuk memfilter berdasarkan tanggal acara.
                @endif
            </p>
        </div>
        @if($dateFilter || $partnerFilter)
            <a href="{{ route('bookings.index', ['month' => $month]) }}" onclick="event.preventDefault(); window.filterBookingDate(this.href)" class="btn btn-ghost btn-sm text-red-600 hover:border-red-200 hover:bg-red-50">
                ✕ Tampilkan Semua
            </a>
        @endif
    </div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="border-b border-stone-200 bg-stone-50/80">
                <tr><th class="th">Kode</th><th class="th">Penyewa</th><th class="th">Acara</th><th class="th text-right">Total</th><th class="th">Pembayaran</th><th class="th">Verifikasi</th><th class="th"></th></tr>
            </thead>
            <tbody>
                @forelse($bookings as $b)
                    @php $bookingGmaps = trim((string) ($b->gmaps_url ?: ($b->invoice?->gmaps_url ?? ''))); @endphp
                    <tr class="border-b border-stone-100 transition last:border-0 hover:bg-amber-50/40 {{ $b->status === 'menunggu_verifikasi' ? 'bg-amber-50/35' : '' }}">
                        <td class="td font-mono text-xs font-bold text-stone-900">{{ $b->code }}</td>
                        <td class="td"><span class="font-semibold text-stone-900">{{ $b->client_name }}</span><br><span class="text-xs text-stone-400">{{ $b->client_phone }}</span></td>
                        <td class="td">{{ $b->event_type ?: 'Penyewaan Penari' }}<br><span class="text-xs text-stone-400">@tgl($b->event_date) {{ $b->event_time }}</span>@if($b->event_location)<br><span class="text-[11px] text-stone-500">{{ \Illuminate\Support\Str::limit($b->event_location, 45) }}</span>@endif @if($b->invoice?->partner)<br><span class="text-[11px] font-semibold text-purple-700">Partner: {{ $b->invoice->partner->name }} ({{ $b->invoice->partner->type }})</span>@elseif($b->team_vendor)<br><span class="text-[11px] text-stone-500">Tim/Vendor: {{ $b->team_vendor }}</span>@endif</td>
                        <td class="td text-right font-bold tabular-nums">@rp($b->total)</td>
                        <td class="td"><span class="badge border {{ $b->payment_color }}">{{ $b->payment_label }}</span>@if($b->payment_proof)<span class="ml-1 text-xs text-amber-700" title="Ada bukti transfer">📎</span>@endif</td>
                        <td class="td"><span class="badge {{ $b->verification_color }}">{{ $b->verification_label }}</span></td>
                        <td class="td whitespace-nowrap text-right">
                            <div class="inline-flex items-center gap-1.5">
                                @if($bookingGmaps !== '')
                                    <a href="{{ $bookingGmaps }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm border border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100">📍 Gmaps ↗</a>
                                @endif
                                <a class="btn btn-ghost btn-sm" href="{{ route('bookings.show',$b) }}">Detail</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    @if($dateManualInvoices->isEmpty())
                        <tr><td colspan="7" class="td py-10 text-center text-stone-400">{{ $dateFilter ? 'Tidak ada booking atau jadwal pada tanggal ini.' : 'Belum ada booking.' }}</td></tr>
                    @endif
                @endforelse
                @foreach($dateManualInvoices as $inv)
                    @php
                        $invBadge = match($inv->schedule_status) {
                            'selesai_lunas' => 'border-red-400 bg-red-100 text-red-800',
                            'lunas' => 'border-emerald-400 bg-emerald-100 text-emerald-800',
                            'dp' => 'border-amber-300 bg-amber-100 text-amber-800',
                            default => 'border-stone-300 bg-stone-100 text-stone-700',
                        };
                        $invLabel = $inv->schedule_status === 'selesai_lunas' ? 'Selesai & Lunas' : $inv->status_label;
                    @endphp
                    <tr class="border-b border-stone-100 transition last:border-0 hover:bg-amber-50/40">
                        <td class="td font-mono text-xs font-bold text-amber-800">{{ $inv->number }}</td>
                        <td class="td"><span class="font-semibold text-stone-900">{{ $inv->client_name }}</span><br><span class="text-xs text-stone-400">{{ $inv->client_phone }}</span></td>
                        <td class="td">{{ $inv->event_type_label }}<br><span class="text-xs text-stone-400">@tgl($inv->event_date) {{ $inv->event_time }}</span>@if($inv->partner)<br><span class="text-[11px] font-semibold text-purple-700">Partner: {{ $inv->partner->name }} ({{ $inv->partner->type }})</span>@endif</td>
                        <td class="td text-right font-bold tabular-nums">@rp($inv->total)</td>
                        <td class="td"><span class="badge border {{ $invBadge }}">{{ $invLabel }}</span></td>
                        <td class="td"><span class="badge bg-stone-100 text-stone-700">Invoice Manual</span></td>
                        <td class="td whitespace-nowrap text-right">
                            <div class="inline-flex items-center gap-1.5">
                                @if(!empty($inv->gmaps_url))
                                    <a href="{{ $inv->gmaps_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm border border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100">📍 Gmaps ↗</a>
                                @endif
                                @if(auth()->user()->isAdmin())<a class="btn btn-ghost btn-sm" href="{{ route('invoices.show', $inv) }}">Detail</a>@else<span class="text-xs text-stone-400">Info Jadwal</span>@endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $bookings->links() }}</div>
</div>
@endsection
@push('scripts')
<script>
window.filterBookingDate = async function (url) {
    const listEl = document.getElementById('bookingListSection');
    if (listEl) listEl.classList.add('opacity-60');

    try {
        const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        if (!res.ok) {
            window.location.href = url;
            return;
        }
        const html = await res.text();
        const doc = new DOMParser().parseFromString(html, 'text/html');
        ['calendarHeader', 'calendarGrid', 'bookingListSection'].forEach(id => {
            const cur = document.getElementById(id);
            const next = doc.getElementById(id);
            if (cur && next) cur.replaceWith(next);
        });
        window.history.replaceState({}, '', url);
    } catch (_) {
        window.location.href = url;
    } finally {
        const curList = document.getElementById('bookingListSection');
        if (curList) curList.classList.remove('opacity-60');
    }
};
</script>
@endpush
