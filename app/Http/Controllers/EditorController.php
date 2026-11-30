<?php
namespace App\Http\Controllers;

use App\Models\EditorTask;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EditorController extends Controller
{
    public function index(Request $r)
    {
        $u = auth()->user();
        $tasks = EditorTask::with(['invoice.team.user', 'invoice.package'])
            ->when(!$u->isAdmin() && $u->role !== 'accounting', fn ($q) => $q->whereHas('invoice.team', fn ($t) => $t->where('user_id', $u->id)))
            ->when($r->status === 'open', fn ($q) => $q->where(fn ($w) => $w->where('photo_status', '!=', 'selesai')->orWhere('video_status', '!=', 'selesai')))
            ->when($r->status === 'done', fn ($q) => $q->where('photo_status', 'selesai')->where('video_status', 'selesai'))
            ->when($r->q, fn ($q, $s) => $q->whereHas('invoice', fn ($i) => $i->where('client_name', 'like', "%$s%")->orWhere('number', 'like', "%$s%")))
            ->latest('id')->get();
        return view('editor.index', compact('tasks'));
    }

    public function edit(EditorTask $task) { $this->authorizeTask($task); return view('editor.edit', ['task' => $task->load('invoice')]); }

    public function update(Request $r, EditorTask $task)
    {
        $this->authorizeTask($task);
        $s = implode(',', array_keys(EditorTask::STATUS));
        $data = $r->validate([
            'link_foto' => 'nullable|url|max:500', 'link_video' => 'nullable|url|max:500',
            'foto_file' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf,zip|max:20480',
            'video_file' => 'nullable|file|mimes:mp4,mov,webm,zip|max:102400',
            'photo_status' => "required|in:$s", 'video_status' => "required|in:$s", 'deadline' => 'nullable|date', 'notes' => 'nullable|string',
        ]);
        if ($r->hasFile('foto_file')) {
            if ($task->foto_file) Storage::disk('public')->delete($task->foto_file);
            $data['foto_file'] = $r->file('foto_file')->store('content/foto','public');
        }
        if ($r->hasFile('video_file')) {
            if ($task->video_file) Storage::disk('public')->delete($task->video_file);
            $data['video_file'] = $r->file('video_file')->store('content/video','public');
        }
        $task->update($data);
        return redirect()->route('editor.index')->with('ok', 'Data editor disimpan.');
    }

    private function authorizeTask(EditorTask $task): void
    {
        $u = auth()->user();
        abort_unless($u->isAdmin() || $u->role === 'accounting' || $task->invoice->team()->where('user_id', $u->id)->exists(), 403);
    }
}
