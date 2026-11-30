<?php
use App\Http\Controllers\{BookingController, CostumeController, ScheduleController, AccountingController, AuthController, DashboardController, EditorController, FreelanceController, InvoiceController, PackageController, PartnerController, PaymentController, PublicController, ReceiptController, VendorController};
use App\Http\Middleware\Role;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));
Route::get('/storage/{path}', function (string $path) {
    $base = realpath(storage_path('app/public'));
    $clean = ltrim(str_replace('\\', '/', $path), '/');
    abort_if($clean === '' || str_contains($clean, '..') || str_starts_with(basename($clean), '.'), 404);

    $target = $base ? realpath($base . DIRECTORY_SEPARATOR . $clean) : false;
    abort_unless($base && $target && is_file($target) && str_starts_with($target, $base . DIRECTORY_SEPARATOR), 404);

    return response()->file($target);
})->where('path', '.*')->name('storage.public');
Route::get('/price-list', [PublicController::class, 'priceList'])->name('public.pricelist');
Route::get('/booking', [BookingController::class, 'create'])->name('booking.create');
Route::post('/booking', [BookingController::class, 'store'])->name('booking.store');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/jadwal', [ScheduleController::class, 'index'])->name('schedules.index');
    Route::post('/jadwal/reminders/send', [ScheduleController::class, 'sendReminders'])->name('schedules.reminders.send');
    Route::middleware(Role::class . ':booking')->group(function () {
        Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
        Route::put('/bookings/{booking}', [BookingController::class, 'update'])->name('bookings.update');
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
        Route::resource('freelance', FreelanceController::class)->except('show')->parameters(['freelance' => 'user']);
    });

    Route::middleware(Role::class . ':editor')->group(function () {
        Route::get('editor', [EditorController::class, 'index'])->name('editor.index');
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
