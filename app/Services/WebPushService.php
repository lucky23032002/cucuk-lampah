<?php

namespace App\Services;

use App\Models\{Booking, BookingSettlement, Invoice, InvoiceTeam, PushLog, PushSubscription, User, VendorProfile};
use Illuminate\Support\Facades\{Cache, Http, Log, Schema};

class WebPushService
{
    public function getPublicKey(): string
    {
        $keys = $this->resolveVapidKeys();
        return $keys['public'] ?? '';
    }

    public function sendToUserIds(array $userIds, string $title, string $body, string $url = '/dashboard', ?string $tag = null): array
    {
        $summary = ['targeted' => 0, 'sent' => 0, 'failed' => 0, 'removed' => 0, 'last_error' => null];
        $ids = collect($userIds)->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();

        if (empty($ids) || !Schema::hasTable('push_subscriptions')) {
            return $summary;
        }

        $subs = PushSubscription::whereIn('user_id', $ids)->get();
        $summary['targeted'] = $subs->count();
        if ($subs->isEmpty()) {
            return $summary;
        }

        $keys = $this->resolveVapidKeys();
        if (empty($keys['public']) || empty($keys['privatePem'])) {
            $summary['failed'] = $subs->count();
            $summary['last_error'] = 'Kunci VAPID server belum tersedia / OpenSSL EC gagal.';
            return $summary;
        }

        $payload = json_encode([
            'title' => $title,
            'body' => $body,
            'url' => $url,
            'tag' => $tag ?: ('cucuk-' . substr(md5($title . $url), 0, 10)),
        ], JSON_UNESCAPED_UNICODE);

        $subject = $this->vapidSubject();

        foreach ($subs as $sub) {
            $res = $this->dispatchSingle($sub, $payload, $keys['public'], $keys['privatePem'], $subject);
            if ($res['status'] === 'sent') {
                $summary['sent']++;
            } elseif ($res['status'] === 'removed') {
                $summary['removed']++;
                if (!empty($res['error'])) {
                    $summary['last_error'] = $res['error'];
                }
            } else {
                $summary['failed']++;
                if (!empty($res['error'])) {
                    $summary['last_error'] = $res['error'];
                }
            }
        }

        return $summary;
    }

    public function sendAnnouncement(User $sender, string $targetGroup, string $title, string $body, string $url = '/dashboard', array $selectedUserIds = []): array
    {
        $userIds = match ($targetGroup) {
            'penari' => User::where('is_active', true)
                ->withRole('penari')
                ->get()
                ->reject(fn (User $u) => $u->isAdmin())
                ->pluck('id')
                ->all(),
            'konten' => User::where('is_active', true)
                ->get()
                ->filter(fn (User $u) => !$u->isAdmin() && $u->isEditor())
                ->pluck('id')
                ->all(),
            'selected' => User::where('is_active', true)
                ->whereIn('id', collect($selectedUserIds)->filter()->all())
                ->pluck('id')
                ->all(),
            default => User::where('is_active', true)
                ->whereNotIn('role', ['owner', 'admin'])
                ->get()
                ->reject(fn (User $u) => $u->isAdmin())
                ->pluck('id')
                ->all(),
        };

        $result = $this->sendToUserIds($userIds, $title, $body, $url, 'announcement-' . time());

        if (Schema::hasTable('push_logs')) {
            PushLog::create([
                'sent_by' => $sender->id,
                'target_group' => $targetGroup,
                'title' => $title,
                'body' => $body,
                'url' => $url,
                'recipients_count' => count($userIds),
                'delivered_count' => $result['sent'],
                'failed_count' => $result['failed'] + $result['removed'],
            ]);
        }

        return $result + ['users' => count($userIds)];
    }

