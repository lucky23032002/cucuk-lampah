@extends('layouts.app')
@section('title','Jadwal Pertunjukan')
@section('content')
@php
    $autoBorder = !$autoReminderEnabled ? 'border-l-stone-400' : ($waGatewayConfigured ? 'border-l-emerald-500' : 'border-l-amber-500');
    $autoHeading = !$autoReminderEnabled ? 'text-stone-700' : ($waGatewayConfigured ? 'text-emerald-800' : 'text-amber-800');
@endphp
<div class="card mb-6 border-l-4 {{ $autoBorder }} p-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="h2 {{ $autoHeading }}">Pengingat WhatsApp Otomatis H-1 (Pukul {{ $autoReminderTime }} WIB)</h2>
                @if(!$autoReminderEnabled)
                    <span class="badge bg-stone-200 text-stone-700">⏸ Dihentikan Sementara</span>
                @elseif($waGatewayConfigured)
                    <span class="badge bg-emerald-100 text-emerald-700">● Otomatis Aktif</span>
                @else
                    <span class="badge bg-amber-100 text-amber-800">● Gateway WA Belum Diatur</span>
                @endif
            </div>
            <p class="mt-1 text-xs text-stone-500">
                Jadwal besok (@tgl($tomorrowDate)): <b>{{ $tomorrowCount }}</b> acara terkonfirmasi.
                @if(!$autoReminderEnabled)
                    Pengiriman otomatis sedang dijeda sementara{{ auth()->user()->isAdmin() ? '. Klik <b>Mulai Otomatis</b> untuk mengaktifkan kembali.' : ' oleh Admin.' }}
                @else
                    Pengingat otomatis dijadwalkan setiap hari pukul <b>{{ $autoReminderTime }} WIB</b> ke WhatsApp penari yang bertugas dan admin tanpa perlu klik manual.
                @endif
                @if($lastAutoRunAt)
                    <span class="ml-1 text-stone-400">· Terakhir diproses: {{ \Illuminate\Support\Carbon::parse($lastAutoRunAt)->translatedFormat('d M Y H:i') }} WIB</span>
                @endif
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if(auth()->user()->isAdmin())
                <form method="POST" action="{{ route('schedules.reminders.time') }}" class="flex items-center gap-1.5 rounded-xl border border-stone-200 bg-kraton-50/80 px-2.5 py-1">
                    @csrf
                    <label for="reminder_time" class="text-[11px] font-semibold text-stone-500">Jam (WIB):</label>
                    <input id="reminder_time" type="time" name="reminder_time" value="{{ $autoReminderTime }}" required class="border-0 bg-transparent text-xs font-bold text-stone-800 focus:outline-none">
                    <button type="submit" class="rounded-lg bg-stone-900 px-2.5 py-1 text-[11px] font-bold text-white transition hover:bg-amber-600">Simpan</button>
                </form>
                @unless($waGatewayConfigured)
                    <a href="{{ route('vendor.edit') }}" class="btn btn-ghost btn-sm">Atur Gateway WA →</a>
                @endunless
                <form method="POST" action="{{ route('schedules.reminders.toggle') }}">@csrf
                    @if($autoReminderEnabled)
                        <button type="submit" class="btn btn-ghost btn-sm border-red-200 text-red-600 hover:border-red-300 hover:bg-red-50">
                            ⏸ Stop Sementara
                        </button>
                    @else
                        <button type="submit" class="btn btn-gold btn-sm">
                            ▶ Mulai Otomatis
                        </button>
                    @endif
                </form>
            @else
                <span class="badge bg-stone-100 text-stone-600">Hanya Lihat (Informasi)</span>
            @endif
        </div>
    </div>
    @if(auth()->user()->isAdmin() && $tomorrowReminders->isNotEmpty())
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

