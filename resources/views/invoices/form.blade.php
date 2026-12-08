@extends('layouts.app')
@section('title', $invoice->exists ? 'Edit Invoice Penyewa ' . $invoice->number : 'Invoice Client / Penyewa Baru')
@section('content')
@php
    $eventTimeVal = old('event_time', $invoice->event_time);
    $isStandardTime = !$eventTimeVal || preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) $eventTimeVal);
    $quickLakons = $costumes->isNotEmpty()
        ? $costumes->pluck('name')->all()
        : ['Gatotkaca', 'Anoman', 'Rama Sinta', 'Cucuk Lampah Klasik'];
@endphp

<form method="POST" enctype="multipart/form-data" action="{{ $invoice->exists ? route('invoices.update', $invoice) : route('invoices.store') }}" x-data="invoiceForm(@js($init))" x-effect="if (paymentChoice === 'lunas') dpAmount = total" class="grid gap-6 lg:grid-cols-3">
    @csrf @if($invoice->exists) @method('PUT') @endif

    {{-- Left Column: Numbered Sections matching Booking Form --}}
    <div class="space-y-6 lg:col-span-2">

        {{-- 01: Data Client & Acara --}}
        <section class="card overflow-hidden border-t-4 border-t-amber-500 p-6">
            <div class="mb-5 flex items-center gap-3.5 border-b border-stone-100 pb-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-amber-500 to-amber-600 text-xs font-extrabold text-white shadow-sm">01</span>
                <div>
                    <h2 class="text-base font-extrabold text-stone-900">Data Pengantin / Client &amp; Acara</h2>
                    <p class="text-xs text-stone-500">Informasi utama kontak, jadwal acara, dan kode booking referensi.</p>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="client_name">Nama pengantin / client <span class="text-red-500">*</span></label>
                    <input id="client_name" name="client_name" value="{{ old('client_name', $invoice->client_name) }}" required maxlength="255" placeholder="Contoh: Raka &amp; Dinda" class="input">
                </div>
                <div>
                    <label class="label" for="client_phone">WhatsApp</label>
                    <input id="client_phone" name="client_phone" value="{{ old('client_phone', $invoice->client_phone) }}" maxlength="30" type="tel" placeholder="08xxxxxxxxxx" class="input">
                </div>

                <div>
                    <label class="label" for="event_date">Tanggal acara <span class="text-red-500">*</span></label>
                    <input id="event_date" name="event_date" x-model="eventDate" value="{{ old('event_date', $invoice->event_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" required type="date" class="input">
                </div>
                <div>
                    <label class="label" for="event_time">Jam acara</label>
                    <input id="event_time" name="event_time" x-model="eventTime" value="{{ $eventTimeVal }}" type="{{ $isStandardTime ? 'time' : 'text' }}" placeholder="Mis. 09:00" class="input">
                </div>

                <div x-show="conflictMessage" x-cloak class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs font-medium text-amber-900 sm:col-span-2" x-text="conflictMessage"></div>

                <div class="sm:col-span-2">
                    <label class="label" for="event_location">Lokasi acara</label>
                    <input id="event_location" name="event_location" value="{{ old('event_location', $invoice->event_location) }}" maxlength="255" placeholder="Gedung, hotel, atau alamat lengkap" class="input">
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="gmaps_url">URL Google Maps (Opsional)</label>
                    <input id="gmaps_url" name="gmaps_url" type="url" value="{{ old('gmaps_url', $invoice->gmaps_url ?: $invoice->booking?->gmaps_url) }}" maxlength="500" placeholder="Contoh: https://maps.app.goo.gl/..." class="input">
                </div>

                <div>
                    <label class="label" for="invoice_date">Tanggal invoice <span class="text-red-500">*</span></label>
                    <input id="invoice_date" name="invoice_date" value="{{ old('invoice_date', $invoice->invoice_date?->format('Y-m-d')) }}" required type="date" class="input">
                </div>
                <div>
                    <label class="label" for="booking_code">Kode Booking</label>
                    <input id="booking_code" name="booking_code" x-model="bookingCode" @input="syncBookingNote()" maxlength="50" placeholder="Contoh: CLB-261201-002" class="input font-mono font-bold">
                    <p class="mt-1 text-xs text-stone-500">Catatan invoice otomatis mengikuti kode booking ini (mis: <code>Dibuat otomatis dari booking CLB-261201-002</code>).</p>
                </div>
            </div>
        </section>

        {{-- 02: Lakon, Partner & Rincian Harga --}}
        <section class="card overflow-hidden border-t-4 border-t-kraton-900 p-6">
            <div class="mb-5 flex items-center gap-3.5 border-b border-stone-100 pb-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-kraton-900 text-xs font-extrabold text-amber-300 shadow-sm">02</span>
                <div>
                    <h2 class="text-base font-extrabold text-stone-900">Lakon, Partner &amp; Rincian Harga</h2>
                    <p class="text-xs text-stone-500">Ketik tokoh/lakon (atau pilih cepat), tentukan partner &amp; fee, lalu isi harga layanan.</p>
                </div>
            </div>

            {{-- Tokoh / Lakon --}}
            <div class="mb-5">
                <label class="label" for="tokoh_lakon">Tokoh / Lakon</label>
                <input id="tokoh_lakon" name="tokoh_lakon" x-model="tokohLakon" maxlength="255" placeholder="Ketik tokoh / lakon, mis: Gatotkaca, Anoman, Rama Sinta..." class="input">
                <div class="mt-2 flex flex-wrap items-center gap-1.5">
                    <span class="text-[11px] font-semibold text-stone-400">Pilihan cepat:</span>
                    @foreach($quickLakons as $lakonName)
                        <button type="button"
                            @click="selectLakon(@js($lakonName))"
                            :class="hasLakon(@js($lakonName)) ? 'border-amber-500 bg-amber-100 text-amber-900' : 'border-stone-200 bg-stone-50 text-stone-600 hover:border-amber-400 hover:bg-amber-50 hover:text-amber-800'"
                            class="rounded-full border px-3 py-1 text-[11px] font-semibold transition">
                            {{ $lakonName }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Partner & Harga Partner ke Client --}}
            <div class="mb-5 grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="partner_id">Partner (MC / WO / Lainnya)</label>
                    <select id="partner_id" name="partner_id" x-model="partnerId" @change="onPartnerChange()" class="input" @disabled($invoice->partner_fee_paid_at)>
                        <option value="">— tanpa partner —</option>
                        @foreach($partners as $p)
                            <option value="{{ $p->id }}">{{ $p->name }} · {{ $p->type }} (Fee asli: {{ $p->fee_label }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="partner_client_fee">Harga Jasa Partner ke Client (Rp)</label>
                    <input type="hidden" name="partner_client_fee" :value="Number(partnerClientFee) || 0" :disabled="!partnerId">
                    <input id="partner_client_fee" type="text" inputmode="numeric" x-rupiah="partnerClientFee" :disabled="!partnerId" placeholder="Contoh: 600.000" class="input font-bold disabled:bg-stone-100 disabled:text-stone-400">
                    <p class="mt-1 text-xs text-stone-500">Harga yang ditagihkan ke client (otomatis ditambahkan ke Total Invoice).</p>
                </div>

                <div x-show="partnerId" x-cloak class="sm:col-span-2 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-200 bg-amber-50/70 px-4 py-2.5 text-xs">
                    <div class="flex flex-wrap items-center gap-4">
                        <span class="text-stone-600">Biaya asli ke Partner (<b x-text="selectedPartner?.name"></b>): <b class="text-stone-900" x-text="rp(partnerBaseFee)"></b></span>
                        <span class="text-stone-600">Ditambahkan ke Total Client: <b class="text-amber-800" x-text="'+ ' + rp(partnerAddAmount)"></b></span>
                    </div>
                    <span class="rounded-full px-2.5 py-0.5 font-bold" :class="ownerMargin >= 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700'">
                        Masuk ke Owner: <span x-text="(ownerMargin >= 0 ? '+ ' : '') + rp(ownerMargin)"></span>
                    </span>
                </div>
            </div>

            {{-- Rincian Item & Harga dengan Penjelasan Kolom --}}
            <div class="border-t border-stone-100 pt-4">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="label">Rincian Item &amp; Harga <span class="text-red-500">*</span></p>
                        <p class="mt-0.5 text-xs text-stone-500">Isi rincian layanan dan nominal harga yang disepakati dengan client.</p>
                    </div>
                    <button type="button" @click="items.push({description:'', qty:1, price:0})" class="btn btn-ghost btn-sm">+ Tambah item</button>
                </div>

                {{-- Penjelasan Kolom (Desktop) --}}
                <div class="mb-2 hidden grid-cols-12 gap-2 rounded-xl bg-kraton-50 px-3 py-2 text-[11px] sm:grid">
                    <div class="col-span-6">
                        <span class="font-bold text-stone-700">Nama Layanan / Item</span>
                        <p class="text-[10px] text-stone-500">Isi nama paket, jumlah penari, atau lakon (mis: 2 Penari · Gatotkaca)</p>
                    </div>
                    <div class="col-span-2">
                        <span class="font-bold text-stone-700">Qty</span>
                        <p class="text-[10px] text-stone-500">Jumlah unit/paket (mis: 1)</p>
                    </div>
                    <div class="col-span-3">
                        <span class="font-bold text-stone-700">Harga Satuan (Rp)</span>
                        <p class="text-[10px] text-stone-500">Otomatis terformat Rupiah (mis: 1.000.000)</p>
                    </div>
                    <div class="col-span-1 text-center font-bold text-stone-400">Hapus</div>
                </div>

                <div class="space-y-3 sm:space-y-2">
                    <template x-for="(it, i) in items" :key="i">
                        <div class="grid grid-cols-12 items-start gap-2 rounded-xl border border-stone-200/80 bg-stone-50/40 p-2.5 sm:items-center sm:border-0 sm:bg-transparent sm:p-0">
                            <div class="col-span-12 sm:col-span-6">
                                <label class="mb-1 block text-[10px] font-bold uppercase text-stone-500 sm:hidden">Nama Layanan (mis: 2 Penari · Gatotkaca)</label>
                                <input :name="`items[${i}][description]`" x-model="it.description" placeholder="Contoh: Paket 2 Penari · Gatotkaca" class="input mt-0" required>
                            </div>
                            <div class="col-span-4 sm:col-span-2">
                                <label class="mb-1 block text-[10px] font-bold uppercase text-stone-500 sm:hidden">Qty (mis: 1)</label>
                                <input :name="`items[${i}][qty]`" x-model.number="it.qty" type="number" min="1" placeholder="1" class="input mt-0 text-center sm:text-left" required>
                            </div>
                            <div class="col-span-6 sm:col-span-3">
                                <label class="mb-1 block text-[10px] font-bold uppercase text-stone-500 sm:hidden">Harga (Rp, mis: 1.000.000)</label>
                                <input :name="`items[${i}][price]`" type="hidden" :value="Number(it.price) || 0">
                                <input type="text" inputmode="numeric" x-rupiah="it.price" data-zero-on-blur="1" placeholder="1.000.000" class="input mt-0 font-bold" required>
                            </div>
                            <div class="col-span-2 flex items-end justify-center pt-5 sm:col-span-1 sm:pt-0">
                                <button type="button" @click="items.length > 1 && items.splice(i, 1)" class="rounded-lg px-2.5 py-2 text-center text-red-500 transition hover:bg-red-50" title="Hapus item">✕</button>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="mt-4 flex flex-col items-end gap-1 border-t border-stone-100 pt-4 text-sm">
                    <div class="flex flex-wrap items-center justify-end gap-3">
                        <label class="text-xs font-bold uppercase tracking-wider text-stone-600" for="discount">Diskon (Rp)</label>
                        <input type="hidden" name="discount" :value="Number(discount) || 0">
                        <input id="discount" type="text" inputmode="numeric" x-rupiah="discount" class="input mt-0 w-44 text-right font-bold">
                    </div>
                    <p class="text-[11px] text-stone-400">Potongan harga dalam Rupiah, isi 0 jika tidak ada diskon.</p>
                </div>
            </div>
        </section>

        {{-- 03: Pembayaran Awal (Create Mode) --}}
        @unless($invoice->exists)
            <section class="card overflow-hidden border-t-4 border-t-emerald-600 p-6">
                <div class="mb-5 flex items-center gap-3.5 border-b border-stone-100 pb-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-xs font-extrabold text-white shadow-sm">03</span>
                    <div>
                        <h2 class="text-base font-extrabold text-stone-900">Status Pembayaran Awal</h2>
                        <p class="text-xs text-stone-500">Catat DP atau pelunasan langsung saat membuat invoice (opsional).</p>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="payment_choice">Status Pembayaran</label>
                        <select id="payment_choice" name="payment_choice" x-model="paymentChoice" @change="onPaymentChoiceChange()" class="input font-semibold">
                            <option value="belum">Belum Bayar / Booking Saja</option>
                            <option value="dp">DP (Uang Muka)</option>
                            <option value="lunas">Lunas</option>
                        </select>
                    </div>

                    <div x-show="paymentChoice !== 'belum'" x-cloak>
                        <label class="label" for="payment_method">Metode Pembayaran</label>
                        <select id="payment_method" name="payment_method" class="input font-semibold">
                            <option value="transfer" @selected(old('payment_method', 'transfer') === 'transfer')>Transfer Bank / DANA</option>
                            <option value="tunai" @selected(old('payment_method') === 'tunai')>Tunai / Kas</option>
                        </select>
                    </div>

                    <div x-show="paymentChoice !== 'belum'" x-cloak x-effect="if (paymentChoice === 'lunas') dpAmount = total" class="sm:col-span-2">
                        <label class="label" for="dp_amount">Nominal DP / Dibayar (Rp)</label>
                        <input type="hidden" name="dp_amount" :value="Number(dpAmount) || 0">
                        <input id="dp_amount" type="text" inputmode="numeric"
                            x-rupiah="dpAmount"
                            :readonly="paymentChoice === 'lunas'"
                            :class="paymentChoice === 'lunas' ? 'bg-emerald-50 text-emerald-900 border-emerald-200' : 'bg-white text-stone-900'"
                            class="input font-bold">
                        <p class="mt-1.5 text-xs text-stone-500" x-text="paymentChoice === 'lunas' ? 'Nominal otomatis mengikuti total tagihan (Lunas).' : 'Masukkan nominal DP (lebih dari Rp 0 dan kurang dari total tagihan).'"></p>
                    </div>

                    <div x-show="paymentChoice !== 'belum'" x-cloak class="sm:col-span-2">
                        <label class="label" for="proof">Upload Bukti Transfer (Opsional · JPG, PNG, WEBP, PDF maks. 5 MB)</label>
                        <input id="proof" type="file" name="proof" accept=".jpg,.jpeg,.png,.webp,.pdf" class="input p-2 text-xs">
                    </div>
                </div>
            </section>
        @endunless

        {{-- 04: Tim Penari Bertugas, Catatan & MOU --}}
        <section class="card overflow-hidden border-t-4 border-t-stone-700 p-6">
            <div class="mb-5 flex items-center justify-between gap-3.5 border-b border-stone-100 pb-4">
                <div class="flex items-center gap-3.5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-stone-800 text-xs font-extrabold text-white shadow-sm">{{ $invoice->exists ? '03' : '04' }}</span>
                    <div>
                        <h2 class="text-base font-extrabold text-stone-900">Tim Penari Bertugas, Catatan &amp; MOU</h2>
                        <p class="text-xs text-stone-500">Penugasan dari admin khusus untuk <b>Tim Penari</b> (Tim Konten mengambil job sendiri dari menu Editor Konten).</p>
                    </div>
                </div>
                <button type="button" @click="team.push({user_id:'', fee:0})" class="btn btn-ghost btn-sm">+ Tambah penari</button>
            </div>

            <div class="mb-5">
                <p x-show="!team.length" class="text-xs text-stone-400">Belum ada penari ditugaskan. Klik "+ Tambah penari" untuk memasukkan jadwal penari.</p>
                <div class="space-y-2">
                    <template x-for="(m, i) in team" :key="i">
                        <div class="grid grid-cols-12 items-center gap-2">
                            <select :name="`team[${i}][user_id]`" x-model="m.user_id" class="input mt-0 col-span-12 sm:col-span-7" required>
                                <option value="">Pilih penari…</option>
                                @foreach($staff as $s)
                                    <option value="{{ $s->id }}" :disabled="isTeamMemberBusy({{ $s->id }})" x-text="teamOptionLabel({{ $s->id }}, @js($s->name . ' — ' . $s->role_label))"></option>
                                @endforeach
                            </select>
                            <input :name="`team[${i}][fee]`" type="hidden" :value="Number(m.fee) || 0">
                            <input type="text" inputmode="numeric" x-rupiah="m.fee" placeholder="Honor (Rp)" class="input mt-0 col-span-10 sm:col-span-4 font-bold">
                            <button type="button" @click="team.splice(i, 1)" class="col-span-2 rounded-lg py-2 text-center text-red-500 transition hover:bg-red-50 sm:col-span-1" title="Hapus penari">✕</button>
                        </div>
                    </template>
                </div>

                <div x-show="teamConflictMessages.length" x-cloak class="mt-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-700">
                    <p class="font-bold">Penari bentrok dengan jadwal lain pada tanggal &amp; jam ini:</p>
                    <ul class="mt-1 list-disc pl-4">
                        <template x-for="(msg, idx) in teamConflictMessages" :key="idx">
                            <li x-text="msg"></li>
                        </template>
                    </ul>
                </div>

                @if(isset($kontenTeam) && $kontenTeam->isNotEmpty())
                    <div class="mt-4 rounded-xl border border-stone-200 bg-kraton-50/70 p-3.5">
                        <p class="mb-2 text-[11px] font-bold uppercase tracking-wider text-stone-600">Tim Konten (Mengambil Job dari Editor Konten)</p>
                        <div class="space-y-2">
                            @foreach($kontenTeam as $km)
                                <div class="grid grid-cols-12 items-center gap-2 text-sm" x-data="{ fee: {{ (int) old('konten_fees.' . $km->id, $km->fee) }} }">
                                    <div class="col-span-12 font-semibold text-stone-800 sm:col-span-7">
                                        {{ $km->user?->name ?? '-' }}
                                        <span class="ml-1 badge bg-sky-100 text-sky-800">{{ $km->role_label }}</span>
                                        @if($km->paid_at)<span class="ml-1 text-xs font-semibold text-emerald-700">· Dibayar @tgl($km->paid_at)</span>@endif
                                    </div>
                                    <div class="col-span-12 sm:col-span-5">
                                        @if($km->paid_at)
                                            <p class="text-right text-xs font-bold text-stone-600 tabular-nums">Honor: @rp($km->fee) (terkunci)</p>
                                        @else
                                            <input type="hidden" name="konten_fees[{{ $km->id }}]" :value="Number(fee) || 0">
                                            <input type="text" inputmode="numeric" x-rupiah="fee" placeholder="Honor Tim Konten (Rp)" class="input mt-0 font-bold">
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div class="space-y-4 border-t border-stone-100 pt-4">
                <div>
                    <label class="label" for="notes">Catatan Invoice</label>
                    <textarea id="notes" name="notes" x-model="notes" @input="notesManuallyEdited = true" rows="2" placeholder="Dibuat otomatis dari booking CLB-..." class="input"></textarea>
                    <p class="mt-1 text-[11px] text-stone-500">Otomatis terisi sesuai Kode Booking di atas, dapat ditambah atau diubah bila perlu.</p>
                </div>
                <div>
                    <div class="flex items-center justify-between">
                        <label class="label" for="mou_clauses">Pasal-pasal MOU (Default)</label>
                        <button type="button" @click="resetDefaultMou()" class="text-[11px] font-semibold text-amber-700 hover:underline">Gunakan Default MOU</button>
                    </div>
                    <textarea id="mou_clauses" name="mou_clauses" x-model="mouClauses" rows="4" class="input text-xs leading-relaxed"></textarea>
                    <p class="mt-1 text-[11px] text-stone-500">Sudah otomatis memakai pasal-pasal MOU standar (satu pasal per baris).</p>
                </div>
            </div>
        </section>
    </div>

    {{-- Right Column: Sticky Ringkasan Invoice --}}
    <aside class="lg:col-span-1">
        <div class="sticky top-20 space-y-4">
            <div class="bg-batik-kraton rounded-3xl border border-amber-400/25 p-6 text-white shadow-2xl shadow-black/25">
                <div class="flex items-center justify-between border-b border-white/10 pb-4">
                    <span class="text-xs font-bold uppercase tracking-widest text-amber-300">Ringkasan Invoice</span>
                    <span class="rounded-full px-3 py-1 text-[11px] font-bold" :class="statusBadgeClass" x-text="statusBadgeText"></span>
                </div>

                <div class="mt-5 space-y-3 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-stone-300">Layanan / Penari</span>
                        <strong class="font-bold text-stone-100 tabular-nums" x-text="rp(itemsSubtotal)"></strong>
                    </div>
                    <div x-show="partnerId && partnerAddAmount > 0" x-cloak class="flex items-center justify-between">
                        <span class="text-stone-300">Jasa Partner (<span x-text="selectedPartner?.name"></span>)</span>
                        <strong class="font-bold text-amber-200 tabular-nums" x-text="'+ ' + rp(partnerAddAmount)"></strong>
                    </div>
                    <div x-show="discount > 0" x-cloak class="flex items-center justify-between">
                        <span class="text-stone-300">Diskon</span>
                        <strong class="font-bold text-red-300 tabular-nums" x-text="'− ' + rp(discount)"></strong>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-stone-300">Total tagihan</span>
                        <strong class="text-lg font-extrabold text-white tabular-nums" x-text="rp(total)"></strong>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-stone-300">DP / Dibayar</span>
                        <strong class="font-bold text-amber-300 tabular-nums" x-text="rp(effectivePaid)"></strong>
                    </div>
                    <div class="flex items-center justify-between border-t border-white/10 pt-3">
                        <span class="text-stone-300">Sisa tagihan</span>
                        <strong class="font-extrabold text-emerald-300 tabular-nums" x-text="rp(balance)"></strong>
                    </div>
                </div>

                @if(isset($vendor) && (($vendor?->bank_name && $vendor?->bank_account) || $vendor?->dana_number))
                    <div class="mt-5 space-y-3 rounded-2xl border border-amber-400/30 bg-white/[0.06] p-4 text-xs">
                        <p class="font-bold uppercase tracking-wider text-amber-300">Pembayaran Resmi</p>
                        @if($vendor->bank_name && $vendor->bank_account)
                            <div>
                                <p class="text-stone-200">{{ $vendor->bank_name }}</p>
                                <p class="mt-0.5 font-mono text-base font-extrabold tracking-wide text-white">{{ $vendor->bank_account }}</p>
                                <p class="mt-0.5 text-stone-300">a.n. {{ $vendor->bank_holder ?: $vendor->name }}</p>
                            </div>
                        @endif
                        @if($vendor->dana_number)
                            <div @class(['border-t border-white/10 pt-3' => $vendor->bank_name && $vendor->bank_account])>
                                <p class="font-semibold text-sky-300">DANA (Dompet Digital)</p>
                                <p class="mt-0.5 font-mono text-base font-extrabold tracking-wide text-white">{{ $vendor->dana_number }}</p>
                                <p class="mt-0.5 text-stone-300">a.n. {{ $vendor->dana_holder ?: ($vendor->bank_holder ?: $vendor->name) }}</p>
                            </div>
                        @endif
                    </div>
                @endif

                <button type="submit" class="btn btn-gold mt-5 w-full rounded-xl py-3.5 text-sm font-bold shadow-lg shadow-amber-950/50">
                    {{ $invoice->exists ? 'Simpan Perubahan →' : 'Simpan Invoice →' }}
                </button>
                <a href="{{ $invoice->exists ? route('invoices.show', $invoice) : route('invoices.index') }}" class="mt-2.5 flex w-full items-center justify-center rounded-xl border border-white/15 bg-white/5 py-2.5 text-xs font-semibold text-stone-200 transition hover:bg-white/10">
                    Batal
                </a>
            </div>
        </div>
    </aside>
</form>
@endsection

@push('scripts')
<script>
function invoiceForm(init) {
    const defaultMouText = @json($defaultMou);
    const initialMou = @json((string) old('mou_clauses', $invoice->mou_clauses ?: $defaultMou));

    return {
        items: init.items.length ? init.items : [{ description: '', qty: 1, price: 0 }],
        team: init.team || [],
        discount: Number(init.discount || 0),
        partnerId: String(init.partner_id || ''),
        partnerClientFee: Number(init.partner_client_fee || 0),
        partners: init.partners || [],
        tokohLakon: init.tokoh_lakon || '',
        bookingCode: init.booking_code || '',
        notes: init.notes || '',
        notesManuallyEdited: false,
        mouClauses: initialMou,
        paidAmount: Number(init.paid_amount || 0),
        paymentChoice: init.payment_choice || 'belum',
        dpAmount: Number(init.dp_amount || 0),
        bookedSlots: init.booked_slots || [],
        busyTeamSlots: init.busy_team_slots || [],
        eventDate: @json(old('event_date', $invoice->event_date?->format('Y-m-d') ?? now()->format('Y-m-d'))),
        eventTime: @json((string) ($eventTimeVal ?? '')),

        get itemsSubtotal() {
            return this.items.reduce((s, i) => s + (Number(i.qty) || 0) * (Number(i.price) || 0), 0);
        },
        get selectedPartner() {
            return this.partners.find(p => String(p.id) === String(this.partnerId)) || null;
        },
        get partnerAddAmount() {
            return this.partnerId ? Math.max(Number(this.partnerClientFee) || 0, 0) : 0;
        },
        get subtotal() {
            return this.itemsSubtotal + this.partnerAddAmount;
        },
        get total() {
            return Math.max(this.subtotal - (Number(this.discount) || 0), 0);
        },
        get partnerBaseFee() {
            const p = this.selectedPartner;
            if (!p) return 0;
            return p.fee_type === 'percent'
                ? Math.round(this.total * Number(p.fee_value || 0) / 100)
                : Math.round(Number(p.fee_value || 0));
        },
        get ownerMargin() {
            return this.partnerAddAmount - this.partnerBaseFee;
        },
        get effectivePaid() {
            if (this.paidAmount > 0) return this.paidAmount;
            if (this.paymentChoice === 'lunas') return this.total;
            if (this.paymentChoice === 'dp') return Math.max(Number(this.dpAmount) || 0, 0);
            return 0;
        },
        get balance() {
            return Math.max(this.total - this.effectivePaid, 0);
        },
        get statusBadgeText() {
            if (this.total > 0 && this.balance === 0) return 'LUNAS';
            if (this.effectivePaid > 0) return 'DP / BELUM LUNAS';
            return 'BELUM BAYAR';
        },
        get statusBadgeClass() {
            if (this.total > 0 && this.balance === 0) return 'bg-emerald-500/20 text-emerald-300 ring-1 ring-emerald-400/30';
            if (this.effectivePaid > 0) return 'bg-amber-500/20 text-amber-300 ring-1 ring-amber-400/30';
            return 'bg-white/10 text-stone-200';
        },
        get conflictMessage() {
            if (!this.eventDate) return '';
            const norm = t => String(t || '').trim().replace(/\./g, ':').toLowerCase();
            const t = norm(this.eventTime);
            const matches = this.bookedSlots.filter(s => s.date === this.eventDate);
            const conflict = matches.some(s => {
                const st = norm(s.time);
                return st === '' || t === '' || st === t;
            });
            if (!conflict) return '';
            const times = matches.map(s => s.time || 'Jam fleksibel').join(', ');
            return '⚠ Peringatan: Tanggal ' + this.eventDate + ' sudah memiliki jadwal terkonfirmasi (' + times + '). Pastikan tim penari yang ditugaskan berbeda.';
        },
        busyEntryFor(userId) {
            if (!this.eventDate || !userId) return null;
            const norm = t => String(t || '').trim().replace(/\./g, ':').toLowerCase();
            const t = norm(this.eventTime);
            return this.busyTeamSlots.find(s => {
                if (String(s.user_id) !== String(userId) || s.date !== this.eventDate) return false;
                const st = norm(s.time);
                return st === '' || t === '' || st === t;
            }) || null;
        },
        isTeamMemberBusy(userId) {
            return !!this.busyEntryFor(userId);
        },
        teamOptionLabel(userId, baseLabel) {
            const busy = this.busyEntryFor(userId);
            return busy ? `${baseLabel} (Sudah bertugas: ${busy.label})` : baseLabel;
        },
        get teamConflictMessages() {
            return this.team
                .map(m => {
                    const busy = this.busyEntryFor(m.user_id);
                    return busy ? `Penari terpilih sudah bertugas di ${busy.label}.` : null;
                })
                .filter(Boolean);
        },
        rp(n) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(Number(n) || 0);
        },
        parseLakonList() {
            return String(this.tokohLakon || '')
                .split(/\s*(?:,|\+|&|\bdan\b)\s*/i)
                .map(s => s.trim())
                .filter(Boolean);
        },
        hasLakon(name) {
            const target = String(name || '').trim().toLowerCase();
            return this.parseLakonList().some(s => s.toLowerCase() === target);
        },
        selectLakon(name) {
            const list = this.parseLakonList();
            const target = String(name || '').trim().toLowerCase();
            const idx = list.findIndex(s => s.toLowerCase() === target);
            if (idx >= 0) {
                list.splice(idx, 1);
            } else {
                list.push(name);
            }
            this.tokohLakon = list.join(', ');
        },
        onPartnerChange() {
            if (!this.partnerId) {
                this.partnerClientFee = 0;
                return;
            }
            if (!this.partnerClientFee) {
                this.partnerClientFee = this.partnerBaseFee;
            }
        },
        syncBookingNote() {
            if (this.notesManuallyEdited && this.notes.trim() !== '' && !this.notes.startsWith('Dibuat otomatis dari booking ')) {
                return;
            }
            const code = String(this.bookingCode || '').trim();
            this.notes = code ? ('Dibuat otomatis dari booking ' + code) : '';
        },
        resetDefaultMou() {
            this.mouClauses = defaultMouText;
        },
        onPaymentChoiceChange() {
            if (this.paymentChoice === 'lunas') {
                this.dpAmount = this.total;
            } else if (this.paymentChoice === 'belum') {
                this.dpAmount = 0;
            }
        },
    }
}
</script>
@endpush
