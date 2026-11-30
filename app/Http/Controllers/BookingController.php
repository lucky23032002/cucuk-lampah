<?php
namespace App\Http\Controllers;

use App\Models\{Account, Booking, Costume, Invoice, EditorTask, Package, VendorProfile, Payment};
use App\Services\Ledger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};

class BookingController extends Controller
{
    public function create()
    {
        $packages = Package::where('is_published', true)->where('category', 'penari')->orderBy('sort')->orderBy('price')->get();
        $costumes = Costume::where('is_published', true)->orderBy('sort')->orderBy('id')->get();

        $bookedSlots = $this->confirmedSlots();

        return view('public.booking', [
            'v' => VendorProfile::current(),
            'packages' => $packages,
            'costumes' => $costumes,
            'bookedSlots' => $bookedSlots,
        ]);
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'client_name' => 'required|string|max:255',
            'client_phone' => 'required|string|max:30',
            'event_date' => 'required|date|after_or_equal:today',
            'event_time' => 'nullable|string|max:50',
            'event_location' => 'required|string|max:255',
            'tokoh_lakon' => 'nullable|string|max:255',
            'package_id' => 'nullable|exists:packages,id',
            'package_price' => 'required|integer|min:0|max:1000000000',
            'dp_amount' => 'nullable|integer|min:0|max:1000000000',
            'payment_choice' => 'required|in:booking,dp,lunas',
            'team_vendor' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:5000',
            'proof' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);

        if ($this->hasScheduleConflict($d['event_date'], $d['event_time'] ?? null)) {
            return back()->withErrors([
                'event_date' => 'Jadwal pada tanggal' . (!empty($d['event_time']) ? ' dan jam' : '') . ' tersebut sudah terisi. Silakan pilih tanggal atau jam lain.',
            ])->withInput();
        }

        $package = !empty($d['package_id']) ? Package::find($d['package_id']) : null;
        $total = (int) $d['package_price'];
        $dpAmount = (int) ($d['dp_amount'] ?? 0);
        if ($d['payment_choice'] === 'lunas') {
            $dpAmount = $total;
        } elseif ($d['payment_choice'] === 'booking') {
            $dpAmount = 0;
        } elseif ($dpAmount <= 0 || $dpAmount >= $total) {
            return back()->withErrors(['dp_amount' => 'Nominal DP harus lebih dari Rp0 dan kurang dari total harga.'])->withInput();
        }

        $proofPath = ($d['payment_choice'] !== 'booking' && $r->hasFile('proof'))
            ? $r->file('proof')->store('booking-proofs', 'public')
            : null;

        DB::transaction(function () use ($d, $package, $total, $dpAmount, $proofPath, &$code) {
            $code = Booking::nextCode();
            $dancerCount = max(1, (int) ceil($total / 500000));
            $eventDescription = ($d['tokoh_lakon'] ?? null) ?: ($package?->name ?: 'Penyewaan Penari');
            $invoice = Invoice::create([
                'number' => Invoice::nextNumber(),
                'invoice_date' => today(),
                'client_name' => $d['client_name'],
                'client_phone' => $d['client_phone'],
                'event_type' => $package?->category ?? $eventDescription,
                'event_date' => $d['event_date'],
                'event_time' => $d['event_time'] ?? null,
                'event_location' => $d['event_location'],
                'package_id' => $package?->id,
                'subtotal' => $total,
                'total' => $total,
                'notes' => trim(($d['notes'] ?? '') . "\nDibuat otomatis dari booking " . $code),
                'created_by' => null,
            ]);
            $itemTitle = $package ? $package->name : ('Paket penari - ' . $dancerCount . ' penari');
            $invoice->items()->create([
                'description' => $itemTitle . (!empty($d['tokoh_lakon']) ? ' · ' . $d['tokoh_lakon'] : ''),
                'qty' => 1,
                'price' => $total,
            ]);
            EditorTask::create(['invoice_id' => $invoice->id]);

            Booking::create([
                'client_name' => $d['client_name'],
                'client_phone' => $d['client_phone'],
                'event_type' => $eventDescription,
                'event_date' => $d['event_date'],
                'event_time' => $d['event_time'] ?? null,
                'event_location' => $d['event_location'],
                'tokoh_lakon' => $d['tokoh_lakon'] ?? null,
                'package_id' => $package?->id,
                'team_vendor' => $d['team_vendor'] ?? null,
                'notes' => $d['notes'] ?? null,
                'dancer_count' => $dancerCount,
                'total' => $total,
                'payment_choice' => $d['payment_choice'],
                'transfer_amount' => $dpAmount,
                'payment_proof' => $proofPath,
                'status' => 'menunggu_verifikasi',
                'code' => $code,
                'invoice_id' => $invoice->id,
            ]);
        });