@php
    $hasActiveFilter = $search !== '' || $month !== '' || $status !== '' || $period !== '' || $noTeam;
    $activeMonth = preg_match('/^\d{4}-\d{2}$/', $month) ? \Illuminate\Support\Carbon::createFromFormat('Y-m', $month)->startOfMonth() : now()->startOfMonth();
    $prevMonth = $activeMonth->copy()->subMonth()->format('Y-m');
    $nextMonth = $activeMonth->copy()->addMonth()->format('Y-m');
    $filterUrl = fn (array $overrides = []) => route('schedules.index', array_filter(array_merge([
        'q' => $search ?: null,
        'month' => $month ?: null,
        'status' => $status ?: null,
        'period' => $period ?: null,
        'no_team' => $noTeam ? '1' : null,
    ], $overrides), fn ($v) => $v !== null && $v !== ''));
@endphp

<div class="card mb-6 p-4 sm:p-5">
    <form id="scheduleFilterForm" method="GET" action="{{ route('schedules.index') }}" class="flex flex-col gap-3 lg:flex-row lg:items-center">
        @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
        @if($period)<input type="hidden" name="period" value="{{ $period }}">@endif
        @if($noTeam)<input type="hidden" name="no_team" value="1">@endif

        {{-- Search Input (Live Search) --}}
        <div class="relative flex-1">
            <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-stone-400">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </span>
            <input id="scheduleSearchInput" type="search" name="q" value="{{ $search }}" autocomplete="off" placeholder="Ketik untuk mencari client, lokasi, lakon, atau tim..." class="input mt-0 pl-10 pr-9">
            <span id="scheduleSearchSpinner" class="pointer-events-none absolute inset-y-0 right-3 hidden items-center text-amber-600">
                <svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"/></svg>
            </span>
        </div>

        {{-- Month Picker & Quick Nav --}}
        <div class="flex flex-wrap items-center gap-2">
            <div class="flex items-center rounded-xl border border-stone-200 bg-kraton-50/70 p-1">
                <a id="schedulePrevMonth" href="{{ $filterUrl(['month' => $prevMonth]) }}" title="Bulan sebelumnya" class="rounded-lg px-2.5 py-1.5 text-xs font-bold text-stone-600 transition hover:bg-white hover:text-stone-900">←</a>
                <input id="scheduleMonthInput" type="month" name="month" value="{{ $month }}" aria-label="Filter bulan" class="border-0 bg-transparent px-2 py-1 text-xs font-bold text-stone-800 focus:outline-none">
                <a id="scheduleNextMonth" href="{{ $filterUrl(['month' => $nextMonth]) }}" title="Bulan berikutnya" class="rounded-lg px-2.5 py-1.5 text-xs font-bold text-stone-600 transition hover:bg-white hover:text-stone-900">→</a>
            </div>
            <div id="scheduleFilterActions" class="flex items-center gap-2">
                <a href="{{ $filterUrl(['month' => now()->format('Y-m')]) }}" class="btn btn-ghost btn-sm {{ $month === now()->format('Y-m') ? 'border-amber-400 bg-amber-50 text-amber-800' : '' }}">Bulan Ini</a>
                @if($hasActiveFilter)
                    <a href="{{ route('schedules.index') }}" class="btn btn-ghost btn-sm text-red-600 hover:border-red-200 hover:bg-red-50">Reset</a>
                @endif
            </div>
            <button type="submit" class="sr-only">Terapkan</button>
        </div>
    </form>

    {{-- Interactive Color & Quick Filter Pills --}}
    <div id="scheduleFilterPills" class="mt-4 flex flex-wrap items-center gap-2 border-t border-stone-100 pt-3.5 text-xs">
        @foreach([
            ['', 'Semua', 'bg-stone-700', $counts['all']],
            ['belum', 'Booking / Belum Bayar', 'bg-stone-400', $counts['belum']],
            ['dp', 'DP / Belum Lunas', 'bg-amber-400', $counts['dp']],
            ['lunas', 'Lunas', 'bg-emerald-500', $counts['lunas']],
            ['selesai_lunas', 'Selesai & Lunas', 'bg-red-500', $counts['selesai_lunas']],
        ] as [$key, $label, $dotClass, $cnt])
            @php $active = $status === $key; @endphp
            <a href="{{ $filterUrl(['status' => $key ?: null]) }}" class="inline-flex items-center gap-2 rounded-full border px-3 py-1.5 font-semibold transition {{ $active ? 'border-stone-900 bg-stone-900 text-white shadow-sm' : 'border-stone-200 bg-white text-stone-600 hover:border-amber-300 hover:bg-amber-50/40' }}">
                <i class="h-2.5 w-2.5 rounded-full {{ $dotClass }}"></i>
                <span>{{ $label }}</span>
                <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold {{ $active ? 'bg-white/20 text-white' : 'bg-stone-100 text-stone-500' }}">{{ $cnt }}</span>
            </a>
        @endforeach

        <span class="mx-1 hidden h-4 w-px bg-stone-200 sm:inline-block"></span>

        <a href="{{ $filterUrl(['period' => $period === 'today' ? null : 'today']) }}" class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 font-semibold transition {{ $period === 'today' ? 'border-amber-500 bg-amber-50 text-amber-900 shadow-sm' : 'border-stone-200 bg-white text-stone-600 hover:border-amber-300' }}">
            <span>Hari Ini</span>
            <span class="rounded-full bg-amber-100 px-1.5 text-[10px] font-bold text-amber-800">{{ $counts['today'] }}</span>
        </a>

        <a href="{{ $filterUrl(['period' => $period === 'upcoming' ? null : 'upcoming']) }}" class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 font-semibold transition {{ $period === 'upcoming' ? 'border-amber-500 bg-amber-50 text-amber-900 shadow-sm' : 'border-stone-200 bg-white text-stone-600 hover:border-amber-300' }}">
            <span>Mendatang</span>
            <span class="rounded-full bg-stone-100 px-1.5 text-[10px] font-bold text-stone-600">{{ $counts['upcoming'] }}</span>
        </a>

        <a href="{{ $filterUrl(['no_team' => $noTeam ? null : '1']) }}" class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 font-semibold transition {{ $noTeam ? 'border-red-400 bg-red-50 text-red-800 shadow-sm' : 'border-stone-200 bg-white text-stone-600 hover:border-red-200' }}">
            <span>Belum Ada Tim</span>
            <span class="rounded-full px-1.5 text-[10px] font-bold {{ $counts['no_team'] > 0 ? 'bg-red-100 text-red-700' : 'bg-stone-100 text-stone-500' }}">{{ $counts['no_team'] }}</span>
        </a>
    </div>
