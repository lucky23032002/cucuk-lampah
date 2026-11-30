<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FreelanceController extends Controller
{
    public function index(Request $r)
    {
        $users = User::withCount('assignments')->whereNotIn('role', ['owner','admin'])
            ->when($r->role, fn ($q, $x) => $q->where(fn ($w) => $w->where('role', $x)->orWhereJsonContains('roles', $x)))
            ->orderBy('role')->orderBy('name')->get();
        return view('freelance.index', compact('users'));
    }
    public function create() { return view('freelance.form', ['user' => new User(['is_active' => true, 'role' => 'fotografer'])]); }

    public function store(Request $r)
    {
        $d = $r->validate($this->rules() + ['roles' => 'required|array|min:1', 'roles.*' => 'in:penari,konten,fotografer,videografer,editor_foto,editor_video,asisten', 'password' => 'required|string|min:6']);
        $d['role'] = $d['roles'][0];
        $d['is_active'] = $r->boolean('is_active');
        User::create($d);
        return redirect()->route('freelance.index')->with('ok', 'Anggota tim ditambahkan.');
    }

    public function edit(User $user) { abort_unless(!$user->isAdmin(), 404); return view('freelance.form', compact('user')); }

    public function update(Request $r, User $user)
    {
        abort_unless(!$user->isAdmin(), 404);
        $d = $r->validate($this->rules($user) + ['roles' => 'required|array|min:1', 'roles.*' => 'in:penari,konten,fotografer,videografer,editor_foto,editor_video,asisten', 'password' => 'nullable|string|min:6']);
        $d['role'] = $d['roles'][0];
        $d['is_active'] = $r->boolean('is_active');
        if (empty($d['password'])) unset($d['password']);
        if ($user->id === auth()->id()) { $d['is_active'] = true; $d['role'] = $user->role; $d['roles'] = $user->roles; }
        $user->update($d);
        return redirect()->route('freelance.index')->with('ok', 'Data diperbarui.');
    }

    public function destroy(User $user)
    {
        if ($user->isAdmin()) return back()->withErrors('Akun Owner/Admin tidak dikelola melalui menu anggota.');
        if ($user->id === auth()->id()) return back()->withErrors('Tidak bisa menghapus akun sendiri.');
        if ($user->assignments()->exists()) return back()->withErrors('Anggota ini sudah punya riwayat tugas. Nonaktifkan saja akunnya.');
        $user->delete();
        return back()->with('ok', 'Anggota dihapus.');
    }

    private function rules(?User $u = null): array
    {
        return [
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($u?->id)],
            'phone' => 'nullable|string|max:30',
        ];
    }
}
