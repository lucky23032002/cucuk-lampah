@extends('layouts.app')
@section('title', 'Freelance & Tim')
@section('actions')<a href="{{ route('freelance.create') }}" class="btn btn-gold btn-sm">+ Anggota</a>@endsection
@section('content')
<div class="card mb-4 inline-block p-4">
    <p class="text-xs font-semibold uppercase text-stone-500">Honor tim belum dibayar</p>
    <p class="text-xl font-extrabold text-red-600">@rp($unpaid ?? 0)</p>
</div>

<div class="mb-4 flex flex-wrap gap-2">
    <a href="{{ route('freelance.index') }}" class="btn btn-sm {{ request('role') ? 'btn-ghost' : '' }}">Semua</a>
    @foreach(\App\Models\User::TEAM_ROLES as $k => $l)
        <a href="{{ route('freelance.index', ['role' => $k]) }}" class="btn btn-sm {{ request('role') === $k ? '' : 'btn-ghost' }}">{{ $l }}</a>
    @endforeach
</div>

<div class="card overflow-x-auto"><table class="w-full">
    <thead class="border-b border-stone-200 bg-stone-50"><tr><th class="th">Nama</th><th class="th">Role</th><th class="th">No. WhatsApp</th><th class="th">Rekening &amp; E-Wallet</th><th class="th text-right">Tugas</th><th class="th text-right">Total Honor</th><th class="th">Status</th><th class="th"></th></tr></thead>
    @foreach($users as $u)
        @php
            $bankItems = collect($u->bank_accounts ?? [])->filter(fn ($r) => !empty($r['bank']) && !empty($r['number']));
            $walletItems = collect($u->ewallets ?? [])->filter(fn ($r) => !empty($r['provider']) && !empty($r['number']));
        @endphp
        <tr class="border-b border-stone-100">
            <td class="td font-semibold"><a href="{{ route('freelance.show', $u) }}" class="hover:text-amber-700">{{ $u->name }}</a><br><span class="text-xs font-normal text-stone-400">{{ $u->email }}</span></td>
            <td class="td"><span class="badge bg-stone-100 text-stone-700">{{ $u->role_label }}</span></td>
            <td class="td">{{ $u->phone ?: '-' }}</td>
            <td class="td text-xs">
                @if($bankItems->isNotEmpty() || $walletItems->isNotEmpty())
                    <div class="space-y-1">
                        @foreach($bankItems as $b)
                            <div><span class="badge bg-amber-100 text-amber-800">{{ $b['bank'] }}</span> <span class="font-mono font-semibold text-stone-700">{{ $b['number'] }}</span></div>
                        @endforeach
                        @foreach($walletItems as $w)
                            <div><span class="badge bg-emerald-100 text-emerald-800">{{ $w['provider'] }}</span> <span class="font-mono font-semibold text-stone-700">{{ $w['number'] }}</span></div>
                        @endforeach
                    </div>
                @else
                    <span class="text-stone-400">-</span>
                @endif
            </td>
            <td class="td text-right">{{ $u->assignments_count }}</td>
            <td class="td text-right font-semibold tabular-nums">@rp($u->assignments_sum_fee ?? 0)</td>
            <td class="td"><span class="badge {{ $u->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-stone-200 text-stone-500' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
            <td class="td whitespace-nowrap text-right">
                <a href="{{ route('freelance.show', $u) }}" class="btn btn-ghost btn-sm">Kuitansi &amp; Honor</a>
                <a href="{{ route('freelance.edit', $u) }}" class="btn btn-ghost btn-sm">Edit</a>
                @if($u->id !== auth()->id())<form method="POST" action="{{ route('freelance.destroy', $u) }}" class="inline" onsubmit="return confirm('Hapus anggota?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Hapus</button></form>@endif
            </td>
        </tr>
    @endforeach
</table></div>
@endsection
