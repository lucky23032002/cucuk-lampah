<?php
namespace App\Models;

use Illuminate\Support\Collection;

class EditorTask extends BaseModel
{
    const STATUS = ['belum' => 'Belum', 'proses' => 'Proses', 'selesai' => 'Selesai'];
    protected function casts(): array { return ['deadline' => 'date']; }
    public function invoice() { return $this->belongsTo(Invoice::class); }

    public static function availableForClaim(?string $search = null): Collection
    {
        return static::with(['invoice.team.user', 'invoice.package', 'invoice.booking'])
            ->whereHas('invoice', fn ($i) => $i->scheduled()
                ->whereNotNull('event_date')
                ->whereDate('event_date', '>=', today())
            )
            ->whereDoesntHave('invoice.team', fn ($t) => $t->where('role', 'konten'))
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
