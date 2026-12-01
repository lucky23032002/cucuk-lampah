<?php
namespace App\Providers;

use App\Models\{Booking, VendorProfile};
use App\Services\WhatsAppService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        date_default_timezone_set('Asia/Jakarta');
        config(['app.timezone' => 'Asia/Jakarta']);
    }

    public function boot(): void
    {
        app()->setLocale('id');
        Carbon::setLocale('id');

        Blade::directive('rp', fn ($e) => "<?php echo 'Rp ' . number_format((float) ({$e}), 0, ',', '.'); ?>");
        Blade::directive('tgl', fn ($e) => "<?php echo ({$e}) ? \\Illuminate\\Support\\Carbon::parse({$e})->translatedFormat('d M Y') : '-'; ?>");

        View::composer(['layouts.*', 'public.*', 'auth.*', 'invoices.print', 'invoices.mou', 'receipts.*'], function ($v) {
            try { $v->with('vendor', VendorProfile::first()); } catch (\Throwable $e) { $v->with('vendor', null); }
        });

        View::composer(['layouts.app', 'dashboard', 'bookings.index'], function ($v) {
            try {
                $u = auth()->user();
                if ($u && $u->canAccess('booking')) {
                    $summary = Booking::pendingSummary();
                    $v->with('pendingBookingCount', $summary['count'])
                        ->with('pendingBookings', $summary['items']);
                } else {
                    $v->with('pendingBookingCount', 0)
                        ->with('pendingBookings', collect());
                }
            } catch (\Throwable) {
                $v->with('pendingBookingCount', 0)
                    ->with('pendingBookings', collect());
            }
        });

        if (!app()->runningInConsole() && !app()->runningUnitTests()) {
            app()->terminating(fn () => WhatsAppService::runAutomaticFallbackIfDue());
        }
    }
}
