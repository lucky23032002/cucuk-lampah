<?php

namespace App\Services;

use App\Models\{Invoice, User, VendorProfile, WaReminder};
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\{Cache, Http};

class WhatsAppService
{
    public function send(string $phone, string $message): array
    {
        $normalized = Invoice::waNumber($phone);
        if ($normalized === '') {
            return ['status' => 'failed', 'response' => 'Nomor WhatsApp tidak valid atau kosong.'];
        }

        $vendor = VendorProfile::first();
        $url = trim((string) ($vendor?->wa_gateway_url ?: config('services.whatsapp.url', '')));
        $token = trim((string) ($vendor?->wa_gateway_token ?: config('services.whatsapp.token', '')));

        if ($url === '') {
            return [
                'status' => 'manual',
                'response' => 'Gateway WhatsApp belum diatur di Settings; siap dikirim manual via tautan wa.me.',
            ];
        }

        try {
            $request = Http::timeout(10);
            if ($token !== '') {
                $request = $request->withHeaders(['Authorization' => $token]);
            }
            $response = $request->post($url, [
                'target' => $normalized,
                'message' => $message,
            ]);

            return [
                'status' => $response->successful() ? 'sent' : 'failed',
                'response' => substr($response->status() . ' ' . $response->body(), 0, 500),
            ];
        } catch (\Throwable $e) {
            return ['status' => 'failed', 'response' => substr($e->getMessage(), 0, 500)];
        }
    }

    public function dispatchTomorrowReminders(?string $targetDate = null): array
    {
        $date = $targetDate ? Carbon::parse($targetDate)->startOfDay() : today()->addDay();
        $vendor = VendorProfile::first();
        $vendorName = $vendor?->name ?? 'Cucuk Lampah';

        $invoices = Invoice::scheduled()
            ->with(['team.user', 'booking'])
            ->whereDate('event_date', $date->toDateString())
            ->orderBy('event_time')
            ->get();

        $adminRecipients = collect();
        if (!empty($vendor?->whatsapp)) {
            $adminRecipients->push(['user_id' => null, 'name' => 'Admin ' . $vendorName, 'phone' => $vendor->whatsapp]);
        }
        User::where('is_active', true)
            ->whereIn('role', ['owner', 'admin'])
            ->whereNotNull('phone')
            ->get()
            ->each(fn ($u) => $adminRecipients->push(['user_id' => $u->id, 'name' => $u->name, 'phone' => $u->phone]));

        $adminRecipients = $adminRecipients
            ->filter(fn ($a) => Invoice::waNumber($a['phone']) !== '')
            ->unique(fn ($a) => Invoice::waNumber($a['phone']))
            ->values();

        $counts = ['sent' => 0, 'manual' => 0, 'failed' => 0, 'skipped' => 0];

        foreach ($invoices as $invoice) {
            $eventTitle = $invoice->booking?->tokoh_lakon ?: $invoice->event_type_label;
            $dateStr = $invoice->event_date->translatedFormat('l, d F Y');
            $timeStr = $invoice->event_time ?: 'Menyesuaikan rundown';
            $locationStr = $invoice->event_location ?: '-';

            $dancers = $invoice->team->filter(
                fn ($m) => $m->user && ($m->role === 'penari' || $m->user->hasRole('penari'))
            );

            foreach ($dancers as $member) {
                $dancer = $member->user;
                app(WebPushService::class)->notifyTomorrowDancerReminder($invoice, $dancer, $date->toDateString());
                $phone = Invoice::waNumber($dancer->phone);
                if ($phone === '') {
                    $counts['skipped']++;
                    continue;
                }

                $alreadySent = WaReminder::where('invoice_id', $invoice->id)
                    ->where('user_id', $dancer->id)
                    ->where('recipient_type', 'penari')
                    ->whereDate('target_date', $date->toDateString())
                    ->where('status', 'sent')
                    ->exists();
                if ($alreadySent) {
                    $counts['skipped']++;
                    continue;
                }

                $msg = "Halo Kak {$dancer->name}, pengingat jadwal H-1 {$vendorName}.\n"
                    . "Besok Anda bertugas untuk acara:\n"
                    . "• Client: {$invoice->client_name}\n"
                    . "• Pertunjukan: {$eventTitle}\n"
                    . "• Tanggal: {$dateStr}\n"
                    . "• Jam: {$timeStr}\n"
                    . "• Lokasi: {$locationStr}\n\n"
                    . "Mohon bersiap dan konfirmasi ke admin bila ada kendala. Terima kasih.";

                $result = $this->send($dancer->phone, $msg);
                WaReminder::updateOrCreate(
                    [
                        'invoice_id' => $invoice->id,
                        'user_id' => $dancer->id,
                        'recipient_type' => 'penari',
                        'target_date' => $date->toDateString(),
                    ],
                    [
                        'recipient_name' => $dancer->name,
                        'phone' => $phone,
                        'message' => $msg,
                        'status' => $result['status'],
                        'response' => $result['response'],
                        'sent_at' => $result['status'] === 'sent' ? now() : null,
                    ]
                );
                $counts[$result['status']]++;
            }

            $dancerNames = $dancers->map(fn ($m) => $m->user->name)->join(', ') ?: 'Belum ada penari ditugaskan';

            foreach ($adminRecipients as $admin) {
                $phone = Invoice::waNumber($admin['phone']);
                $alreadySent = WaReminder::where('invoice_id', $invoice->id)
                    ->where('recipient_type', 'admin')
                    ->where('phone', $phone)
                    ->whereDate('target_date', $date->toDateString())
                    ->where('status', 'sent')
                    ->exists();
                if ($alreadySent) {
                    $counts['skipped']++;
                    continue;
                }

                $msg = "[Pengingat H-1 {$vendorName}] Besok ada jadwal pertunjukan:\n"
                    . "• Client: {$invoice->client_name} ({$invoice->number})\n"
                    . "• Pertunjukan: {$eventTitle}\n"
                    . "• Tanggal: {$dateStr}\n"
                    . "• Jam: {$timeStr}\n"
                    . "• Lokasi: {$locationStr}\n"
                    . "• Penari bertugas: {$dancerNames}\n"
                    . "• Status bayar: {$invoice->status_label}";

                $result = $this->send($admin['phone'], $msg);
                WaReminder::updateOrCreate(
                    [
                        'invoice_id' => $invoice->id,
                        'recipient_type' => 'admin',
                        'phone' => $phone,
                        'target_date' => $date->toDateString(),
                    ],
                    [
                        'user_id' => $admin['user_id'],
                        'recipient_name' => $admin['name'],
                        'message' => $msg,
                        'status' => $result['status'],
                        'response' => $result['response'],
                        'sent_at' => $result['status'] === 'sent' ? now() : null,
                    ]
                );
                $counts[$result['status']]++;
            }
        }

        if ($targetDate === null) {
            try {
                $now = now('Asia/Jakarta');
                Cache::put('wa_h1_last_run_' . $now->toDateString(), true, $now->copy()->endOfDay()->addDay());
                Cache::put('wa_h1_last_run_at', $now->toDateTimeString(), $now->copy()->addDays(7));
                Cache::put('wa_h1_last_run_counts', $counts, $now->copy()->addDays(7));
            } catch (\Throwable) {
            }
        }

        return $counts;
    }

