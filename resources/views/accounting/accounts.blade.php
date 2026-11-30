@extends('layouts.app')
@section('title', 'Daftar Akun (COA)')
@section('content')
@include('accounting._tabs')
<div class="grid gap-5 lg:grid-cols-3">
    <div class="card overflow-x-auto lg:col-span-2"><table class="w-full">
        <thead class="border-b border-stone-200 bg-stone-50"><tr><th class="th">Kode</th><th class="th">Nama Akun</th><th class="th">Tipe</th></tr></thead>
        @foreach($accounts as $a)<tr class="border-b border-stone-100"><td class="td font-mono">{{ $a->code }}</td><td class="td">{{ $a->name }} @if($a->is_cash)<span class="badge bg-sky-100 text-sky-700">kas/bank</span>@endif</td><td class="td">{{ \App\Models\Account::TYPES[$a->type] }}</td></tr>@endforeach
    </table></div>
    <form method="POST" action="{{ route('accounting.accounts.store') }}" class="card h-fit space-y-3 p-5">@csrf
        <h2 class="h2">Tambah Akun</h2>
        <x-field name="code" label="Kode" required /><x-field name="name" label="Nama Akun" required />
        <x-field name="type" label="Tipe" type="select" :options="\App\Models\Account::TYPES" required />
        <button class="btn btn-gold w-full">Tambah</button>
    </form>
</div>
@endsection
