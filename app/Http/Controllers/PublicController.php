<?php
namespace App\Http\Controllers;

use App\Models\{Costume, Invoice, Package, Testimonial, User, VendorProfile};

class PublicController extends Controller
{
    public function companyProfile()
    {
        $v = VendorProfile::current();
        $packages = Package::where('is_published', true)->where('category', 'penari')->orderBy('sort')->orderBy('price')->get();
        $groups = $packages->groupBy('category');
        $costumes = Costume::where('is_published', true)->orderBy('sort')->orderBy('id')->get();
        $testimonials = Testimonial::where('is_published', true)->latest('id')->take(9)->get();

        $rawWa = trim((string) $v->whatsapp);
        if (Invoice::waNumber($rawWa) === '') {
            $adminUser = User::where('is_active', true)
                ->whereNotNull('phone')
                ->get()
                ->first(fn (User $u) => $u->isAdmin() && Invoice::waNumber($u->phone) !== '');
            $rawWa = (string) ($adminUser?->phone ?? '');
        }
        $waNumber = Invoice::waNumber($rawWa);
        $waDisplay = $rawWa !== '' ? $rawWa : null;
        $bookingWaUrl = $waNumber !== ''
            ? 'https://wa.me/' . $waNumber . '?text=' . rawurlencode("Halo {$v->name}, saya ingin melakukan booking. Mohon informasi lebih lanjut.")
            : null;

        return view('public.company-profile', [
            'packages' => $packages,
            'groups' => $groups,
            'costumes' => $costumes,
            'testimonials' => $testimonials,
            'v' => $v,
            'waNumber' => $waNumber,
            'waDisplay' => $waDisplay,
            'bookingWaUrl' => $bookingWaUrl,
        ]);
    }

    public function sitemap()
    {
        $latestCostume = Costume::where('is_published', true)->max('updated_at');
        $vendor = VendorProfile::first();
        $lastmod = collect([$latestCostume, $vendor?->updated_at])
            ->filter()
            ->map(fn ($dt) => \Illuminate\Support\Carbon::parse($dt))
            ->max()
            ?->toAtomString() ?? now()->toAtomString();

        $urls = [
            [
                'loc' => route('home'),
                'lastmod' => $lastmod,
                'changefreq' => 'weekly',
                'priority' => '1.0',
            ],
            [
                'loc' => route('booking.create'),
                'lastmod' => $lastmod,
                'changefreq' => 'monthly',
                'priority' => '0.8',
            ],
            [
                'loc' => route('booking.status'),
                'lastmod' => $lastmod,
                'changefreq' => 'monthly',
                'priority' => '0.7',
            ],
        ];

        return response()
            ->view('public.sitemap', compact('urls'))
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots()
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Allow: /booking',
            'Allow: /cek-booking',
            'Disallow: /login',
            'Disallow: /dashboard',
            'Disallow: /bookings',
            'Disallow: /jadwal',
            'Disallow: /invoices',
            'Disallow: /payments',
            'Disallow: /receipts',
            'Disallow: /editor',
            'Disallow: /packages',
            'Disallow: /costumes',
            'Disallow: /partners',
            'Disallow: /freelance',
            'Disallow: /accounting',
            'Disallow: /vendor',
            'Disallow: /aktivitas-tim',
            'Disallow: /dokumen',
            'Disallow: /kuitansi-tim',
            'Disallow: /kuitansi-partner',
            '',
            'Sitemap: ' . url('/sitemap.xml'),
        ];

        return response(implode("\n", $lines) . "\n", 200)
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
