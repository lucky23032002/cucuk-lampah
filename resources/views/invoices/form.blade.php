@extends('layouts.app')
@section('title', $invoice->exists ? 'Edit Invoice Penyewa ' . $invoice->number : 'Invoice Client / Penyewa Baru')
@section('content')
<form method="POST" action="{{ $invoice->exists ? route('invoices.update', $invoice) : route('invoices.store') }}" x-data="invoiceForm(@js($init))" class="max-w-5xl space-y-5">
    @csrf @if($invoice->exists) @method('PUT') @endif

    <div class="card p-5">
        <h2 class="h2 mb-1">Data Client / Penyewa</h2>
        <p class="mb-3 text-sm text-stone-500">Invoice ini khusus untuk tagihan jasa penyewaan penari kepada client. Honor penari dan tim konten bukan bagian dari invoice client.</p>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <x-field name="client_name" label="Nama Klien" :value="$invoice->client_name" required />
            <x-field name="client_phone" label="No. WhatsApp Klien" :value="$invoice->client_phone" />
            <x-field name="invoice_date" label="Tanggal Invoice" type="date" :value="$invoice->invoice_date?->format('Y-m-d')" required />
            <x-field name="client_address" label="Alamat" type="textarea" :value="$invoice->client_address" class="sm:col-span-2" />
            <x-field name="due_date" label="Jatuh Tempo" type="date" :value="$invoice->due_date?->format('Y-m-d')" />
        </div>
    </div>

    <div class="card p-5">
        <h2 class="h2 mb-3">Acara</h2>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <x-field name="event_type" label="Jenis Acara" type="select" :options="\App\Models\Package::CATEGORIES" :value="$invoice->event_type" />
            <x-field name="event_date" label="Tanggal Acara" type="date" :value="$invoice->event_date?->format('Y-m-d')" />
            <x-field name="event_time" label="Jam" :value="$invoice->event_time" hint="Mis. 08.00 - selesai" />
            <x-field name="event_location" label="Lokasi" :value="$invoice->event_location" class="sm:col-span-2" />
            <div>
                <label class="label">Partner (WO / Catering, dll)</label>
                <select name="partner_id" class="input" @disabled($invoice->partner_fee_paid_at)>
                    <option value="">— tanpa partner —</option>
                    @foreach($partners as $p)<option value="{{ $p->id }}" @selected((string) old('partner_id', $invoice->partner_id) === (string) $p->id)>{{ $p->name }} ({{ $p->fee_label }})</option>@endforeach
                </select>
            </div>
            <x-field name="partner_fee" label="Fee Partner (Rp)" type="number" :value="$invoice->partner_fee ?: null" hint="Kosongkan = hitung otomatis dari partner" />
        </div>
    </div>

    <div class="card p-5">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h2 class="h2">Rincian Layanan</h2>
            <div class="flex items-center gap-2">
                <select name="package_id" x-model="packageId" @change="fillPackage()" class="input mt-0 w-56 text-xs">
                    <option value="">Isi dari paket…</option>
                    @foreach($packages as $p)<option value="{{ $p->id }}">{{ $p->name }} — Rp {{ number_format($p->price, 0, ',', '.') }}</option>@endforeach
                </select>
            </div>
        </div>
        <div class="space-y-2">
            <template x-for="(it, i) in items" :key="i">
                <div class="grid grid-cols-12 items-center gap-2">
                    <input :name="`items[${i}][description]`" x-model="it.description" placeholder="Nama layanan / item" class="input mt-0 col-span-12 sm:col-span-6" required>
                    <input :name="`items[${i}][qty]`" x-model.number="it.qty" type="number" min="1" placeholder="Qty" class="input mt-0 col-span-3 sm:col-span-2" required>
                    <input :name="`items[${i}][price]`" x-model.number="it.price" type="number" min="0" placeholder="Harga" class="input mt-0 col-span-7 sm:col-span-3" required>
                    <button type="button" @click="items.length > 1 && items.splice(i, 1)" class="col-span-2 text-red-500 sm:col-span-1">✕</button>
                </div>
            </template>
        </div>
        <button type="button" @click="items.push({description:'', qty:1, price:0})" class="btn btn-ghost btn-sm mt-3">+ Tambah item</button>
        <div class="ml-auto mt-4 max-w-xs space-y-1 text-sm">
            <div class="flex justify-between"><span>Subtotal</span><b x-text="rp(subtotal)"></b></div>
            <div class="flex items-center justify-between gap-3"><span>Diskon</span><input type="number" min="0" name="discount" x-model.number="discount" class="input mt-0 w-36 text-right"></div>
            <div class="flex justify-between border-t border-stone-200 pt-2 text-base"><span class="font-bold">Total</span><b class="text-amber-700" x-text="rp(total)"></b></div>
        </div>
    </div>

    <div class="card p-5">
        <div class="mb-3 flex items-center justify-between"><h2 class="h2">Tim Bertugas</h2><button type="button" @click="team.push({user_id:'', fee:0})" class="btn btn-ghost btn-sm">+ Tambah anggota</button></div>
        <p x-show="!team.length" class="text-sm text-stone-400">Belum ada tim. Tambahkan fotografer, videografer, editor, asisten.</p>
        <div class="space-y-2">
            <template x-for="(m, i) in team" :key="i">
                <div class="grid grid-cols-12 items-center gap-2">
                    <select :name="`team[${i}][user_id]`" x-model="m.user_id" class="input mt-0 col-span-12 sm:col-span-7" required>
                        <option value="">Pilih anggota…</option>
                        @foreach($staff as $s)<option value="{{ $s->id }}">{{ $s->name }} — {{ $s->role_label }}</option>@endforeach
                    </select>
                    <input :name="`team[${i}][fee]`" x-model.number="m.fee" type="number" min="0" placeholder="Honor (Rp)" class="input mt-0 col-span-10 sm:col-span-4">
                    <button type="button" @click="team.splice(i, 1)" class="col-span-2 text-red-500 sm:col-span-1">✕</button>
                </div>
            </template>
        </div>
    </div>

    <div class="card space-y-4 p-5">
        <x-field name="notes" label="Catatan Invoice" type="textarea" :value="$invoice->notes" />
        <x-field name="mou_clauses" label="Pasal-pasal MOU (satu pasal per baris)" type="textarea" :value="$invoice->mou_clauses" />
    </div>

    <div class="flex gap-2"><button class="btn btn-gold">Simpan Invoice</button><a href="{{ $invoice->exists ? route('invoices.show', $invoice) : route('invoices.index') }}" class="btn btn-ghost">Batal</a></div>
</form>
@endsection
@push('scripts')
<script>
function invoiceForm(init) {
    return {
        items: init.items.length ? init.items : [{ description: '', qty: 1, price: 0 }],
        team: init.team, discount: init.discount || 0, packageId: init.package_id || '', packages: init.packages,
        get subtotal() { return this.items.reduce((s, i) => s + (+i.qty || 0) * (+i.price || 0), 0) },
        get total() { return Math.max(this.subtotal - (+this.discount || 0), 0) },
        rp(n) { return 'Rp ' + new Intl.NumberFormat('id-ID').format(n || 0) },
        fillPackage() {
            const p = this.packages.find(x => x.id == this.packageId);
            if (!p) return;
            this.items = [{ description: p.name, qty: 1, price: p.price }];
            const t = document.getElementById('event_type'); if (t) t.value = p.category;
        },
    }
}
</script>
@endpush
