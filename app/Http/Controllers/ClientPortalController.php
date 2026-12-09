<?php

namespace App\Http\Controllers;

use App\Models\{Booking, BookingSettlement, Invoice, Testimonial, User, VendorProfile};
use App\Services\WebPushService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class ClientPortalController extends Controller
{
    public function index(Request $r)
    {
        $v = VendorProfile::current();
        $code = strtoupper(trim((string) $r->input('code', '')));
        $phone = trim((string) $r->input('phone', ''));
        $booking = null;
        $lookupError = null;

        if ($code !== '' && $phone !== '') {
            $booking = $this->findVerifiedBooking($code, $phone);
            if (!$booking) {
                $lookupError = 'Kode booking atau nomor WhatsApp tidak cocok. Pastikan data sesuai saat pemesanan.';
            }
        }

        $documentUrl = ($booking && $booking->status === 'diterima' && $booking->invoice)
            ? URL::signedRoute('invoices.public.document', $booking->invoice)
            : null;

        return view('public.booking-status', [
            'v' => $v,
            'waNumber' => $this->resolveAdminWa($v),
            'code' => $code,
            'phone' => $phone,
            'booking' => $booking,
            'lookupError' => $lookupError,
            'documentUrl' => $documentUrl,
        ]);
    }

    public function storeSettlement(Request $r)
    {
        $d = $r->validate([
            'code' => 'required|string|max:50',
            'phone' => 'required|string|max:30',
            'amount' => 'required|integer|min:1|max:1000000000',
            'paid_at' => 'required|date',
            'proof' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
            'client_note' => 'nullable|string|max:500',
        ]);

        $code = strtoupper(trim((string) $d['code']));
        $phone = trim((string) $d['phone']);
        $booking = $this->findVerifiedBooking($code, $phone);

        if (!$booking) {
            return back()->withErrors(['lookup' => 'Data booking atau nomor WhatsApp tidak sesuai.'])->withInput();
        }

        if ($booking->status === 'ditolak') {
            return back()->withErrors(['amount' => 'Booking ini berstatus ditolak dan tidak dapat mengunggah pembayaran.']);
        }

        $invoice = $booking->invoice;
        $balance = $invoice ? (int) $invoice->balance : 0;
        if (!$invoice || $balance <= 0) {
            return back()->withErrors(['amount' => 'Tagihan untuk booking ini sudah lunas.']);
        }

        if ($booking->settlements()->where('status', 'menunggu_verifikasi')->exists()) {
            return back()->withErrors(['amount' => 'Masih ada bukti pelunasan yang sedang menunggu verifikasi admin.']);
        }

        $amount = (int) $d['amount'];
        if ($amount > $balance) {
            return back()->withErrors([
                'amount' => 'Nominal melebihi sisa tagihan (Rp ' . number_format($balance, 0, ',', '.') . ').',
            ])->withInput();
        }

        $proofPath = $r->file('proof')->store('booking-settlements', 'public');

        $settlement = BookingSettlement::create([
            'booking_id' => $booking->id,
            'amount' => $amount,
            'paid_at' => $d['paid_at'],
            'proof' => $proofPath,
            'client_note' => $d['client_note'] ?? null,
            'status' => 'menunggu_verifikasi',
        ]);

        app(WebPushService::class)->notifyAdminsSettlementUploaded($booking, $settlement);

        return redirect()->route('booking.status', ['code' => $booking->code, 'phone' => $phone])
            ->with('ok', 'Bukti pembayaran berhasil dikirim dan sedang menunggu verifikasi admin.');
    }

    public function storeTestimonial(Request $r)
    {
        $d = $r->validate([
            'code' => 'required|string|max:50',
            'phone' => 'required|string|max:30',
            'rating' => 'required|integer|min:1|max:5',
            'message' => 'required|string|min:5|max:1000',
        ], [
            'message.min' => 'Testimoni minimal 5 karakter.',
        ]);

        $code = strtoupper(trim((string) $d['code']));
        $phone = trim((string) $d['phone']);
        $booking = $this->findVerifiedBooking($code, $phone);

        if (!$booking) {
            return back()->withErrors(['lookup' => 'Data booking atau nomor WhatsApp tidak sesuai.'])->withInput();
        }

        if ($booking->status !== 'diterima') {
            return back()->withErrors(['message' => 'Testimoni hanya dapat dikirim untuk booking yang sudah diterima.']);
        }

        if ($booking->testimonial()->exists()) {
            return back()->withErrors(['message' => 'Testimoni untuk booking ini sudah pernah dikirim.']);
        }

        Testimonial::create([
            'booking_id' => $booking->id,
            'client_name' => $booking->client_name,
            'event_type' => $booking->event_type,
            'event_date' => $booking->event_date,
            'rating' => (int) $d['rating'],
            'message' => trim((string) $d['message']),
            'is_published' => true,
        ]);

        return redirect()->route('booking.status', ['code' => $booking->code, 'phone' => $phone])
            ->with('ok', 'Terima kasih! Testimoni Anda berhasil disimpan dan tampil di Company Profile.');
    }

    private function findVerifiedBooking(string $code, string $phone): ?Booking
    {
        $booking = Booking::with(['invoice.payments', 'invoice.items', 'package', 'settlements', 'testimonial'])
            ->where('code', $code)
            ->first();

        if (!$booking || !$booking->matchesPhone($phone)) {
            return null;
        }

        return $booking;
    }

    private function resolveAdminWa(VendorProfile $v): string
    {
        $rawWa = trim((string) $v->whatsapp);
        if (Invoice::waNumber($rawWa) === '') {
            $adminUser = User::where('is_active', true)
                ->whereNotNull('phone')
                ->get()
                ->first(fn (User $u) => $u->isAdmin() && Invoice::waNumber($u->phone) !== '');
            $rawWa = (string) ($adminUser?->phone ?? '');
        }

        return Invoice::waNumber($rawWa);
    }
}
