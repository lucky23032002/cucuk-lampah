<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ActivityLog extends BaseModel
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Record an activity entry for a user.
     */
    public static function record(
        ?User $user,
        string $action,
        string $description,
        ?string $routeName = null,
        ?string $url = null,
        ?Model $subject = null,
        ?Request $request = null,
    ): ?self {
        if (!$user) {
            return null;
        }

        $req = $request ?? (app()->bound('request') ? request() : null);

        return static::create([
            'user_id' => $user->id,
            'action' => $action,
            'description' => mb_substr($description, 0, 255),
            'route_name' => $routeName ?? $req?->route()?->getName(),
            'url' => $url ? mb_substr($url, 0, 500) : ($req ? mb_substr($req->getRequestUri(), 0, 500) : null),
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'ip_address' => $req?->ip(),
            'user_agent' => $req?->userAgent(),
            'created_at' => now(),
        ]);
    }

    /**
     * Delete activity logs older than the given number of days.
     */
    public static function pruneOlderThan(int $days = 90): int
    {
        $days = max(1, $days);

        return static::where('created_at', '<', now()->subDays($days))->delete();
    }

    /**
     * Convert a raw User-Agent string into a concise browser and OS label.
     */
    public static function deviceLabel(?string $ua): string
    {
        $ua = trim((string) $ua);
        if ($ua === '') {
            return 'Belum tercatat';
        }

        $browser = match (true) {
            str_contains($ua, 'Edg/') || str_contains($ua, 'Edge/') => 'Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($ua, 'Firefox/') || str_contains($ua, 'FxiOS/') => 'Firefox',
            str_contains($ua, 'Chrome/') || str_contains($ua, 'CriOS/') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'Browser Lainnya',
        };

        $os = match (true) {
            str_contains($ua, 'iPhone') => 'iPhone',
            str_contains($ua, 'iPad') => 'iPad',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Macintosh') || str_contains($ua, 'Mac OS X') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Perangkat Lain',
        };

        return "{$browser} · {$os}";
    }

    public function getDeviceLabelAttribute(): string
    {
        return self::deviceLabel($this->user_agent);
    }

    public function getActionMetaAttribute(): array
    {
        return match ($this->action) {
            'login' => ['Login', 'bg-emerald-100 text-emerald-700'],
            'logout' => ['Logout', 'bg-stone-100 text-stone-600'],
            'editor.claim' => ['Ambil Job', 'bg-amber-100 text-amber-800'],
            'editor.release' => ['Lepas Job', 'bg-red-100 text-red-700'],
            'editor.update' => ['Update Konten', 'bg-sky-100 text-sky-700'],
            'receipt.view' => ['Buka Kuitansi', 'bg-purple-100 text-purple-700'],
            default => ['Akses Halaman', 'bg-stone-100 text-stone-700'],
        };
    }
}
