<?php
namespace App\Models;

class Asset extends BaseModel
{
    protected function casts(): array { return ['purchase_date' => 'date']; }
    public function account() { return $this->belongsTo(Account::class); }

    /** Penyusutan garis lurus per bulan (hanya informasi, tidak dijurnal otomatis). */
    public function accumulated(): int
    {
        $months = max($this->purchase_date->diffInMonths(now()), 0);
        return (int) min($this->cost, round($this->cost / max($this->useful_life_months, 1) * $months));
    }
    public function bookValue(): int { return $this->cost - $this->accumulated(); }
}
