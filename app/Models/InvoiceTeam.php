<?php
namespace App\Models;

class InvoiceTeam extends BaseModel
{
    protected $table = 'invoice_team';
    public $timestamps = false;
    protected function casts(): array { return ['paid_at' => 'date']; }
    public function invoice() { return $this->belongsTo(Invoice::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function getRoleLabelAttribute(): string { return User::ROLES[$this->role] ?? $this->role; }
}
