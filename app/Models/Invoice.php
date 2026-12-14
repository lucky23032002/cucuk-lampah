<?php
namespace App\Models;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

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

    public function scopeScheduled($q)
    {
        return $q->whereDoesntHave('booking', fn ($b) => $b->where('status', 'ditolak'))
            ->where(function ($w) {
                $w->whereDoesntHave('booking')
                    ->orWhereHas('payments')
                    ->orWhereHas('booking', fn ($b) => $b->where('status', 'diterima'));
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
    public static function hasEventPassed(?Carbon $date, ?string $time): bool
    {
        if (!$date) {
            return false;
        }

        $dateStr = $date->toDateString();
        if (preg_match_all('/\b([01]?\d|2[0-3])[:.]([0-5]\d)\b/', (string) $time, $matches, PREG_SET_ORDER)) {
            $last = end($matches);
            $eventAt = Carbon::parse(sprintf('%s %02d:%02d:00', $dateStr, (int) $last[1], (int) $last[2]));
            return now()->greaterThan($eventAt);
        }

        return now()->greaterThan($date->copy()->endOfDay());
    }
    public function getIsEventFinishedAttribute(): bool
    {
        return static::hasEventPassed($this->event_date, $this->event_time);
    }
    public function getScheduleStatusAttribute(): string
    {
        return ($this->status === 'lunas' && $this->is_event_finished) ? 'selesai_lunas' : $this->status;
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
        $msg = "Assalamu’alaikum, selamat pagi/siang\n\n"
            . "Kami dari Cucuk Lampah IJ Art ingin mengingatkan kembali terkait invoice pembayaran untuk job yang telah disepakati sebelumnya.\n\n"
            . "Mohon apabila berkenan, pembayaran dapat segera diselesaikan sesuai kesepakatan. Jika pembayaran sudah dilakukan, mohon abaikan pesan ini dan kami ucapkan terima kasih.\n\n"
            . "Terima kasih atas kepercayaan dan kerja samanya.";
        return 'https://wa.me/' . self::waNumber($this->client_phone) . '?text=' . rawurlencode($msg);
    }

    public function getWaDocumentUrlAttribute(): string
    {
        $v = VendorProfile::current();
        $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
        $docUrl = URL::signedRoute('invoices.public.document', $this);
        $payLines = [];
        if ($v->bank_account) {
            $payLines[] = "{$v->bank_name} {$v->bank_account} a.n. " . ($v->bank_holder ?: $v->name);
        }
        if ($v->dana_number) {
            $payLines[] = "DANA {$v->dana_number} a.n. " . ($v->dana_holder ?: ($v->bank_holder ?: $v->name));
        }
        $msg = "Assalamu’alaikum Kak {$this->client_name}\n\n"
            . "Berikut kami kirimkan *Surat Perjanjian Kerja Sama (MOU) & Invoice* dari *{$v->name}*:\n"
            . "- No. Invoice: {$this->number}\n"
            . ($this->event_date ? "- Tanggal Acara: " . $this->event_date->translatedFormat('d F Y') . ($this->event_time ? " ({$this->event_time})" : '') . "\n" : '')
            . "- Total Tagihan: {$rp($this->total)}\n"
            . "- Sudah Dibayar: {$rp($this->paid)}\n"
            . "- Sisa Pembayaran: {$rp($this->balance)}\n"
            . (count($payLines) ? "\nPembayaran ke:\n" . implode("\n", $payLines) . "\n" : '')
            . "\nSilakan buka tautan berikut untuk melihat & mencetak MOU dan Invoice:\n{$docUrl}\n\n"
            . "Terima kasih atas kepercayaan dan kerja samanya.";
        return 'https://wa.me/' . self::waNumber($this->client_phone) . '?text=' . rawurlencode($msg);
    }

    public static function buildPayoutWaUrl(?string $phone, string $recipientName, string $roleLabel, string $receiptNumber, int $amount, string $eventTitle, ?Carbon $eventDate, string $signedUrl): ?string
    {
        $num = self::waNumber($phone);
        if ($num === '') {
            return null;
        }

        $v = VendorProfile::current();
        $nominal = 'Rp ' . number_format($amount, 0, ',', '.');
        $dateText = $eventDate ? $eventDate->translatedFormat('d F Y') : '-';
        $msg = "Assalamu’alaikum Kak {$recipientName}\n\n"
            . "Berikut kami kirimkan *Kuitansi Pembayaran ({$roleLabel})* dari *{$v->name}*:\n"
            . "- No. Kuitansi: {$receiptNumber}\n"
            . "- Acara: {$eventTitle} ({$dateText})\n"
            . "- Nominal: {$nominal}\n\n"
            . "Silakan buka tautan berikut untuk melihat & mencetak/simpan PDF kuitansi:\n{$signedUrl}\n\n"
            . "Terima kasih atas kerja samanya.";

        return 'https://wa.me/' . $num . '?text=' . rawurlencode($msg);
    }

    public function getPartnerReceiptNumberAttribute(): string
    {
        return 'KUI-PTR-' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function getWaPartnerReceiptUrlAttribute(): ?string
    {
        if (!$this->partner || !$this->partner_fee_paid_at) {
            return null;
        }

        return self::buildPayoutWaUrl(
            $this->partner->phone,
            $this->partner->contact_person ?: $this->partner->name,
            'Partner · ' . ($this->partner->type ?: 'Partner'),
            $this->partner_receipt_number,
            (int) $this->partner_fee,
            $this->client_name . ' (' . $this->event_type_label . ')',
            $this->event_date,
            URL::signedRoute('receipts.public.partner', $this)
        );
    }

    public static function normalizeEventTime(?string $time): string
    {
        return strtolower(trim(str_replace('.', ':', (string) $time)));
    }

    public static function eventTimesOverlap(?string $a, ?string $b): bool
    {
        $na = self::normalizeEventTime($a);
        $nb = self::normalizeEventTime($b);
        if ($na === '' || $nb === '') {
            return true;
        }

        return $na === $nb;
    }

    public static function defaultMou(): string
    {
        return implode("\n", [
            'PIHAK PERTAMA bersedia menyediakan jasa penampilan seni sesuai dengan jenis pertunjukan, jumlah personel, serta paket layanan yang telah disepakati dan tercantum dalam invoice.',
            'PIHAK KEDUA wajib melakukan pembayaran uang muka (DP) sebagai tanda jadi dan bentuk komitmen pemesanan untuk mengamankan tanggal pelaksanaan acara.',
            'Pelunasan pembayaran wajib dilakukan paling lambat pada hari pelaksanaan acara, sesuai nominal yang tercantum dalam invoice.',
            'Apabila terjadi pembatalan secara sepihak oleh PIHAK KEDUA, uang muka (DP) yang telah dibayarkan tidak dapat dikembalikan.',
            'Setiap perubahan tanggal, waktu, maupun lokasi acara wajib dikomunikasikan dan mendapatkan persetujuan dari kedua belah pihak.',
            'PIHAK PERTAMA bertanggung jawab untuk melaksanakan layanan sesuai dengan paket dan kesepakatan yang telah disetujui bersama.',
            'Apabila terjadi keadaan kahar (force majeure) atau kondisi di luar kendali kedua belah pihak yang menyebabkan kerja sama tidak dapat dilaksanakan, penyelesaian akan dilakukan melalui musyawarah untuk mencapai kesepakatan bersama.',
            'Hal-hal yang belum diatur dalam surat perjanjian ini akan dibicarakan dan diselesaikan secara musyawarah dengan mengutamakan kesepakatan kedua belah pihak.',
        ]);
    }
}
