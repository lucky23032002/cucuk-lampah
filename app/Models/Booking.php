<?php
namespace App\Models;

class Booking extends BaseModel
{
    protected function casts(): array { return ['event_date' => 'date']; }
    public function invoice() { return $this->belongsTo(Invoice::class); }
    public function package() { return $this->belongsTo(Package::class); }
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
    public static function nextCode(): string
    {
        return 'CLB-' . now()->format('ymd') . '-' . str_pad((static::whereDate('created_at', today())->count() + 1), 3, '0', STR_PAD_LEFT);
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
