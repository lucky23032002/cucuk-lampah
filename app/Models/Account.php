<?php
namespace App\Models;

class Account extends BaseModel
{
    const TYPES = ['asset' => 'Aset', 'liability' => 'Kewajiban', 'equity' => 'Ekuitas', 'income' => 'Pendapatan', 'expense' => 'Beban'];
    protected function casts(): array { return ['is_cash' => 'boolean']; }
    public static function idOf(string $code): int { return (int) static::where('code', $code)->value('id'); }
    public function lines() { return $this->hasMany(JournalLine::class); }
}
