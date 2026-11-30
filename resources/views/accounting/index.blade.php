@extends('layouts.app')
@section('title', 'Accounting')
@section('actions')<a href="{{ route('accounting.create') }}" class="btn btn-gold btn-sm">+ Transaksi</a>@endsection
@section('content')
@include('accounting._tabs')
<form class="mb-4 flex flex-wrap items-end gap-2">
    <x-field name="from" label="Dari" type="date" :value="request('from')" /><x-field name="to" label="Sampai" type="date" :value="request('to')" />
    <div><label class="label">Sumber</label><select name="source" class="input"><option value="">Semua</option>@foreach(['manual' => 'Manual', 'payment' => 'Pembayaran klien', 'team_fee' => 'Honor tim', 'partner_fee' => 'Fee partner'] as $k => $l)<option value="{{ $k }}" @selected(request('source') === $k)>{{ $l }}</option>@endforeach</select></div>
    <button class="btn">Filter</button>
</form>
<div class="space-y-3">
    @forelse($entries as $e)
        <div class="card p-4">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div><p class="font-semibold">{{ $e->description }}</p><p class="text-xs text-stone-400">@tgl($e->date) · {{ $e->ref }} · <span class="badge bg-stone-100 text-stone-600">{{ $e->source_type }}</span></p></div>
                @if($e->source_type === 'manual')<form method="POST" action="{{ route('accounting.destroy', $e) }}" onsubmit="return confirm('Hapus transaksi?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Hapus</button></form>@endif
            </div>
            <table class="mt-2 w-full text-sm">@foreach($e->lines as $l)<tr class="border-t border-stone-100"><td class="py-1 {{ $l->credit ? 'pl-6' : '' }}">{{ $l->account->code }} {{ $l->account->name }}</td><td class="w-32 text-right">{{ $l->debit ? number_format($l->debit, 0, ',', '.') : '' }}</td><td class="w-32 text-right">{{ $l->credit ? number_format($l->credit, 0, ',', '.') : '' }}</td></tr>@endforeach</table>
        </div>
    @empty <p class="py-10 text-center text-stone-400">Belum ada transaksi.</p> @endforelse
</div>
<div class="mt-4">{{ $entries->links() }}</div>
@endsection
