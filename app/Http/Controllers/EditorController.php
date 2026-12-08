<?php
namespace App\Http\Controllers;

use App\Models\{ActivityLog, EditorTask, Invoice, InvoiceTeam};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Schema, Storage};

class EditorController extends Controller
{
    public function index(Request $r)
    {
        $u = auth()->user();
        $isManager = $u->isAdmin() || $u->role === 'accounting';
        $tab = (string) $r->input('tab', 'mine');

        $tasks = EditorTask::with(['invoice.team.user', 'invoice.package', 'invoice.booking'])
            ->when(!$isManager, fn ($q) => $q->whereHas('invoice.team', fn ($t) => $t->where('user_id', $u->id)->where('role', 'konten')))
            ->when($r->status === 'open', fn ($q) => $q->where(fn ($w) => $w->where('photo_status', '!=', 'selesai')->orWhere('video_status', '!=', 'selesai')))
            ->when($r->status === 'done', fn ($q) => $q->where('photo_status', 'selesai')->where('video_status', 'selesai'))
            ->when($r->q, fn ($q, $s) => $q->whereHas('invoice', fn ($i) => $i->where('client_name', 'like', "%$s%")->orWhere('number', 'like', "%$s%")))
            ->latest('id')
            ->get();

        $availableTasks = EditorTask::availableForClaim($r->q, $u);

        return view('editor.index', compact('tasks', 'availableTasks', 'tab', 'isManager'));
    }

    public function claim(EditorTask $task)
    {
        $u = auth()->user();
        abort_unless($u->isEditor(), 403);
        $task->load('invoice');
        $invoice = $task->invoice;

        $isScheduled = $invoice && Invoice::scheduled()->whereKey($invoice->id)->exists();
        if (!$isScheduled || $invoice->is_event_finished) {
            return back()->withErrors('Job sudah melewati hari/jam acara atau belum terjadwal, sehingga tidak dapat diambil.');
        }

        $claimed = DB::transaction(function () use ($invoice, $u) {
            if ($invoice->team()->where('user_id', $u->id)->where('role', '!=', 'konten')->exists()) {
                return 'assigned_other';
            }
            if ($invoice->team()->where('role', 'konten')->exists()) {
                return 'taken';
            }
            if ($invoice->team()->where('user_id', $u->id)->where('role', 'konten')->exists()) {
                return 'exists';
            }
            InvoiceTeam::create([
                'invoice_id' => $invoice->id,
                'user_id' => $u->id,
                'role' => 'konten',
                'fee' => 0,
            ]);
            return 'ok';
        });

        if ($claimed === 'assigned_other') {
            return back()->withErrors('Anda sudah ditugaskan pada acara ini sebagai tim penari/lainnya sehingga tidak dapat mengambil job konten.');
        }

        if ($claimed === 'taken') {
            return back()->withErrors('Job ini sudah diambil oleh tim konten lain.');
        }

        if ($claimed === 'ok') {
            ActivityLog::record($u, 'editor.claim', "Mengambil job acara \"{$invoice->client_name}\"", 'editor.claim', null, $task);
        }

        return redirect()->route('editor.index')->with('ok', "Job {$invoice->client_name} ({$invoice->number}) berhasil diambil. Silakan kerjakan sebelum/sesuai jadwal.");
    }

    public function release(EditorTask $task)
    {
        $u = auth()->user();
        abort_unless($u->isEditor(), 403);
        $task->load('invoice');
        $member = $task->invoice?->team()->where('user_id', $u->id)->where('role', 'konten')->first();
        abort_unless($member, 403);

        if ($member->paid_at) {
            return back()->withErrors('Honor untuk job ini sudah dibayar sehingga tidak dapat dilepas.');
        }
        if ($task->invoice->is_event_finished) {
            return back()->withErrors('Acara sudah selesai, job tidak dapat dilepas.');
        }

        $member->delete();
        ActivityLog::record($u, 'editor.release', 'Melepas job acara "' . ($task->invoice?->client_name ?? '#' . $task->invoice_id) . '"', 'editor.release', null, $task);

        return redirect()->route('editor.index', ['tab' => 'available'])->with('ok', 'Job dilepas kembali ke daftar tersedia.');
    }

