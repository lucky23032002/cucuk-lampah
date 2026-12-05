<?php
namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin() { return view('auth.login'); }

    public function login(Request $r)
    {
        $c = $r->validate(['email' => 'required|email', 'password' => 'required']);
        if (Auth::attempt($c + ['is_active' => true], $r->boolean('remember'))) {
            $r->session()->regenerate();
            $user = Auth::user();
            if ($user) {
                $user->forceFill([
                    'last_login_at' => now(),
                    'last_seen_at' => now(),
                    'last_ip' => $r->ip(),
                    'last_user_agent' => $r->userAgent(),
                ])->saveQuietly();
                ActivityLog::record($user, 'login', 'Masuk ke portal sistem', 'login', '/login', null, $r);
            }
            return redirect()->intended(route('dashboard'));
        }
        return back()->withErrors(['email' => 'Email / password salah, atau akun dinonaktifkan.'])->onlyInput('email');
    }

    public function logout(Request $r)
    {
        if ($user = $r->user()) {
            ActivityLog::record($user, 'logout', 'Keluar dari sistem', 'logout', '/logout', null, $r);
        }
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect()->route('login');
    }
}