</div>
<div id="scheduleResults" class="transition-opacity duration-150">
<div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
    @forelse($items as $i)
        @php
            $schedStatus = $i->schedule_status;
            [$cardTone, $badgeTone, $schedLabel] = match($schedStatus) {
                'selesai_lunas' => ['border-l-4 border-l-red-500 bg-red-50/20', 'border border-red-400 bg-red-100 text-red-800', 'Selesai Acara & Lunas'],
                'lunas' => ['border-l-4 border-l-emerald-500', 'border border-emerald-400 bg-emerald-100 text-emerald-800', 'Lunas'],
                'dp' => ['border-l-4 border-l-amber-400', 'border border-amber-200 bg-amber-50 text-amber-800', 'DP / Belum Lunas'],
                default => ['border-l-4 border-l-stone-400', 'border border-stone-200 bg-stone-100 text-stone-700', $i->status_label],
            };
        @endphp
        <article class="card flex min-w-0 flex-col p-5 transition hover:shadow-md {{ $cardTone }}">
            <div class="flex items-start justify-between gap-2">
                <span class="min-w-0 break-words rounded-lg bg-amber-50 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-amber-800">{{ $i->booking?->tokoh_lakon ?: $i->event_type_label }}</span>
                <span class="badge shrink-0 {{ $badgeTone }}">{{ $schedLabel }}</span>
            </div>
            <h2 class="mt-3 break-words text-lg font-extrabold text-stone-900">{{ $i->client_name }}</h2>
            <div class="mt-3 space-y-1.5 text-xs text-stone-600">
                <p class="flex items-start gap-2"><span class="shrink-0 font-bold text-stone-400">TGL</span> <span class="min-w-0 flex-1">@tgl($i->event_date) · {{ $i->event_time ?: '-' }}</span></p>
                <div class="flex items-start gap-2">
                    <span class="shrink-0 font-bold text-stone-400">LOK</span>
                    @php $loc = trim((string) ($i->event_location ?? '')); @endphp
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
            @php $gmapsUrl = trim((string) ($i->gmaps_url ?: ($i->booking?->gmaps_url ?? ''))); @endphp
            @if($gmapsUrl !== '' || auth()->user()->isAdmin())
                <div class="mt-4 flex flex-wrap items-center gap-2">
                    @if($gmapsUrl !== '')
                        <a href="{{ $gmapsUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm border border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100">📍 Buka Google Maps ↗</a>
                    @endif
                    @if(auth()->user()->isAdmin())
                        <a class="btn btn-ghost btn-sm text-amber-700" href="{{ route('invoices.show',$i) }}">Kelola penugasan →</a>
                    @endif
                </div>
            @endif
        </article>
    @empty
        <div class="card p-10 text-center text-stone-400 md:col-span-2 xl:col-span-3">
            Tidak ada jadwal yang sesuai filter saat ini.
            @if($hasActiveFilter)
                <div class="mt-3"><a href="{{ route('schedules.index') }}" class="btn btn-ghost btn-sm">Tampilkan Semua Jadwal</a></div>
            @endif
        </div>
    @endforelse
