@extends('layouts.app')
@section('title', 'Editor: ' . $task->invoice->client_name)
@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ route('editor.update', $task) }}" class="card max-w-2xl space-y-4 p-6">
    @csrf @method('PUT')
    <p class="text-sm text-stone-500">{{ $task->invoice->number }} · {{ $task->invoice->event_type_label }} · @tgl($task->invoice->event_date)</p>
    <x-field name="link_foto" label="Link Google Drive — Foto" type="url" :value="$task->link_foto" />
    <label class="grid gap-1 text-sm">Upload file foto / bukti hasil konten<input type="file" name="foto_file" accept=".jpg,.jpeg,.png,.webp,.pdf,.zip" class="field">@if($task->foto_file)<a class="text-amber-700 underline" target="_blank" href="{{ asset('storage/'.$task->foto_file) }}">Lihat file foto saat ini</a>@endif</label>
    <label class="grid gap-1 text-sm">Upload file video / bukti hasil konten<input type="file" name="video_file" accept=".mp4,.mov,.webm,.zip" class="field">@if($task->video_file)<a class="text-amber-700 underline" target="_blank" href="{{ asset('storage/'.$task->video_file) }}">Lihat file video saat ini</a>@endif</label>
    <x-field name="link_video" label="Link Google Drive — Video" type="url" :value="$task->link_video" />
    <div class="grid gap-4 sm:grid-cols-3">
        <x-field name="photo_status" label="Status Foto" type="select" :options="\App\Models\EditorTask::STATUS" :value="$task->photo_status" required />
        <x-field name="video_status" label="Status Video" type="select" :options="\App\Models\EditorTask::STATUS" :value="$task->video_status" required />
        <x-field name="deadline" label="Deadline" type="date" :value="$task->deadline?->format('Y-m-d')" />
    </div>
    <x-field name="notes" label="Catatan" type="textarea" :value="$task->notes" />
    <div class="flex gap-2"><button class="btn btn-gold">Simpan</button><a href="{{ route('editor.index') }}" class="btn btn-ghost">Batal</a></div>
</form>
@endsection
