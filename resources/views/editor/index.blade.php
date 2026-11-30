@extends('layouts.app')
@section('title', 'Editor')
@section('content')
<form class="mb-5 flex flex-wrap items-center gap-2">
    <input name="q" value="{{ request('q') }}" placeholder="Cari klien / no. invoice" class="input mt-0 max-w-xs">
    <select name="status" class="input mt-0 w-44">
        <option value="">Semua</option>
        <option value="open" @selected(request('status') === 'open')>Belum selesai</option>
        <option value="done" @selected(request('status') === 'done')>Selesai</option>
    </select>
    <button class="btn">Cari</button>
</form>
<div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
    @forelse($tasks as $t)
        @php $i = $t->invoice; $st = ['belum' => 'bg-red-100 text-red-700', 'proses' => 'bg-amber-100 text-amber-700', 'selesai' => 'bg-emerald-100 text-emerald-700']; @endphp
        <div class="card flex flex-col p-5 transition hover:shadow-md">
            <p class="font-mono text-xs font-bold text-amber-700">{{ $i->number }}</p>
            <h3 class="mt-1 text-lg font-extrabold text-stone-900">{{ $i->client_name }}</h3>
            <p class="text-sm text-stone-500">{{ $i->event_type_label }} · @tgl($i->event_date)</p>
            <p class="mt-1.5 text-xs text-stone-400">Tim: {{ $i->team->map(fn($m) => $m->user->name . ' (' . $m->role_label . ')')->join(', ') ?: '-' }}</p>
            <div class="mt-4 grid grid-cols-2 gap-2.5 text-sm">
                <div class="rounded-xl bg-kraton-50 p-3">
                    <p class="mb-1 text-xs font-bold text-stone-600">📷 Foto</p>
                    <span class="badge {{ $st[$t->photo_status] }}">{{ $t->photo_status }}</span>
                    @if($t->link_foto)<a href="{{ $t->link_foto }}" target="_blank" class="mt-1.5 block truncate text-xs font-semibold text-amber-700 hover:underline">Buka Drive ↗</a>@endif
                </div>
                <div class="rounded-xl bg-kraton-50 p-3">
                    <p class="mb-1 text-xs font-bold text-stone-600">🎬 Video</p>
                    <span class="badge {{ $st[$t->video_status] }}">{{ $t->video_status }}</span>
                    @if($t->link_video)<a href="{{ $t->link_video }}" target="_blank" class="mt-1.5 block truncate text-xs font-semibold text-amber-700 hover:underline">Buka Drive ↗</a>@endif
                </div>
            </div>
            @if($t->deadline)<p class="mt-3 text-xs {{ $t->deadline->isPast() ? 'font-bold text-red-600' : 'text-stone-500' }}">Deadline: @tgl($t->deadline)</p>@endif
            <a href="{{ route('editor.edit', $t) }}" class="btn btn-ghost btn-sm mt-4 self-start">Update link &amp; status</a>
        </div>
    @empty
        <div class="card p-10 text-center text-stone-400 md:col-span-2 xl:col-span-3">Belum ada data editor.</div>
    @endforelse
</div>
@endsection