        return redirect()->route('booking.create')->with('booking_success', $code);
    }

    public function index(Request $request)
    {
        $month = $request->input('month', now()->format('Y-m'));
        try { $start = \Carbon\Carbon::createFromFormat('Y-m', $month)->startOfMonth(); }
        catch (\Throwable $e) { $start = now()->startOfMonth(); $month = $start->format('Y-m'); }
        $bookings = Booking::with(['invoice' => fn ($q) => $q->withSum('payments', 'amount'), 'package'])->latest()->paginate(20)->withQueryString();
        $calendarBookings = Booking::with(['invoice' => fn ($q) => $q->withSum('payments', 'amount')])
            ->whereBetween('event_date', [$start->copy()->startOfMonth(), $start->copy()->endOfMonth()])
            ->orderBy('event_date')->orderBy('event_time')->get();
        $calendarStart = $start->copy()->startOfWeek(\Carbon\Carbon::MONDAY);
        $calendarEnd = $start->copy()->endOfMonth()->endOfWeek(\Carbon\Carbon::SUNDAY);
        $calendarDays = [];
        for ($day = $calendarStart->copy(); $day <= $calendarEnd; $day->addDay()) {
            $calendarDays[] = $day->copy();
        }
        return view('bookings.index', compact('bookings', 'calendarBookings', 'start', 'calendarDays', 'month'));
    }

    public function show(Booking $booking)
    {
        $booking->load(['invoice.payments', 'package']);
        $conflicts = $this->findConflictsForBooking($booking);
        return view('bookings.show', compact('booking', 'conflicts'));
    }

    public function update(Request $r, Booking $booking)
    {
        $d = $r->validate(['status' => 'required|in:diterima,ditolak', 'admin_note' => 'nullable|string']);

        if ($d['status'] === 'diterima' && $this->hasScheduleConflict($booking->event_date->toDateString(), $booking->event_time, $booking)) {
            return back()->withErrors([
                'status' => 'Tidak dapat menerima booking: tanggal dan jam acara bentrok dengan jadwal lain yang sudah dikonfirmasi.',
            ]);
        }

        DB::transaction(function () use ($booking, $d) {
            $booking->update($d);
            $invoice = $booking->invoice;
            if (!$invoice) return;

            if ($d['status'] === 'ditolak') {
                foreach ($invoice->payments as $p) {
                    Ledger::forget($p->journal_entry_id);
                    $p->delete();
                }
                return;
            }

            // Pembayaran DP/Lunas dari form publik baru masuk kas & dashboard setelah diverifikasi admin.
            if ($d['status'] === 'diterima' && in_array($booking->payment_choice, ['dp', 'lunas'], true)
                && $booking->transfer_amount > 0 && !$invoice->payments()->exists()) {
                $this->recordBookingPayment($booking, $invoice, (int) $booking->transfer_amount);
            }
        });
        return redirect()->route('bookings.index')->with('ok', 'Status booking diperbarui.');
    }

    private function recordBookingPayment(Booking $booking, Invoice $invoice, int $amount): void
    {
        $payment = Payment::create([
            'invoice_id' => $invoice->id,
            'receipt_number' => Payment::nextNumber(),
            'paid_at' => today(),
            'amount' => $amount,
            'type' => $booking->payment_choice === 'dp' ? 'dp' : 'pelunasan',
            'method' => 'transfer',
            'note' => 'Verifikasi pembayaran booking ' . $booking->code,
            'proof' => $booking->payment_proof,
            'created_by' => auth()->id(),
        ]);

        if (Account::idOf('1102') && Account::idOf('4101')) {
            $entry = Ledger::post(
                today()->toDateString(),
                "Pembayaran booking {$booking->code} - {$booking->client_name}",
                [['1102', $amount, 0], ['4101', 0, $amount]],
                'payment',
                $payment->id
            );
            $payment->update(['journal_entry_id' => $entry->id]);
        }
    }

    private function confirmedSlots(): array
    {
        return Invoice::financial()
            ->whereNotNull('event_date')
            ->whereDate('event_date', '>=', today())
            ->orderBy('event_date')
            ->get(['event_date', 'event_time', 'client_name'])
            ->map(fn ($i) => [
                'date' => $i->event_date->format('Y-m-d'),
                'time' => trim((string) ($i->event_time ?? '')),
            ])
            ->values()
            ->all();
    }

    private function hasScheduleConflict(string $date, ?string $time, ?Booking $ignore = null): bool
    {
        $normalizedTime = $this->normalizeTime($time);

        $bookingMatches = Booking::query()
            ->whereDate('event_date', $date)
            ->where('status', 'diterima')
            ->when($ignore, fn ($q) => $q->whereKeyNot($ignore->id))
            ->get(['event_time']);

        foreach ($bookingMatches as $existing) {
            if ($this->timesOverlap($normalizedTime, $this->normalizeTime($existing->event_time))) {
                return true;
            }
        }

        $invoiceMatches = Invoice::financial()
            ->whereDate('event_date', $date)
            ->when($ignore?->invoice_id, fn ($q, $id) => $q->whereKeyNot($id))
            ->get(['event_time']);

        foreach ($invoiceMatches as $existing) {
            if ($this->timesOverlap($normalizedTime, $this->normalizeTime($existing->event_time))) {
                return true;
            }
        }

        return false;
    }

    private function findConflictsForBooking(Booking $booking)
    {
        $normalizedTime = $this->normalizeTime($booking->event_time);
        return Booking::with('invoice')
            ->whereDate('event_date', $booking->event_date->toDateString())
            ->whereKeyNot($booking->id)
            ->where('status', '!=', 'ditolak')
            ->get()
            ->filter(fn ($other) => $this->timesOverlap($normalizedTime, $this->normalizeTime($other->event_time)))
            ->values();
    }

    private function normalizeTime(?string $time): string
    {
        return strtolower(trim(str_replace('.', ':', (string) $time)));
    }

    private function timesOverlap(string $a, string $b): bool
    {
        if ($a === '' || $b === '') return true;
        return $a === $b;
    }
}
