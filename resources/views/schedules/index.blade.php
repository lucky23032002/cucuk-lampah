@extends('layouts.app')
@section('title','Jadwal Pertunjukan')
@section('actions')
    @if(auth()->user()->isAdmin())
        <form method="POST" action="{{ route('schedules.reminders.send') }}">@csrf
            <button class="btn btn-gold btn-sm">🔔 Kirim Pengingat WA H-1</button>
        </form>
    @endif
@endsection
@section('content')
@if(auth()->user()->isAdmin())
<div class="card mb-6 border-l-4 border-l-amber-500 p-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="h2 text-amber-800">Pengingat WhatsApp Otomatis H-1 (Pukul 18:00 WIB)</h2>
            <p class="mt-1 text-xs text-stone-500">
                Jadwal besok (@tgl($tomorrowDate)): <b>{{ $tomorrowCount }}</b> acara terkonfirmasi. Pengingat otomatis dijadwalkan setiap hari pukul <b>18:00 WIB</b> ke WhatsApp penari yang bertugas dan admin.
            </p>
        </div>
        <form method="POST" action="{{ route('schedules.reminders.send') }}">@csrf
            <button class="btn btn-ghost btn-sm">Proses Pengingat Besok Sekarang</button>
        </form>
    </div>
    @if($tomorrowReminders->isNotEmpty())
        <div class="mt-4 overflow-x-auto border-t border-stone-100 pt-3">
            <table class="w-full text-xs">
                <thead><tr class="text-left text-stone-400"><th class="py-1.5 pr-3">Penerima</th><th class="py-1.5 pr-3">Peran</th><th class="py-1.5 pr-3">Acara</th><th class="py-1.5 pr-3">Status</th><th class="py-1.5 text-right">Aksi</th></tr></thead>
                <tbody>
                    @foreach($tomorrowReminders as $rem)
                        <tr class="border-t border-stone-100">
                            <td class="py-2 pr-3 font-semibold text-stone-800">{{ $rem->recipient_name }}<br><span class="text-[11px] font-normal text-stone-400">{{ $rem->phone }}</span></td>
                            <td class="py-2 pr-3 capitalize"><span class="badge bg-stone-100 text-stone-700">{{ $rem->recipient_type }}</span></td>
                            <td class="py-2 pr-3">{{ $rem->invoice?->client_name }}</td>
                            <td class="py-2 pr-3">
                                <span class="badge {{ $rem->status === 'sent' ? 'bg-emerald-100 text-emerald-700' : ($rem->status === 'failed' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800') }}">
                                    {{ $rem->status === 'sent' ? 'Terkirim Otomatis' : ($rem->status === 'failed' ? 'Gagal' : 'Siap Kirim Manual') }}
                                </span>
                            </td>
                            <td class="py-2 text-right">
                                <a href="{{ $rem->wa_url }}" target="_blank" class="btn btn-ghost btn-sm">Kirim via WA ↗</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endif

<form class="mb-6 flex flex-wrap items-center gap-2">
    <input type="month" name="month" value="{{ request('month',now()->format('Y-m')) }}" class="input mt-0 w-48">
    <button class="btn btn-gold">Filter Bulan</button>
</form>
<div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
    @forelse($items as $i)
        <article class="card flex flex-col p-5 transition hover:shadow-md">
            <div class="flex items-start justify-between gap-2">
                <span class="rounded-lg bg-amber-50 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-amber-800">{{ $i->booking?->tokoh_lakon ?: $i->event_type_label }}</span>
                <span class="badge {{ $i->status_class }}">{{ $i->status_label }}</span>
            </div>
            <h2 class="mt-3 text-lg font-extrabold text-stone-900">{{ $i->client_name }}</h2>
            <div class="mt-3 space-y-1.5 text-xs text-stone-600">
                <p class="flex items-center gap-2"><span class="font-bold text-stone-400">TGL</span> @tgl($i->event_date) · {{ $i->event_time ?: '-' }}</p>
                <p class="flex items-start gap-2"><span class="font-bold text-stone-400">LOK</span> <span>{{ $i->event_location ?: '-' }}</span></p>
            </div>
            <div class="mt-4 border-t border-stone-100 pt-3 text-xs text-stone-500">
                <span class="font-semibold text-stone-700">Tim:</span> {{ $i->team->map(fn($m)=>$m->user->name . ' (' . $m->role_label . ')')->join(', ') ?: 'Belum ditugaskan' }}
            </div>
            @if(auth()->user()->isAdmin())
                <a class="btn btn-ghost btn-sm mt-4 self-start text-amber-700" href="{{ route('invoices.show',$i) }}">Kelola penugasan →</a>
            @endif
        </article>
    @empty
        <div class="card p-10 text-center text-stone-400 md:col-span-2 xl:col-span-3">Belum ada jadwal yang tersedia pada bulan ini.</div>
    @endforelse
</div>
<div class="mt-4">{{ $items->links() }}</div>
@endsection
