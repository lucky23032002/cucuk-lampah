<div class="mb-5 flex flex-wrap gap-2">
    <a href="{{ route('accounting.index') }}" class="btn btn-sm {{ request()->routeIs('accounting.index', 'accounting.create') ? '' : 'btn-ghost' }}">Transaksi</a>
    <a href="{{ route('accounting.accounts') }}" class="btn btn-sm {{ request()->routeIs('accounting.accounts') ? '' : 'btn-ghost' }}">Daftar Akun</a>
    @foreach(\App\Http\Controllers\AccountingController::REPORTS as $k => $l)
        <a href="{{ route('accounting.report', $k) }}" class="btn btn-sm {{ request()->route('type') === $k ? 'bg-amber-600 hover:bg-amber-700' : 'btn-ghost' }}">{{ $l }}</a>
    @endforeach
</div>
