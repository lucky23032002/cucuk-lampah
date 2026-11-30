<?php

namespace App\Models;

class WaReminder extends BaseModel
{
    protected function casts(): array
    {
        return ['target_date' => 'date', 'sent_at' => 'datetime'];
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getWaUrlAttribute(): string
    {
        return 'https://wa.me/' . Invoice::waNumber($this->phone) . '?text=' . rawurlencode($this->message);
    }
}
