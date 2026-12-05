<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Http\Request;

class TrackUserActivity
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        $user = $request->user();
        if (!$user || !$user->is_active) {
            return $response;
        }

        $routeName = (string) ($request->route()?->getName() ?? '');
        if ($routeName === 'bookings.pending-notifications' || str_starts_with($routeName, 'activities.')) {
            return $response;
        }

        if ($request->ajax() || $request->expectsJson()) {
            return $response;
        }

        $needsHeartbeat = !$user->last_seen_at
            || $user->last_seen_at->lt(now()->subMinute())
            || $user->last_user_agent !== $request->userAgent()
            || $user->last_ip !== $request->ip();

        if ($needsHeartbeat) {
            $user->forceFill([
                'last_seen_at' => now(),
                'last_ip' => $request->ip(),
                'last_user_agent' => $request->userAgent(),
            ])->saveQuietly();
        }

        if (!$user->isAdmin() && $request->isMethod('GET') && $response->getStatusCode() < 400) {
            $description = $this->describePageVisit($request, $routeName);
            if ($description !== null) {
                $recentlyLogged = ActivityLog::where('user_id', $user->id)
                    ->where('action', 'page.view')
                    ->where('route_name', $routeName)
                    ->where('created_at', '>=', now()->subMinute())
                    ->exists();

                if (!$recentlyLogged) {
                    ActivityLog::record($user, 'page.view', $description, $routeName, $request->getRequestUri(), null, $request);
                }
            }
        }

        return $response;
    }

    private function describePageVisit(Request $request, string $routeName): ?string
    {
        return match ($routeName) {
            'dashboard' => 'Membuka halaman Dashboard',
            'schedules.index' => 'Membuka halaman Jadwal (/jadwal)',
            'bookings.index' => 'Membuka halaman Booking Masuk (/bookings)',
            'bookings.show' => 'Melihat detail Booking (' . ($request->route('booking')?->code ?? 'detail') . ')',
            'editor.index' => 'Membuka halaman Editor Konten (/editor)',
            'editor.edit' => 'Membuka tugas konten acara "' . ($request->route('task')?->invoice?->client_name ?? 'acara') . '"',
            'receipts.index' => 'Membuka halaman Kuitansi Tim (/receipts)',
            default => null,
        };
    }
}