    public function edit(EditorTask $task) { $this->authorizeTask($task); return view('editor.edit', ['task' => $task->load('invoice')]); }

    public function update(Request $r, EditorTask $task)
    {
        $this->authorizeTask($task);
        $s = implode(',', array_keys(EditorTask::STATUS));
        $data = $r->validate([
            'link_foto' => 'nullable|url|max:500', 'link_video' => 'nullable|url|max:500',
            'foto_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240',
            'video_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240',
            'photo_status' => "required|in:$s", 'video_status' => "required|in:$s", 'deadline' => 'nullable|date', 'notes' => 'nullable|string',
            'vendor_ig' => 'nullable|array',
            'vendor_ig.*' => 'nullable|string|max:150',
        ], [
            'foto_file.image' => 'Screenshot upload IG foto harus berupa gambar (JPG, PNG, atau WEBP).',
            'foto_file.mimes' => 'Screenshot upload IG foto harus berformat JPG, JPEG, PNG, atau WEBP.',
            'video_file.image' => 'Screenshot upload IG video harus berupa gambar (JPG, PNG, atau WEBP).',
            'video_file.mimes' => 'Screenshot upload IG video harus berformat JPG, JPEG, PNG, atau WEBP.',
        ]);
        $vendorIg = collect($r->input('vendor_ig', []))
            ->only(array_keys(EditorTask::VENDOR_IG_FIELDS))
            ->map(fn ($v) => trim((string) $v))
            ->filter(fn ($v) => $v !== '')
            ->all();
        unset($data['vendor_ig']);

        if (Schema::hasColumn('editor_tasks', 'vendor_instagrams')) {
            $data['vendor_instagrams'] = count($vendorIg) ? $vendorIg : null;
        } elseif (count($vendorIg) > 0) {
            return back()->withErrors('Database belum diperbarui untuk menyimpan IG vendor. Silakan jalankan: php artisan migrate')->withInput();
        }
        if ($r->hasFile('foto_file')) {
            if ($task->foto_file) Storage::disk('public')->delete($task->foto_file);
            $data['foto_file'] = $r->file('foto_file')->store('content/foto','public');
        }
        if ($r->hasFile('video_file')) {
            if ($task->video_file) Storage::disk('public')->delete($task->video_file);
            $data['video_file'] = $r->file('video_file')->store('content/video','public');
        }
        $oldPhoto = $task->photo_status;
        $oldVideo = $task->video_status;
        $task->update($data);
        $task->loadMissing('invoice');

        $eventName = $task->invoice?->client_name ?? '#' . $task->invoice_id;
        $photoLabel = EditorTask::STATUS[$task->photo_status] ?? $task->photo_status;
        $videoLabel = EditorTask::STATUS[$task->video_status] ?? $task->video_status;

        if ($task->video_status !== $oldVideo && $task->photo_status === $oldPhoto) {
            $desc = "Memperbarui status Video acara \"{$eventName}\" menjadi {$videoLabel}";
        } elseif ($task->photo_status !== $oldPhoto && $task->video_status === $oldVideo) {
            $desc = "Memperbarui status Foto acara \"{$eventName}\" menjadi {$photoLabel}";
        } else {
            $desc = "Memperbarui tugas konten acara \"{$eventName}\" (Foto: {$photoLabel}, Video: {$videoLabel})";
        }
        ActivityLog::record($r->user(), 'editor.update', $desc, 'editor.update', null, $task, $r);

        return redirect()->route('editor.index')->with('ok', 'Data editor disimpan.');
    }

    private function authorizeTask(EditorTask $task): void
    {
        $u = auth()->user();
        abort_unless($u->isAdmin() || $u->role === 'accounting' || $task->invoice->team()->where('user_id', $u->id)->where('role', 'konten')->exists(), 403);
    }
}
