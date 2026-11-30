<?php
namespace App\Http\Controllers;

use App\Models\{Invoice, Partner};
use Illuminate\Http\Request;

class PartnerController extends Controller
{
    public function index()
    {
        $partners = Partner::withCount('invoices')->withSum('invoices', 'total')->withSum('invoices', 'partner_fee')->orderBy('name')->get();
        $unpaid = Invoice::whereNotNull('partner_id')->whereNull('partner_fee_paid_at')->sum('partner_fee');
        return view('partners.index', compact('partners', 'unpaid'));
    }
    public function create() { return view('partners.form', ['partner' => new Partner(['fee_type' => 'percent'])]); }
    public function store(Request $r) { Partner::create($this->data($r)); return redirect()->route('partners.index')->with('ok', 'Partner ditambahkan.'); }
    public function edit(Partner $partner) { return view('partners.form', compact('partner')); }
    public function update(Request $r, Partner $partner) { $partner->update($this->data($r)); return redirect()->route('partners.index')->with('ok', 'Partner diperbarui.'); }
    public function destroy(Partner $partner) { $partner->delete(); return redirect()->route('partners.index')->with('ok', 'Partner dihapus.'); }

    /** Laporan partner: invoice yang dibawa + komisi/fee */
    public function show(Request $r, Partner $partner)
    {
        $from = $r->input('from'); $to = $r->input('to');
        $invoices = $partner->invoices()->withSum('payments', 'amount')
            ->when($from, fn ($q) => $q->whereDate('invoice_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('invoice_date', '<=', $to))
            ->orderByDesc('invoice_date')->get();
        return view('partners.report', compact('partner', 'invoices', 'from', 'to'));
    }

    private function data(Request $r): array
    {
        return $r->validate([
            'name' => 'required|string|max:150', 'type' => 'required|string|max:50', 'contact_person' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:30', 'email' => 'nullable|email', 'address' => 'nullable|string',
            'fee_type' => 'required|in:percent,fixed', 'fee_value' => 'required|numeric|min:0', 'notes' => 'nullable|string',
        ]);
    }
}
