@php $silentInstall = !empty($silentInstall); @endphp
@unless($silentInstall)
<div id="pwaInstallBanner" class="fixed bottom-4 left-4 right-4 z-50 mx-auto hidden max-w-md rounded-2xl border border-amber-400/40 bg-kraton-950 p-4 text-white shadow-2xl shadow-black/50 sm:left-auto sm:right-5">
    <div class="flex items-start gap-3">
        <img src="{{ asset('images/pwa/icon-192.png') }}" alt="Cucuk Lampah" class="h-11 w-11 shrink-0 rounded-xl border border-amber-400/50 bg-kraton-950 object-cover">
        <div class="min-w-0 flex-1">
            <p class="text-xs font-extrabold uppercase tracking-wider text-amber-300">Install Aplikasi HP</p>
            <p id="pwaBannerDesc" class="mt-0.5 text-xs leading-relaxed text-stone-200">Pasang Cucuk Lampah di layar utama HP agar cepat dibuka seperti aplikasi.</p>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <button type="button" id="pwaInstallActionBtn" class="btn btn-gold btn-sm rounded-lg px-3 py-1.5 text-xs font-bold">📲 Install Sekarang</button>
                <button type="button" id="pwaBannerDismissBtn" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-stone-300 hover:bg-white/10 hover:text-white">Nanti</button>
            </div>
        </div>
    </div>
</div>

<div id="pwaIosModal" class="fixed inset-0 z-50 hidden items-end justify-center bg-black/65 p-4 backdrop-blur-sm sm:items-center">
    <div class="w-full max-w-sm rounded-3xl border border-amber-400/30 bg-white p-6 text-stone-800 shadow-2xl">
        <div class="flex items-center gap-3 border-b border-stone-100 pb-3.5">
            <img src="{{ asset('images/pwa/icon-192.png') }}" alt="Cucuk Lampah" class="h-11 w-11 rounded-xl border border-amber-400/40 bg-kraton-950 object-cover">
            <div>
                <h3 class="text-sm font-extrabold text-stone-900">Install di iPhone / iPad</h3>
                <p class="text-[11px] text-stone-500">Ikuti 3 langkah singkat lewat Safari:</p>
            </div>
        </div>
        <ol class="mt-4 space-y-2.5 text-xs leading-relaxed text-stone-700">
            <li><b>1.</b> Pastikan halaman ini dibuka di browser <b>Safari</b>.</li>
            <li><b>2.</b> Ketuk tombol <b>Bagikan / Share</b> (ikon kotak dengan panah ke atas ↑) di bar Safari.</li>
            <li><b>3.</b> Gulir lalu pilih <b>Tambah ke Layar Utama (Add to Home Screen)</b>, kemudian tekan <b>Tambah</b>.</li>
        </ol>
        <button type="button" id="pwaIosCloseBtn" class="btn btn-gold mt-5 w-full">Mengerti</button>
    </div>
</div>
@endunless

