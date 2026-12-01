@extends('layouts.app')
@section('title', 'Katalog Tokoh / Lakon & Galeri Kostum')
@section('actions')
    <a href="{{ route('public.profile') }}#katalog" target="_blank" class="btn btn-ghost btn-sm">Lihat Company Profile ↗</a>
    <a href="{{ route('costumes.create') }}" class="btn btn-gold btn-sm">+ Tambah Tokoh / Kostum</a>
@endsection
@section('content')
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('packages.index') }}" class="btn btn-sm btn-ghost">Paket Harga</a>
        <a href="{{ route('costumes.index') }}" class="btn btn-sm">Katalog Tokoh &amp; Kostum</a>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('costumes.index') }}" class="btn btn-sm {{ request('category') ? 'btn-ghost' : 'btn-gold' }}">Semua</a>
        @foreach(\App\Models\Costume::CATEGORIES as $k => $l)
            <a href="{{ route('costumes.index', ['category' => $k]) }}" class="btn btn-sm {{ request('category') === $k ? 'btn-gold' : 'btn-ghost' }}">{{ $l }}</a>
        @endforeach
    </div>
</div>

<div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
    @forelse($costumes as $c)
        <div class="card flex flex-col overflow-hidden transition hover:shadow-md">
            <div class="relative aspect-[4/3] w-full bg-kraton-950">
                @if($c->photo_url)
                    <img src="{{ $c->photo_url }}" alt="{{ $c->name }}" class="h-full w-full object-cover">
                @else
                    <div class="flex h-full w-full flex-col items-center justify-center bg-kawung text-stone-400">
                        <span class="font-serif text-3xl text-amber-400/60">✦</span>
                        <span class="mt-1 text-xs">Belum ada foto</span>
                    </div>
                @endif
                <div class="absolute inset-x-3 top-3 flex items-center justify-between gap-2">
                    <span class="badge bg-kraton-950/85 text-amber-300 backdrop-blur-sm">{{ $c->category_label }}</span>
                    <form method="POST" action="{{ route('costumes.toggle', $c) }}">@csrf
                        <button class="badge shadow {{ $c->is_published ? 'bg-emerald-500 text-white' : 'bg-stone-700 text-stone-200' }}">{{ $c->is_published ? '● Tayang' : '○ Disembunyikan' }}</button>
                    </form>
                </div>
            </div>
            <div class="flex flex-1 flex-col p-5">
                <h3 class="text-lg font-extrabold text-stone-900">{{ $c->name }}</h3>
                @if($c->description)<p class="mt-1.5 flex-1 text-sm text-stone-500">{{ $c->description }}</p>@else<div class="flex-1"></div>@endif
                <div class="mt-4 flex gap-2 border-t border-stone-100 pt-4">
                    <a href="{{ route('costumes.edit', $c) }}" class="btn btn-ghost btn-sm flex-1">Edit / Ganti Foto</a>
                    <form method="POST" action="{{ route('costumes.destroy', $c) }}" onsubmit="return confirm('Hapus item katalog ini?')">@csrf @method('DELETE')
                        <button class="btn btn-danger btn-sm">Hapus</button>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <div class="card p-10 text-center text-stone-400 sm:col-span-2 xl:col-span-3">
            Belum ada katalog tokoh / kostum. Klik <b>+ Tambah Tokoh / Kostum</b> untuk mengunggah foto galeri.
        </div>
    @endforelse
</div>
@endsection
