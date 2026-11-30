<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientBooking extends Model
{
    protected $fillable = [
        'booking_code','client_name','client_phone','event_type','event_date','event_time',
        'event_location','package_id','notes','status','admin_notes','confirmed_by','confirmed_at','invoice_id'
    ];
    protected function casts(): array { return ['event_date'=>'date', 'confirmed_at'=>'datetime']; }
    public function package() { return $this->belongsTo(Package::class); }
    public function confirmer() { return $this->belongsTo(User::class, 'confirmed_by'); }
    public function invoice() { return $this->belongsTo(Invoice::class); }
    public function payments() { return $this->hasMany(BookingPayment::class, 'client_booking_id')->latest(); }
    public function getVerifiedPaidAttribute(): int { return (int) $this->payments->where('status', 'verified')->sum('amount'); }
    public function getPaymentStatusLabelAttribute(): string { $total = (int) ($this->package?->price ?? 0); if ($this->verified_paid <= 0) return 'Belum Bayar'; return $total > 0 && $this->verified_paid >= $total ? 'Lunas' : 'DP / Cicilan'; }
    public function getStatusLabelAttribute(): string
    {
        return ['pending'=>'Menunggu Konfirmasi','approved'=>'Dikonfirmasi','rejected'=>'Ditolak','converted'=>'Menjadi Invoice'][$this->status] ?? $this->status;
    }
    public function getStatusClassAttribute(): string
    {
        return ['pending'=>'bg-amber-100 text-amber-800','approved'=>'bg-emerald-100 text-emerald-800','rejected'=>'bg-red-100 text-red-800','converted'=>'bg-blue-100 text-blue-800'][$this->status] ?? 'bg-stone-100 text-stone-700';
    }
}
