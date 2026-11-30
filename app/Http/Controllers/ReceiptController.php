<?php
namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;

class ReceiptController extends Controller
{
    public function index(Request $r)
    {
        $u = auth()->user();
        $payments = Payment::with('invoice')->whereHas('invoice', fn ($i) => $i->lunas()->when(!$u->isAdmin() && !$u->canAccess('receipt'), fn ($q) => $q->whereHas('team', fn ($t) => $t->where('user_id', $u->id))))
            ->when($r->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('receipt_number', 'like', "%$s%")->orWhereHas('invoice', fn ($i) => $i->where('client_name', 'like', "%$s%")->orWhere('number', 'like', "%$s%"))))
            ->latest('paid_at')->latest('id')->paginate(20)->withQueryString();
        return view('receipts.index', compact('payments'));
    }

    public function show(Payment $payment)
    {
        $u = auth()->user();
        $payment->load('invoice');
        abort_unless($u->isAdmin() || $u->canAccess('receipt') || $payment->invoice->team()->where('user_id', $u->id)->exists(), 403);
        abort_unless($payment->invoice->status === 'lunas', 403, 'Kuitansi hanya tersedia apabila penyewa sudah lunas.');
        return view('receipts.print', ['payment' => $payment]);
    }
}
