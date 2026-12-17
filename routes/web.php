<?php
use App\Http\Controllers\{ActivityController, BookingController, ClientPortalController, CostumeController, ScheduleController, AccountingController, AuthController, DashboardController, EditorController, FreelanceController, InvoiceController, PackageController, PartnerController, PaymentController, ProfileController, PublicController, PushNotificationController, ReceiptController, VendorController};
use App\Http\Middleware\{Role, TrackUserActivity};
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'companyProfile'])->name('home');
$resolvePwaAsset = function (string $relative): string {
    $candidates = [
        public_path($relative),
        base_path('public' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($relative, '/'))),
    ];
    foreach ($candidates as $candidate) {
        if (is_file($candidate)) {
            return $candidate;
        }
    }
    abort(404);
};

Route::get('/manifest.webmanifest', function () use ($resolvePwaAsset) {
    $path = $resolvePwaAsset('manifest.webmanifest');
    return response(file_get_contents($path), 200, [
        'Content-Type' => 'application/manifest+json; charset=UTF-8',
        'Cache-Control' => 'public, max-age=3600',
    ]);
})->name('pwa.manifest');
Route::get('/sw.js', function () use ($resolvePwaAsset) {
    $path = $resolvePwaAsset('sw.js');
    return response(file_get_contents($path), 200, [
        'Content-Type' => 'application/javascript; charset=UTF-8',
        'Service-Worker-Allowed' => '/',
        'Cache-Control' => 'no-cache, no-store, must-revalidate',
    ]);
})->name('pwa.sw');
Route::get('/push-sw.js', function () use ($resolvePwaAsset) {
    $path = $resolvePwaAsset('sw.js');
    return response(file_get_contents($path), 200, [
        'Content-Type' => 'application/javascript; charset=UTF-8',
        'Service-Worker-Allowed' => '/',
        'Cache-Control' => 'no-cache, no-store, must-revalidate',
    ]);
})->name('pwa.push-sw');
Route::get('/images/pwa/{file}', function (string $file) use ($resolvePwaAsset) {
    abort_unless(in_array($file, ['icon-180.png', 'icon-192.png', 'icon-512.png', 'icon-maskable-512.png'], true), 404);
    $path = $resolvePwaAsset('images/pwa/' . $file);
    return response()->file($path, [
        'Content-Type' => 'image/png',
        'Cache-Control' => 'public, max-age=604800',
    ]);
})->name('pwa.icon');
Route::get('/sitemap.xml', [PublicController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [PublicController::class, 'robots'])->name('robots');
Route::get('/storage/{path}', function (string $path) {
    $base = realpath(storage_path('app/public'));
    $clean = ltrim(str_replace('\\', '/', $path), '/');
    abort_if($clean === '' || str_contains($clean, '..') || str_starts_with(basename($clean), '.'), 404);

    $target = $base ? realpath($base . DIRECTORY_SEPARATOR . $clean) : false;
    abort_unless($base && $target && is_file($target) && str_starts_with($target, $base . DIRECTORY_SEPARATOR), 404);

    return response()->file($target);
})->where('path', '.*')->name('storage.public');
Route::get('/company-profile', [PublicController::class, 'companyProfile'])->name('public.profile');
Route::redirect('/price-list', '/company-profile', 301);
Route::get('/booking', [BookingController::class, 'create'])->name('booking.create');
Route::post('/booking', [BookingController::class, 'store'])->name('booking.store');
Route::get('/cek-booking', [ClientPortalController::class, 'index'])->name('booking.status');
Route::post('/cek-booking/pelunasan', [ClientPortalController::class, 'storeSettlement'])->name('booking.settlement.store');
Route::post('/cek-booking/testimoni', [ClientPortalController::class, 'storeTestimonial'])->name('booking.testimonial.store');
Route::get('/dokumen/{invoice}', [InvoiceController::class, 'publicDocument'])->middleware('signed')->name('invoices.public.document');
Route::get('/kuitansi-tim/{member}', [ReceiptController::class, 'publicTeam'])->middleware('signed')->name('receipts.public.team');
Route::get('/kuitansi-partner/{invoice}', [ReceiptController::class, 'publicPartner'])->middleware('signed')->name('receipts.public.partner');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware(['auth', TrackUserActivity::class])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::get('/push/status', [PushNotificationController::class, 'status'])->name('push.status');
    Route::post('/push/subscribe', [PushNotificationController::class, 'subscribe'])->name('push.subscribe');
    Route::delete('/push/subscribe', [PushNotificationController::class, 'unsubscribe'])->name('push.unsubscribe');
    Route::post('/push/test', [PushNotificationController::class, 'testSelf'])->name('push.test');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/jadwal', [ScheduleController::class, 'index'])->name('schedules.index');
    Route::get('/jadwal/{invoice}', [ScheduleController::class, 'show'])->name('schedules.show');
    Route::post('/jadwal/reminders/send', [ScheduleController::class, 'sendReminders'])->name('schedules.reminders.send');
    Route::post('/jadwal/reminders/toggle', [ScheduleController::class, 'toggleReminders'])->name('schedules.reminders.toggle');
    Route::post('/jadwal/reminders/time', [ScheduleController::class, 'updateReminderTime'])->name('schedules.reminders.time');
    Route::middleware(Role::class . ':booking')->group(function () {
        Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/pending-notifications', [BookingController::class, 'pendingNotifications'])->name('bookings.pending-notifications');
        Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
        Route::put('/bookings/{booking}', [BookingController::class, 'update'])->name('bookings.update');
        Route::post('/bookings/{booking}/settlements/{settlement}/verify', [BookingController::class, 'verifySettlement'])->name('bookings.settlements.verify');
    });

    Route::middleware(Role::class . ':vendor')->group(function () {
        Route::get('/vendor', [VendorController::class, 'edit'])->name('vendor.edit');
        Route::put('/vendor', [VendorController::class, 'update'])->name('vendor.update');
    });

    Route::middleware(Role::class . ':package')->group(function () {
        Route::resource('packages', PackageController::class)->except('show');
        Route::post('packages/{package}/toggle', [PackageController::class, 'toggle'])->name('packages.toggle');
        Route::resource('costumes', CostumeController::class)->except('show');
        Route::post('costumes/{costume}/toggle', [CostumeController::class, 'toggle'])->name('costumes.toggle');
    });

    Route::middleware(Role::class . ':partner')->group(function () {
        Route::resource('partners', PartnerController::class);   // show = laporan partner
    });

    Route::middleware(Role::class . ':freelance')->group(function () {
        Route::resource('freelance', FreelanceController::class)->parameters(['freelance' => 'user']);
    });

    Route::middleware(Role::class . ':notifications')->group(function () {
        Route::get('notifikasi-tim', [PushNotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifikasi-tim', [PushNotificationController::class, 'send'])->name('notifications.send');
    });

    Route::middleware(Role::class . ':activity')->group(function () {
        Route::get('aktivitas-tim', [ActivityController::class, 'index'])->name('activities.index');
    });

    Route::middleware(Role::class . ':editor')->group(function () {
        Route::get('editor', [EditorController::class, 'index'])->name('editor.index');
        Route::post('editor/{task}/claim', [EditorController::class, 'claim'])->name('editor.claim');
        Route::delete('editor/{task}/claim', [EditorController::class, 'release'])->name('editor.release');
        Route::get('editor/{task}/edit', [EditorController::class, 'edit'])->name('editor.edit');
        Route::put('editor/{task}', [EditorController::class, 'update'])->name('editor.update');
    });

    Route::middleware(Role::class . ':invoice')->group(function () {
        Route::resource('invoices', InvoiceController::class);
        Route::get('invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
        Route::get('invoices/{invoice}/mou', [InvoiceController::class, 'mou'])->name('invoices.mou');
        Route::post('invoices/{invoice}/team/{member}/pay', [InvoiceController::class, 'payTeam'])->name('invoices.team.pay');
        Route::post('invoices/{invoice}/partner-fee/pay', [InvoiceController::class, 'payPartnerFee'])->name('invoices.partnerfee.pay');
    });

    Route::middleware(Role::class . ':payment')->group(function () {
        Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::post('invoices/{invoice}/payments', [PaymentController::class, 'store'])->name('payments.store');
        Route::delete('payments/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy');
    });

    Route::middleware(Role::class . ':receipt')->group(function () {
        Route::get('receipts', [ReceiptController::class, 'index'])->name('receipts.index');
        Route::get('receipts/team/{member}', [ReceiptController::class, 'showTeam'])->name('receipts.team.show');
        Route::delete('receipts/team/{member}', [ReceiptController::class, 'destroyTeam'])->name('receipts.team.destroy');
        Route::get('receipts/partner/{invoice}', [ReceiptController::class, 'showPartner'])->name('receipts.partner.show');
        Route::delete('receipts/partner/{invoice}', [ReceiptController::class, 'destroyPartner'])->name('receipts.partner.destroy');
        Route::get('receipts/{payment}', [ReceiptController::class, 'show'])->name('receipts.show');
    });

    Route::middleware(Role::class . ':accounting')->prefix('accounting')->name('accounting.')->group(function () {
        Route::get('/', [AccountingController::class, 'index'])->name('index');
        Route::get('transaksi/baru', [AccountingController::class, 'create'])->name('create');
        Route::post('transaksi', [AccountingController::class, 'store'])->name('store');
        Route::delete('transaksi/{entry}', [AccountingController::class, 'destroy'])->name('destroy');
        Route::get('akun', [AccountingController::class, 'accounts'])->name('accounts');
        Route::post('akun', [AccountingController::class, 'storeAccount'])->name('accounts.store');
        Route::get('laporan/{type}', [AccountingController::class, 'report'])->name('report');
    });
});
