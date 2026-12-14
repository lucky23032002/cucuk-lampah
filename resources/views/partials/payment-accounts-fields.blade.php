@php
    $knownWallets = \App\Models\User::EWALLET_PROVIDERS;
    $initialBanks = collect(old('bank_accounts', $user->bank_accounts ?? []))
        ->map(fn ($r) => [
            'bank' => (string) ($r['bank'] ?? ''),
            'number' => (string) ($r['number'] ?? ''),
            'holder' => (string) ($r['holder'] ?? ''),
        ])
        ->values()
        ->all();

    $initialEwallets = collect(old('ewallets', $user->ewallets ?? []))
        ->map(function ($r) use ($knownWallets) {
            $prov = trim((string) ($r['provider'] ?? ''));
            $custom = trim((string) ($r['custom_provider'] ?? ''));
            if ($prov !== '' && $prov !== 'Lainnya' && !in_array($prov, $knownWallets, true)) {
                $custom = $prov;
                $prov = 'Lainnya';
            }
            return [
                'provider' => $prov,
                'custom_provider' => $custom,
                'number' => (string) ($r['number'] ?? ''),
                'holder' => (string) ($r['holder'] ?? ''),
            ];
        })
        ->values()
        ->all();
@endphp

<div class="space-y-4 rounded-2xl border border-stone-200 bg-stone-50/70 p-4"
    x-data="{
        banks: @js($initialBanks),
        ewallets: @js($initialEwallets),
        addBank() {
            this.banks.push({ bank: '', number: '', holder: '' });
        },
        removeBank(idx) {
            this.banks.splice(idx, 1);
        },
        addEwallet(preset = '') {
            this.ewallets.push({ provider: preset, custom_provider: '', number: '', holder: '' });
        },
        removeEwallet(idx) {
            this.ewallets.splice(idx, 1);
        }
    }">

    <datalist id="bank-suggestions-list">
        @foreach(\App\Models\User::BANK_SUGGESTIONS as $bankName)
            <option value="{{ $bankName }}"></option>
        @endforeach
    </datalist>

    {{-- Rekening Bank --}}
    <div class="space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <p class="text-sm font-bold text-stone-800">Rekening Bank (Transfer Honor)</p>
                <p class="text-[11px] text-stone-500">Opsional. Bisa menambah beberapa rekening bank.</p>
            </div>
            <button type="button" @click="addBank()" class="btn btn-ghost btn-sm bg-white">+ Tambah Rekening</button>
        </div>

        <template x-if="banks.length === 0">
            <p class="rounded-xl border border-dashed border-stone-300 bg-white/70 px-3 py-2.5 text-xs text-stone-400">
                Belum ada rekening bank. Klik <b>+ Tambah Rekening</b> jika ingin menambahkan.
            </p>
        </template>

        <div class="space-y-2">
            <template x-for="(row, idx) in banks" :key="'bank-' + idx">
                <div class="grid gap-2 rounded-xl border border-stone-200 bg-white p-3 sm:grid-cols-12 sm:items-end">
                    <div class="sm:col-span-3">
                        <label class="label text-[11px]">Nama Bank</label>
                        <input type="text" list="bank-suggestions-list" :name="`bank_accounts[${idx}][bank]`" x-model="row.bank" maxlength="60" placeholder="BCA / BRI / Mandiri" class="input text-xs">
                    </div>
                    <div class="sm:col-span-4">
                        <label class="label text-[11px]">No. Rekening</label>
                        <input type="text" inputmode="numeric" :name="`bank_accounts[${idx}][number]`" x-model="row.number" maxlength="50" placeholder="Contoh: 1234567890" class="input font-mono text-xs">
                    </div>
                    <div class="sm:col-span-4">
                        <label class="label text-[11px]">Atas Nama</label>
                        <input type="text" :name="`bank_accounts[${idx}][holder]`" x-model="row.holder" maxlength="120" placeholder="Nama pemilik rekening" class="input text-xs">
                    </div>
                    <div class="sm:col-span-1 flex justify-end">
                        <button type="button" @click="removeBank(idx)" class="btn btn-danger btn-sm w-full sm:w-auto" title="Hapus rekening">✕</button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <div class="border-t border-stone-200"></div>

    {{-- E-Wallet --}}
    <div class="space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <p class="text-sm font-bold text-stone-800">E-Wallet (OVO, GoPay, ShopeePay, DANA, dll.)</p>
                <p class="text-[11px] text-stone-500">Opsional. Bisa menambah beberapa akun e-wallet.</p>
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach(['OVO', 'GoPay', 'ShopeePay', 'DANA'] as $quickWallet)
                    <button type="button" @click="addEwallet(@js($quickWallet))" class="rounded-lg border border-amber-300/70 bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-800 transition hover:bg-amber-100">+ {{ $quickWallet }}</button>
                @endforeach
                <button type="button" @click="addEwallet('')" class="btn btn-ghost btn-sm bg-white">+ E-Wallet</button>
            </div>
        </div>

        <template x-if="ewallets.length === 0">
            <p class="rounded-xl border border-dashed border-stone-300 bg-white/70 px-3 py-2.5 text-xs text-stone-400">
                Belum ada e-wallet. Klik tombol cepat di atas (<b>+ OVO</b>, <b>+ GoPay</b>, <b>+ ShopeePay</b>, <b>+ DANA</b>) atau <b>+ E-Wallet</b>.
            </p>
        </template>

        <div class="space-y-2">
            <template x-for="(row, idx) in ewallets" :key="'ew-' + idx">
                <div class="grid gap-2 rounded-xl border border-stone-200 bg-white p-3 sm:grid-cols-12 sm:items-end">
                    <div class="sm:col-span-3 space-y-1.5">
                        <label class="label text-[11px]">Jenis E-Wallet</label>
                        <select :name="`ewallets[${idx}][provider]`" x-model="row.provider" class="input text-xs">
                            <option value="">— Pilih —</option>
                            @foreach($knownWallets as $prov)
                                <option value="{{ $prov }}">{{ $prov }}</option>
                            @endforeach
                            <option value="Lainnya">Lainnya</option>
                        </select>
                        <input x-show="row.provider === 'Lainnya'" x-cloak type="text" :name="`ewallets[${idx}][custom_provider]`" x-model="row.custom_provider" maxlength="40" placeholder="Nama e-wallet..." class="input text-xs">
                    </div>
                    <div class="sm:col-span-4">
                        <label class="label text-[11px]">No. HP / ID E-Wallet</label>
                        <input type="text" inputmode="tel" :name="`ewallets[${idx}][number]`" x-model="row.number" maxlength="50" placeholder="Contoh: 0812xxxxxxxx" class="input font-mono text-xs">
                    </div>
                    <div class="sm:col-span-4">
                        <label class="label text-[11px]">Atas Nama</label>
                        <input type="text" :name="`ewallets[${idx}][holder]`" x-model="row.holder" maxlength="120" placeholder="Nama akun e-wallet" class="input text-xs">
                    </div>
                    <div class="sm:col-span-1 flex justify-end">
                        <button type="button" @click="removeEwallet(idx)" class="btn btn-danger btn-sm w-full sm:w-auto" title="Hapus e-wallet">✕</button>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>