    public function notifyPenariAssigned(Invoice $invoice, array $newlyAssignedUserIds): void
    {
        $userIds = collect($newlyAssignedUserIds)->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
        if (empty($userIds)) {
            return;
        }

        $dateStr = $invoice->event_date?->translatedFormat('d M Y') ?? '-';
        $timeStr = $invoice->event_time ?: 'Menyesuaikan';
        $loc = $invoice->event_location ?: '-';

        $this->sendToUserIds(
            $userIds,
            "Tugas Penari Baru · {$invoice->client_name}",
            "{$dateStr} · {$timeStr} · {$loc}",
            '/jadwal',
            "penari-assigned-{$invoice->id}"
        );
    }

    public function notifyAssignedPenariScheduleChanged(Invoice $invoice, array $userIds): void
    {
        $ids = collect($userIds)->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
        if (empty($ids)) {
            return;
        }

        $dateStr = $invoice->event_date?->translatedFormat('d M Y') ?? '-';
        $timeStr = $invoice->event_time ?: 'Menyesuaikan';
        $loc = $invoice->event_location ?: '-';

        $this->sendToUserIds(
            $ids,
            "Perubahan Jadwal · {$invoice->client_name}",
            "Jadwal diperbarui: {$dateStr} · {$timeStr} · {$loc}",
            '/jadwal',
            "schedule-changed-{$invoice->id}"
        );
    }

    public function notifyBookingVerifiedToPenari(Booking $booking): void
    {
        $penariIds = User::where('is_active', true)
            ->withRole('penari')
            ->get()
            ->reject(fn (User $u) => $u->isAdmin())
            ->pluck('id')
            ->all();

        if (empty($penariIds)) {
            return;
        }

        $dateStr = $booking->event_date?->translatedFormat('d M Y') ?? '-';
        $timeStr = $booking->event_time ?: 'Menyesuaikan';
        $loc = $booking->event_location ?: '-';

        $this->sendToUserIds(
            $penariIds,
            "Booking Terverifikasi · {$booking->client_name}",
            "{$dateStr} · {$timeStr} · {$loc}",
            "/bookings/{$booking->id}",
            "booking-verified-{$booking->id}"
        );
    }

    public function notifyNewContentJobAvailable(Invoice $invoice): void
    {
        if ($invoice->team()->where('role', 'konten')->exists()) {
            return;
        }

        $assignedOtherIds = $invoice->team()->pluck('user_id')->map(fn ($id) => (int) $id)->all();
        $editorIds = User::where('is_active', true)
            ->get()
            ->filter(fn (User $u) => !$u->isAdmin() && $u->isEditor() && !in_array($u->id, $assignedOtherIds, true))
            ->pluck('id')
            ->all();

        if (empty($editorIds)) {
            return;
        }

        $dateStr = $invoice->event_date?->translatedFormat('d M Y') ?? '-';
        $timeStr = $invoice->event_time ?: 'Menyesuaikan';

        $this->sendToUserIds(
            $editorIds,
            'Job Konten Baru Tersedia',
            "{$invoice->client_name} · {$dateStr} · {$timeStr}",
            '/editor?tab=available',
            "konten-job-{$invoice->id}"
        );
    }

    public function notifyTeamPaid(Invoice $invoice, InvoiceTeam $member): void
    {
        if (!$member->user_id) {
            return;
        }

        $nominal = 'Rp ' . number_format((int) $member->fee, 0, ',', '.');
        $this->sendToUserIds(
            [$member->user_id],
            "Honor {$member->role_label} Dibayar",
            "{$nominal} untuk acara {$invoice->client_name} ({$invoice->number})",
            "/receipts/team/{$member->id}",
            "team-paid-{$member->id}"
        );
    }

    public function notifyAdminsNewBooking(Booking $booking): void
    {
        $adminIds = User::where('is_active', true)
            ->get()
            ->filter(fn (User $u) => $u->isAdmin())
            ->pluck('id')
            ->all();

        if (empty($adminIds)) {
            return;
        }

        $dateStr = $booking->event_date?->translatedFormat('d M Y') ?? '-';
        $totalStr = 'Rp ' . number_format((int) $booking->total, 0, ',', '.');

        $this->sendToUserIds(
            $adminIds,
            "Booking Baru Masuk · {$booking->code}",
            "{$booking->client_name} · {$dateStr} · {$totalStr}",
            "/bookings/{$booking->id}",
            "new-booking-{$booking->id}"
        );
    }

