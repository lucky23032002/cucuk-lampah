<?php
namespace App\Http\Controllers;

use App\Models\{Account, Booking, Costume, EditorTask, Invoice, InvoiceTeam, JournalEntry, Partner, Payment, User};
use App\Services\{Ledger, WebPushService};
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class InvoiceController extends Controller
{
    public function index(Request $r)
    {
        $u = auth()->user();
        $invoices = Invoice::scheduled()->withSum('payments', 'amount')->with(['partner', 'booking'])
            ->when(!$u->isAdmin() && !$u->canAccess('invoice'), fn ($q) => $q->whereHas('team', fn ($t) => $t->where('user_id', $u->id)))
            ->filterStatus($r->status)
            ->when($r->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('client_name', 'like', "%$s%")->orWhere('number', 'like', "%$s%")))
            ->when($r->type, fn ($q, $t) => $q->where('event_type', $t))
            ->latest('invoice_date')->latest('id')->paginate(15)->withQueryString();
        return view('invoices.index', compact('invoices'));
    }

    public function create()
    {
        return $this->form(new Invoice(['invoice_date' => today(), 'mou_clauses' => Invoice::defaultMou()]));
    }

    public function store(Request $r)
    {
        $inv = $this->save($r);
        return redirect()->route('invoices.show', $inv)->with('ok', $inv->paid > 0 ? 'Invoice & pembayaran berhasil disimpan.' : 'Invoice dibuat. Silakan catat DP bila sudah ada.');
    }

    public function show(Invoice $invoice)
    {
        $this->authorizeRead($invoice);
        $invoice->load(['items', 'team.user', 'payments', 'partner', 'package', 'editorTask', 'booking']);
        return view('invoices.show', compact('invoice'));
    }

    public function edit(Invoice $invoice)
    {
        $invoice->load(['items', 'team']);
        return $this->form($invoice);
    }

    public function update(Request $r, Invoice $invoice)
    {
        $this->save($r, $invoice);
        return redirect()->route('invoices.show', $invoice)->with('ok', 'Invoice diperbarui.');
    }

    public function destroy(Invoice $invoice)
    {
        DB::transaction(function () use ($invoice) {
            $ids = $invoice->payments()->pluck('journal_entry_id')
                ->merge($invoice->team()->pluck('journal_entry_id'))->push($invoice->partner_fee_entry_id)->filter()->all();
            foreach ($invoice->payments as $p) if ($p->proof) Storage::disk('public')->delete($p->proof);
            if ($invoice->booking) {
                if ($invoice->booking->payment_proof) Storage::disk('public')->delete($invoice->booking->payment_proof);
                $invoice->booking->delete();
            }
            JournalEntry::whereIn('id', $ids)->delete();
            $invoice->delete();
        });
        return redirect()->route('invoices.index')->with('ok', 'Invoice beserta pembayaran & jurnalnya dihapus.');
    }

    public function print(Invoice $invoice)
    {
        $this->authorizeRead($invoice);
        return view('invoices.print', ['invoice' => $invoice->load(['items', 'payments', 'package', 'booking'])]);
    }

    public function mou(Invoice $invoice)
    {
        $this->authorizeRead($invoice);
        return view('invoices.mou', ['invoice' => $invoice->load(['items', 'payments', 'package', 'booking'])]);
    }

    public function publicDocument(Invoice $invoice)
    {
        return view('invoices.print', [
            'invoice' => $invoice->load(['items', 'payments', 'package', 'booking']),
            'isPublic' => true,
        ]);
    }

    public function payTeam(Request $r, Invoice $invoice, InvoiceTeam $member)
    {
        abort_unless($member->invoice_id === $invoice->id, 404);
        $member->loadMissing('user');
        if ($member->paid_at) {
            Ledger::forget($member->journal_entry_id);
            $member->update(['paid_at' => null, 'journal_entry_id' => null]);
            return back()->with('ok', 'Pembayaran honor dibatalkan.');
        }
        if ($member->role === 'konten') {
            $task = $invoice->editorTask;
            abort_unless($task && ($task->foto_file || $task->video_file || $task->link_foto || $task->link_video), 422,
                'Honor tim konten baru dapat dibayarkan setelah hasil konten diunggah.');
        }
        if ($member->fee <= 0) return back()->withErrors('Honor masih Rp 0. Isi honor lewat Edit Invoice.');
        $fee = (int) $member->fee;
        $e = Ledger::post(today()->toDateString(), "Honor {$member->role_label} {$member->user->name} - {$invoice->number}",
            [['5101', $fee, 0], [$r->input('method') === 'transfer' ? '1102' : '1101', 0, $fee]], 'team_fee', $member->id);
        $member->update(['paid_at' => today(), 'journal_entry_id' => $e->id]);
        app(WebPushService::class)->notifyTeamPaid($invoice, $member);
        return back()->with('ok', 'Honor dibayar & dijurnal.');
    }

    public function payPartnerFee(Request $r, Invoice $invoice)
    {
        if ($invoice->partner_fee_paid_at) {
            Ledger::forget($invoice->partner_fee_entry_id);
            $invoice->update(['partner_fee_paid_at' => null, 'partner_fee_entry_id' => null]);
            return back()->with('ok', 'Pembayaran fee partner dibatalkan.');
        }
        if (!$invoice->partner || $invoice->partner_fee <= 0) return back()->withErrors('Tidak ada fee partner untuk dibayar.');
        $fee = (int) $invoice->partner_fee;
        $e = Ledger::post(today()->toDateString(), "Fee partner {$invoice->partner->name} - {$invoice->number}",
            [['5102', $fee, 0], [$r->input('method') === 'transfer' ? '1102' : '1101', 0, $fee]], 'partner_fee', $invoice->id);
        $invoice->update(['partner_fee_paid_at' => today(), 'partner_fee_entry_id' => $e->id]);
        return back()->with('ok', 'Fee partner dibayar & dijurnal.');
    }

    // ---------------------------------------------------------------

    private function authorizeRead(Invoice $invoice): void
    {
        $u = auth()->user();
        // Invoice adalah dokumen tagihan untuk client/penyewa. Hanya Owner/Admin yang dapat mengaksesnya.
        abort_unless($u->isAdmin(), 403, 'Invoice hanya dapat diakses oleh Owner/Admin karena merupakan dokumen tagihan client penyewa.');
    }

    private function form(Invoice $invoice)
    {
        $invoice->loadMissing('booking');
        $rawItems = $invoice->exists ? $invoice->items->map(fn ($i) => Arr::only($i->toArray(), ['description', 'qty', 'price']))->all() : [];
        $partnerItemIdx = collect($rawItems)->search(fn ($i) => str_starts_with((string) ($i['description'] ?? ''), 'Jasa Partner:'));
        $existingPartnerClientFee = 0;
        if ($partnerItemIdx !== false) {
            $existingPartnerClientFee = (int) ($rawItems[$partnerItemIdx]['price'] ?? 0);
            unset($rawItems[$partnerItemIdx]);
        }

        $items = old('items', array_values($rawItems));
        $team = old('team', $invoice->exists ? $invoice->team->where('role', '!=', 'konten')->map(fn ($m) => ['user_id' => (string) $m->user_id, 'fee' => $m->fee])->values()->all() : []);
        $kontenTeam = $invoice->exists ? $invoice->team()->with('user')->where('role', 'konten')->get() : collect();
        $defaultBookingCode = old('booking_code', $invoice->exists ? ($invoice->booking?->code ?? '') : Booking::nextCode());
        $defaultNotes = old('notes', $invoice->exists
            ? $invoice->notes
            : ($defaultBookingCode ? 'Dibuat otomatis dari booking ' . $defaultBookingCode : ''));
        $bookedSlots = Invoice::scheduled()
            ->whereNotNull('event_date')
            ->whereDate('event_date', '>=', today())
            ->when($invoice->exists, fn ($q) => $q->whereKeyNot($invoice->id))
            ->orderBy('event_date')
            ->get(['event_date', 'event_time'])
            ->map(fn ($i) => [
                'date' => $i->event_date->format('Y-m-d'),
                'time' => trim((string) ($i->event_time ?? '')),
            ])
            ->values()
            ->all();

        $busyTeamSlots = Invoice::scheduled()
            ->whereNotNull('event_date')
            ->whereDate('event_date', '>=', today())
            ->when($invoice->exists, fn ($q) => $q->whereKeyNot($invoice->id))
            ->with(['team' => fn ($q) => $q->where('role', 'penari')])
            ->get(['id', 'client_name', 'event_date', 'event_time'])
            ->flatMap(fn (Invoice $i) => $i->team->map(fn ($m) => [
                'user_id' => (string) $m->user_id,
                'date' => $i->event_date->format('Y-m-d'),
                'time' => trim((string) ($i->event_time ?? '')),
                'label' => $i->client_name . ' (' . ($i->event_time ?: 'Jam fleksibel') . ')',
            ]))
            ->values()
            ->all();

        $partners = Partner::orderBy('name')->get();
        $init = [
            'items' => array_values($items),
            'team' => array_values($team),
            'discount' => (int) old('discount', $invoice->discount ?? 0),
            'partner_id' => (string) old('partner_id', $invoice->partner_id),
            'partner_client_fee' => (int) old('partner_client_fee', $existingPartnerClientFee),
            'partners' => $partners->map(fn (Partner $p) => [
                'id' => (string) $p->id,
                'name' => $p->name,
                'type' => $p->type,
                'fee_type' => $p->fee_type,
                'fee_value' => (float) $p->fee_value,
            ])->values()->all(),
            'tokoh_lakon' => (string) old('tokoh_lakon', $invoice->booking?->tokoh_lakon ?? (array_key_exists((string) $invoice->event_type, \App\Models\Package::CATEGORIES) ? '' : ($invoice->event_type ?? ''))),
            'booking_code' => (string) $defaultBookingCode,
            'notes' => (string) $defaultNotes,
            'paid_amount' => $invoice->exists ? (int) $invoice->paid : 0,
            'payment_choice' => old('payment_choice', 'belum'),
            'dp_amount' => (int) old('dp_amount', 0),
            'booked_slots' => $bookedSlots,
            'busy_team_slots' => $busyTeamSlots,
        ];
        return view('invoices.form', [
            'invoice' => $invoice,
            'init' => $init,
            'defaultMou' => Invoice::defaultMou(),
            'costumes' => Costume::where('is_published', true)->orderBy('sort')->orderBy('id')->get(),
            'partners' => $partners,
            'kontenTeam' => $kontenTeam,
            'staff' => User::where('is_active', true)
                ->whereNotIn('role', ['owner', 'admin'])
                ->where(fn ($q) => $q->where('role', 'penari')->orWhereJsonContains('roles', 'penari'))
                ->orderBy('name')
                ->get()
                ->reject(fn (User $u) => $u->isAdmin())
                ->values(),
        ]);
    }

    private function save(Request $r, ?Invoice $invoice = null): Invoice
    {
        $d = $r->validate([
            'invoice_date' => 'required|date', 'due_date' => 'nullable|date',
            'client_name' => 'required|string|max:255', 'client_phone' => 'nullable|string|max:30', 'client_address' => 'nullable|string',
            'tokoh_lakon' => 'nullable|string|max:255', 'booking_code' => 'nullable|string|max:50',
            'event_date' => 'nullable|date', 'event_time' => 'nullable|string|max:50', 'event_location' => 'nullable|string|max:255',
            'gmaps_url' => 'nullable|url|max:500',
            'partner_id' => 'nullable|exists:partners,id',
            'discount' => 'nullable|integer|min:0', 'partner_client_fee' => 'nullable|integer|min:0', 'notes' => 'nullable|string', 'mou_clauses' => 'nullable|string',
            'items' => 'required|array|min:1', 'items.*.description' => 'required|string|max:255',
            'items.*.qty' => 'required|integer|min:1', 'items.*.price' => 'required|integer|min:0',
            'team' => 'nullable|array', 'team.*.user_id' => 'required|exists:users,id', 'team.*.fee' => 'nullable|integer|min:0',
            'konten_fees' => 'nullable|array', 'konten_fees.*' => 'nullable|integer|min:0',
            'payment_choice' => 'nullable|in:belum,dp,lunas',
            'dp_amount' => 'nullable|integer|min:0',
            'payment_method' => 'nullable|in:tunai,transfer',
            'proof' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ], [], ['items.*.description' => 'nama item', 'items.*.qty' => 'qty', 'items.*.price' => 'harga', 'team.*.user_id' => 'anggota tim']);

        $effectivePartnerId = $invoice?->partner_fee_paid_at ? $invoice->partner_id : ($d['partner_id'] ?? null);
        $partner = !empty($effectivePartnerId) ? Partner::find($effectivePartnerId) : null;
        $partnerClientFee = $partner ? max((int) ($d['partner_client_fee'] ?? 0), 0) : 0;

        $itemsToSave = collect($d['items'])
            ->reject(fn ($i) => str_starts_with(trim((string) ($i['description'] ?? '')), 'Jasa Partner:'))
            ->map(fn ($i) => Arr::only($i, ['description', 'qty', 'price']))
            ->values();

        if ($partner && $partnerClientFee > 0) {
            $itemsToSave->push([
                'description' => 'Jasa Partner: ' . $partner->name . ($partner->type ? ' (' . $partner->type . ')' : ''),
                'qty' => 1,
                'price' => $partnerClientFee,
            ]);
        }

        $subtotal = (int) $itemsToSave->sum(fn ($i) => $i['qty'] * $i['price']);
        $discount = min((int) ($d['discount'] ?? 0), $subtotal);
        $total = $subtotal - $discount;

        $paymentChoice = !$invoice ? ($d['payment_choice'] ?? 'belum') : 'belum';
        $payAmount = 0;
        if (!$invoice && $paymentChoice === 'lunas') {
            $payAmount = $total;
        } elseif (!$invoice && $paymentChoice === 'dp') {
            $payAmount = (int) ($d['dp_amount'] ?? 0);
            if ($payAmount <= 0 || $payAmount >= $total) {
                throw ValidationException::withMessages([
                    'dp_amount' => 'Nominal DP harus lebih dari Rp0 dan kurang dari total tagihan.',
                ]);
            }
        }

        $bookingCode = trim((string) ($d['booking_code'] ?? ''));
        $notes = trim((string) ($d['notes'] ?? ''));
        if (!$invoice && $notes === '' && $bookingCode !== '') {
            $notes = 'Dibuat otomatis dari booking ' . $bookingCode;
        }

        $tokohLakon = trim((string) ($d['tokoh_lakon'] ?? ''));
        $attrs = array_merge(Arr::except($d, ['items', 'team', 'konten_fees', 'tokoh_lakon', 'booking_code', 'partner_client_fee', 'payment_choice', 'dp_amount', 'payment_method', 'proof']), [
            'event_type' => $tokohLakon !== '' ? $tokohLakon : ($invoice?->event_type ?: 'penari'),
            'notes' => $notes !== '' ? $notes : null,
            'subtotal' => $subtotal, 'discount' => $discount, 'total' => $total,
            'partner_fee' => $partner ? $partner->calcFee($total) : 0,
            'mou_clauses' => ($d['mou_clauses'] ?? $invoice?->mou_clauses) ?: Invoice::defaultMou(),
        ]);
        if ($invoice?->partner_fee_paid_at) unset($attrs['partner_fee'], $attrs['partner_id']); // fee sudah dibayar, kunci
        if (!Schema::hasColumn('invoices', 'gmaps_url')) unset($attrs['gmaps_url']);

        $locked = $invoice
            ? $invoice->team()->whereNotNull('paid_at')->where('role', '!=', 'konten')->pluck('user_id')->all()
            : [];
        $teamUserIds = collect($locked)
            ->merge(collect($d['team'] ?? [])->pluck('user_id'))
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if (!empty($d['event_date']) && $teamUserIds->isNotEmpty()) {
            $this->ensureNoTeamScheduleConflict(
                $teamUserIds->all(),
                (string) $d['event_date'],
                $d['event_time'] ?? null,
                $invoice
            );
        }

        $wasUpdate = (bool) $invoice;
        $oldPenariIds = $invoice
            ? $invoice->team()->where('role', 'penari')->pluck('user_id')->map(fn ($id) => (int) $id)->unique()->all()
            : [];
        $oldDate = $invoice?->event_date?->toDateString();
        $oldTime = Invoice::normalizeEventTime($invoice?->event_time);
        $oldLocation = trim((string) ($invoice?->event_location ?? ''));

        $proofPath = (!$invoice && $payAmount > 0 && $r->hasFile('proof'))
            ? $r->file('proof')->store('proofs', 'public')
            : null;

        DB::transaction(function () use ($d, $attrs, $itemsToSave, $paymentChoice, $payAmount, $proofPath, &$invoice) {
            $isNew = !$invoice;
            if ($invoice) {
                $invoice->update($attrs);
                if (array_key_exists('gmaps_url', $attrs) && $invoice->booking && Schema::hasColumn('bookings', 'gmaps_url')) {
                    $invoice->booking->update(['gmaps_url' => $attrs['gmaps_url']]);
                }
                $invoice->items()->delete();
            } else {
                $invoice = Invoice::create($attrs + ['number' => Invoice::nextNumber(), 'created_by' => auth()->id()]);
                EditorTask::create(['invoice_id' => $invoice->id]);
            }
            foreach ($itemsToSave as $i) $invoice->items()->create($i);

            $locked = $invoice->team()
                ->whereNotNull('paid_at')
                ->where('role', '!=', 'konten')
                ->pluck('user_id')
                ->all();
            $invoice->team()
                ->whereNull('paid_at')
                ->where('role', '!=', 'konten')
                ->delete();
            $users = User::whereIn('id', collect($d['team'] ?? [])->pluck('user_id'))->get()->keyBy('id');
            $seen = $locked;
            foreach ($d['team'] ?? [] as $m) {
                if (in_array($m['user_id'], $seen) || !isset($users[$m['user_id']])) continue;
                $user = $users[$m['user_id']];
                if (!$user->hasRole('penari') || $user->isAdmin()) continue;
                $seen[] = $m['user_id'];
                $invoice->team()->create(['user_id' => $m['user_id'], 'role' => 'penari', 'fee' => (int) ($m['fee'] ?? 0)]);
            }
            foreach ($d['konten_fees'] ?? [] as $memberId => $fee) {
                $invoice->team()
                    ->whereKey($memberId)
                    ->where('role', 'konten')
                    ->whereNull('paid_at')
                    ->update(['fee' => max(0, (int) $fee)]);
            }

            if ($isNew && $payAmount > 0) {
                $method = $d['payment_method'] ?? 'transfer';
                $payment = $invoice->payments()->create([
                    'receipt_number' => Payment::nextNumber(),
                    'paid_at' => $d['invoice_date'],
                    'amount' => $payAmount,
                    'type' => $paymentChoice === 'lunas' ? 'pelunasan' : 'dp',
                    'method' => $method,
                    'note' => 'Dicatat saat pembuatan invoice',
                    'created_by' => auth()->id(),
                    'proof' => $proofPath,
                ]);
                $cashCode = $method === 'tunai' ? '1101' : '1102';
                if (Account::idOf($cashCode) && Account::idOf('4101')) {
                    $entry = Ledger::post(
                        $d['invoice_date'],
                        "Pembayaran {$payment->type_label} {$invoice->number} - {$invoice->client_name}",
                        [[$cashCode, $payAmount, 0], ['4101', 0, $payAmount]],
                        'payment',
                        $payment->id
                    );
                    $payment->update(['journal_entry_id' => $entry->id]);
                }
            }
        });

        $currentPenariIds = $invoice->team()->where('role', 'penari')->pluck('user_id')->map(fn ($id) => (int) $id)->unique()->all();
        $newlyAssignedPenariIds = array_values(array_diff($currentPenariIds, $oldPenariIds));
        $push = app(WebPushService::class);
        $isScheduled = Invoice::scheduled()->whereKey($invoice->id)->exists();

        if (!empty($newlyAssignedPenariIds) && $isScheduled) {
            $push->notifyPenariAssigned($invoice, $newlyAssignedPenariIds);
        }

        if ($wasUpdate && $isScheduled) {
            $newDate = $invoice->event_date?->toDateString();
            $newTime = Invoice::normalizeEventTime($invoice->event_time);
            $newLocation = trim((string) ($invoice->event_location ?? ''));
            $scheduleChanged = ($newDate !== $oldDate) || ($newTime !== $oldTime) || ($newLocation !== $oldLocation);
            $keptPenariIds = array_values(array_intersect($currentPenariIds, $oldPenariIds));
            if ($scheduleChanged && !empty($keptPenariIds)) {
                $push->notifyAssignedPenariScheduleChanged($invoice, $keptPenariIds);
            }
        }

        if (!$wasUpdate && $isScheduled) {
            $push->notifyNewContentJobAvailable($invoice);
        }

        return $invoice;
    }

    private function ensureNoTeamScheduleConflict(array $userIds, string $eventDate, ?string $eventTime, ?Invoice $ignore = null): void
    {
        $conflicts = Invoice::scheduled()
            ->whereDate('event_date', $eventDate)
            ->when($ignore, fn ($q) => $q->whereKeyNot($ignore->id))
            ->whereHas('team', fn ($t) => $t->where('role', 'penari')->whereIn('user_id', $userIds))
            ->with(['team' => fn ($t) => $t->where('role', 'penari')->whereIn('user_id', $userIds)->with('user')])
            ->get(['id', 'number', 'client_name', 'event_time']);

        $messages = [];
        foreach ($conflicts as $other) {
            if (!Invoice::eventTimesOverlap($eventTime, $other->event_time)) {
                continue;
            }
            $timeLabel = $other->event_time ?: 'Jam fleksibel';
            foreach ($other->team as $member) {
                $name = $member->user?->name ?? 'Penari';
                $messages[] = "Tim {$name} sudah ditugaskan pada jadwal lain di tanggal & jam yang sama ({$other->client_name} · {$other->number} · {$timeLabel}). Silakan pilih penari lain.";
            }
        }

        if (!empty($messages)) {
            throw ValidationException::withMessages(['team' => array_values(array_unique($messages))]);
        }
    }
}
