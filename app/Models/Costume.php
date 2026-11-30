<?php

namespace App\Models;

class Costume extends BaseModel
{
    const CATEGORIES = [
        'lakon' => 'Tokoh / Lakon',
        'kostum' => 'Kostum Adat',
        'aksesori' => 'Properti & Aksesori',
    ];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst((string) $this->category);
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo ? asset('storage/' . $this->photo) : null;
    }
}
