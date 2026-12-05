@extends('layouts.app')
@section('title', 'Aktivitas Tim')
@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <p class="text-xs font-medium text-stone-500">
            Pantau status online, login terakhir, perangkat, dan jejak aktivitas user <b>Tim Penari</b> &amp; <b>Tim Konten</b>.
            <span class="text-stone-400">· Log &gt; 90 hari dibersihkan otomatis tiap 02:00 WIB.</span>
        </p>
    </div>
    <div class="flex items-center gap-2">
        <span id="livePulseBadge" class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">
            <span class="relative flex h-2 w-2">
                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500"></span>
            </span>
            Live 15d
        </span>
        <button type="button" id="toggleLiveBtn" class="btn btn-ghost btn-sm">Jeda Live</button>
        <button type="button" id="refreshActivityBtn" class="btn btn-gold btn-sm">↻ Segarkan</button>
    </div>
</div>

<div id="activityMonitorBody">
    {{-- KPI Summary --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <div class="card p-4">
            <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Sedang Online (≤ 5 Menit)</p>
            <p class="mt-1 text-2xl font-extrabold text-emerald-600">{{ $onlineCount }} <span class="text-xs font-semibold text-stone-400">/ {{ $crewUsers->count() }} kru</span></p>
        </div>
        <div class="card p-4">
            <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Aktif Hari Ini</p>
            <p class="mt-1 text-2xl font-extrabold text-stone-900">{{ $activeTodayCount }} <span class="text-xs font-semibold text-stone-400">kru mengakses web</span></p>
        </div>
        <div class="card p-4">
            <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Log Aktivitas Tersaring</p>
            <p class="mt-1 text-2xl font-extrabold text-amber-700">{{ $logs->total() }} <span class="text-xs font-semibold text-stone-400">rekaman</span></p>
        </div>
    </div>

    {{-- Kartu Ringkas Kru --}}
    <section class="mb-8">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="h2">Kartu Ringkas Kru (Penari &amp; Konten Kreator)</h2>
            @if($userId > 0 || $role !== '')
                <a href="{{ route('activities.index', array_filter(['date' => $date, 'q' => $search])) }}" class="text-xs font-bold text-amber-700 hover:underline">Reset filter kru</a>
            @endif
        </div>

        @if($crewUsers->isNotEmpty())
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach($crewUsers as $crew)
                    @php
                        $online = $crew->isOnline();
                        $selected = $userId === $crew->id;
                    @endphp
                    <a href="{{ route('activities.index', array_filter(['role' => $role, 'user_id' => $selected ? null : $crew->id, 'date' => $date, 'q' => $search])) }}"
                       class="card block p-4 transition hover:-translate-y-0.5 hover:border-amber-300 hover:shadow-md {{ $selected ? 'border-amber-500 ring-2 ring-amber-400/30' : '' }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex min-w-0 items-center gap-3">
                                <div class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $online ? 'bg-emerald-100 text-emerald-800' : 'bg-stone-100 text-stone-600' }} text-sm font-extrabold">
                                    {{ strtoupper(substr($crew->name, 0, 1)) }}
                                    <span class="absolute -bottom-0.5 -right-0.5 h-3 w-3 rounded-full border-2 border-white {{ $online ? 'bg-emerald-500' : 'bg-stone-300' }}"></span>
                                </div>
                                <div class="min-w-0">
                                    <p class="truncate font-bold text-stone-900">{{ $crew->name }}</p>
                                    <p class="truncate text-[11px] font-semibold text-amber-800">{{ $crew->role_label }}</p>
                                </div>
                            </div>
                            <span class="badge {{ $online ? 'bg-emerald-100 text-emerald-700' : 'bg-stone-100 text-stone-500' }}">
                                {{ $online ? '● Online' : 'Offline' }}
                            </span>
                        </div>

                        <div class="mt-3 space-y-1.5 border-t border-stone-100 pt-3 text-xs text-stone-600">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-stone-400">Login terakhir</span>
                                <span class="font-semibold text-stone-800">
                                    {{ $crew->last_login_at ? $crew->last_login_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') : 'Belum pernah login' }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-stone-400">Aktif terakhir</span>
                                <span class="font-medium text-stone-700">
                                    {{ $crew->last_seen_at ? $crew->last_seen_at->diffForHumans() : '-' }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-stone-400">Perangkat</span>
                                <span class="truncate font-medium text-stone-700" title="{{ $crew->last_user_agent ?? '' }}">
                                    {{ $crew->device_label }}
                                </span>
                            </div>
                        </div>

                        @unless($crew->is_active)
                            <p class="mt-2 text-[11px] font-semibold text-red-600">Akun sedang dinonaktifkan</p>
                        @endunless
                    </a>
                @endforeach
            </div>
        @else
            <div class="card p-8 text-center text-sm text-stone-400">
                Belum ada akun kru (Tim Penari / Tim Konten) yang sesuai filter.
            </div>
        @endif
    </section>

    {{-- Filter Timeline --}}
    <div class="card mb-5 p-4">
        <form method="GET" action="{{ route('activities.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <label class="label" for="filterRole">Role</label>
                <select id="filterRole" name="role" class="input">
                    <option value="">Semua Role (Penari &amp; Konten)</option>
                    <option value="penari" @selected($role === 'penari')>Tim Penari</option>
                    <option value="konten" @selected($role === 'konten')>Tim Konten</option>
                </select>
            </div>
            <div>
                <label class="label" for="filterUser">Nama User</label>
                <select id="filterUser" name="user_id" class="input">
                    <option value="">Semua Kru</option>
                    @foreach($allCrewOptions as $opt)
                        <option value="{{ $opt->id }}" @selected($userId === $opt->id)>{{ $opt->name }} ({{ $opt->role_label }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="filterDate">Tanggal</label>
                <input id="filterDate" type="date" name="date" value="{{ $date }}" class="input">
            </div>
            <div>
                <label class="label" for="filterSearch">Kata Kunci</label>
                <input id="filterSearch" type="search" name="q" value="{{ $search }}" placeholder="Contoh: Raka, Jadwal..." class="input">
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn btn-gold flex-1">Terapkan</button>
                @if($role !== '' || $userId > 0 || $date !== '' || $search !== '')
                    <a href="{{ route('activities.index') }}" class="btn btn-ghost">Reset</a>
                @endif
            </div>
        </form>
    </div>

    {{-- Log Timeline Real-Time --}}
    <section class="card overflow-hidden">
        <div class="flex items-center justify-between border-b border-stone-100 bg-kraton-50/70 px-5 py-3.5">
            <h2 class="h2">Log Timeline Aktivitas Tim</h2>
            <span class="text-xs text-stone-400">Urutan terbaru di atas</span>
        </div>

        <div class="divide-y divide-stone-100">
            @php $currentGroupDate = null; @endphp
            @forelse($logs as $log)
                @php
                    $logTime = $log->created_at?->timezone('Asia/Jakarta');
                    $groupKey = $logTime?->format('Y-m-d');
                    [$actionLabel, $actionClass] = $log->action_meta;
                @endphp

                @if($groupKey !== $currentGroupDate)
                    @php $currentGroupDate = $groupKey; @endphp
                    <div class="bg-stone-50/90 px-5 py-2 text-[11px] font-bold uppercase tracking-wider text-stone-500">
                        {{ $logTime?->isToday() ? 'Hari Ini · ' : ($logTime?->isYesterday() ? 'Kemarin · ' : '') }}{{ $logTime?->translatedFormat('l, d M Y') }}
                    </div>
                @endif

                <div class="flex flex-col gap-2 px-5 py-3.5 transition hover:bg-amber-50/30 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="mt-0.5 shrink-0 rounded-lg bg-stone-100 px-2 py-1 font-mono text-xs font-bold text-stone-700">
                            {{ $logTime?->format('H:i') }}
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm text-stone-800">
                                <span class="font-bold text-stone-950">{{ $log->user?->name ?? 'User Dihapus' }}</span>
                                <span class="text-xs font-semibold text-amber-800">({{ $log->user?->role_label ?? '-' }})</span>
                                <span>{{ lcfirst($log->description) }}</span>
                            </p>
                            <div class="mt-1 flex flex-wrap items-center gap-2 text-[11px] text-stone-400">
                                <span class="badge {{ $actionClass }}">{{ $actionLabel }}</span>
                                @if($log->url)
                                    <span class="truncate font-mono text-[10px] text-stone-400">{{ $log->url }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="shrink-0 text-left text-[11px] text-stone-400 sm:text-right">
                        <p class="font-medium text-stone-600">{{ $log->device_label }}</p>
                        @if($log->ip_address)
                            <p class="font-mono text-[10px] text-stone-400">IP {{ $log->ip_address }}</p>
                        @endif
                    </div>
                </div>
            @empty
                <div class="px-5 py-12 text-center text-sm text-stone-400">
                    Belum ada catatan aktivitas yang sesuai dengan filter saat ini.
                </div>
            @endforelse
        </div>
    </section>

    <div class="mt-4">{{ $logs->links() }}</div>
</div>

@push('scripts')
<script>
(() => {
    let liveEnabled = true;
    let refreshing = false;

    const toggleBtn = document.getElementById('toggleLiveBtn');
    const refreshBtn = document.getElementById('refreshActivityBtn');
    const pulseBadge = document.getElementById('livePulseBadge');

    async function refreshMonitor() {
        if (refreshing) return;
        refreshing = true;
        try {
            const res = await fetch(window.location.href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                credentials: 'same-origin',
            });
            if (!res.ok) return;
            const html = await res.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const fresh = doc.getElementById('activityMonitorBody');
            const current = document.getElementById('activityMonitorBody');
            if (fresh && current) {
                current.innerHTML = fresh.innerHTML;
            }
        } catch (_) {
        } finally {
            refreshing = false;
        }
    }

    if (toggleBtn && pulseBadge) {
        toggleBtn.addEventListener('click', () => {
            liveEnabled = !liveEnabled;
            toggleBtn.textContent = liveEnabled ? 'Jeda Live' : 'Lanjutkan Live';
            pulseBadge.classList.toggle('opacity-40', !liveEnabled);
        });
    }

    if (refreshBtn) {
        refreshBtn.addEventListener('click', refreshMonitor);
    }

    setInterval(() => {
        if (!liveEnabled || document.visibilityState !== 'visible') return;
        refreshMonitor();
    }, 15000);
})();
</script>
@endpush
@endsection
