<?php
namespace App\Models;

class JournalEntry extends BaseModel
{
    protected function casts(): array { return ['date' => 'date']; }
    public function lines() { return $this->hasMany(JournalLine::class); }
}
