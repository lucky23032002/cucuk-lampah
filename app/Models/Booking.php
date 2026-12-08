<?php
namespace App\Models;

class Booking extends BaseModel
{
    protected function casts(): array { return ['event_date' => 'date']; }
    public function invoice() { return $this->belongsTo(Invoice::class); }
    public function package() { return $this->belongsTo(Package::class); }
    public function settlements() { return $this->hasMany(BookingSettlement::class)->latest('id'); }
    public function testimonial() { return $this->hasOne(Testimonial::class); }

    public function matchesPhone(string $inputPhone): bool
    {
        $expected = Invoice::waNumber($this->client_phone);
        $given = Invoice::waNumber($inputPhone);

        if ($expected !== '' && $given !== '') {
            return hash_equals($expected, $given);
        }

        $expectedDigits = preg_replace('/\D+/', '', (string) $this->client_phone);
        $givenDigits = preg_replace('/\D+/', '', $inputPhone);

        return $expectedDigits !== '' && hash_equals($expectedDigits, $givenDigits);
    }
    public function getProofUrlAttribute(): ?string { return $this->payment_proof ? asset('storage/' . $this->payment_proof) : null; }
    public function getPaymentStatusAttribute(): string
    {
        if ($this->invoice) {
            $paymentsTotal = (int) ($this->invoice->attributes['payments_sum_amount'] ?? $this->invoice->payments->sum('amount'));
            if ($paymentsTotal > 0) {
                return ($this->invoice->total > 0 && $paymentsTotal >= $this->invoice->total) ? 'lunas' : 'dp';
            }
        }
        if ($this->status === 'ditolak') {
            return 'booking';
        }
        return $this->payment_choice ?: 'booking';
    }
    public function getIsEventFinishedAttribute(): bool
    {
        return Invoice::hasEventPassed($this->event_date, $this->event_time);
    }
    public function getCalendarStatusAttribute(): string
    {
        return ($this->payment_status === 'lunas' && $this->is_event_finished) ? 'selesai_lunas' : $this->payment_status;
    }
    public function getPaymentLabelAttribute(): string
    {
        return ['booking' => 'Booking', 'dp' => 'DP / Belum Lunas', 'lunas' => 'Lunas'][$this->payment_status] ?? 'Belum Bayar';
    }
    public function getPaymentColorAttribute(): string
    {
        return ['booking' => 'bg-stone-100 text-stone-700 border-stone-300', 'dp' => 'bg-amber-100 text-amber-800 border-amber-300', 'lunas' => 'bg-emerald-100 text-emerald-800 border-emerald-300'][$this->payment_status] ?? 'bg-stone-100 text-stone-700';
    }
    public function getVerificationLabelAttribute(): string
    {
        return ['menunggu_verifikasi' => 'Menunggu Verifikasi', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak'][$this->status] ?? $this->status;
    }
    public function getVerificationColorAttribute(): string
    {
        return ['menunggu_verifikasi' => 'bg-amber-100 text-amber-800', 'diterima' => 'bg-emerald-100 text-emerald-800', 'ditolak' => 'bg-red-100 text-red-700'][$this->status] ?? 'bg-stone-100 text-stone-700';
    }
    public static function parseTokohList(?string $raw): array
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return [];
        }

        $parts = preg_split('/\s*(?:,|\+|&|\bdan\b)\s*/iu', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return collect($parts)
            ->map(fn ($item) => trim((string) $item))
            ->filter(fn ($item) => $item !== '')
            ->unique(fn ($item) => mb_strtolower($item))
            ->values()
            ->all();
    }

    public static function formatTokohSummary(?string $raw): ?string
    {
        $list = static::parseTokohList($raw);
        $count = count($list);
        if ($count === 0) {
            return null;
        }

        if ($count === 1) {
            $names = $list[0];
        } elseif ($count === 2) {
            $names = $list[0] . ' dan ' . $list[1];
        } else {
            $last = array_pop($list);
            $names = implode(', ', $list) . ' dan ' . $last;
        }

        return "{$count} tokoh - {$names}";
    }

    public static function nextCode(): string
    {
        $prefix = 'CLB-' . now()->format('ymd') . '-';
        $maxSeq = static::where('code', 'like', $prefix . '%')
            ->pluck('code')
            ->map(fn ($code) => (int) substr((string) $code, strlen($prefix)))
            ->max() ?? 0;

        $seq = $maxSeq + 1;
        do {
            $code = $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
            $seq++;
        } while (static::where('code', $code)->exists());

        return $code;
    }

    public static function pendingSummary(int $limit = 5): array
    {
        $query = static::where('status', 'menunggu_verifikasi');

        return [
            'count' => (clone $query)->count(),
            'items' => (clone $query)->latest('id')->take($limit)->get(),
        ];
    }
}
