<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function edit()
    {
        return view('profile.edit', [
            'user' => auth()->user(),
        ]);
    }

    public function update(Request $r)
    {
        $user = $r->user();
        $data = $r->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:30',
        ]);

        $user->update($data);
        ActivityLog::record($user, 'profile.update', 'Memperbarui data profil akun sendiri', 'profile', '/profil', $user, $r);

        return back()->with('ok', 'Profil akun berhasil diperbarui.');
    }

    public function updatePassword(Request $r)
    {
        $user = $r->user();
        $data = $r->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:6|confirmed',
        ], [
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.min' => 'Password baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $user->update(['password' => $data['password']]);
        ActivityLog::record($user, 'profile.password', 'Mengganti password akun sendiri', 'profile', '/profil', $user, $r);

        return back()->with('ok', 'Password berhasil diperbarui.');
    }
}
