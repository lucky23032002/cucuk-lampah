<?php
namespace App\Models;

use Illuminate\Support\Collection;

class EditorTask extends BaseModel
{
    const STATUS = ['belum' => 'Belum', 'proses' => 'Proses', 'selesai' => 'Selesai'];
    const VENDOR_IG_FIELDS = [
        'ig_pengantin' => 'IG Pengantin',
        'mua' => 'MUA',
        'fg_vg' => 'FG / VG',
        'dekorasi' => 'Dekorasi',
        'lighting' => 'Lighting',
        'venue' => 'Venue',
        'catering' => 'Catering',
        'attire' => 'Attire',
        'mc' => 'MC',
        'entertainment' => 'Entertainment',
        'sound_sistem' => 'Sound Sistem',
        'wo' => 'WO',
        'lainnya' => 'Vendor Lainnya',
    ];
    protected function casts(): array { return ['deadline' => 'date', 'vendor_instagrams' => 'array']; }
    public function invoice() { return $this->belongsTo(Invoice::class); }

    public static function instagramUrl(?string $value): ?string
    {
        $v = trim((string) $value);
        if ($v === '') {
            return null;
        }
        if (preg_match('~^https?://~i', $v)) {
            return $v;
        }
        $handle = ltrim($v, '@/');
        return $handle !== '' ? 'https://instagram.com/' . $handle : null;
    }

    public static function availableForClaim(?string $search = null, ?User $forUser = null): Collection
    {
        return static::with(['invoice.team.user', 'invoice.package', 'invoice.booking'])
            ->whereHas('invoice', fn ($i) => $i->scheduled()
                ->whereNotNull('event_date')
                ->whereDate('event_date', '>=', today())
            )
            ->whereDoesntHave('invoice.team', fn ($t) => $t->where('role', 'konten'))
            ->when($forUser, fn ($q) => $q->whereDoesntHave('invoice.team', fn ($t) => $t->where('user_id', $forUser->id)))
            ->when($search, fn ($q, $s) => $q->whereHas('invoice', fn ($i) => $i
                ->where('client_name', 'like', "%{$s}%")
                ->orWhere('number', 'like', "%{$s}%")
            ))
            ->get()
            ->filter(fn (self $t) => $t->invoice && !$t->invoice->is_event_finished)
            ->sortBy(fn (self $t) => ($t->invoice->event_date?->format('Y-m-d') ?? '9999-12-31') . ' ' . trim((string) ($t->invoice->event_time ?? '')))
            ->values();
    }
}
