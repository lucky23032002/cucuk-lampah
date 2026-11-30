<?php
namespace App\Models;

class InvoiceItem extends BaseModel
{
    public $timestamps = false;
    public function getSubtotalAttribute(): int { return $this->qty * $this->price; }
}
