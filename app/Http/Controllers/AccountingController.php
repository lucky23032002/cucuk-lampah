<?php
namespace App\Http\Controllers;

use App\Models\{Account, Asset, JournalEntry, JournalLine};
use App\Services\Ledger;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AccountingController extends Controller
{
    const REPORTS = [
        'laba-rugi' => 'Laba Rugi', 'neraca' => 'Neraca', 'arus-kas' => 'Arus Kas', 'jurnal-umum' => 'Jurnal Umum',
        'buku-besar' => 'Buku Besar', 'neraca-saldo' => 'Neraca Saldo', 'daftar-aset' => 'Daftar Aset',
        'daftar-pendapatan' => 'Daftar Pendapatan', 'daftar-pengeluaran' => 'Daftar Pengeluaran',
    ];

    public function index(Request $r)
    {
        $entries = JournalEntry::with('lines.account')
            ->when($r->source, fn ($q, $s) => $q->where('source_type', $s))
            ->when($r->from, fn ($q, $d) => $q->whereDate('date', '>=', $d))
            ->when($r->to, fn ($q, $d) => $q->whereDate('date', '<=', $d))
            ->orderByDesc('date')->orderByDesc('id')->paginate(20)->withQueryString();
        return view('accounting.index', compact('entries'));
    }

    public function create()
    {
        $acc = Account::orderBy('code')->get();
        return view('accounting.create', [
            'cash' => $acc->where('is_cash', true), 'income' => $acc->where('type', 'income'),
            'expense' => $acc->where('type', 'expense'), 'assets' => $acc->where('type', 'asset')->where('is_cash', false),
        ]);
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'type' => 'required|in:pemasukan,pengeluaran,aset,modal,prive', 'date' => 'required|date',
            'description' => 'required|string|max:255', 'amount' => 'required|integer|min:1',
            'cash_account_id' => 'required|exists:accounts,id',
            'account_id' => [Rule::requiredIf(in_array($r->type, ['pemasukan', 'pengeluaran', 'aset'])), 'nullable', 'exists:accounts,id'],
            'asset_name' => 'nullable|string|max:255', 'life' => 'nullable|integer|min:1|max:600',
        ]);
        $a = (int) $d['amount'];
        $cash = (int) $d['cash_account_id'];
        $acc = (int) ($d['account_id'] ?? 0);
        $lines = match ($d['type']) {
            'pemasukan' => [[$cash, $a, 0], [$acc, 0, $a]],
            'pengeluaran', 'aset' => [[$acc, $a, 0], [$cash, 0, $a]],
            'modal' => [[$cash, $a, 0], ['3101', 0, $a]],
            'prive' => [['3102', $a, 0], [$cash, 0, $a]],
        };
        DB::transaction(function () use ($d, $lines, $a, $acc) {
            $e = Ledger::post($d['date'], $d['description'], $lines, 'manual');
            if ($d['type'] === 'aset') {
                Asset::create([
                    'name' => $d['asset_name'] ?: $d['description'], 'account_id' => $acc, 'purchase_date' => $d['date'],
                    'cost' => $a, 'useful_life_months' => $d['life'] ?? 36, 'journal_entry_id' => $e->id,
                ]);
            }
        });
        return redirect()->route('accounting.index')->with('ok', 'Transaksi dijurnal.');
    }

    public function destroy(JournalEntry $entry)
    {
        if ($entry->source_type !== 'manual') {
            return back()->withErrors('Jurnal otomatis dihapus/dibatalkan dari menu asalnya (pembayaran / honor / fee partner).');
        }
        DB::transaction(function () use ($entry) {
            Asset::where('journal_entry_id', $entry->id)->delete();
            $entry->delete();
        });
        return back()->with('ok', 'Transaksi dihapus.');
    }

    public function accounts()
    {
        return view('accounting.accounts', ['accounts' => Account::orderBy('code')->get()]);
    }

    public function storeAccount(Request $r)
    {
        $d = $r->validate(['code' => 'required|string|max:10|unique:accounts,code', 'name' => 'required|string|max:100',
            'type' => 'required|in:' . implode(',', array_keys(Account::TYPES))]);
        Account::create($d + ['is_cash' => false]);
        return back()->with('ok', 'Akun ditambahkan.');
    }

    // ------------------------------------------------------------------ LAPORAN

    public function report(Request $r, string $type)
    {
        abort_unless(isset(self::REPORTS[$type]), 404);
        $from = $r->input('from', now()->startOfMonth()->toDateString());
        $to = $r->input('to', now()->toDateString());
        $data = match ($type) {
            'laba-rugi' => $this->labaRugi($from, $to),
            'neraca' => $this->neraca($to),
            'arus-kas' => $this->arusKas($from, $to),
            'jurnal-umum' => ['entries' => JournalEntry::with('lines.account')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->orderBy('date')->orderBy('id')->get()],
            'buku-besar' => $this->bukuBesar($from, $to, $r->input('account_id')),
            'neraca-saldo' => $this->neracaSaldo($to),
            'daftar-aset' => ['assets' => Asset::with('account')->orderBy('purchase_date')->get()],
            'daftar-pendapatan' => $this->daftar('income', $from, $to),
            'daftar-pengeluaran' => $this->daftar('expense', $from, $to),
        };
        return view('accounting.report', $data + [
            'type' => $type, 'title' => self::REPORTS[$type], 'from' => $from, 'to' => $to,
            'accountOptions' => Account::orderBy('code')->get(),
        ]);
    }

    private function sums(?string $from, string $to)
    {
        return JournalLine::query()
            ->join('journal_entries as e', 'e.id', '=', 'journal_lines.journal_entry_id')
            ->when($from, fn ($q) => $q->whereDate('e.date', '>=', $from))
            ->whereDate('e.date', '<=', $to)
            ->groupBy('journal_lines.account_id')
            ->selectRaw('journal_lines.account_id as aid, SUM(journal_lines.debit) as d, SUM(journal_lines.credit) as c')
            ->get()->keyBy('aid');
    }

    private function bal(Account $a, $row): int
    {
        $d = (int) ($row->d ?? 0); $c = (int) ($row->c ?? 0);
        return in_array($a->type, ['asset', 'expense']) ? $d - $c : $c - $d;
    }

    private function rows(string $type, $sums, bool $skipZero = true)
    {
        return Account::where('type', $type)->orderBy('code')->get()
            ->map(fn ($a) => ['account' => $a, 'amount' => $this->bal($a, $sums[$a->id] ?? null)])
            ->filter(fn ($x) => !$skipZero || $x['amount'] != 0)->values();
    }

    private function labaRugi(string $from, string $to): array
    {
        $s = $this->sums($from, $to);
        $income = $this->rows('income', $s); $expense = $this->rows('expense', $s);
        return ['income' => $income, 'expense' => $expense, 'totalIncome' => $income->sum('amount'),
            'totalExpense' => $expense->sum('amount'), 'net' => $income->sum('amount') - $expense->sum('amount')];
    }

    private function neraca(string $to): array
    {
        $s = $this->sums(null, $to);
        $net = $this->rows('income', $s)->sum('amount') - $this->rows('expense', $s)->sum('amount');
        $assets = $this->rows('asset', $s); $liab = $this->rows('liability', $s); $equity = $this->rows('equity', $s);
        return ['assets' => $assets, 'liab' => $liab, 'equity' => $equity, 'net' => $net,
            'totalAssets' => $assets->sum('amount'), 'totalLiab' => $liab->sum('amount'),
            'totalEquity' => $equity->sum('amount') + $net];
    }

    private function neracaSaldo(string $to): array
    {
        $s = $this->sums(null, $to);
        $rows = Account::orderBy('code')->get()->map(function ($a) use ($s) {
            $n = (int) ($s[$a->id]->d ?? 0) - (int) ($s[$a->id]->c ?? 0);
            return ['account' => $a, 'debit' => max($n, 0), 'credit' => max(-$n, 0)];
        })->filter(fn ($x) => $x['debit'] || $x['credit'])->values();
        return ['rows' => $rows, 'totalD' => $rows->sum('debit'), 'totalC' => $rows->sum('credit')];
    }

    private function arusKas(string $from, string $to): array
    {
        $cashIds = Account::where('is_cash', true)->pluck('id')->all();
        $open = JournalLine::whereIn('account_id', $cashIds)
            ->whereHas('entry', fn ($q) => $q->whereDate('date', '<', $from))
            ->get()->sum(fn ($l) => $l->debit - $l->credit);

        $entries = JournalEntry::with('lines.account')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)
            ->whereHas('lines', fn ($q) => $q->whereIn('account_id', $cashIds))->orderBy('date')->orderBy('id')->get();

        $sections = ['operasi' => [], 'investasi' => [], 'pendanaan' => []];
        foreach ($entries as $e) {
            $cashNet = $e->lines->whereIn('account_id', $cashIds)->sum(fn ($l) => $l->debit - $l->credit);
            if ($cashNet == 0) continue;
            $counter = $e->lines->first(fn ($l) => !in_array($l->account_id, $cashIds))?->account;
            $sec = match ($counter?->type) { 'asset' => 'investasi', 'equity', 'liability' => 'pendanaan', default => 'operasi' };
            $sections[$sec][] = ['date' => $e->date, 'description' => $e->description, 'amount' => $cashNet];
        }
        $tot = collect($sections)->map(fn ($rows) => collect($rows)->sum('amount'));
        return ['sections' => $sections, 'tot' => $tot, 'open' => $open, 'close' => $open + $tot->sum()];
    }

    private function bukuBesar(string $from, string $to, $accountId): array
    {
        $open = $this->sums(null, Carbon::parse($from)->subDay()->toDateString());
        $lines = JournalLine::with('entry')->whereHas('entry', fn ($q) => $q->whereDate('date', '>=', $from)->whereDate('date', '<=', $to))
            ->when($accountId, fn ($q, $a) => $q->where('account_id', $a))->get()
            ->sortBy([['entry.date', 'asc'], ['id', 'asc']])->groupBy('account_id');

        $ledgers = [];
        foreach (Account::orderBy('code')->when($accountId, fn ($q, $a) => $q->where('id', $a))->get() as $a) {
            $opening = $this->bal($a, $open[$a->id] ?? null);
            $ls = $lines[$a->id] ?? collect();
            if ($ls->isEmpty() && $opening == 0) continue;
            $run = $opening; $rows = [];
            foreach ($ls as $l) {
                $run += in_array($a->type, ['asset', 'expense']) ? $l->debit - $l->credit : $l->credit - $l->debit;
                $rows[] = ['date' => $l->entry->date, 'description' => $l->entry->description, 'debit' => $l->debit, 'credit' => $l->credit, 'balance' => $run];
            }
            $ledgers[] = ['account' => $a, 'opening' => $opening, 'rows' => $rows, 'closing' => $run];
        }
        return ['ledgers' => $ledgers, 'accountId' => $accountId];
    }

    private function daftar(string $type, string $from, string $to): array
    {
        $lines = JournalLine::with(['entry', 'account'])
            ->whereHas('account', fn ($q) => $q->where('type', $type))
            ->whereHas('entry', fn ($q) => $q->whereDate('date', '>=', $from)->whereDate('date', '<=', $to))
            ->get()->sortBy([['entry.date', 'asc'], ['id', 'asc']])->values();
        $rows = $lines->map(fn ($l) => [
            'date' => $l->entry->date, 'description' => $l->entry->description, 'account' => $l->account->name,
            'amount' => $type === 'income' ? $l->credit - $l->debit : $l->debit - $l->credit,
        ]);
        return ['rows' => $rows, 'total' => $rows->sum('amount'), 'byAccount' => $rows->groupBy('account')->map->sum('amount')];
    }
}
