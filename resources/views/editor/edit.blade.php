@extends('layouts.app')
@section('title', 'Editor: ' . $task->invoice->client_name)
@section('content')
@php
    $vendorFields = \App\Models\EditorTask::VENDOR_IG_FIELDS;
    $vendorIg = is_array($task->vendor_instagrams) ? $task->vendor_instagrams : [];
@endphp
<form method="POST" enctype="multipart/form-data" action="{{ route('editor.update', $task) }}" class="card max-w-4xl space-y-5 p-6">
    @csrf @method('PUT')
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-stone-100 pb-3">
        <p class="text-sm font-medium text-stone-500">{{ $task->invoice->number }} · {{ $task->invoice->event_type_label }} · @tgl($task->invoice->event_date)</p>
        @if($task->invoice->event_location)
            <span class="badge bg-stone-100 text-stone-600">{{ $task->invoice->event_location }}</span>
        @endif
    </div>
    <x-field name="link_foto" label="Link Google Drive — Foto" type="url" :value="$task->link_foto" />
    <label class="grid gap-1 text-sm">Upload file foto / bukti hasil konten<input type="file" name="foto_file" accept=".jpg,.jpeg,.png,.webp,.pdf,.zip" class="field">@if($task->foto_file)<a class="text-amber-700 underline" target="_blank" href="{{ asset('storage/'.$task->foto_file) }}">Lihat file foto saat ini</a>@endif</label>
    <label class="grid gap-1 text-sm">Upload file video / bukti hasil konten<input type="file" name="video_file" accept=".mp4,.mov,.webm,.zip" class="field">@if($task->video_file)<a class="text-amber-700 underline" target="_blank" href="{{ asset('storage/'.$task->video_file) }}">Lihat file video saat ini</a>@endif</label>
    <x-field name="link_video" label="Link Google Drive — Video" type="url" :value="$task->link_video" />
    <div class="grid gap-4 sm:grid-cols-3">
        <x-field name="photo_status" label="Status Foto" type="select" :options="\App\Models\EditorTask::STATUS" :value="$task->photo_status" required />
        <x-field name="video_status" label="Status Video" type="select" :options="\App\Models\EditorTask::STATUS" :value="$task->video_status" required />
        <x-field name="deadline" label="Deadline" type="date" :value="$task->deadline?->format('Y-m-d')" />
    </div>

    <div class="rounded-2xl border border-amber-200/80 bg-kraton-50/70 p-4 sm:p-5">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-sm font-extrabold text-stone-900">📸 IG Vendor Lain Saat Hari H</h2>
                    <span class="badge bg-stone-100 text-stone-600">Opsional</span>
                </div>
                <p class="mt-0.5 text-xs text-stone-500">Isi akun Instagram pengantin dan vendor yang bertugas saat hari H untuk keperluan tag / kolaborasi konten.</p>
            </div>
            <button type="button" onclick="copyVendorIgTags()" class="btn btn-ghost btn-sm">📋 Salin Tag IG</button>
        </div>

        <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($vendorFields as $key => $label)
                @php
                    $val = old("vendor_ig.$key", $vendorIg[$key] ?? '');
                    $igUrl = \App\Models\EditorTask::instagramUrl($val);
                @endphp
                <div class="{{ $key === 'lainnya' ? 'sm:col-span-2 lg:col-span-3' : '' }}">
                    <div class="flex items-center justify-between gap-2">
                        <label for="vendor_ig_{{ $key }}" class="label mt-0">{{ $label }}</label>
                        @if($igUrl)
                            <a href="{{ $igUrl }}" target="_blank" rel="noopener" class="text-[11px] font-semibold text-amber-700 hover:underline">Buka IG ↗</a>
                        @endif
                    </div>
                    <input
                        id="vendor_ig_{{ $key }}"
                        type="text"
                        name="vendor_ig[{{ $key }}]"
                        value="{{ $val }}"
                        maxlength="150"
                        data-vendor-label="{{ $label }}"
                        placeholder="{{ $key === 'lainnya' ? 'Contoh: @vendor_tambahan1, @vendor_tambahan2' : '@username_instagram' }}"
                        class="vendor-ig-input input mt-1"
                    >
                </div>
            @endforeach
        </div>
        <p id="copyVendorIgMsg" class="mt-2 hidden text-xs font-semibold text-emerald-700">✓ Daftar tag IG berhasil disalin.</p>
    </div>

    <x-field name="notes" label="Catatan" type="textarea" :value="$task->notes" />
    <div class="flex gap-2"><button class="btn btn-gold">Simpan</button><a href="{{ route('editor.index') }}" class="btn btn-ghost">Batal</a></div>
</form>

@push('scripts')
<script>
function copyVendorIgTags() {
    const lines = [];
    document.querySelectorAll('.vendor-ig-input').forEach(el => {
        const val = (el.value || '').trim();
        if (!val) return;
        const formatted = val.startsWith('http') || val.startsWith('@') ? val : '@' + val;
        lines.push(el.dataset.vendorLabel + ': ' + formatted);
    });
    if (lines.length === 0) {
        alert('Belum ada IG vendor yang diisi.');
        return;
    }
    const text = lines.join('\n');
    navigator.clipboard?.writeText(text).then(() => {
        const msg = document.getElementById('copyVendorIgMsg');
        if (msg) {
            msg.classList.remove('hidden');
            setTimeout(() => msg.classList.add('hidden'), 2500);
        }
    }).catch(() => {
        prompt('Salin daftar IG vendor berikut:', text);
    });
}
</script>
@endpush
@endsection
