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
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {});
        });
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
})();
</script>
