<?php
namespace App\Models;

use Illuminate\Support\Facades\URL;

class InvoiceTeam extends BaseModel
{
    protected $table = 'invoice_team';
    public $timestamps = false;
    protected function casts(): array { return ['paid_at' => 'date']; }
    public function invoice() { return $this->belongsTo(Invoice::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function getRoleLabelAttribute(): string { return User::ROLES[$this->role] ?? $this->role; }

    public function getReceiptNumberAttribute(): string
    {
        return 'KUI-TIM-' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function getWaReceiptUrlAttribute(): ?string
    {
        if (!$this->paid_at || !$this->user || !$this->invoice) {
            return null;
        }

        return Invoice::buildPayoutWaUrl(
            $this->user->phone,
            $this->user->name,
            $this->role_label,
            $this->receipt_number,
            (int) $this->fee,
            $this->invoice->client_name . ' (' . $this->invoice->event_type_label . ')',
            $this->invoice->event_date,
            URL::signedRoute('receipts.public.team', $this)
        );
    }
}