    private static function autoPauseFlagPath(): string
    {
        return storage_path('app/private/wa_h1_auto_paused.flag');
    }

    private static function autoTimeFilePath(): string
    {
        return storage_path('app/private/wa_h1_reminder_time.txt');
    }

    public static function getAutoReminderTime(): string
    {
        $path = self::autoTimeFilePath();
        if (is_file($path)) {
            $val = trim((string) @file_get_contents($path));
            if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $val)) {
                return $val;
            }
        }

        return '18:00';
    }

    public static function setAutoReminderTime(string $time): void
    {
        $path = self::autoTimeFilePath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        file_put_contents($path, $time);

        try {
            Cache::forget('wa_h1_last_run_' . now('Asia/Jakarta')->toDateString());
        } catch (\Throwable) {
        }
    }

    public static function isAutoReminderEnabled(): bool
    {
        return !is_file(self::autoPauseFlagPath());
    }

    public static function setAutoReminderEnabled(bool $enabled): void
    {
        $path = self::autoPauseFlagPath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        if ($enabled) {
            if (is_file($path)) {
                @unlink($path);
            }
            return;
        }

        file_put_contents($path, now('Asia/Jakarta')->toDateTimeString());
    }

    public static function runAutomaticFallbackIfDue(): void
    {
        try {
            if (!self::isAutoReminderEnabled()) {
                return;
            }

            $now = now('Asia/Jakarta');
            if ($now->format('H:i') < self::getAutoReminderTime()) {
                return;
            }

            $todayKey = $now->toDateString();
            if (Cache::has('wa_h1_last_run_' . $todayKey)) {
                return;
            }

            $lock = Cache::lock('wa_h1_dispatch_lock_' . $todayKey, 60);
            if (!$lock->get()) {
                return;
            }

            try {
                if (!Cache::has('wa_h1_last_run_' . $todayKey)) {
                    app(self::class)->dispatchTomorrowReminders();
                }
            } finally {
                $lock->release();
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
