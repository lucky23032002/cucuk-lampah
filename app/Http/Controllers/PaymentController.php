<?php
namespace App\Http\Controllers;

use App\Models\{Account, Invoice, JournalEntry, Payment};
use App\Services\Ledger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PaymentController extends Controller
{
    public function index(Request $r)
    {
        $status = (string) $r->input('status', 'all');
        $month = trim((string) $r->input('month', ''));
        $hasMonth = (bool) preg_match('/^\d{4}-\d{2}$/', $month);
        if (!$hasMonth) {
            $month = '';
        }
        $search = trim((string) $r->input('q', ''));
        $u = auth()->user();

        $baseQuery = Invoice::financial()
            ->with('booking')
            ->withSum('payments', 'amount')
            ->when(!$u->isAdmin() && !$u->canAccess('payment'), fn ($q) => $q->whereHas('team', fn ($t) => $t->where('user_id', $u->id)))
            ->when($hasMonth, fn ($q) => $q->whereYear('invoice_date', substr($month, 0, 4))->whereMonth('invoice_date', substr($month, 5, 2)))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('client_name', 'like', "%$search%")->orWhere('number', 'like', "%$search%")));

        $summaryInvoices = (clone $baseQuery)->get();
        $counts = [
            'all' => $summaryInvoices->count(),
            'open' => $summaryInvoices->filter(fn ($i) => $i->balance > 0)->count(),
            'belum' => $summaryInvoices->filter(fn ($i) => $i->paid <= 0 && $i->balance > 0)->count(),
            'dp' => $summaryInvoices->filter(fn ($i) => $i->paid > 0 && $i->balance > 0)->count(),
            'lunas' => $summaryInvoices->filter(fn ($i) => $i->balance <= 0)->count(),
        ];
        $totalPiutang = (int) $summaryInvoices->sum('balance');

        $invoices = (clone $baseQuery)
            ->filterStatus($status === 'all' ? null : $status)
            ->orderBy('event_date')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('payments.index', compact('invoices', 'status', 'month', 'search', 'counts', 'totalPiutang'));
    }

    public function store(Request $r, Invoice $invoice)
    {
        $d = $r->validate([
            'paid_at' => 'required|date',
            'amount' => 'required|integer|min:1|max:' . max($invoice->balance, 1),
            'type' => 'required|in:dp,cicilan,pelunasan', 'method' => 'required|in:tunai,transfer',
            'note' => 'nullable|string|max:255', 'proof' => 'nullable|image|max:4096',
        ], ['amount.max' => 'Nominal melebihi sisa tagihan (Rp ' . number_format($invoice->balance, 0, ',', '.') . ').']);

        if ($invoice->balance <= 0) return back()->withErrors('Invoice sudah lunas.');

        DB::transaction(function () use ($r, $d, $invoice) {
            $amt = (int) $d['amount'];
            $p = $invoice->payments()->create([
                'receipt_number' => Payment::nextNumber(), 'paid_at' => $d['paid_at'], 'amount' => $amt, 'type' => $d['type'],
                'method' => $d['method'], 'note' => $d['note'] ?? null, 'created_by' => auth()->id(),
                'proof' => $r->hasFile('proof') ? $r->file('proof')->store('proofs', 'public') : null,
            ]);
            $cashCode = $d['method'] === 'tunai' ? '1101' : '1102';
            if (Account::idOf($cashCode) && Account::idOf('4101')) {
                $e = Ledger::post($d['paid_at'], "Pembayaran {$p->type_label} {$invoice->number} - {$invoice->client_name}",
                    [[$cashCode, $amt, 0], ['4101', 0, $amt]], 'payment', $p->id);
                $p->update(['journal_entry_id' => $e->id]);
            }
            $this->syncBookingPayment($invoice);
        });
        return back()->with('ok', 'Pembayaran dicatat & kuitansi dibuat.');
    }

    public function destroy(Payment $payment)
    {
        DB::transaction(function () use ($payment) {
            $invoice = $payment->invoice;
            Ledger::forget($payment->journal_entry_id);
            if ($payment->proof) Storage::disk('public')->delete($payment->proof);
            $payment->delete();
            if ($invoice) $this->syncBookingPayment($invoice);
        });
        return back()->with('ok', 'Pembayaran dihapus.');
    }

    private function syncBookingPayment(Invoice $invoice): void
    {
        $booking = $invoice->booking;
        if (!$booking) return;

        $paid = (int) $invoice->payments()->sum('amount');
        $choice = ($invoice->total > 0 && $paid >= $invoice->total) ? 'lunas' : ($paid > 0 ? 'dp' : 'booking');
        $booking->update([
            'payment_choice' => $choice,
            'transfer_amount' => $paid,
            'status' => ($paid > 0 && $booking->status === 'menunggu_verifikasi') ? 'diterima' : $booking->status,
        ]);
    }
}
