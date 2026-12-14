@php
    $banks = collect($user->bank_accounts ?? [])->filter(fn ($r) => !empty($r['bank']) && !empty($r['number']))->values();
    $ewallets = collect($user->ewallets ?? [])->filter(fn ($r) => !empty($r['provider']) && !empty($r['number']))->values();
    $compact = !empty($compact);
@endphp

@if($banks->isNotEmpty() || $ewallets->isNotEmpty())
    <div class="{{ $compact ? 'mt-1.5 space-y-1 text-[11px]' : 'grid gap-2.5 sm:grid-cols-2' }}">
        @foreach($banks as $b)
            <div class="flex items-center justify-between gap-2 rounded-lg border border-stone-200 bg-stone-50/80 {{ $compact ? 'px-2 py-1' : 'px-3 py-2' }}" x-data="{ copied: false }">
                <div class="min-w-0">
                    <span class="badge bg-amber-100 text-amber-800 mr-1">{{ $b['bank'] }}</span>
                    <span class="font-mono font-bold text-stone-800">{{ $b['number'] }}</span>
                    @if(!empty($b['holder']))
                        <span class="text-stone-500 {{ $compact ? '' : 'block mt-0.5 text-xs' }}">a.n. {{ $b['holder'] }}</span>
                    @endif
                </div>
                <button type="button"
                    @click="navigator.clipboard?.writeText(@js($b['number'])); copied = true; setTimeout(() => copied = false, 1500)"
                    class="shrink-0 rounded border border-stone-200 bg-white px-2 py-0.5 text-[10px] font-semibold text-stone-600 hover:border-amber-400 hover:text-amber-800"
                    x-text="copied ? 'Tersalin ✓' : 'Salin'">Salin</button>
            </div>
        @endforeach

        @foreach($ewallets as $w)
            <div class="flex items-center justify-between gap-2 rounded-lg border border-emerald-200 bg-emerald-50/60 {{ $compact ? 'px-2 py-1' : 'px-3 py-2' }}" x-data="{ copied: false }">
                <div class="min-w-0">
                    <span class="badge bg-emerald-100 text-emerald-800 mr-1">{{ $w['provider'] }}</span>
                    <span class="font-mono font-bold text-stone-800">{{ $w['number'] }}</span>
                    @if(!empty($w['holder']))
                        <span class="text-stone-500 {{ $compact ? '' : 'block mt-0.5 text-xs' }}">a.n. {{ $w['holder'] }}</span>
                    @endif
                </div>
                <button type="button"
                    @click="navigator.clipboard?.writeText(@js($w['number'])); copied = true; setTimeout(() => copied = false, 1500)"
                    class="shrink-0 rounded border border-emerald-200 bg-white px-2 py-0.5 text-[10px] font-semibold text-emerald-700 hover:border-emerald-400"
                    x-text="copied ? 'Tersalin ✓' : 'Salin'">Salin</button>
            </div>
        @endforeach
    </div>
@endif
