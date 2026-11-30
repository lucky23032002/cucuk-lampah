<?php
namespace App\Http\Controllers;

use App\Models\{Invoice, WaReminder};
use App\Services\WhatsAppService;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function index(Request $r)
    {
        $u = auth()->user();
        $items = Invoice::financial()->with(['team.user', 'booking'])
            ->whereNotNull('event_date')
            ->when(!$u->isAdmin(), fn ($q) => $q->whereHas('team', fn ($t) => $t->where('user_id', $u->id)))
            ->when($r->month, fn ($q, $m) => $q->whereYear('event_date', substr($m, 0, 4))->whereMonth('event_date', substr($m, 5, 2)))
            ->orderBy('event_date')->paginate(30)->withQueryString();

        $tomorrowDate = today()->addDay()->toDateString();
        $tomorrowCount = $u->isAdmin()
            ? Invoice::financial()->whereDate('event_date', $tomorrowDate)->count()
            : 0;
        $tomorrowReminders = $u->isAdmin()
            ? WaReminder::with('invoice')->whereDate('target_date', $tomorrowDate)->latest('id')->get()
            : collect();

        return view('schedules.index', compact('items', 'tomorrowCount', 'tomorrowReminders', 'tomorrowDate'));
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
