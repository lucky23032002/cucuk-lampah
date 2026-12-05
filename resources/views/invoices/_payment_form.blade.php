<form method="POST" action="{{ route('payments.store', $invoice) }}" enctype="multipart/form-data" x-data="{ amount: {{ (int) old('amount', $invoice->balance) }}, type: '{{ old('type', $invoice->paid > 0 ? 'cicilan' : 'dp') }}' }" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
    @csrf
    <div class="min-w-0"><label class="label">Tanggal</label><input type="date" name="paid_at" value="{{ old('paid_at', today()->format('Y-m-d')) }}" class="input" required></div>
    <div class="min-w-0"><label class="label">Nominal (Rp)</label>
        <input type="hidden" name="amount" :value="Number(amount) || 0">
        <input type="text" inputmode="numeric" x-rupiah="amount" placeholder="Contoh: 100.000" class="input font-bold" required>
        <button type="button" @click="amount = {{ $invoice->balance }}; type = 'pelunasan'" class="mt-1 text-left text-xs font-semibold text-amber-700">Isi sisa tagihan (@rp($invoice->balance))</button></div>
    <div class="min-w-0"><label class="label">Jenis</label><select name="type" x-model="type" class="input">@foreach(\App\Models\Payment::TYPES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
    <div class="min-w-0"><label class="label">Metode</label><select name="method" class="input"><option value="transfer">Transfer (Bank / DANA)</option><option value="tunai">Tunai (Kas)</option></select></div>
    <div class="min-w-0"><label class="label">Bukti bayar</label><input type="file" name="proof" accept="image/*" class="input overflow-hidden p-2 text-xs"></div>
    <div class="min-w-0"><label class="label">Catatan</label><input name="note" class="input" placeholder="Opsional"></div>
    <div class="sm:col-span-2 lg:col-span-3"><button class="btn btn-gold w-full sm:w-auto">Simpan Pembayaran</button></div>
</form>