<script>
(() => {
    const swUrl = '/push-sw.js';
    let swReadyPromise = null;
    if ('serviceWorker' in navigator) {
        swReadyPromise = navigator.serviceWorker
            .register(swUrl, { scope: '/', updateViaCache: 'none' })
            .then((reg) => {
                reg.update().catch(() => {});
                return navigator.serviceWorker.ready;
            })
            .catch(() => navigator.serviceWorker.ready.catch(() => null));
    }

    const silentInstall = @json($silentInstall);
    if (silentInstall) return;

    const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    const ua = window.navigator.userAgent || '';
    const isIos = /iphone|ipad|ipod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    const banner = document.getElementById('pwaInstallBanner');
    const bannerDesc = document.getElementById('pwaBannerDesc');
    const actionBtn = document.getElementById('pwaInstallActionBtn');
    const dismissBtn = document.getElementById('pwaBannerDismissBtn');
    const iosModal = document.getElementById('pwaIosModal');
    const iosCloseBtn = document.getElementById('pwaIosCloseBtn');
    const sidebarBtn = document.getElementById('sidebarPwaInstallBtn');

    let deferredPrompt = null;
    const dismissKey = 'cucuk_pwa_dismissed_at';

    function wasDismissedRecently() {
        try {
            const ts = Number(localStorage.getItem(dismissKey) || 0);
            return ts > 0 && (Date.now() - ts) < (7 * 24 * 60 * 60 * 1000);
        } catch (_) {
            return false;
        }
    }

    function openIosModal() {
        if (!iosModal) return;
        iosModal.classList.remove('hidden');
        iosModal.classList.add('flex');
    }

    function closeIosModal() {
        if (!iosModal) return;
        iosModal.classList.add('hidden');
        iosModal.classList.remove('flex');
    }

    async function triggerInstall() {
        if (deferredPrompt) {
            deferredPrompt.prompt();
            try {
                await deferredPrompt.userChoice;
            } catch (_) {}
            deferredPrompt = null;
            if (banner) banner.classList.add('hidden');
            return;
        }
        if (isIos) {
            openIosModal();
            return;
        }
        alert('Untuk menginstall aplikasi, buka menu browser (⋮) lalu pilih "Tambahkan ke layar utama" atau "Install aplikasi".');
    }

    function showSidebarBtn() {
        if (!sidebarBtn || isStandalone) return;
        sidebarBtn.classList.remove('hidden');
        sidebarBtn.classList.add('flex');
    }

    if (sidebarBtn && !isStandalone) {
        if (isIos) {
            showSidebarBtn();
        }
        sidebarBtn.addEventListener('click', triggerInstall);
    }

    if (actionBtn) actionBtn.addEventListener('click', triggerInstall);
    if (dismissBtn && banner) {
        dismissBtn.addEventListener('click', () => {
            banner.classList.add('hidden');
            try { localStorage.setItem(dismissKey, String(Date.now())); } catch (_) {}
        });
    }
    if (iosCloseBtn) iosCloseBtn.addEventListener('click', closeIosModal);
    if (iosModal) {
        iosModal.addEventListener('click', (e) => {
            if (e.target === iosModal) closeIosModal();
        });
    }

    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;
        if (isStandalone) return;
        showSidebarBtn();
        if (banner && !wasDismissedRecently()) {
            banner.classList.remove('hidden');
        }
    });

    if (isIos && !isStandalone && banner && !wasDismissedRecently()) {
        if (bannerDesc) {
            bannerDesc.textContent = 'Pasang di iPhone lewat Safari: ketuk Bagikan (↑) lalu Tambah ke Layar Utama.';
        }
        if (actionBtn) {
            actionBtn.textContent = '📲 Lihat Cara Install';
        }
        banner.classList.remove('hidden');
    }

    window.addEventListener('appinstalled', () => {
        deferredPrompt = null;
        if (banner) banner.classList.add('hidden');
        if (sidebarBtn) sidebarBtn.classList.add('hidden');
    });

    @auth
    @php
        $initialPushKey = '';
        try {
            $initialPushKey = app(\App\Services\WebPushService::class)->getPublicKey();
        } catch (\Throwable $e) {
            $initialPushKey = '';
        }
    @endphp
    const pushBtn = document.getElementById('sidebarPushBtn');
    const pushBtnLabel = document.getElementById('sidebarPushBtnLabel');
    const pushBtnBadge = document.getElementById('sidebarPushBtnBadge');
    const profileStatus = document.getElementById('profilePushStatusBadge');
    const profileEnableBtn = document.getElementById('profilePushEnableBtn');
    const profileDisableBtn = document.getElementById('profilePushDisableBtn');
    const profileDeviceCount = document.getElementById('profilePushDeviceCount');
    const profileHint = document.getElementById('profilePushHint');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    function urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - base64String.length % 4) % 4);
        const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const rawData = window.atob(base64);
        const outputArray = new Uint8Array(rawData.length);
        for (let i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    }

    function sameApplicationServerKey(existingKeyBuffer, targetB64) {
        if (!existingKeyBuffer || !targetB64) return true;
        try {
            const a = new Uint8Array(existingKeyBuffer);
            const b = urlBase64ToUint8Array(targetB64);
            if (a.length !== b.length) return false;
            for (let i = 0; i < a.length; i++) {
                if (a[i] !== b[i]) return false;
            }
            return true;
        } catch (_) {
            return true;
        }
    }

    function updatePushUi(isSubscribed, deviceCount, blockedMsg = null) {
        if (profileDeviceCount && typeof deviceCount === 'number') {
            profileDeviceCount.textContent = String(deviceCount);
        }

        if (pushBtn) {
            pushBtn.classList.remove('hidden');
            pushBtn.classList.add('flex');
            if (isSubscribed) {
                if (pushBtnLabel) pushBtnLabel.lastChild.textContent = ' Notifikasi HP Aktif';
                if (pushBtnBadge) pushBtnBadge.textContent = '✓';
            } else {
                if (pushBtnLabel) pushBtnLabel.lastChild.textContent = ' Aktifkan Notifikasi HP';
                if (pushBtnBadge) pushBtnBadge.textContent = '🔔';
            }
        }

        if (profileStatus) {
            if (blockedMsg) {
                profileStatus.className = 'badge bg-amber-100 text-amber-800';
                profileStatus.textContent = blockedMsg;
            } else if (isSubscribed) {
                profileStatus.className = 'badge bg-emerald-100 text-emerald-800';
                profileStatus.textContent = 'Aktif di perangkat ini ✓';
            } else {
                profileStatus.className = 'badge bg-stone-100 text-stone-600';
                profileStatus.textContent = 'Belum aktif di perangkat ini';
            }
        }

        if (profileEnableBtn && profileDisableBtn) {
            if (blockedMsg) {
                profileEnableBtn.classList.remove('hidden');
                profileDisableBtn.classList.add('hidden');
            } else if (isSubscribed) {
                profileEnableBtn.classList.add('hidden');
                profileDisableBtn.classList.remove('hidden');
            } else {
                profileEnableBtn.classList.remove('hidden');
                profileDisableBtn.classList.add('hidden');
            }
        }
    }

    let cachedPublicKey = @json($initialPushKey);

    async function getActiveRegistration() {
        if (swReadyPromise) {
            const reg = await swReadyPromise;
            if (reg) return reg;
        }
        return navigator.serviceWorker.ready;
    }

    async function syncPushState() {
        if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
            if (isIos && !isStandalone) {
                updatePushUi(false, null, 'Buka dari ikon Home Screen iPhone untuk notifikasi');
            } else {
                updatePushUi(false, null, 'Browser ini belum mendukung Web Push');
            }
            return;
        }

        try {
            const reg = await getActiveRegistration();
            let sub = await reg.pushManager.getSubscription();
            if (sub && cachedPublicKey && !sameApplicationServerKey(sub.options?.applicationServerKey, cachedPublicKey)) {
                try { await sub.unsubscribe(); } catch (_) {}
                sub = null;
            }
            const qs = sub?.endpoint ? ('?endpoint=' + encodeURIComponent(sub.endpoint)) : '';
            const res = await fetch(@json(route('push.status')) + qs, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!res.ok) return;
            const data = await res.json();
            cachedPublicKey = data.public_key || cachedPublicKey;

            if (Notification.permission === 'denied') {
                updatePushUi(false, data.device_count, 'Izin notifikasi diblokir browser');
                return;
            }

            if (sub && !data.subscribed) {
                await fetch(@json(route('push.subscribe')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify(sub.toJSON()),
                });
                updatePushUi(true, (data.device_count || 0) + 1);
                return;
            }

            updatePushUi(!!(sub && data.subscribed), data.device_count);
        } catch (_) {}
    }

    async function subscribePush() {
        if (isIos && !isStandalone) {
            openIosModal();
            return;
        }
        if (!('Notification' in window) || !('PushManager' in window) || !('serviceWorker' in navigator)) {
            alert('Browser pada perangkat ini belum mendukung Push Notification.');
            return;
        }

        try {
            const permission = Notification.permission === 'granted'
                ? 'granted'
                : await Notification.requestPermission();
            if (permission !== 'granted') {
                alert('Izin notifikasi ditolak/diblokir. Aktifkan izin notifikasi di Pengaturan iPhone/browser untuk aplikasi ini.');
                syncPushState();
                return;
            }

            const reg = await getActiveRegistration();
            if (!cachedPublicKey) {
                const statusRes = await fetch(@json(route('push.status')), { headers: { 'Accept': 'application/json' } });
                const statusData = await statusRes.json();
                cachedPublicKey = statusData.public_key || '';
            }
            if (!cachedPublicKey) {
                alert('Kunci notifikasi server belum siap. Coba muat ulang halaman.');
                return;
            }

            let sub = await reg.pushManager.getSubscription();
            if (sub && !sameApplicationServerKey(sub.options?.applicationServerKey, cachedPublicKey)) {
                try { await sub.unsubscribe(); } catch (_) {}
                sub = null;
            }
            if (!sub) {
                sub = await reg.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(cachedPublicKey),
                });
            }

            const saveRes = await fetch(@json(route('push.subscribe')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(sub.toJSON()),
            });
            const saveData = await saveRes.json();
            if (!saveRes.ok) {
                alert(saveData.message || 'Gagal menyimpan notifikasi perangkat.');
                return;
            }

            updatePushUi(true, saveData.device_count);
            if (profileHint) {
                profileHint.textContent = 'Berhasil! Perangkat ini siap menerima notifikasi jadwal, booking, honor & pengumuman.';
            }
        } catch (err) {
            alert('Gagal mengaktifkan notifikasi: ' + (err?.message || 'periksa koneksi HTTPS & izin browser Anda.'));
        }
    }

    async function unsubscribePush() {
        try {
            const reg = await getActiveRegistration();
            const sub = await reg.pushManager.getSubscription();
            if (sub) {
                await fetch(@json(route('push.unsubscribe')), {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ endpoint: sub.endpoint }),
                });
                await sub.unsubscribe();
            }
            syncPushState();
        } catch (_) {}
    }

    if (pushBtn) {
        pushBtn.addEventListener('click', () => {
            if (pushBtnBadge && pushBtnBadge.textContent === '✓') {
                window.location.href = @json(route('profile.edit'));
                return;
            }
            subscribePush();
        });
    }
    if (profileEnableBtn) profileEnableBtn.addEventListener('click', subscribePush);
    if (profileDisableBtn) profileDisableBtn.addEventListener('click', unsubscribePush);

    window.addEventListener('load', syncPushState);
    @endauth
})();
</script>
