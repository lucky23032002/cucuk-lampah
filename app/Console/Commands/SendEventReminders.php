<?php

namespace App\Console\Commands;

use App\Services\WhatsAppService;
use Illuminate\Console\Command;

class SendEventReminders extends Command
{
    protected $signature = 'reminders:send-h1 {--date= : Tanggal acara (YYYY-MM-DD), default besok}';

    protected $description = 'Kirim pengingat WhatsApp otomatis H-1 acara pukul 18:00 WIB ke penari terjadwal dan admin';

    public function handle(WhatsAppService $wa): int
    {
        if (!WhatsAppService::isAutoReminderEnabled()) {
            $this->info('Pengingat WhatsApp otomatis H-1 sedang dihentikan sementara.');
            return self::SUCCESS;
        }

        $counts = $wa->dispatchTomorrowReminders($this->option('date'));

        $this->info(sprintf(
            'Pengingat H-1 diproses: %d terkirim otomatis, %d siap kirim manual (wa.me), %d gagal, %d dilewati.',
            $counts['sent'],
            $counts['manual'],
            $counts['failed'],
            $counts['skipped']
        ));

        return self::SUCCESS;
    }
}
