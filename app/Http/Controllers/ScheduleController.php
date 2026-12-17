<?php
namespace App\Http\Controllers;

use App\Models\{Invoice, VendorProfile, WaReminder};
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Pagination\{LengthAwarePaginator, Paginator};
use Illuminate\Support\Facades\Cache;

class ScheduleController extends Controller
{
    public function index(Request $r)
    {
        $u = auth()->user();
        $search = trim((string) $r->input('q', ''));
        $month = trim((string) $r->input('month', ''));
        $status = (string) $r->input('status', '');
        $period = (string) $r->input('period', '');
        $noTeam = $r->boolean('no_team');

        $baseItems = Invoice::scheduled()->with(['team.user', 'booking'])
            ->withSum('payments', 'amount')
            ->whereNotNull('event_date')
            ->when(preg_match('/^\d{4}-\d{2}$/', $month), fn ($q) => $q->whereYear('event_date', substr($month, 0, 4))->whereMonth('event_date', substr($month, 5, 2)))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('client_name', 'like', "%{$search}%")
                ->orWhere('event_location', 'like', "%{$search}%")
                ->orWhereHas('booking', fn ($b) => $b->where('tokoh_lakon', 'like', "%{$search}%"))
                ->orWhereHas('team.user', fn ($t) => $t->where('name', 'like', "%{$search}%"))
            ))
            ->orderBy('event_date')
            ->orderBy('event_time')
            ->get();

        $counts = [
            'all' => $baseItems->count(),
            'belum' => $baseItems->filter(fn ($i) => in_array($i->schedule_status, ['booking', 'belum'], true))->count(),
            'dp' => $baseItems->where('schedule_status', 'dp')->count(),
            'lunas' => $baseItems->where('schedule_status', 'lunas')->count(),
            'selesai_lunas' => $baseItems->where('schedule_status', 'selesai_lunas')->count(),
            'today' => $baseItems->filter(fn ($i) => $i->event_date?->isToday())->count(),
            'upcoming' => $baseItems->filter(fn ($i) => !$i->is_event_finished)->count(),
            'no_team' => $baseItems->filter(fn ($i) => $i->team->isEmpty())->count(),
        ];

        $commonFiltered = $baseItems
            ->when($period === 'today', fn ($c) => $c->filter(fn ($i) => $i->event_date?->isToday()))
            ->when($period === 'upcoming', fn ($c) => $c->filter(fn ($i) => !$i->is_event_finished))
            ->when($noTeam, fn ($c) => $c->filter(fn ($i) => $i->team->isEmpty()))
            ->values();

        $activeFiltered = $status === 'selesai_lunas'
            ? collect()
            : $commonFiltered
                ->reject(fn ($i) => $i->schedule_status === 'selesai_lunas')
                ->when($status !== '', fn ($c) => $c->filter(fn ($i) => $status === 'belum'
                    ? in_array($i->schedule_status, ['booking', 'belum'], true)
                    : $i->schedule_status === $status
                ))
                ->values();

        $completedFiltered = ($status === '' || $status === 'selesai_lunas')
            ? $commonFiltered
                ->where('schedule_status', 'selesai_lunas')
                ->sortByDesc(fn ($i) => ($i->event_date?->format('Y-m-d') ?? '0000-00-00') . ' ' . trim((string) ($i->event_time ?? '')))
                ->values()
            : collect();

        $perPage = 30;
        $page = Paginator::resolveCurrentPage('page');
        $items = new LengthAwarePaginator(
            $activeFiltered->forPage($page, $perPage)->values(),
            $activeFiltered->count(),
            $perPage,
            $page,
            ['path' => $r->url(), 'pageName' => 'page', 'query' => $r->query()]
        );

        $completedPerPage = 15;
        $completedPage = Paginator::resolveCurrentPage('completed_page');
        $completedItems = new LengthAwarePaginator(
            $completedFiltered->forPage($completedPage, $completedPerPage)->values(),
            $completedFiltered->count(),
            $completedPerPage,
            $completedPage,
            ['path' => $r->url(), 'pageName' => 'completed_page', 'query' => $r->query()]
        );

        if ($u->isAdmin() && !app()->runningUnitTests()) {
            WhatsAppService::runAutomaticFallbackIfDue();
        }

        $tomorrowDate = today()->addDay()->toDateString();
        $tomorrowCount = Invoice::scheduled()->whereDate('event_date', $tomorrowDate)->count();
        $tomorrowReminders = $u->isAdmin()
            ? WaReminder::with('invoice')->whereDate('target_date', $tomorrowDate)->latest('id')->get()
            : collect();
        $waGatewayConfigured = !empty(trim((string) (VendorProfile::first()?->wa_gateway_url ?: config('services.whatsapp.url', ''))));
        $autoReminderEnabled = WhatsAppService::isAutoReminderEnabled();
        $autoReminderTime = WhatsAppService::getAutoReminderTime();
        $lastAutoRunAt = Cache::get('wa_h1_last_run_at');

        return view('schedules.index', compact(
            'items',
            'completedItems',
            'counts',
            'search',
            'month',
            'status',
            'period',
            'noTeam',
            'tomorrowCount',
            'tomorrowReminders',
            'tomorrowDate',
            'waGatewayConfigured',
            'autoReminderEnabled',
            'autoReminderTime',
            'lastAutoRunAt'
        ));
    }

    public function show(Invoice $invoice)
    {
        abort_unless(auth()->user()->canAccess('schedule'), 403);
        abort_unless(Invoice::scheduled()->whereKey($invoice->id)->exists(), 404);

        $invoice->load(['team.user', 'booking.package', 'package', 'partner', 'editorTask', 'payments']);

        return view('schedules.show', compact('invoice'));
    }

    public function updateReminderTime(Request $r)
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $d = $r->validate([
            'reminder_time' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
        ]);

        WhatsAppService::setAutoReminderTime($d['reminder_time']);

        if (WhatsAppService::isAutoReminderEnabled() && !app()->runningUnitTests()) {
            WhatsAppService::runAutomaticFallbackIfDue();
        }

        return back()->with('ok', 'Jam pengiriman pengingat H-1 diatur ke pukul ' . $d['reminder_time'] . ' WIB.');
    }

    public function toggleReminders()
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $enable = !WhatsAppService::isAutoReminderEnabled();
        WhatsAppService::setAutoReminderEnabled($enable);

        if ($enable && !app()->runningUnitTests()) {
            WhatsAppService::runAutomaticFallbackIfDue();
        }

        return back()->with('ok', $enable
            ? 'Pengingat WhatsApp otomatis H-1 dijalankan kembali.'
            : 'Pengingat WhatsApp otomatis H-1 dihentikan sementara.');
    }

    public function sendReminders(WhatsAppService $wa)
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $counts = $wa->dispatchTomorrowReminders();

        return back()->with('ok', sprintf(
            'Pengingat H-1 diproses: %d terkirim via gateway, %d siap kirim manual via WA, %d gagal.',
            $counts['sent'],
            $counts['manual'],
            $counts['failed']
        ));
    }
}
