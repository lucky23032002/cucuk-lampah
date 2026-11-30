<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class BookingPayment extends Model
{
    protected $fillable = ['client_booking_id','payment_code','type','amount','paid_at','proof','status','client_note','admin_note','verified_by','verified_at'];
    protected function casts(): array { return ['paid_at'=>'date','verified_at'=>'datetime']; }
    public function booking() { return $this->belongsTo(ClientBooking::class, 'client_booking_id'); }
    public function verifier() { return $this->belongsTo(User::class, 'verified_by'); }
    public function getProofUrlAttribute(): string { return asset('storage/'.$this->proof); }
    public function getTypeLabelAttribute(): string { return ['dp'=>'DP','cicilan'=>'Cicilan','pelunasan'=>'Pelunasan'][$this->type] ?? $this->type; }
}
