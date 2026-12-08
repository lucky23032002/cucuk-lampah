<?php

namespace App\Models;

class BookingSettlement extends BaseModel
{
    protected function casts(): array
    {
        return [
            'paid_at' => 'date',
            'verified_at' => 'datetime',
        ];
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }

    public function getProofUrlAttribute(): string
    {
        return asset('storage/' . $this->proof);
    }

    public function getStatusLabelAttribute(): string
    {
        return [
            'menunggu_verifikasi' => 'Menunggu Verifikasi',
            'diterima' => 'Diterima',
            'ditolak' => 'Ditolak',
        ][$this->status] ?? $this->status;
    }

    public function getStatusColorAttribute(): string
    {
        return [
            'menunggu_verifikasi' => 'bg-amber-100 text-amber-800',
            'diterima' => 'bg-emerald-100 text-emerald-800',
            'ditolak' => 'bg-red-100 text-red-700',
        ][$this->status] ?? 'bg-stone-100 text-stone-700';
    }
}