</div>
<div class="mt-4">{{ $items->links() }}</div>
</div>
@push('scripts')
<script>
(() => {
    const form = document.getElementById('scheduleFilterForm');
    const searchInput = document.getElementById('scheduleSearchInput');
    const monthInput = document.getElementById('scheduleMonthInput');
    const spinner = document.getElementById('scheduleSearchSpinner');
    if (!form || !searchInput) return;

    let timer = null;
    let controller = null;

    async function runFilter() {
        if (controller) controller.abort();
        controller = new AbortController();

        const params = new URLSearchParams();
        for (const [key, val] of new FormData(form).entries()) {
            const v = String(val).trim();
            if (v !== '') params.set(key, v);
        }

        const qs = params.toString();
        const url = form.action + (qs ? '?' + qs : '');

        const resultsEl = document.getElementById('scheduleResults');
        if (resultsEl) resultsEl.classList.add('opacity-60');
        if (spinner) { spinner.classList.remove('hidden'); spinner.classList.add('flex'); }

        try {
            const res = await fetch(url, {
                signal: controller.signal,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!res.ok) return;
            const html = await res.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');

            ['scheduleFilterActions', 'scheduleFilterPills', 'scheduleResults'].forEach(id => {
                const cur = document.getElementById(id);
                const next = doc.getElementById(id);
                if (cur && next) cur.replaceWith(next);
            });
            ['schedulePrevMonth', 'scheduleNextMonth'].forEach(id => {
                const cur = document.getElementById(id);
                const next = doc.getElementById(id);
                if (cur && next) cur.setAttribute('href', next.getAttribute('href'));
            });

            window.history.replaceState({}, '', url);
        } catch (err) {
            if (err.name !== 'AbortError') form.submit();
        } finally {
            const curResults = document.getElementById('scheduleResults');
            if (curResults) curResults.classList.remove('opacity-60');
            if (spinner) { spinner.classList.add('hidden'); spinner.classList.remove('flex'); }
        }
    }

    searchInput.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(runFilter, 250);
    });

    if (monthInput) {
        monthInput.addEventListener('change', runFilter);
    }
})();
</script>
@endpush
@endsection
