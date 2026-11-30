<?php
namespace App\Providers;

use App\Models\VendorProfile;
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

        View::composer(['layouts.*', 'public.*', 'auth.*', 'invoices.print', 'invoices.mou', 'receipts.print'], function ($v) {
            try { $v->with('vendor', VendorProfile::first()); } catch (\Throwable $e) { $v->with('vendor', null); }
        });
    }
}
