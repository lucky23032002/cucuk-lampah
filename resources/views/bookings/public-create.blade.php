<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Booking · Cucuk Lampah</title>@include('partials.styles')</head>
<body class="min-h-screen bg-stone-100 text-stone-800"><main class="mx-auto max-w-3xl px-4 py-8 sm:py-12">
<div class="mb-6 text-center"><div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-600 text-2xl text-white">✦</div><p class="text-sm font-bold uppercase tracking-widest text-amber-700">Cucuk Lampah</p><h1 class="mt-2 text-3xl font-black">Form Booking Client</h1><p class="mt-2 text-sm text-stone-500">Isi data acara dan informasi pembayaran jika ingin melakukan DP atau pelunasan.</p></div>
@if($errors->any())<div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"><ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
<form method="POST" enctype="multipart/form-data" action="{{ route('booking.store') }}" class="space-y-5 rounded-2xl border border-stone-200 bg-white p-5 shadow-sm sm:p-8">@csrf
<div><h2 class="mb-3 text-lg font-extrabold">Informasi Client dan Acara</h2><div class="grid gap-4 sm:grid-cols-2">
<div><label class="mb-1 block text-sm font-semibold">Nama Client *</label><input required name="client_name" value="{{ old('client_name') }}" class="w-full rounded-lg border-stone-300" placeholder="Nama lengkap"></div><div><label class="mb-1 block text-sm font-semibold">Nomor WhatsApp *</label><input required name="client_phone" value="{{ old('client_phone') }}" class="w-full rounded-lg border-stone-300" placeholder="08xxxxxxxxxx"></div>
<div><label class="mb-1 block text-sm font-semibold">Jenis Acara</label><input name="event_type" value="{{ old('event_type') }}" class="w-full rounded-lg border-stone-300" placeholder="Pernikahan, khitan, dll."></div><div><label class="mb-1 block text-sm font-semibold">Paket</label><select id="packageSelect" name="package_id" class="w-full rounded-lg border-stone-300"><option value="" data-price="0">Pilih paket (opsional)</option>@foreach($packages as $package)<option value="{{ $package->id }}" data-price="{{ (int) $package->price }}" @selected(old('package_id')==$package->id)>{{ $package->name }} — Rp {{ number_format($package->price,0,',','.') }}</option>@endforeach</select></div>
<div><label class="mb-1 block text-sm font-semibold">Tanggal Acara *</label><input required type="date" min="{{ now()->toDateString() }}" name="event_date" value="{{ old('event_date') }}" class="w-full rounded-lg border-stone-300"></div><div><label class="mb-1 block text-sm font-semibold">Waktu Acara</label><input name="event_time" value="{{ old('event_time') }}" class="w-full rounded-lg border-stone-300" placeholder="Contoh: 09.00 WIB"></div>
<div class="sm:col-span-2"><label class="mb-1 block text-sm font-semibold">Lokasi Acara</label><textarea name="event_location" rows="2" class="w-full rounded-lg border-stone-300" placeholder="Alamat lengkap lokasi acara">{{ old('event_location') }}</textarea></div><div class="sm:col-span-2"><label class="mb-1 block text-sm font-semibold">Catatan Tambahan</label><textarea name="notes" rows="3" class="w-full rounded-lg border-stone-300" placeholder="Detail kebutuhan atau permintaan khusus">{{ old('notes') }}</textarea></div></div></div>
<div class="border-t border-stone-200 pt-5"><h2 class="text-lg font-extrabold">Informasi Pembayaran</h2><p class="mt-1 text-sm text-stone-500">Pembayaran bersifat opsional saat mengirim permintaan booking.</p>
<div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4"><p class="font-bold text-amber-950">Pembayaran resmi Cucuk Lampah</p>@if($vendor && (($vendor->bank_name && $vendor->bank_account) || $vendor->dana_number))@if($vendor->bank_name && $vendor->bank_account)<div class="mt-2"><p class="text-sm text-stone-600">{{ $vendor->bank_name }}</p><p class="text-xl font-black tracking-wide">{{ $vendor->bank_account }}</p><p class="text-sm">a.n. <b>{{ $vendor->bank_holder ?: $vendor->name }}</b></p></div>@endif @if($vendor->dana_number)<div @class(['mt-2', 'border-t border-amber-200 pt-2' => $vendor->bank_name && $vendor->bank_account])><p class="text-sm font-semibold text-sky-700">DANA</p><p class="text-xl font-black tracking-wide">{{ $vendor->dana_number }}</p><p class="text-sm">a.n. <b>{{ $vendor->dana_holder ?: ($vendor->bank_holder ?: $vendor->name) }}</b></p></div>@endif @else<p class="mt-2 text-sm text-amber-900">Informasi pembayaran belum tersedia. Silakan hubungi admin Cucuk Lampah sebelum melakukan transfer.</p>@endif</div>
<div class="mt-4"><label class="mb-1 block text-sm font-semibold">Status Pembayaran</label><select id="paymentChoice" name="payment_choice" class="w-full rounded-lg border-stone-300"><option value="none" @selected(old('payment_choice','none')==='none')>Belum Bayar</option><option value="dp" @selected(old('payment_choice')==='dp')>DP (Uang Muka)</option><option value="pelunasan" @selected(old('payment_choice')==='pelunasan')>Lunas / Pelunasan</option></select></div>
<div id="paymentFields" class="mt-4 hidden space-y-4 rounded-xl border border-stone-200 bg-stone-50 p-4"><div class="rounded-lg bg-white p-3 text-sm"><p>Total harga paket: <strong id="packageTotal">Pilih paket terlebih dahulu</strong></p><p class="mt-1 text-xs text-stone-500" id="paymentHint">Pilih paket untuk mengisi pembayaran.</p></div>
<div><label class="mb-1 block text-sm font-semibold">Nominal Transfer (Rp) *</label><input id="paymentAmount" type="text" inputmode="numeric" data-rupiah name="payment_amount" value="{{ old('payment_amount') }}" class="w-full rounded-lg border-stone-300 font-bold" placeholder="Contoh: 100.000"></div>
<div><label class="mb-1 block text-sm font-semibold">Tanggal Transfer *</label><input type="date" name="paid_at" max="{{ now()->toDateString() }}" value="{{ old('paid_at',now()->toDateString()) }}" class="w-full rounded-lg border-stone-300"></div>
<div><label class="mb-1 block text-sm font-semibold">Upload Bukti Transfer * (JPG, PNG, WEBP, PDF · maks. 5 MB)</label><input type="file" name="proof" accept=".jpg,.jpeg,.png,.webp,.pdf" class="w-full rounded-lg border border-stone-300 bg-white p-2 text-sm"><p class="mt-1 text-xs text-stone-500">Pastikan nominal dan tujuan transfer terlihat jelas pada bukti.</p></div>
<div><label class="mb-1 block text-sm font-semibold">Catatan Pembayaran (opsional)</label><textarea name="client_note" rows="2" class="w-full rounded-lg border-stone-300" placeholder="Contoh: Transfer dari rekening atas nama ...">{{ old('client_note') }}</textarea></div></div></div>
<div class="rounded-lg bg-amber-50 p-3 text-xs text-amber-900">Pengajuan booking dan bukti pembayaran akan diperiksa oleh tim Cucuk Lampah. Booking belum menjadi pemesanan final sampai mendapat persetujuan tim, dan pembayaran belum dianggap sah sebelum diverifikasi.</div><button class="w-full rounded-xl bg-amber-600 px-5 py-3 font-bold text-white hover:bg-amber-700">Kirim Permintaan Booking</button>
</form><p class="mt-5 text-center text-xs text-stone-400">© {{ date('Y') }} Cucuk Lampah</p></main>
<script>
(() => {
    const choice = document.getElementById('paymentChoice');
    const fields = document.getElementById('paymentFields');
    const packageSelect = document.getElementById('packageSelect');
    const amount = document.getElementById('paymentAmount');
    const totalLabel = document.getElementById('packageTotal');
    const hint = document.getElementById('paymentHint');
    const format = value => 'Rp ' + Number(value).toLocaleString('id-ID');
    function updatePayment() {
        const selected = packageSelect.options[packageSelect.selectedIndex];
        const total = Number(selected?.dataset.price || 0);
        const active = choice.value !== 'none';
        fields.classList.toggle('hidden', !active);
        amount.required = active;
        fields.querySelector('input[name="paid_at"]').required = active;
        fields.querySelector('input[name="proof"]').required = active;
        totalLabel.textContent = total > 0 ? format(total) : 'Pilih paket terlebih dahulu';
        if (choice.value === 'pelunasan' && total > 0) {
            amount.value = total;
            amount.readOnly = true;
            amount.dispatchEvent(new Event('rupiah:sync'));
            hint.textContent = 'Nominal pelunasan mengikuti total harga paket.';
        } else {
            amount.readOnly = false;
            if (choice.value === 'dp') {
                amount.max = total > 0 ? total - 1 : '';
                hint.textContent = 'Masukkan nominal DP. Nominal harus lebih kecil dari total harga paket.';
            } else {
                amount.removeAttribute('max');
                hint.textContent = 'Pilih paket terlebih dahulu untuk melakukan pembayaran.';
            }
            if (choice.value === 'none') {
                amount.value = '';
                amount.dispatchEvent(new Event('rupiah:sync'));
            }
        }
        if (active && total <= 0) hint.textContent = 'Silakan pilih paket terlebih dahulu sebelum mengirim pembayaran.';
    }
    choice.addEventListener('change', updatePayment);
    packageSelect.addEventListener('change', updatePayment);
    updatePayment();
})();
</script></body></html>
