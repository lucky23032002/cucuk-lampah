<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use Illuminate\Console\Command;

class PruneActivityLogs extends Command
{
    protected $signature = 'activity:prune {--days=90 : Hapus log aktivitas yang lebih tua dari N hari}';

    protected $description = 'Hapus log aktivitas tim yang lebih tua dari 90 hari agar database tetap ringan';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $deleted = ActivityLog::pruneOlderThan($days);

        $this->info("Berhasil menghapus {$deleted} log aktivitas yang lebih tua dari {$days} hari.");

        return self::SUCCESS;
    }
}
