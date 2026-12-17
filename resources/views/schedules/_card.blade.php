@php
    $schedStatus = $i->schedule_status;
    [$cardTone, $badgeTone, $schedLabel] = match($schedStatus) {
        'selesai_lunas' => ['border-l-4 border-l-red-500 bg-red-50/20', 'border border-red-400 bg-red-100 text-red-800', 'Selesai Acara & Lunas'],
        'lunas' => ['border-l-4 border-l-emerald-500', 'border border-emerald-400 bg-emerald-100 text-emerald-800', 'Lunas'],
        'dp' => ['border-l-4 border-l-amber-400', 'border border-amber-200 bg-amber-50 text-amber-800', 'DP / Belum Lunas'],
        default => ['border-l-4 border-l-stone-400', 'border border-stone-200 bg-stone-100 text-stone-700', $i->status_label],
    };
    $detailUrl = auth()->user()->isAdmin() ? route('invoices.show', $i) : route('schedules.show', $i);
    $loc = trim((string) ($i->event_location ?? ''));
    $gmapsUrl = trim((string) ($i->gmaps_url ?: ($i->booking?->gmaps_url ?? '')));
@endphp

<article data-href="{{ $detailUrl }}"
    onclick="if(!event.target.closest('a,button,form,input,select')) window.location.href=this.dataset.href"
    class="card group flex min-w-0 cursor-pointer flex-col p-5 transition hover:-translate-y-0.5 hover:border-amber-300 hover:shadow-md {{ $cardTone }}">
    <div class="flex items-start justify-between gap-2">
        <span class="min-w-0 break-words rounded-lg bg-amber-50 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-amber-800">{{ $i->booking?->tokoh_lakon ?: $i->event_type_label }}</span>
        <span class="badge shrink-0 {{ $badgeTone }}">{{ $schedLabel }}</span>
    </div>
    <h2 class="mt-3 break-words text-lg font-extrabold text-stone-900">
        <a href="{{ $detailUrl }}" class="transition group-hover:text-amber-700 focus:outline-none">{{ $i->client_name }}</a>
    </h2>
    <div class="mt-3 space-y-1.5 text-xs text-stone-600">
        <p class="flex items-start gap-2"><span class="shrink-0 font-bold text-stone-400">TGL</span> <span class="min-w-0 flex-1">@tgl($i->event_date) · {{ $i->event_time ?: '-' }}</span></p>
        <div class="flex items-start gap-2">
            <span class="shrink-0 font-bold text-stone-400">LOK</span>
            <div class="min-w-0 flex-1 break-words [overflow-wrap:anywhere]">
                @if($loc !== '' && preg_match('~^https?://~i', $loc))
                    <a href="{{ $loc }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-amber-700 underline hover:text-amber-800">{{ $loc }} ↗</a>
                @else
                    {{ $loc !== '' ? $loc : '-' }}
                @endif
            </div>
        </div>
    </div>
    <div class="mt-4 break-words border-t border-stone-100 pt-3 text-xs text-stone-500">
        <span class="font-semibold text-stone-700">Tim:</span> {{ $i->team->map(fn($m)=>$m->user->name . ' (' . $m->role_label . ')')->join(', ') ?: 'Belum ditugaskan' }}
    </div>
    <div class="mt-4 flex flex-wrap items-center gap-2 pt-0.5">
        @if($gmapsUrl !== '')
            <a href="{{ $gmapsUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm border border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100">📍 Buka Google Maps ↗</a>
        @endif
        <a class="btn btn-ghost btn-sm text-amber-700" href="{{ $detailUrl }}">
            {{ auth()->user()->isAdmin() ? 'Kelola penugasan →' : 'Lihat detail →' }}
        </a>
    </div>
</article>
