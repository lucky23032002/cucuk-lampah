<?php
namespace App\Http\Controllers;

use App\Models\{Account, Booking, BookingSettlement, Costume, Invoice, EditorTask, Package, Partner, VendorProfile, Payment};
use App\Services\{Ledger, WebPushService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Schema, Storage};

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
            'ig_pengantin' => 'nullable|string|max:150',
            'event_date' => 'required|date|after_or_equal:today',
            'event_time' => 'nullable|string|max:50',
            'event_location' => 'required|string|max:255',
            'gmaps_url' => 'nullable|url|max:500',
            'tokoh_lakon' => 'nullable|string|max:255',
            'package_id' => 'nullable|exists:packages,id',
            'package_price' => 'required|integer|min:0|max:1000000000',
            'dp_amount' => 'nullable|integer|min:0|max:1000000000',
            'payment_choice' => 'required|in:booking,dp,lunas',
            'team_vendor' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:5000',
            'proof' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);

        $hasConflict = $this->hasScheduleConflict($d['event_date'], $d['event_time'] ?? null);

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

        $booking = null;
        DB::transaction(function () use ($d, $package, $total, $dpAmount, $proofPath, &$code, &$booking) {
            $code = Booking::nextCode();
            $tokohList = Booking::parseTokohList($d['tokoh_lakon'] ?? null);
            $tokohSummary = Booking::formatTokohSummary($d['tokoh_lakon'] ?? null);
            $dancerCount = max(1, count($tokohList));
            $eventDescription = $tokohSummary ?: ($package?->name ?: 'Pertunjukan Tari / Cucuk Lampah');
            $gmapsUrl = trim((string) ($d['gmaps_url'] ?? ''));
            $invoicePayload = [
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
            ];
            if (Schema::hasColumn('invoices', 'gmaps_url')) {
                $invoicePayload['gmaps_url'] = $gmapsUrl !== '' ? $gmapsUrl : null;
            }
            $invoice = Invoice::create($invoicePayload);
            $invoice->items()->create([
                'description' => $tokohSummary ?: ($package?->name ?: 'Pertunjukan Tari / Cucuk Lampah'),
                'qty' => 1,
                'price' => $total,
            ]);
            $igPengantin = trim((string) ($d['ig_pengantin'] ?? ''));
            $taskPayload = ['invoice_id' => $invoice->id];
            if ($igPengantin !== '' && Schema::hasColumn('editor_tasks', 'vendor_instagrams')) {
                $taskPayload['vendor_instagrams'] = ['ig_pengantin' => $igPengantin];
            }
            EditorTask::create($taskPayload);

            $bookingPayload = [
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
            ];
            if (Schema::hasColumn('bookings', 'ig_pengantin')) {
                $bookingPayload['ig_pengantin'] = $igPengantin !== '' ? $igPengantin : null;
            }
            if (Schema::hasColumn('bookings', 'gmaps_url')) {
                $bookingPayload['gmaps_url'] = $gmapsUrl !== '' ? $gmapsUrl : null;
            }
            $booking = Booking::create($bookingPayload);
        });

        if ($booking) {
            app(WebPushService::class)->notifyAdminsNewBooking($booking);
        }

        $redirect = redirect()->route('booking.create')->with('booking_success', $code);
        if ($hasConflict) {
            $redirect->with('booking_warning', 'Catatan: Terdapat jadwal lain di tanggal/jam yang sama. Pengajuan tetap dicatat dan admin akan menyesuaikan tim yang tersedia.');
        }

        return $redirect;
    }

    public function index(Request $request)
    {
        $month = $request->input('month', now()->format('Y-m'));
        try { $start = \Carbon\Carbon::createFromFormat('Y-m', $month)->startOfMonth(); }
        catch (\Throwable $e) { $start = now()->startOfMonth(); $month = $start->format('Y-m'); }

        $dateFilter = trim((string) $request->input('date', ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFilter)) {
            $dateFilter = '';
        }
        $partnerFilter = trim((string) $request->input('partner_id', ''));

        $bookings = Booking::with(['invoice' => fn ($q) => $q->with('partner')->withSum('payments', 'amount'), 'package'])
            ->when($dateFilter !== '', fn ($q) => $q->whereDate('event_date', $dateFilter))
            ->when($partnerFilter !== '', fn ($q) => $q->whereHas('invoice', fn ($i) => $i->where('partner_id', $partnerFilter)))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $dateManualInvoices = $dateFilter !== ''
            ? Invoice::doesntHave('booking')
                ->with('partner')
                ->withSum('payments', 'amount')
                ->whereDate('event_date', $dateFilter)
                ->when($partnerFilter !== '', fn ($q) => $q->where('partner_id', $partnerFilter))
                ->latest('id')
                ->get()
            : collect();
        $monthStart = $start->copy()->startOfMonth();
        $monthEnd = $start->copy()->endOfMonth();

        $u = auth()->user();
        $isAdmin = $u->isAdmin();
        $claimedJobs = $u->isEditor()
            ? EditorTask::with(['invoice.partner', 'invoice.package', 'invoice.booking', 'invoice.team.user'])
                ->whereHas('invoice.team', fn ($t) => $t->where('user_id', $u->id)->where('role', 'konten'))
                ->latest('id')
                ->get()
                ->sortBy(fn (EditorTask $t) => ($t->invoice?->event_date?->format('Y-m-d') ?? '9999-12-31') . ' ' . trim((string) ($t->invoice?->event_time ?? '')))
                ->values()
            : collect();
        $availableJobsCount = $u->isEditor() ? EditorTask::availableForClaim(null, $u)->count() : 0;
        $bookingEvents = Booking::with(['invoice' => fn ($q) => $q->with(['partner', 'team'])->withSum('payments', 'amount')])
            ->where('status', '!=', 'ditolak')
            ->whereBetween('event_date', [$monthStart, $monthEnd])
            ->when($partnerFilter !== '', fn ($q) => $q->whereHas('invoice', fn ($i) => $i->where('partner_id', $partnerFilter)))
            ->get()
            ->map(function (Booking $b) use ($u) {
                $p = $b->invoice?->partner;
                $partnerLabel = $p ? $p->name . ($p->type ? ' (' . $p->type . ')' : '') : ($b->team_vendor ?: null);
                return (object) [
                    'date_key' => $b->event_date->format('Y-m-d'),
                    'event_time' => $b->event_time,
                    'client_name' => $b->client_name,
                    'partner_label' => $partnerLabel,
                    'calendar_status' => $b->calendar_status,
                    'status_title' => $b->calendar_status === 'selesai_lunas' ? 'Selesai Acara & Lunas' : $b->payment_label,
                    'url' => route('bookings.show', $b),
                    'my_roles' => $this->myCalendarRoles($b->invoice, $u->id),
                ];
            });

        $invoiceEvents = Invoice::doesntHave('booking')
            ->with(['partner', 'team'])
            ->withSum('payments', 'amount')
            ->whereNotNull('event_date')
            ->whereBetween('event_date', [$monthStart, $monthEnd])
            ->when($partnerFilter !== '', fn ($q) => $q->where('partner_id', $partnerFilter))
            ->get()
            ->map(function (Invoice $inv) use ($isAdmin, $u) {
                $p = $inv->partner;
                $partnerLabel = $p ? $p->name . ($p->type ? ' (' . $p->type . ')' : '') : null;
                return (object) [
                    'date_key' => $inv->event_date->format('Y-m-d'),
                    'event_time' => $inv->event_time,
                    'client_name' => $inv->client_name,
                    'partner_label' => $partnerLabel,
                    'calendar_status' => $inv->schedule_status,
                    'status_title' => $inv->schedule_status === 'selesai_lunas' ? 'Selesai Acara & Lunas' : $inv->status_label,
                    'url' => $isAdmin ? route('invoices.show', $inv) : null,
                    'my_roles' => $this->myCalendarRoles($inv, $u->id),
                ];
            });

        $calendarBookings = $bookingEvents
            ->concat($invoiceEvents)
            ->sortBy(fn ($ev) => $ev->date_key . ' ' . trim((string) ($ev->event_time ?? '')))
            ->values();

        $calendarStart = $start->copy()->startOfWeek(\Carbon\Carbon::MONDAY);
        $calendarEnd = $start->copy()->endOfMonth()->endOfWeek(\Carbon\Carbon::SUNDAY);
        $calendarDays = [];
        for ($day = $calendarStart->copy(); $day <= $calendarEnd; $day->addDay()) {
            $calendarDays[] = $day->copy();
        }
        $partners = Partner::orderBy('name')->get(['id', 'name', 'type']);

        return view('bookings.index', compact('bookings', 'calendarBookings', 'start', 'calendarDays', 'month', 'dateFilter', 'partnerFilter', 'partners', 'dateManualInvoices', 'claimedJobs', 'availableJobsCount'));
    }

    /**
     * Ambil daftar role penugasan user pada suatu invoice untuk highlight kalender.
     */
    private function myCalendarRoles(?Invoice $invoice, int $userId): array
    {
        if (!$invoice) {
            return [];
        }

        return $invoice->team
            ->where('user_id', $userId)
            ->map(function ($member) {
                if ($member->role === 'penari') {
                    return 'penari';
                }
                if (in_array($member->role, ['konten', 'editor_foto', 'editor_video'], true)) {
                    return 'konten';
                }
                return null;
            })
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function pendingNotifications()
    {
        abort_unless(auth()->user()->canAccess('booking'), 403);
        $summary = Booking::pendingSummary();

        return response()->json([
            'count' => $summary['count'],
            'items' => $summary['items']->map(fn (Booking $b) => [
                'id' => $b->id,
                'code' => $b->code,
                'client_name' => $b->client_name,
                'event_date' => $b->event_date?->translatedFormat('d M Y') ?? '-',
                'event_time' => $b->event_time ?: '',
                'payment_label' => $b->payment_label,
                'total' => 'Rp ' . number_format((int) $b->total, 0, ',', '.'),
                'url' => route('bookings.show', $b),
                'created_human' => $b->created_at?->diffForHumans() ?? '',
            ])->values(),
        ]);
    }

    public function show(Booking $booking)
    {
        $booking->load(['invoice.payments', 'invoice.editorTask', 'package', 'settlements.verifier', 'testimonial']);
        $conflicts = $this->findConflictsForBooking($booking);
        $invoiceConflicts = $this->findInvoiceConflictsForBooking($booking);
        return view('bookings.show', compact('booking', 'conflicts', 'invoiceConflicts'));
    }

    public function verifySettlement(Request $r, Booking $booking, BookingSettlement $settlement)
    {
        abort_unless(auth()->user()->canAccess('booking'), 403, 'Akses hanya untuk melihat.');
        abort_unless($settlement->booking_id === $booking->id, 404);

        if ($settlement->status !== 'menunggu_verifikasi') {
            return back()->withErrors('Bukti pelunasan ini sudah diverifikasi sebelumnya.');
        }

        $d = $r->validate([
            'action' => 'required|in:diterima,ditolak',
            'admin_note' => 'nullable|string|max:500',
        ]);

        if ($d['action'] === 'ditolak') {
            $settlement->update([
                'status' => 'ditolak',
                'admin_note' => $d['admin_note'] ?? null,
                'verified_by' => auth()->id(),
                'verified_at' => now(),
            ]);

            return back()->with('ok', 'Bukti pelunasan ditolak.');
        }

        $result = DB::transaction(function () use ($booking, $settlement, $d) {
            $invoice = $booking->invoice;
            if (!$invoice) {
                return 'no_invoice';
            }
            $invoice->load('payments');
            $balance = (int) $invoice->balance;
            if ($balance <= 0) {
                return 'already_paid';
            }

            $amount = min((int) $settlement->amount, $balance);
            $type = $amount >= $balance ? 'pelunasan' : 'cicilan';

            $payment = $this->createBankPaymentAndJournal(
                $invoice,
                $amount,
                $type,
                $settlement->paid_at?->toDateString() ?? today()->toDateString(),
                "Pelunasan booking {$booking->code} - {$booking->client_name}",
                'Verifikasi pelunasan client booking ' . $booking->code,
                $settlement->proof
            );

            $settlement->update([
                'status' => 'diterima',
                'admin_note' => $d['admin_note'] ?? null,
                'verified_by' => auth()->id(),
                'verified_at' => now(),
                'payment_id' => $payment->id,
            ]);

            if ($booking->status === 'menunggu_verifikasi') {
                $booking->update(['status' => 'diterima']);
            }

            return 'ok';
        });

        if ($result === 'no_invoice') {
            return back()->withErrors('Invoice booking tidak ditemukan.');
        }
        if ($result === 'already_paid') {
            return back()->withErrors('Tagihan invoice sudah lunas.');
        }

        return back()->with('ok', 'Pelunasan diverifikasi, dicatat ke pembayaran & jurnal kas.');
    }

    public function update(Request $r, Booking $booking)
    {
        abort_unless(auth()->user()->canAccess('booking'), 403, 'Akses hanya untuk melihat.');
        $d = $r->validate(['status' => 'required|in:diterima,ditolak', 'admin_note' => 'nullable|string']);

        $previousStatus = $booking->status;
        $hasConflict = $d['status'] === 'diterima'
            && $this->hasScheduleConflict($booking->event_date->toDateString(), $booking->event_time, $booking);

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

        if ($d['status'] === 'diterima' && $previousStatus !== 'diterima') {
            $push = app(WebPushService::class);
            $push->notifyBookingVerifiedToPenari($booking->fresh());
            if ($booking->invoice) {
                $push->notifyNewContentJobAvailable($booking->invoice);
            }
        }
        $message = 'Status booking diperbarui.';
        if ($hasConflict) {
            $message .= ' Peringatan: terdapat jadwal lain di tanggal/jam yang sama, pastikan penugasan tim penari tidak bentrok.';
        }

        return redirect()->route('bookings.index')->with('ok', $message);
    }

    private function recordBookingPayment(Booking $booking, Invoice $invoice, int $amount): void
    {
        $this->createBankPaymentAndJournal(
            $invoice,
            $amount,
            $booking->payment_choice === 'dp' ? 'dp' : 'pelunasan',
            today()->toDateString(),
            "Pembayaran booking {$booking->code} - {$booking->client_name}",
            'Verifikasi pembayaran booking ' . $booking->code,
            $booking->payment_proof
        );
    }

    private function createBankPaymentAndJournal(
        Invoice $invoice,
        int $amount,
        string $type,
        string $paidAt,
        string $journalDescription,
        string $note,
        ?string $proof
    ): Payment {
        $payment = Payment::create([
            'invoice_id' => $invoice->id,
            'receipt_number' => Payment::nextNumber(),
            'paid_at' => $paidAt,
            'amount' => $amount,
            'type' => $type,
            'method' => 'transfer',
            'note' => $note,
            'proof' => $proof,
            'created_by' => auth()->id(),
        ]);

        if (Account::idOf('1102') && Account::idOf('4101')) {
            $entry = Ledger::post(
                $paidAt,
                $journalDescription,
                [['1102', $amount, 0], ['4101', 0, $amount]],
                'payment',
                $payment->id
            );
            $payment->update(['journal_entry_id' => $entry->id]);
        }

        return $payment;
    }

    private function confirmedSlots(): array
    {
        return Invoice::scheduled()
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

        $invoiceMatches = Invoice::scheduled()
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
        return Booking::with('invoice')
            ->whereDate('event_date', $booking->event_date->toDateString())
            ->whereKeyNot($booking->id)
            ->where('status', '!=', 'ditolak')
            ->get()
            ->filter(fn ($other) => Invoice::eventTimesOverlap($booking->event_time, $other->event_time))
            ->values();
    }

    private function findInvoiceConflictsForBooking(Booking $booking)
    {
        return Invoice::scheduled()
            ->doesntHave('booking')
            ->whereDate('event_date', $booking->event_date->toDateString())
            ->when($booking->invoice_id, fn ($q, $id) => $q->whereKeyNot($id))
            ->get()
            ->filter(fn ($inv) => Invoice::eventTimesOverlap($booking->event_time, $inv->event_time))
            ->values();
    }

    private function normalizeTime(?string $time): string
    {
        return Invoice::normalizeEventTime($time);
    }

    private function timesOverlap(string $a, string $b): bool
    {
        return Invoice::eventTimesOverlap($a, $b);
    }
}
