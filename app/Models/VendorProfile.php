<?php
namespace App\Models;

class VendorProfile extends BaseModel
{
    public static function current(): self
    {
        return static::first() ?? static::create(['name' => 'Cucuk Lampah']);
    }
    public function getPhotoUrlAttribute(): ?string { return $this->photo ? asset('storage/' . $this->photo) : null; }
    public function getSignatureUrlAttribute(): ?string { return $this->signature ? asset('storage/' . $this->signature) : null; }
}
