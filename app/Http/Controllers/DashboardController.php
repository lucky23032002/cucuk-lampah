<?php
namespace App\Http\Controllers;

use App\Models\{EditorTask, Invoice, InvoiceTeam, Payment};
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(Request $r)
    {
        $u = auth()->user();
        $data = ['mine' => InvoiceTeam::with('invoice')->where('user_id', $u->id)
            ->whereHas('invoice', fn ($q) => $q->whereDate('event_date', '>=', today()))->get()->sortBy('invoice.event_date')];

        if ($u->canAccess('invoice')) {
            $monthInput = trim((string) $r->input('month', now()->format('Y-m')));
            try {
                if (!preg_match('/^\d{4}-\d{2}$/', $monthInput)) {
                    throw new \InvalidArgumentException('Invalid month');
                }
                $monthStart = Carbon::createFromFormat('Y-m', $monthInput)->startOfMonth();
            } catch (\Throwable $e) {
                $monthStart = now()->startOfMonth();
            }
            $month = $monthStart->format('Y-m');
            $monthEnd = $monthStart->copy()->endOfMonth();

            // Hanya invoice yang sudah DP/lunas, memiliki pembayaran, atau invoice manual yang masuk perhitungan dashboard.
            $monthInvoices = Invoice::financial()
                ->with('booking')
                ->withCount('payments')
                ->withSum('payments', 'amount')
                ->whereBetween('invoice_date', [$monthStart, $monthEnd])
                ->get();

            $monthPayments = Payment::whereBetween('paid_at', [$monthStart, $monthEnd])->get();

            $monthTeamPayouts = InvoiceTeam::whereNotNull('paid_at')
                ->whereBetween('paid_at', [$monthStart, $monthEnd])
                ->get();
            $penariPayouts = $monthTeamPayouts->where('role', 'penari');
            $kontenPayouts = $monthTeamPayouts->where('role', '!=', 'penari');

            $monthPartnerPayouts = Invoice::whereNotNull('partner_id')
                ->whereNotNull('partner_fee_paid_at')
                ->whereBetween('partner_fee_paid_at', [$monthStart, $monthEnd])
                ->get();

            $payoutPenari = (int) $penariPayouts->sum('fee');
            $payoutKonten = (int) $kontenPayouts->sum('fee');
            $payoutPartner = (int) $monthPartnerPayouts->sum('partner_fee');
            $payoutTotal = $payoutPenari + $payoutKonten + $payoutPartner;

            $daysInMonth = $monthStart->daysInMonth;
            $days = collect(range(1, $daysInMonth))->map(function ($dayNum) use ($monthStart, $monthInvoices, $monthPayments, $monthTeamPayouts, $monthPartnerPayouts) {
                $d = $monthStart->copy()->day($dayNum);
                $dayInvoices = $monthInvoices->filter(fn ($x) => $x->invoice_date?->isSameDay($d));
                $bookingCash = $dayInvoices
                    ->filter(fn ($x) => $x->payments_count === 0 && $x->booking && $x->booking->status !== 'ditolak' && in_array($x->booking->payment_choice, ['dp', 'lunas'], true))
                    ->sum(fn ($x) => (int) $x->booking->transfer_amount);

                $clientMasuk = (int) $monthPayments->filter(fn ($x) => $x->paid_at?->isSameDay($d))->sum('amount') + (int) $bookingCash;
                $dayTeamOut = (int) $monthTeamPayouts->filter(fn ($x) => $x->paid_at?->isSameDay($d))->sum('fee');
                $dayPartnerOut = (int) $monthPartnerPayouts->filter(fn ($x) => $x->partner_fee_paid_at?->isSameDay($d))->sum('partner_fee');
                $dayOut = $dayTeamOut + $dayPartnerOut;

                return [
                    'day' => (string) $dayNum,
                    'label' => $d->translatedFormat('d M'),
                    'omset' => (int) $dayInvoices->sum('total'),
                    'masuk_gross' => $clientMasuk,
                    'masuk' => max($clientMasuk - $dayOut, 0),
                    'masuk_net' => $clientMasuk - $dayOut,
                    'keluar' => $dayOut,
                ];
            });

            $omsetMonth = (int) $monthInvoices->sum('total');
            $masukGrossMonth = (int) $days->sum('masuk_gross');
            $masukNetMonth = $masukGrossMonth - $payoutTotal;
            $omsetTotalMonth = $omsetMonth - $payoutTotal;
            $piutangMonth = (int) $monthInvoices->sum('balance');
            $unpaidCount = $monthInvoices->filter(fn ($i) => $i->balance > 0)->count();

            $scheduledMonthJobs = Invoice::scheduled()
                ->whereNotNull('event_date')
                ->whereBetween('event_date', [$monthStart, $monthEnd])
                ->get();
            $totalJobsMonth = $scheduledMonthJobs->count();
            $jobsFinishedMonth = $scheduledMonthJobs->filter(fn ($i) => $i->is_event_finished)->count();
            $jobsUpcomingMonth = $totalJobsMonth - $jobsFinishedMonth;

            $scheduledAllJobs = Invoice::scheduled()
                ->whereNotNull('event_date')
                ->get();
            $totalJobsAll = $scheduledAllJobs->count();
            $jobsFinishedAll = $scheduledAllJobs->filter(fn ($i) => $i->is_event_finished)->count();
            $jobsUpcomingAll = $totalJobsAll - $jobsFinishedAll;

            $data += [
                'month' => $month,
                'monthStart' => $monthStart,
                'prevMonth' => $monthStart->copy()->subMonth()->format('Y-m'),
                'nextMonth' => $monthStart->copy()->addMonth()->format('Y-m'),
                'days' => $days,
                'stats' => [
                    'omsetMonth' => $omsetMonth,
                    'masukMonth' => $masukNetMonth,
                    'masukGrossMonth' => $masukGrossMonth,
                    'omsetTotal' => $omsetTotalMonth,
                    'labaBersih' => $omsetTotalMonth,
                    'piutang' => $piutangMonth,
                    'unpaidCount' => $unpaidCount,
                    'countMonth' => $monthInvoices->count(),
                    'totalJobs' => $totalJobsMonth,
                    'jobsFinished' => $jobsFinishedMonth,
                    'jobsUpcoming' => $jobsUpcomingMonth,
                    'totalJobsAll' => $totalJobsAll,
                    'jobsFinishedAll' => $jobsFinishedAll,
                    'jobsUpcomingAll' => $jobsUpcomingAll,
                    'payoutTotal' => $payoutTotal,
                    'payoutPenari' => $payoutPenari,
                    'payoutPenariCount' => $penariPayouts->count(),
                    'payoutKonten' => $payoutKonten,
                    'payoutKontenCount' => $kontenPayouts->count(),
                    'payoutPartner' => $payoutPartner,
                    'payoutPartnerCount' => $monthPartnerPayouts->count(),
                ],
                'recent' => Invoice::financial()
                    ->with('booking')
                    ->withSum('payments', 'amount')
                    ->whereBetween('invoice_date', [$monthStart, $monthEnd])
                    ->latest('invoice_date')
                    ->latest('id')
                    ->take(8)
                    ->get(),
                'upcoming' => Invoice::financial()
                    ->with(['team.user', 'booking'])
                    ->withSum('payments', 'amount')
                    ->whereBetween('event_date', [$monthStart, $monthEnd])
                    ->orderBy('event_date')
                    ->take(8)
                    ->get(),
            ];
        }
        if ($u->isEditor()) {
            $data['editorPending'] = EditorTask::with('invoice')
                ->whereHas('invoice.team', fn ($q) => $q->where('user_id', $u->id)->where('role', 'konten'))
                ->where(fn ($q) => $q->where('photo_status', '!=', 'selesai')->orWhere('video_status', '!=', 'selesai'))
                ->get();
            $data['availableEditorTasksCount'] = EditorTask::availableForClaim(null, $u)->count();
        }
        return view('dashboard', $data);
    }
}