    public function notifyAdminsSettlementUploaded(Booking $booking, BookingSettlement $settlement): void
    {
        $adminIds = User::where('is_active', true)
            ->get()
            ->filter(fn (User $u) => $u->isAdmin())
            ->pluck('id')
            ->all();

        if (empty($adminIds)) {
            return;
        }

        $amountStr = 'Rp ' . number_format((int) $settlement->amount, 0, ',', '.');

        $this->sendToUserIds(
            $adminIds,
            "Bukti Pelunasan Baru · {$booking->code}",
            "{$booking->client_name} mengunggah bukti {$amountStr}",
            "/bookings/{$booking->id}",
            "settlement-{$settlement->id}"
        );
    }

    public function notifyTomorrowDancerReminder(Invoice $invoice, User $dancer, string $targetDate): void
    {
        $cacheKey = "push_h1_sent_{$invoice->id}_{$dancer->id}_{$targetDate}";
        if (!Cache::add($cacheKey, true, now()->addHours(36))) {
            return;
        }

        $dateStr = $invoice->event_date?->translatedFormat('d M Y') ?? $targetDate;
        $timeStr = $invoice->event_time ?: 'Menyesuaikan';
        $loc = $invoice->event_location ?: '-';

        $this->sendToUserIds(
            [$dancer->id],
            "Pengingat Besok · {$invoice->client_name}",
            "Jadwal H-1: {$dateStr} · {$timeStr} · {$loc}",
            '/jadwal',
            "h1-{$invoice->id}-{$dancer->id}"
        );
    }

    private function dispatchSingle(PushSubscription $sub, string $payloadJson, string $publicKeyB64, string $privatePem, string $subject): array
    {
        try {
            $body = $this->encryptPayload($payloadJson, $sub->p256dh, $sub->auth);
            if ($body === null) {
                return ['status' => 'failed', 'error' => 'Gagal mengenkripsi payload Web Push (OpenSSL).'];
            }

            $jwt = $this->buildVapidJwt($sub->endpoint, $publicKeyB64, $privatePem, $subject);
            if ($jwt === null) {
                return ['status' => 'failed', 'error' => 'Gagal menandatangani token VAPID JWT.'];
            }

            $res = Http::timeout(10)
                ->withHeaders([
                    'Authorization' => "vapid t={$jwt}, k={$publicKeyB64}",
                    'Content-Encoding' => 'aes128gcm',
                    'TTL' => '86400',
                    'Urgency' => 'high',
                ])
                ->withBody($body, 'application/octet-stream')
                ->post($sub->endpoint);

            if ($res->successful()) {
                $sub->forceFill(['last_used_at' => now()])->saveQuietly();
                return ['status' => 'sent', 'error' => null];
            }

            if (in_array($res->status(), [404, 410], true)) {
                $sub->delete();
                return ['status' => 'removed', 'error' => 'Token perangkat sudah kedaluwarsa (HTTP ' . $res->status() . ') dan telah dihapus. Klik Aktifkan ulang di perangkat ini.'];
            }

            $detail = trim(substr($res->body(), 0, 200));
            Log::warning('WebPush delivery failed', [
                'subscription_id' => $sub->id,
                'status' => $res->status(),
                'body' => $detail,
            ]);

            return ['status' => 'failed', 'error' => 'Push server menolak (HTTP ' . $res->status() . ($detail ? ": {$detail}" : '') . ')'];
        } catch (\Throwable $e) {
            Log::warning('WebPush exception: ' . $e->getMessage(), ['subscription_id' => $sub->id]);
            return ['status' => 'failed', 'error' => $e->getMessage()];
        }
    }

