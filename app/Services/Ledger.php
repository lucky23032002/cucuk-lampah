<?php
namespace App\Services;

use App\Models\Account;
use App\Models\JournalEntry;
use Illuminate\Support\Facades\DB;

class Ledger
{
    /**
     * @param array $lines  [[akun(kode string | id int), debit, kredit], ...]
     */
    public static function post(string $date, string $desc, array $lines, string $source = 'manual', ?int $sourceId = null): JournalEntry
    {
        $d = array_sum(array_column($lines, 1));
        $c = array_sum(array_column($lines, 2));
        if ($d !== $c) throw new \RuntimeException('Jurnal tidak seimbang.');

        return DB::transaction(function () use ($date, $desc, $lines, $source, $sourceId) {
            $n = JournalEntry::count() + 1;
            $e = JournalEntry::create([
                'date' => $date, 'description' => $desc, 'source_type' => $source, 'source_id' => $sourceId,
                'ref' => 'JU-' . date('Ym', strtotime($date)) . '-' . str_pad($n, 5, '0', STR_PAD_LEFT),
                'created_by' => auth()->id(),
            ]);
            foreach ($lines as [$acc, $dr, $cr]) {
                $e->lines()->create(['account_id' => is_int($acc) ? $acc : Account::idOf($acc), 'debit' => $dr, 'credit' => $cr]);
            }
            return $e;
        });
    }

    public static function forget(?int $entryId): void
    {
        if ($entryId) JournalEntry::whereKey($entryId)->delete();
    }
}
