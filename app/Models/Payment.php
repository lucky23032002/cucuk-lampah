<?php
namespace App\Models;

class Payment extends BaseModel
{
    const TYPES = ['dp' => 'DP', 'cicilan' => 'Cicilan', 'pelunasan' => 'Pelunasan'];
    protected function casts(): array { return ['paid_at' => 'date']; }
    public function invoice() { return $this->belongsTo(Invoice::class); }
    public function getTypeLabelAttribute(): string { return self::TYPES[$this->type] ?? $this->type; }
    public function getProofUrlAttribute(): ?string { return $this->proof ? asset('storage/' . $this->proof) : null; }

    public static function nextNumber(): string
    {
        $prefix = 'KWT-' . now()->format('Ym') . '-';
        $last = static::where('receipt_number', 'like', $prefix . '%')->max('receipt_number');
        return $prefix . str_pad(($last ? ((int) substr($last, -4)) + 1 : 1), 4, '0', STR_PAD_LEFT);
    }
}
