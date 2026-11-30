<?php
namespace App\Models;

class EditorTask extends BaseModel
{
    const STATUS = ['belum' => 'Belum', 'proses' => 'Proses', 'selesai' => 'Selesai'];
    protected function casts(): array { return ['deadline' => 'date']; }
    public function invoice() { return $this->belongsTo(Invoice::class); }
}
