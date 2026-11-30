<?php
namespace App\Models;

class Invoice extends BaseModel
{
    protected function casts(): array
    {
        return ['invoice_date' => 'date', 'due_date' => 'date', 'event_date' => 'date', 'partner_fee_paid_at' => 'date'];
    }

    public function items() { return $this->hasMany(InvoiceItem::class); }
    public function team() { return $this->hasMany(InvoiceTeam::class); }
    public function payments() { return $this->hasMany(Payment::class)->orderBy('paid_at')->orderBy('id'); }
    public function package() { return $this->belongsTo(Package::class); }
    public function partner() { return $this->belongsTo(Partner::class); }
    public function editorTask() { return $this->hasOne(EditorTask::class); }
    public function booking() { return $this->hasOne(Booking::class); }

    public function scopeFinancial($q)
    {
        return $q->where(function ($w) {
            $w->whereDoesntHave('booking')
                ->orWhereHas('payments')
                ->orWhereHas('booking', fn ($b) => $b
                    ->where('status', 'diterima')
                    ->whereIn('payment_choice', ['dp', 'lunas'])
                );
        });
    }

    public function scopeLunas($q)
    {
        $paid = "(select coalesce(sum(amount),0) from payments where payments.invoice_id = invoices.id)";
        return $q->where(function ($w) use ($paid) {
            $w->whereRaw("($paid > 0 and $paid >= invoices.total)")
                ->orWhere(function ($b) use ($paid) {
                    $b->whereRaw("$paid = 0")
                        ->whereHas('booking', fn ($q) => $q->where('status', 'diterima')->where('payment_choice', 'lunas'));
                });
        });
    }

    public function scopeFilterStatus($q, ?string $s)
    {
        $paid = "(select coalesce(sum(amount),0) from payments where payments.invoice_id = invoices.id)";
        return match ($s) {
            "booking" => $q->whereRaw("$paid = 0")->whereHas('booking', fn ($b) => $b->where('payment_choice', 'booking')),
            "belum" => $q->whereRaw("$paid = 0")->whereDoesntHave('booking', fn ($b) => $b->whereIn('payment_choice', ['booking', 'dp', 'lunas'])),
            "dp" => $q->where(fn ($w) => $w
                ->whereRaw("($paid > 0 and $paid < invoices.total)")
                ->orWhere(fn ($b) => $b->whereRaw("$paid = 0")->whereHas('booking', fn ($q) => $q->where('status', 'diterima')->where('payment_choice', 'dp')))),
            "lunas" => $q->lunas(),
            "open" => $q->whereRaw("$paid < invoices.total")->whereDoesntHave('booking', fn ($b) => $b->where('status', 'diterima')->where('payment_choice', 'lunas')),
            default => $q,
        };
    }

    public static function nextNumber(): string
    {
        $prefix = 'INV-' . now()->format('Ym') . '-';
        $last = static::where('number', 'like', $prefix . '%')->max('number');
        $n = $last ? ((int) substr($last, -4)) + 1 : 1;
        return $prefix . str_pad($n, 4, '0', STR_PAD_LEFT);
    }

    public function getPaidAttribute(): int
    {
        $paymentsTotal = (int) ($this->attributes['payments_sum_amount'] ?? $this->payments->sum('amount'));
        if ($paymentsTotal > 0) return $paymentsTotal;

        // Booking publik mencatat nominal DP/lunas tanpa unggahan bukti transfer.
        // Nilai ini dipakai untuk status dan sisa invoice, bukan jurnal kas otomatis.
        $booking = $this->relationLoaded('booking') ? $this->booking : $this->booking()->first();
        if ($booking && $booking->status === 'diterima' && in_array($booking->payment_choice, ['dp', 'lunas'], true)) {
            return (int) $booking->transfer_amount;
        }
        return 0;
    }
    public function getBalanceAttribute(): int { return max($this->total - $this->paid, 0); }
    public function getStatusAttribute(): string
    {
        if ($this->paid <= 0) {
            $booking = $this->relationLoaded('booking') ? $this->booking : $this->booking()->first();
            if ($booking && $booking->payment_choice === 'booking') return 'booking';
            if ($booking && $booking->status === 'diterima' && $booking->payment_choice === 'lunas') return 'lunas';
            if ($booking && $booking->status === 'diterima' && $booking->payment_choice === 'dp') return 'dp';
            return 'belum';
        }
        return $this->paid >= $this->total ? 'lunas' : 'dp';
    }
    public function getStatusLabelAttribute(): string { return ['belum' => 'Belum Bayar', 'booking' => 'Booking Saja', 'dp' => 'DP / Belum Lunas', 'lunas' => 'Lunas'][$this->status]; }
    public function getStatusClassAttribute(): string
    {
        return ['belum' => 'bg-red-100 text-red-700', 'booking' => 'bg-stone-100 text-stone-700', 'dp' => 'bg-amber-100 text-amber-700', 'lunas' => 'bg-emerald-100 text-emerald-700'][$this->status];
    }
    public function getEventTypeLabelAttribute(): string { return Package::CATEGORIES[$this->event_type] ?? ($this->event_type ?: '-'); }

    public static function waNumber(?string $phone): string
    {
        $d = preg_replace('/\D/', '', (string) $phone);
        if (str_starts_with($d, '0')) return '62' . substr($d, 1);
        if (str_starts_with($d, '8')) return '62' . $d;
        return $d;
    }

    public function getWaUrlAttribute(): string
    {
        $v = VendorProfile::current();
        $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
        $msg = "Halo Kak {$this->client_name}, kami dari {$v->name}. Mengingatkan invoice {$this->number}"
            . ($this->event_date ? " untuk acara {$this->event_type_label} tanggal " . $this->event_date->translatedFormat('d F Y') : '')
            . ".\nTotal tagihan: {$rp($this->total)}\nSudah dibayar: {$rp($this->paid)}\nSisa pembayaran: {$rp($this->balance)}"
            . ($v->bank_account ? "\n\nPembayaran ke {$v->bank_name} {$v->bank_account} a.n. {$v->bank_holder}" : '')
            . "\n\nTerima kasih 🙏";
        return 'https://wa.me/' . self::waNumber($this->client_phone) . '?text=' . rawurlencode($msg);
    }

    public static function defaultMou(): string
    {
        return implode("\n", [
            'PIHAK PERTAMA menyediakan jasa dokumentasi (foto dan/atau video) sesuai paket dan rincian pada invoice.',
            'PIHAK KEDUA wajib membayar uang muka (DP) sesuai kesepakatan untuk mengunci tanggal acara.',
            'Pelunasan dilakukan paling lambat pada hari pelaksanaan acara.',
            'DP yang sudah dibayarkan tidak dapat dikembalikan apabila pembatalan dilakukan secara sepihak oleh PIHAK KEDUA.',
            'Perubahan tanggal, waktu, atau lokasi acara harus disampaikan dan disepakati oleh kedua belah pihak.',
            'Hasil dokumentasi diserahkan melalui tautan Google Drive setelah proses editing selesai.',
            'Keadaan kahar (force majeure) yang menyebabkan acara tidak dapat dilaksanakan akan diselesaikan secara musyawarah.',
            'Hal-hal yang belum diatur dalam perjanjian ini akan diselesaikan secara musyawarah untuk mufakat.',
        ]);
    }
}