    private function resolveVapidKeys(): array
    {
        $envPub = trim((string) config('services.webpush.public_key', env('VAPID_PUBLIC_KEY', '')));
        $envPriv = trim((string) config('services.webpush.private_key', env('VAPID_PRIVATE_KEY', '')));

        if ($envPub !== '' && $envPriv !== '') {
            $pem = str_contains($envPriv, 'BEGIN')
                ? $envPriv
                : $this->rawVapidToPem($envPub, $envPriv);
            if ($pem) {
                return ['public' => $envPub, 'privatePem' => $pem];
            }
        }

        if (!Schema::hasTable('vendor_profiles') || !Schema::hasColumns('vendor_profiles', ['vapid_public_key', 'vapid_private_key'])) {
            return [];
        }

        $vendor = VendorProfile::current();
        $storedPub = trim((string) ($vendor->vapid_public_key ?? ''));
        $storedPriv = trim((string) ($vendor->vapid_private_key ?? ''));
        if ($storedPub !== '' && $storedPriv !== '') {
            return ['public' => $storedPub, 'privatePem' => $storedPriv];
        }

        $generated = $this->generateVapidKeys();
        if (!empty($generated['public']) && !empty($generated['privatePem'])) {
            $vendor->vapid_public_key = $generated['public'];
            $vendor->vapid_private_key = $generated['privatePem'];
            $vendor->save();
        }

        return $generated;
    }

    private function generateVapidKeys(): array
    {
        $key = openssl_pkey_new([
            'curve_name' => 'prime256v1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
        ]);
        if (!$key) {
            return [];
        }

        $details = openssl_pkey_get_details($key);
        $x = str_pad((string) ($details['ec']['x'] ?? ''), 32, "\x00", STR_PAD_LEFT);
        $y = str_pad((string) ($details['ec']['y'] ?? ''), 32, "\x00", STR_PAD_LEFT);
        if (strlen($x) !== 32 || strlen($y) !== 32) {
            return [];
        }

        if (!openssl_pkey_export($key, $privatePem)) {
            return [];
        }

        return [
            'public' => self::base64UrlEncode("\x04" . $x . $y),
            'privatePem' => $privatePem,
        ];
    }

    private function rawVapidToPem(string $publicB64, string $privateB64): ?string
    {
        $pub = self::base64UrlDecode($publicB64);
        $priv = self::base64UrlDecode($privateB64);
        if (strlen($pub) !== 65 || strlen($priv) !== 32) {
            return null;
        }

        $der = hex2bin('30770201010420')
            . $priv
            . hex2bin('a00a06082a8648ce3d030107a144034200')
            . $pub;

        return "-----BEGIN EC PRIVATE KEY-----\n"
            . chunk_split(base64_encode($der), 64, "\n")
            . "-----END EC PRIVATE KEY-----\n";
    }

