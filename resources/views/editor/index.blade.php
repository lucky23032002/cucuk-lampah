@extends('layouts.app')
@section('title', 'Editor Konten & Ambil Job')
@section('content')
@php
    $u = auth()->user();
    $showAvailable = $tab === 'available';
    $st = ['belum' => 'bg-red-100 text-red-700', 'proses' => 'bg-amber-100 text-amber-700', 'selesai' => 'bg-emerald-100 text-emerald-700'];
@endphp

@if($u->isEditor() && !$showAvailable && $availableTasks->isNotEmpty())
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-300 bg-amber-50/90 px-5 py-3.5 shadow-sm">
        <div class="text-xs text-amber-950">
            <span class="font-extrabold">🎬 {{ $availableTasks->count() }} Job Konten Tersedia Sebelum Hari H</span> — pilih job yang ingin Anda ambil dan kerjakan.
        </div>
        <a href="{{ route('editor.index', ['tab' => 'available', 'q' => request('q')]) }}" class="btn btn-gold btn-sm">Lihat &amp; Ambil Job →</a>
    </div>
@endif

<div class="card mb-5 p-4">
    <form method="GET" action="{{ route('editor.index') }}" class="flex flex-wrap items-center gap-2">
        @if($showAvailable)<input type="hidden" name="tab" value="available">@endif
        <input name="q" value="{{ request('q') }}" placeholder="Cari klien / no. invoice" class="input mt-0 max-w-xs">
        @unless($showAvailable)
            <select name="status" class="input mt-0 w-44">
                <option value="">Semua status</option>
                <option value="open" @selected(request('status') === 'open')>Belum selesai</option>
                <option value="done" @selected(request('status') === 'done')>Selesai</option>
            </select>
        @endunless
        <button class="btn btn-gold btn-sm">Cari</button>
        @if(request('q') || request('status'))
            <a href="{{ route('editor.index', $showAvailable ? ['tab' => 'available'] : []) }}" class="btn btn-ghost btn-sm text-red-600">Reset</a>
        @endif
    </form>

    <div class="mt-3.5 flex flex-wrap items-center gap-2 border-t border-stone-100 pt-3.5 text-xs">
        <a href="{{ route('editor.index', array_filter(['q' => request('q'), 'status' => request('status')])) }}" class="inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 font-semibold transition {{ !$showAvailable ? 'border-stone-900 bg-stone-900 text-white shadow-sm' : 'border-stone-200 bg-white text-stone-600 hover:border-amber-300' }}">
            <span>{{ $isManager ? 'Semua Tugas Konten' : 'Tugas Saya' }}</span>
            <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold {{ !$showAvailable ? 'bg-white/20 text-white' : 'bg-stone-100 text-stone-500' }}">{{ $tasks->count() }}</span>
        </a>
        <a href="{{ route('editor.index', array_filter(['tab' => 'available', 'q' => request('q')])) }}" class="inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 font-semibold transition {{ $showAvailable ? 'border-amber-600 bg-amber-600 text-white shadow-sm' : 'border-stone-200 bg-white text-stone-600 hover:border-amber-300' }}">
            <span>Job Tersedia (Sebelum Hari H)</span>
            <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold {{ $showAvailable ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-800' }}">{{ $availableTasks->count() }}</span>
        </a>
    </div>
</div>

@if($showAvailable)
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse($availableTasks as $t)
            @php $i = $t->invoice; @endphp
            <article class="card flex flex-col border-l-4 border-l-amber-500 p-5 transition hover:shadow-md">
                <div class="flex items-start justify-between gap-2">
                    <span class="font-mono text-xs font-bold text-amber-700">{{ $i->number }}</span>
                    <span class="badge bg-amber-100 text-amber-800">Belum Ada Tim Konten</span>
                </div>
                <h3 class="mt-2 text-lg font-extrabold text-stone-900">{{ $i->client_name }}</h3>
                <p class="text-xs font-medium text-stone-600">{{ $i->booking?->tokoh_lakon ?: $i->event_type_label }}</p>
                <div class="mt-3 space-y-1 text-xs text-stone-500">
                    <p><b class="text-stone-700">Jadwal:</b> @tgl($i->event_date) {{ $i->event_time ?: '' }}</p>
                    <p><b class="text-stone-700">Lokasi:</b> {{ $i->event_location ?: '-' }}</p>
                    <p><b class="text-stone-700">Penari / Tim lain:</b> {{ $i->team->map(fn($m) => $m->user->name . ' (' . $m->role_label . ')')->join(', ') ?: 'Belum ditugaskan' }}</p>
                </div>
                <div class="mt-4 pt-3 border-t border-stone-100 flex items-center justify-between gap-2">
                    @if($u->isEditor())
                        <form method="POST" action="{{ route('editor.claim', $t) }}" onsubmit="return confirm('Ambil job {{ $i->client_name }} ini untuk Anda kerjakan?')">
                            @csrf
                            <button type="submit" class="btn btn-gold btn-sm">✋ Ambil Job Ini</button>
                        </form>
                    @else
                        <a href="{{ route('invoices.show', $i) }}" class="btn btn-ghost btn-sm">Tugaskan di Invoice →</a>
                    @endif
                </div>
            </article>
        @empty
            <div class="card p-10 text-center text-stone-400 md:col-span-2 xl:col-span-3">
                Semua job sebelum hari H sudah diambil tim konten, atau belum ada jadwal baru.
            </div>
        @endforelse
    </div>
@else
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse($tasks as $t)
            @php
                $i = $t->invoice;
                $myKontenMember = $i->team->first(fn ($m) => $m->user_id === $u->id && $m->role === 'konten');
            @endphp
            <div class="card flex flex-col p-5 transition hover:shadow-md">
                <p class="font-mono text-xs font-bold text-amber-700">{{ $i->number }}</p>
                <h3 class="mt-1 text-lg font-extrabold text-stone-900">{{ $i->client_name }}</h3>
                <p class="text-sm text-stone-500">{{ $i->event_type_label }} · @tgl($i->event_date) {{ $i->event_time }}</p>
                <p class="mt-1.5 text-xs text-stone-400">Tim: {{ $i->team->map(fn($m) => $m->user->name . ' (' . $m->role_label . ')')->join(', ') ?: '-' }}</p>
                <div class="mt-4 grid grid-cols-2 gap-2.5 text-sm">
                    <div class="rounded-xl bg-kraton-50 p-3">
                        <p class="mb-1 text-xs font-bold text-stone-600">📷 Foto</p>
                        <span class="badge {{ $st[$t->photo_status] }}">{{ $t->photo_status }}</span>
                        @if($t->link_foto)<a href="{{ $t->link_foto }}" target="_blank" class="mt-1.5 block truncate text-xs font-semibold text-amber-700 hover:underline">Buka Drive ↗</a>@endif
                        @if($t->foto_file)<a href="{{ asset('storage/'.$t->foto_file) }}" target="_blank" class="mt-1 block truncate text-xs font-semibold text-emerald-700 hover:underline">SS IG Foto ↗</a>@endif
                    </div>
                    <div class="rounded-xl bg-kraton-50 p-3">
                        <p class="mb-1 text-xs font-bold text-stone-600">🎬 Video</p>
                        <span class="badge {{ $st[$t->video_status] }}">{{ $t->video_status }}</span>
                        @if($t->link_video)<a href="{{ $t->link_video }}" target="_blank" class="mt-1.5 block truncate text-xs font-semibold text-amber-700 hover:underline">Buka Drive ↗</a>@endif
                        @if($t->video_file)<a href="{{ asset('storage/'.$t->video_file) }}" target="_blank" class="mt-1 block truncate text-xs font-semibold text-emerald-700 hover:underline">SS IG Video ↗</a>@endif
                    </div>
                </div>
                @if($t->deadline)<p class="mt-3 text-xs {{ $t->deadline->isPast() ? 'font-bold text-red-600' : 'text-stone-500' }}">Deadline: @tgl($t->deadline)</p>@endif
                @if(is_array($t->vendor_instagrams) && count($t->vendor_instagrams) > 0)
                    <p class="mt-2 text-xs font-medium text-amber-800">📸 {{ count($t->vendor_instagrams) }} IG vendor hari H terisi</p>
                @endif
                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <a href="{{ route('editor.edit', $t) }}" class="btn btn-ghost btn-sm">Update link &amp; status</a>
                    @if($myKontenMember && !$myKontenMember->paid_at && !$i->is_event_finished)
                        <form method="POST" action="{{ route('editor.release', $t) }}" onsubmit="return confirm('Lepas job ini agar bisa diambil anggota tim konten lain?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-ghost btn-sm text-red-600 hover:border-red-200 hover:bg-red-50">Lepas Job</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="card p-10 text-center text-stone-400 md:col-span-2 xl:col-span-3">
                Belum ada tugas konten yang Anda ambil.
                @if($u->isEditor() && $availableTasks->isNotEmpty())
                    <div class="mt-3"><a href="{{ route('editor.index', ['tab' => 'available']) }}" class="btn btn-gold btn-sm">Pilih Job Tersedia →</a></div>
                @endif
            </div>
        @endforelse
    </div>
@endif
@endsection
