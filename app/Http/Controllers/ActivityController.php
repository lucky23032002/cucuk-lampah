<?php

namespace App\Http\Controllers;

use App\Models\{ActivityLog, User};
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function index(Request $r)
    {
        abort_unless($r->user()?->isAdmin(), 403, 'Halaman ini hanya untuk Admin/Owner.');

        $role = (string) $r->input('role', '');
        if (!in_array($role, ['penari', 'konten'], true)) {
            $role = '';
        }

        $userId = (int) $r->input('user_id', 0);
        $date = trim((string) $r->input('date', ''));
        $search = trim((string) $r->input('q', ''));

        $crewUsers = User::crew()
            ->when($role !== '', fn ($q) => $q->withRole($role))
            ->get()
            ->reject(fn (User $u) => $u->isAdmin())
            ->sortByDesc(fn (User $u) => sprintf(
                '%d-%s-%s',
                $u->isOnline() ? 1 : 0,
                $u->last_seen_at?->format('YmdHis') ?? '00000000000000',
                $u->name
            ))
            ->values();

        $allCrewOptions = User::crew()
            ->orderBy('name')
            ->get()
            ->reject(fn (User $u) => $u->isAdmin())
            ->values();

        $logs = ActivityLog::with('user')
            ->whereHas('user', function ($q) use ($role) {
                $q->crew()->when($role !== '', fn ($u) => $u->withRole($role));
            })
            ->when($userId > 0, fn ($q) => $q->where('user_id', $userId))
            ->when($date !== '', fn ($q) => $q->whereDate('created_at', $date))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($w) use ($search) {
                    $w->where('description', 'like', "%{$search}%")
                        ->orWhere('url', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest('created_at')
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $onlineCount = $crewUsers->filter(fn (User $u) => $u->isOnline())->count();
        $activeTodayCount = $crewUsers->filter(fn (User $u) => $u->last_seen_at?->isToday())->count();

        return view('activities.index', compact(
            'crewUsers',
            'allCrewOptions',
            'logs',
            'role',
            'userId',
            'date',
            'search',
            'onlineCount',
            'activeTodayCount',
        ));
    }
}
