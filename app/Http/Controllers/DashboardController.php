<?php
namespace App\Http\Controllers;

use App\Models\{EditorTask, Invoice, InvoiceTeam, Payment};

class DashboardController extends Controller
{
    public function index()
    {
        $u = auth()->user();
        $data = ['mine' => InvoiceTeam::with('invoice')->where('user_id', $u->id)
            ->whereHas('invoice', fn ($q) => $q->whereDate('event_date', '>=', today()))->get()->sortBy('invoice.event_date')];

        if ($u->canAccess('invoice')) {
            $start = today()->subDays(7);
            // Hanya invoice yang sudah DP/lunas, memiliki pembayaran, atau invoice manual yang masuk perhitungan dashboard.
            $inv = Invoice::financial()->with('booking')->withCount('payments')->whereDate('invoice_date', '>=', $start)->get();
            $pay = Payment::whereDate('paid_at', '>=', $start)->get();
            $days = collect(range(7, 0))->map(function ($i) use ($inv, $pay) {
                $d = today()->subDays($i);
                $dayInvoices = $inv->filter(fn ($x) => $x->invoice_date->isSameDay($d));
                $bookingCash = $dayInvoices
                    ->filter(fn ($x) => $x->payments_count === 0 && $x->booking && $x->booking->status !== 'ditolak' && in_array($x->booking->payment_choice, ['dp', 'lunas'], true))
                    ->sum(fn ($x) => (int) $x->booking->transfer_amount);

                return [
                    'label' => $d->translatedFormat('D d/m'),
                    'omset' => (int) $dayInvoices->sum('total'),
                    'masuk' => (int) $pay->filter(fn ($x) => $x->paid_at->isSameDay($d))->sum('amount') + (int) $bookingCash,
                ];
            });
            $all = Invoice::financial()->with('booking')->withSum('payments', 'amount')->get();
            $data += [
                'days' => $days,
                'stats' => [
                    'omset8' => $days->sum('omset'), 'masuk8' => $days->sum('masuk'), 'count8' => $inv->count(),
                    'omsetTotal' => $all->sum('total'), 'piutang' => $all->sum('balance'),
                ],
                'recent' => Invoice::financial()->with('booking')->withSum('payments', 'amount')->latest('invoice_date')->latest('id')->take(8)->get(),
                'upcoming' => Invoice::financial()->with(['team.user', 'booking'])->withSum('payments', 'amount')->whereDate('event_date', '>=', today())->orderBy('event_date')->take(6)->get(),
            ];
        }
        if ($u->isEditor()) {
            $data['editorPending'] = EditorTask::with('invoice')->whereHas('invoice.team', fn ($q) => $q->where('user_id', $u->id))
                ->where(fn ($q) => $q->where('photo_status', '!=', 'selesai')->orWhere('video_status', '!=', 'selesai'))->get();
        }
        return view('dashboard', $data);
    }
}
