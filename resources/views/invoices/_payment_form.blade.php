<form method="POST" action="{{ route('payments.store', $invoice) }}" enctype="multipart/form-data" x-data="{ amount: {{ $invoice->balance }}, type: '{{ $invoice->paid > 0 ? 'cicilan' : 'dp' }}' }" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
    @csrf
    <div><label class="label">Tanggal</label><input type="date" name="paid_at" value="{{ today()->format('Y-m-d') }}" class="input" required></div>
    <div><label class="label">Nominal (Rp)</label><input type="number" name="amount" x-model.number="amount" min="1" max="{{ $invoice->balance }}" class="input" required>
        <button type="button" @click="amount = {{ $invoice->balance }}; type = 'pelunasan'" class="mt-1 text-xs font-semibold text-amber-700">Isi sisa tagihan (@rp($invoice->balance))</button></div>
    <div><label class="label">Jenis</label><select name="type" x-model="type" class="input">@foreach(\App\Models\Payment::TYPES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
    <div><label class="label">Metode</label><select name="method" class="input"><option value="transfer">Transfer (Bank)</option><option value="tunai">Tunai (Kas)</option></select></div>
    <div><label class="label">Bukti bayar</label><input type="file" name="proof" accept="image/*" class="mt-1 block w-full text-xs"></div>
    <div><label class="label">Catatan</label><input name="note" class="input" placeholder="Opsional"></div>
    <div class="sm:col-span-2 lg:col-span-3"><button class="btn btn-gold">Simpan Pembayaran</button></div>
</form>
