<?php
namespace App\Http\Controllers;

use App\Models\{EditorTask, Invoice, InvoiceTeam, JournalEntry, Package, Partner, User};
use App\Services\Ledger;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class InvoiceController extends Controller
{
    public function index(Request $r)
    {
        $u = auth()->user();
        $invoices = Invoice::financial()->withSum('payments', 'amount')->with(['partner', 'booking'])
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
        return redirect()->route('invoices.show', $inv)->with('ok', 'Invoice dibuat. Silakan catat DP bila sudah ada.');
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

    public function payTeam(Request $r, Invoice $invoice, InvoiceTeam $member)
    {
        abort_unless($member->invoice_id === $invoice->id, 404);
        $member->loadMissing('user');
        if ($member->user->hasRole('konten')) {
            $task = $invoice->editorTask;
            abort_unless($task && ($task->foto_file || $task->video_file || $task->link_foto || $task->link_video), 422,
                'Honor tim konten baru dapat dibayarkan setelah hasil konten diunggah.');
        }
        if ($member->paid_at) {
            Ledger::forget($member->journal_entry_id);
            $member->update(['paid_at' => null, 'journal_entry_id' => null]);
            return back()->with('ok', 'Pembayaran honor dibatalkan.');
        }
        if ($member->fee <= 0) return back()->withErrors('Honor masih Rp 0. Isi honor lewat Edit Invoice.');
        $fee = (int) $member->fee;
        $e = Ledger::post(today()->toDateString(), "Honor {$member->role_label} {$member->user->name} - {$invoice->number}",
            [['5101', $fee, 0], [$r->input('method') === 'transfer' ? '1102' : '1101', 0, $fee]], 'team_fee', $member->id);
        $member->update(['paid_at' => today(), 'journal_entry_id' => $e->id]);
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
        $items = old('items', $invoice->exists ? $invoice->items->map(fn ($i) => Arr::only($i->toArray(), ['description', 'qty', 'price']))->all() : []);
        $team = old('team', $invoice->exists ? $invoice->team->map(fn ($m) => ['user_id' => (string) $m->user_id, 'fee' => $m->fee])->all() : []);
        $init = [
            'items' => array_values($items), 'team' => array_values($team),
            'discount' => old('discount', $invoice->discount ?? 0),
            'package_id' => (string) old('package_id', $invoice->package_id),
            'packages' => Package::orderBy('category')->orderBy('name')->get(['id', 'name', 'category', 'price']),
        ];
        return view('invoices.form', [
            'invoice' => $invoice, 'init' => $init,
            'packages' => Package::orderBy('category')->orderBy('name')->get(),
            'partners' => Partner::orderBy('name')->get(),
            'staff' => User::where('is_active', true)->orderBy('role')->orderBy('name')->get(),
        ]);
    }

    private function save(Request $r, ?Invoice $invoice = null): Invoice
    {
        $d = $r->validate([
            'invoice_date' => 'required|date', 'due_date' => 'nullable|date',
            'client_name' => 'required|string|max:255', 'client_phone' => 'nullable|string|max:30', 'client_address' => 'nullable|string',
            'event_type' => 'nullable|string|max:100', 'event_date' => 'nullable|date', 'event_time' => 'nullable|string|max:50', 'event_location' => 'nullable|string|max:255',
            'package_id' => 'nullable|exists:packages,id', 'partner_id' => 'nullable|exists:partners,id',
            'discount' => 'nullable|integer|min:0', 'partner_fee' => 'nullable|integer|min:0', 'notes' => 'nullable|string', 'mou_clauses' => 'nullable|string',
            'items' => 'required|array|min:1', 'items.*.description' => 'required|string|max:255',
            'items.*.qty' => 'required|integer|min:1', 'items.*.price' => 'required|integer|min:0',
            'team' => 'nullable|array', 'team.*.user_id' => 'required|exists:users,id', 'team.*.fee' => 'nullable|integer|min:0',
        ], [], ['items.*.description' => 'nama item', 'items.*.qty' => 'qty', 'items.*.price' => 'harga', 'team.*.user_id' => 'anggota tim']);

        $subtotal = (int) collect($d['items'])->sum(fn ($i) => $i['qty'] * $i['price']);
        $discount = min((int) ($d['discount'] ?? 0), $subtotal);
        $total = $subtotal - $discount;
        $partner = !empty($d['partner_id']) ? Partner::find($d['partner_id']) : null;

        $attrs = array_merge(Arr::except($d, ['items', 'team']), [
            'subtotal' => $subtotal, 'discount' => $discount, 'total' => $total,
            'partner_fee' => $partner ? ($d['partner_fee'] ?? $partner->calcFee($total)) : 0,
            'mou_clauses' => $d['mou_clauses'] ?: Invoice::defaultMou(),
        ]);
        if ($invoice?->partner_fee_paid_at) unset($attrs['partner_fee'], $attrs['partner_id']); // fee sudah dibayar, kunci

        DB::transaction(function () use ($d, $attrs, &$invoice) {
            if ($invoice) {
                $invoice->update($attrs);
                $invoice->items()->delete();
            } else {
                $invoice = Invoice::create($attrs + ['number' => Invoice::nextNumber(), 'created_by' => auth()->id()]);
                EditorTask::create(['invoice_id' => $invoice->id]);
            }
            foreach ($d['items'] as $i) $invoice->items()->create(Arr::only($i, ['description', 'qty', 'price']));

            $locked = $invoice->team()->whereNotNull('paid_at')->pluck('user_id')->all();
            $invoice->team()->whereNull('paid_at')->delete();
            $users = User::whereIn('id', collect($d['team'] ?? [])->pluck('user_id'))->get()->keyBy('id');
            $seen = $locked;
            foreach ($d['team'] ?? [] as $m) {
                if (in_array($m['user_id'], $seen) || !isset($users[$m['user_id']])) continue;
                $seen[] = $m['user_id'];
                $invoice->team()->create(['user_id' => $m['user_id'], 'role' => $users[$m['user_id']]->role, 'fee' => (int) ($m['fee'] ?? 0)]);
            }
        });
        return $invoice;
    }
}
