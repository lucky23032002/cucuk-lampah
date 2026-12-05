<?php
namespace App\Http\Controllers;

use App\Models\{ActivityLog, Invoice, InvoiceTeam, Payment};
use App\Services\Ledger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReceiptController extends Controller
{
    public function index(Request $r)
    {
        $u = auth()->user();
        $isManager = $u->isAdmin() || $u->canAccess('receipt');
        $search = trim((string) $r->input('q', ''));
        $tab = (string) $r->input('tab', 'all');
        $payStatus = (string) $r->input('status', 'all');
        if (!in_array($payStatus, ['all', 'unpaid', 'paid'], true)) {
            $payStatus = 'all';
        }

        $teamQuery = InvoiceTeam::with(['user', 'invoice.editorTask'])
            ->where(fn ($q) => $q
                ->whereNotNull('paid_at')
                ->orWhereHas('invoice', fn ($inv) => $inv->scheduled())
            )
            ->whereHas('invoice')
            ->when(!$isManager, fn ($q) => $q->where('user_id', $u->id));

        $teamReceipts = $teamQuery->latest('id')->get()->map(function (InvoiceTeam $m) {
            $category = $m->role === 'penari' ? 'penari' : 'kreator';
            $isPaid = $m->paid_at !== null;
            $task = $m->invoice?->editorTask;
            $needsContentUpload = !$isPaid
                && ($m->user?->hasRole('konten') ?? false)
                && !($task && ($task->foto_file || $task->video_file || $task->link_foto || $task->link_video));

            return (object) [
                'kind' => 'team',
                'category' => $category,
                'sort_id' => $m->id,
                'is_paid' => $isPaid,
                'receipt_number' => $isPaid ? $m->receipt_number : 'Belum terbit',
                'paid_at' => $m->paid_at,
                'recipient_name' => $m->user?->name ?? '-',
                'recipient_role' => $m->role_label,
                'phone' => $m->user?->phone,
                'invoice' => $m->invoice,
                'amount' => (int) $m->fee,
                'needs_content_upload' => $needsContentUpload,
                'invoice_url' => route('invoices.show', $m->invoice),
                'pay_url' => route('invoices.team.pay', [$m->invoice, $m]),
                'print_url' => $isPaid ? route('receipts.team.show', $m) : null,
                'wa_url' => $isPaid ? $m->wa_receipt_url : null,
                'delete_url' => $isPaid ? route('receipts.team.destroy', $m) : null,
            ];
        });

        $partnerReceipts = $isManager
            ? Invoice::with('partner')
                ->whereNotNull('partner_id')
                ->where(fn ($q) => $q
                    ->whereNotNull('partner_fee_paid_at')
                    ->orWhere(fn ($s) => $s->scheduled()->where('partner_fee', '>', 0))
                )
                ->latest('id')
                ->get()
                ->map(function (Invoice $inv) {
                    $isPaid = $inv->partner_fee_paid_at !== null;
                    return (object) [
                        'kind' => 'partner',
                        'category' => 'partner',
                        'sort_id' => $inv->id,
                        'is_paid' => $isPaid,
                        'receipt_number' => $isPaid ? $inv->partner_receipt_number : 'Belum terbit',
                        'paid_at' => $inv->partner_fee_paid_at,
                        'recipient_name' => $inv->partner?->name ?? '-',
                        'recipient_role' => 'Partner · ' . ($inv->partner?->type ?: 'Partner'),
                        'phone' => $inv->partner?->phone,
                        'invoice' => $inv,
                        'amount' => (int) $inv->partner_fee,
                        'needs_content_upload' => false,
                        'invoice_url' => route('invoices.show', $inv),
                        'pay_url' => route('invoices.partnerfee.pay', $inv),
                        'print_url' => $isPaid ? route('receipts.partner.show', $inv) : null,
                        'wa_url' => $isPaid ? $inv->wa_partner_receipt_url : null,
                        'delete_url' => $isPaid ? route('receipts.partner.destroy', $inv) : null,
                    ];
                })
            : collect();

        $allPayouts = $teamReceipts
            ->concat($partnerReceipts)
            ->when($search !== '', function ($c) use ($search) {
                $needle = mb_strtolower($search);
                return $c->filter(fn ($item) => str_contains(mb_strtolower($item->receipt_number), $needle)
                    || str_contains(mb_strtolower($item->recipient_name), $needle)
                    || str_contains(mb_strtolower($item->recipient_role), $needle)
                    || str_contains(mb_strtolower($item->invoice?->client_name ?? ''), $needle)
                    || str_contains(mb_strtolower($item->invoice?->number ?? ''), $needle)
                );
            })
            ->sortByDesc(fn ($item) => ($item->is_paid ? '0' : '1')
                . '-' . ($item->paid_at?->format('Y-m-d') ?? $item->invoice?->event_date?->format('Y-m-d') ?? '0000-00-00')
                . '-' . str_pad((string) $item->sort_id, 10, '0', STR_PAD_LEFT))
            ->values();

        $payoutCounts = [
            'all' => $allPayouts->count(),
            'penari' => $allPayouts->where('category', 'penari')->count(),
            'kreator' => $allPayouts->where('category', 'kreator')->count(),
            'partner' => $allPayouts->where('category', 'partner')->count(),
        ];

        $allowedTabs = $isManager ? ['penari', 'kreator', 'partner'] : ['penari', 'kreator'];
        if (!in_array($tab, $allowedTabs, true)) {
            $tab = 'all';
        }

        $byTab = $tab !== 'all'
            ? $allPayouts->where('category', $tab)->values()
            : $allPayouts;

        $statusCounts = [
            'all' => $byTab->count(),
            'unpaid' => $byTab->where('is_paid', false)->count(),
            'paid' => $byTab->where('is_paid', true)->count(),
        ];

        $payoutReceipts = match ($payStatus) {
            'unpaid' => $byTab->where('is_paid', false)->values(),
            'paid' => $byTab->where('is_paid', true)->values(),
            default => $byTab,
        };

        $unpaidTeamCount = $isManager ? InvoiceTeam::whereNull('paid_at')->whereHas('invoice', fn ($q) => $q->scheduled())->count() : 0;
        $unpaidPartnerCount = $isManager ? Invoice::scheduled()->whereNotNull('partner_id')->whereNull('partner_fee_paid_at')->where('partner_fee', '>', 0)->count() : 0;

        return view('receipts.index', compact(
            'payoutReceipts',
            'payoutCounts',
            'statusCounts',
            'search',
            'tab',
            'payStatus',
            'isManager',
            'unpaidTeamCount',
            'unpaidPartnerCount'
        ));
    }

    public function show(Payment $payment)
    {
        $u = auth()->user();
        $payment->load('invoice');
        abort_unless($u->isAdmin() || $u->canAccess('receipt'), 403);
        abort_unless($payment->invoice->status === 'lunas', 403, 'Kuitansi hanya tersedia apabila penyewa sudah lunas.');
        return view('receipts.print', ['payment' => $payment]);
    }

    public function showTeam(InvoiceTeam $member)
    {
        $u = auth()->user();
        $member->load(['user', 'invoice']);
        abort_unless($u->isAdmin() || $u->canAccess('receipt') || $member->user_id === $u->id, 403);
        abort_unless($member->paid_at !== null && $member->invoice !== null, 404, 'Honor tim belum dibayarkan.');

        if (!$u->isAdmin()) {
            ActivityLog::record($u, 'receipt.view', 'Membuka kuitansi honor acara "' . ($member->invoice->client_name ?? '#' . $member->invoice_id) . '"', 'receipts.team.show', null, $member);
        }

        return $this->renderTeamReceipt($member);
    }

    public function publicTeam(InvoiceTeam $member)
    {
        $member->load(['user', 'invoice']);
        abort_unless($member->paid_at !== null && $member->invoice !== null, 404);

        return $this->renderTeamReceipt($member, true);
    }

    public function showPartner(Invoice $invoice)
    {
        $u = auth()->user();
        abort_unless($u->isAdmin() || $u->canAccess('receipt'), 403);
        $invoice->load('partner');
        abort_unless($invoice->partner && $invoice->partner_fee_paid_at !== null, 404, 'Fee partner belum dibayarkan.');

        return $this->renderPartnerReceipt($invoice);
    }

    public function publicPartner(Invoice $invoice)
    {
        $invoice->load('partner');
        abort_unless($invoice->partner && $invoice->partner_fee_paid_at !== null, 404);

        return $this->renderPartnerReceipt($invoice, true);
    }

    public function destroyTeam(InvoiceTeam $member)
    {
        $u = auth()->user();
        abort_unless($u->isAdmin() || $u->canAccess('receipt'), 403);
        abort_unless($member->paid_at !== null, 404, 'Kuitansi honor tim tidak ditemukan.');

        DB::transaction(function () use ($member) {
            Ledger::forget($member->journal_entry_id);
            $member->update(['paid_at' => null, 'journal_entry_id' => null]);
        });

        return back()->with('ok', 'Kuitansi honor tim dihapus dan status pembayaran dikembalikan ke belum dibayar.');
    }

    public function destroyPartner(Invoice $invoice)
    {
        $u = auth()->user();
        abort_unless($u->isAdmin() || $u->canAccess('receipt'), 403);
        abort_unless($invoice->partner_id && $invoice->partner_fee_paid_at !== null, 404, 'Kuitansi fee partner tidak ditemukan.');

        DB::transaction(function () use ($invoice) {
            Ledger::forget($invoice->partner_fee_entry_id);
            $invoice->update(['partner_fee_paid_at' => null, 'partner_fee_entry_id' => null]);
        });

        return back()->with('ok', 'Kuitansi fee partner dihapus dan status pembayaran dikembalikan ke belum dibayar.');
    }

    private function renderTeamReceipt(InvoiceTeam $member, bool $isPublic = false)
    {
        $inv = $member->invoice;
        return view('receipts.team-print', [
            'receiptNumber' => $member->receipt_number,
            'paidAt' => $member->paid_at,
            'recipientName' => $member->user?->name ?? '-',
            'recipientRole' => $member->role_label,
            'recipientPhone' => $member->user?->phone,
            'amount' => (int) $member->fee,
            'purpose' => "Pembayaran honor {$member->role_label} untuk acara {$inv->event_type_label} ({$inv->client_name} · {$inv->number})",
            'invoice' => $inv,
            'waUrl' => $isPublic ? null : $member->wa_receipt_url,
            'isPublic' => $isPublic,
        ]);
    }

    private function renderPartnerReceipt(Invoice $invoice, bool $isPublic = false)
    {
        $partner = $invoice->partner;
        $partnerType = $partner->type ?: 'Partner';
        $contact = $partner->contact_person ? " (u.p. {$partner->contact_person})" : '';
        return view('receipts.team-print', [
            'receiptNumber' => $invoice->partner_receipt_number,
            'paidAt' => $invoice->partner_fee_paid_at,
            'recipientName' => $partner->name . $contact,
            'recipientRole' => "Partner · {$partnerType}",
            'recipientPhone' => $partner->phone,
            'amount' => (int) $invoice->partner_fee,
            'purpose' => "Pembayaran fee/komisi partner ({$partnerType}) untuk acara {$invoice->event_type_label} ({$invoice->client_name} · {$invoice->number})",
            'invoice' => $invoice,
            'waUrl' => $isPublic ? null : $invoice->wa_partner_receipt_url,
            'isPublic' => $isPublic,
        ]);
    }
}
