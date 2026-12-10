<?php

namespace App\Http\Controllers;

use App\Models\{ActivityLog, PushLog, PushSubscription, User};
use App\Services\WebPushService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;

class PushNotificationController extends Controller
{
    public function status(Request $r, WebPushService $push)
    {
        $user = $r->user();
        $endpoint = trim((string) $r->input('endpoint', ''));
        $subscribed = false;

        if ($endpoint !== '' && Schema::hasTable('push_subscriptions')) {
            $subscribed = PushSubscription::where('user_id', $user->id)
                ->where('endpoint_hash', hash('sha256', $endpoint))
                ->exists();
        }

        $count = Schema::hasTable('push_subscriptions')
            ? $user->pushSubscriptions()->count()
            : 0;

        return response()->json([
            'public_key' => $push->getPublicKey(),
            'subscribed' => $subscribed,
            'device_count' => $count,
        ]);
    }

    public function subscribe(Request $r)
    {
        $d = $r->validate([
            'endpoint' => ['required', 'url', 'max:2000', 'starts_with:https://'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
        ]);

        if (!Schema::hasTable('push_subscriptions')) {
            return response()->json(['message' => 'Tabel notifikasi belum dimigrasi.'], 503);
        }

        $endpoint = trim((string) $d['endpoint']);
        $user = $r->user();

        PushSubscription::updateOrCreate(
            ['endpoint_hash' => hash('sha256', $endpoint)],
            [
                'user_id' => $user->id,
                'endpoint' => $endpoint,
                'p256dh' => $d['keys']['p256dh'],
                'auth' => $d['keys']['auth'],
                'device_label' => ActivityLog::deviceLabel($r->userAgent()),
                'last_used_at' => now(),
            ]
        );

        return response()->json([
            'ok' => true,
            'device_count' => $user->pushSubscriptions()->count(),
        ]);
    }

    public function unsubscribe(Request $r)
    {
        $d = $r->validate([
            'endpoint' => ['required', 'url', 'max:2000'],
        ]);

        if (Schema::hasTable('push_subscriptions')) {
            PushSubscription::where('user_id', $r->user()->id)
                ->where('endpoint_hash', hash('sha256', trim((string) $d['endpoint'])))
                ->delete();
        }

        return response()->json([
            'ok' => true,
            'device_count' => Schema::hasTable('push_subscriptions') ? $r->user()->pushSubscriptions()->count() : 0,
        ]);
    }

    public function testSelf(Request $r, WebPushService $push)
    {
        $user = $r->user();
        $res = $push->sendToUserIds(
            [$user->id],
            'Tes Notifikasi Cucuk Lampah',
            "Halo {$user->name}, notifikasi HP pada perangkat Anda sudah aktif dan berfungsi!",
            '/dashboard',
            'test-' . $user->id
        );

        if ($res['targeted'] === 0) {
            return back()->withErrors('Belum ada perangkat yang mengaktifkan notifikasi untuk akun ini. Klik tombol Aktifkan Notifikasi HP terlebih dahulu.');
        }

        if ($res['sent'] === 0) {
            $reason = $res['last_error'] ?: 'Push server tidak merespons sukses.';
            return back()->withErrors("Notifikasi tes gagal dikirim ({$res['failed']} gagal, {$res['removed']} kedaluwarsa): {$reason}");
        }

        return back()->with('ok', "Notifikasi tes dikirim: {$res['sent']} berhasil, {$res['failed']} gagal.");
    }

    public function index(Request $r)
    {
        abort_unless($r->user()->isOwner(), 403);

        $crewQuery = User::where('is_active', true)
            ->whereNotIn('role', ['owner', 'admin'])
            ->orderBy('name');

        if (Schema::hasTable('push_subscriptions')) {
            $crewQuery->withCount('pushSubscriptions');
        }

        $crew = $crewQuery->get()->reject(fn (User $u) => $u->isAdmin())->values();
        $logs = Schema::hasTable('push_logs')
            ? PushLog::with('sender')->latest('id')->paginate(10)->withQueryString()
            : new LengthAwarePaginator([], 0, 10);

        $activeCrewCount = $crew->filter(fn ($u) => (int) ($u->push_subscriptions_count ?? 0) > 0)->count();
        $totalDeviceCount = Schema::hasTable('push_subscriptions') ? PushSubscription::count() : 0;

        return view('notifications.index', compact('crew', 'logs', 'activeCrewCount', 'totalDeviceCount'));
    }

    public function send(Request $r, WebPushService $push)
    {
        abort_unless($r->user()->isOwner(), 403);

        $d = $r->validate([
            'target_group' => 'required|in:all,penari,konten,selected',
            'user_ids' => 'required_if:target_group,selected|array',
            'user_ids.*' => 'exists:users,id',
            'title' => 'required|string|max:120',
            'body' => 'required|string|max:500',
            'url' => 'nullable|string|max:500',
        ], [
            'user_ids.required_if' => 'Pilih minimal satu anggota tim jika target diset ke Anggota Tertentu.',
        ]);

        $targetUrl = trim((string) ($d['url'] ?? '/dashboard')) ?: '/dashboard';
        if (!str_starts_with($targetUrl, '/')) {
            $targetUrl = '/dashboard';
        }

        $res = $push->sendAnnouncement(
            $r->user(),
            $d['target_group'],
            trim($d['title']),
            trim($d['body']),
            $targetUrl,
            $d['user_ids'] ?? []
        );

        ActivityLog::record(
            $r->user(),
            'push.announcement',
            "Mengirim notifikasi HP \"{$d['title']}\" ke {$res['users']} anggota ({$res['sent']} perangkat)",
            'notifications.send',
            null,
            null,
            $r
        );

        return back()->with('ok', "Notifikasi diproses untuk {$res['users']} anggota ({$res['sent']} perangkat terkirim, {$res['failed']} gagal).");
    }
}
