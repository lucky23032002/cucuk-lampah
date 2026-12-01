@extends('layouts.app')
@section('title', 'Paket / Price List')
@section('actions')
    <a href="{{ route('public.profile') }}" target="_blank" class="btn btn-ghost btn-sm">Lihat Company Profile ↗</a>
    <a href="{{ route('costumes.index') }}" class="btn btn-ghost btn-sm">Galeri Kostum</a>
    <a href="{{ route('packages.create') }}" class="btn btn-gold btn-sm">+ Paket</a>
@endsection
@section('content')
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('packages.index') }}" class="btn btn-sm">Paket Harga</a>
        <a href="{{ route('costumes.index') }}" class="btn btn-sm btn-ghost">Katalog Tokoh &amp; Kostum</a>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('packages.index') }}" class="btn btn-sm {{ request('category') ? 'btn-ghost' : 'btn-gold' }}">Semua</a>
        @foreach(\App\Models\Package::CATEGORIES as $k => $l)
            <a href="{{ route('packages.index', ['category' => $k]) }}" class="btn btn-sm {{ request('category') === $k ? 'btn-gold' : 'btn-ghost' }}">{{ $l }}</a>
        @endforeach
    </div>
</div>
<div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
    @forelse($packages as $p)
        <div class="card flex flex-col p-6 transition hover:shadow-md">
            <div class="flex items-start justify-between gap-2">
                <span class="badge bg-amber-100 text-amber-800">{{ $p->category_label }}</span>
                <form method="POST" action="{{ route('packages.toggle', $p) }}">@csrf
                    <button class="badge transition {{ $p->is_published ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200' : 'bg-stone-200 text-stone-500 hover:bg-stone-300' }}">{{ $p->is_published ? '● Tayang' : '○ Disembunyikan' }}</button>
                </form>
            </div>
            <h3 class="mt-4 text-lg font-extrabold text-stone-900">{{ $p->name }}</h3>
            <p class="mt-1 text-2xl font-extrabold text-amber-700 tabular-nums">@rp($p->price)</p>
            @if($p->description)<p class="mt-2 text-sm text-stone-500">{{ $p->description }}</p>@endif
            <ul class="mt-4 flex-1 space-y-1.5 border-t border-stone-100 pt-3 text-sm text-stone-600">
                @foreach($p->item_list as $it)
                    <li class="flex items-start gap-2"><span class="text-amber-600">✓</span><span>{{ $it }}</span></li>
                @endforeach
            </ul>
            <div class="mt-5 flex gap-2 border-t border-stone-100 pt-4">
                <a href="{{ route('packages.edit', $p) }}" class="btn btn-ghost btn-sm flex-1">Edit</a>
                <form method="POST" action="{{ route('packages.destroy', $p) }}" onsubmit="return confirm('Hapus paket ini?')">@csrf @method('DELETE')
                    <button class="btn btn-danger btn-sm">Hapus</button>
                </form>
            </div>
        </div>
    @empty
        <div class="card p-10 text-center text-stone-400 sm:col-span-2 xl:col-span-3">Belum ada paket.</div>
    @endforelse
</div>
@endsection