    private function buildVapidJwt(string $endpoint, string $publicKeyB64, string $privatePem, string $subject): ?string
    {
        $parts = parse_url($endpoint);
        if (empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }

        $audience = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
        $header = self::base64UrlEncode((string) json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $claims = self::base64UrlEncode((string) json_encode([
            'aud' => $audience,
            'exp' => time() + 43200,
            'sub' => $subject,
        ]));

        $signingInput = $header . '.' . $claims;
        if (!openssl_sign($signingInput, $derSig, $privatePem, OPENSSL_ALGO_SHA256)) {
            return null;
        }

        $rawSig = self::derToRawEcdsa($derSig);
        if ($rawSig === null) {
            return null;
        }

        return $signingInput . '.' . self::base64UrlEncode($rawSig);
    }

    private function encryptPayload(string $payloadJson, string $p256dhB64, string $authB64): ?string
    {
        $uaPublicRaw = self::base64UrlDecode($p256dhB64);
        $authSecret = self::base64UrlDecode($authB64);
        if (strlen($uaPublicRaw) !== 65 || $uaPublicRaw[0] !== "\x04" || strlen($authSecret) < 16) {
            return null;
        }

        $spkiDer = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $uaPublicRaw;
        $subPem = "-----BEGIN PUBLIC KEY-----\n"
            . chunk_split(base64_encode($spkiDer), 64, "\n")
            . "-----END PUBLIC KEY-----\n";
        $subPubKey = openssl_pkey_get_public($subPem);
        if (!$subPubKey) {
            return null;
        }

        $asKey = openssl_pkey_new([
            'curve_name' => 'prime256v1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
        ]);
        if (!$asKey) {
            return null;
        }

        $asDetails = openssl_pkey_get_details($asKey);
        $asX = str_pad((string) ($asDetails['ec']['x'] ?? ''), 32, "\x00", STR_PAD_LEFT);
        $asY = str_pad((string) ($asDetails['ec']['y'] ?? ''), 32, "\x00", STR_PAD_LEFT);
        $asPublicRaw = "\x04" . $asX . $asY;

        $sharedSecret = openssl_pkey_derive($subPubKey, $asKey, 32);
        if ($sharedSecret === false) {
            return null;
        }

        $salt = random_bytes(16);
        $prkKey = hash_hmac('sha256', $sharedSecret, $authSecret, true);
        $ikm = self::hkdfExpand($prkKey, "WebPush: info\x00" . $uaPublicRaw . $asPublicRaw, 32);
        $prk = hash_hmac('sha256', $ikm, $salt, true);
        $cek = self::hkdfExpand($prk, "Content-Encoding: aes128gcm\x00", 16);
        $nonce = self::hkdfExpand($prk, "Content-Encoding: nonce\x00", 12);

        $tag = '';
        $ciphertext = openssl_encrypt($payloadJson . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
        if ($ciphertext === false || strlen($tag) !== 16) {
            return null;
        }

        return $salt . pack('N', 4096) . chr(65) . $asPublicRaw . $ciphertext . $tag;
    }

    private function vapidSubject(): string
    {
        $isPublicHost = static fn (?string $host): bool => is_string($host)
            && $host !== ''
            && str_contains($host, '.')
            && !in_array(strtolower($host), ['localhost', '127.0.0.1'], true);

        $appHost = parse_url((string) config('app.url', ''), PHP_URL_HOST);
        if ($isPublicHost($appHost)) {
            return 'mailto:admin@' . $appHost;
        }

        $reqHost = app()->runningInConsole() ? null : request()?->getHost();
        if ($isPublicHost($reqHost)) {
            return 'mailto:admin@' . $reqHost;
        }

        return 'mailto:admin@cucuklampahijart.co-id.id';
    }

    private static function hkdfExpand(string $prk, string $info, int $length): string
    {
        return substr(hash_hmac('sha256', $info . "\x01", $prk, true), 0, $length);
    }

    private static function derToRawEcdsa(string $der): ?string
    {
        $offset = 0;
        $len = strlen($der);
        if ($len < 8 || ord($der[0]) !== 0x30) {
            return null;
        }
        $offset = 2;
        if ((ord($der[1]) & 0x80) !== 0) {
            $offset = 2 + (ord($der[1]) & 0x7F);
        }

        if ($offset >= $len || ord($der[$offset]) !== 0x02) {
            return null;
        }
        $rLen = ord($der[$offset + 1]);
        $r = substr($der, $offset + 2, $rLen);
        $offset += 2 + $rLen;

        if ($offset >= $len || ord($der[$offset]) !== 0x02) {
            return null;
        }
        $sLen = ord($der[$offset + 1]);
        $s = substr($der, $offset + 2, $sLen);

        $r = ltrim($r, "\x00");
        $s = ltrim($s, "\x00");

        return str_pad($r, 32, "\x00", STR_PAD_LEFT) . str_pad($s, 32, "\x00", STR_PAD_LEFT);
    }

    public static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public static function base64UrlDecode(string $data): string
    {
        $padded = strtr($data, '-_', '+/');
        $rem = strlen($padded) % 4;
        if ($rem !== 0) {
            $padded .= str_repeat('=', 4 - $rem);
        }

        return base64_decode($padded, true) ?: '';
    }
}
