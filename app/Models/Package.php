<?php
namespace App\Models;

class Package extends BaseModel
{
    const CATEGORIES = ['penari' => 'Penari Tradisional', 'lamaran' => 'Lamaran', 'outbound' => 'Outbound', 'prewedding' => 'Pre-Wedding', 'wedding' => 'Wedding', 'lainnya' => 'Lainnya'];

    protected function casts(): array { return ['is_published' => 'boolean']; }
    public function getCategoryLabelAttribute(): string { return self::CATEGORIES[$this->category] ?? $this->category; }
    public function getItemListAttribute(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $this->items))));
    }
}
