<?php
namespace App\Models;

class Partner extends BaseModel
{
    const TYPES = ['WO' => 'Wedding Organizer', 'Catering' => 'Catering', 'Venue' => 'Venue / Gedung', 'MUA' => 'MUA', 'MC' => 'MC', 'Dekorasi' => 'Dekorasi', 'Lainnya' => 'Lainnya'];

    public function invoices() { return $this->hasMany(Invoice::class); }

    public function calcFee(int $total): int
    {
        return $this->fee_type === 'percent' ? (int) round($total * $this->fee_value / 100) : (int) $this->fee_value;
    }
    public function getFeeLabelAttribute(): string
    {
        return $this->fee_type === 'percent' ? rtrim(rtrim((string) $this->fee_value, '0'), '.') . '%' : 'Rp ' . number_format($this->fee_value, 0, ',', '.');
    }
}
