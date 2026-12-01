<?php
namespace App\Http\Controllers;

use App\Models\{Costume, Invoice, Package, User, VendorProfile};

class PublicController extends Controller
{
    public function companyProfile()
    {
        $v = VendorProfile::current();
        $packages = Package::where('is_published', true)->where('category', 'penari')->orderBy('sort')->orderBy('price')->get();
        $groups = $packages->groupBy('category');
        $costumes = Costume::where('is_published', true)->orderBy('sort')->orderBy('id')->get();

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
            'v' => $v,
            'waNumber' => $waNumber,
            'waDisplay' => $waDisplay,
            'bookingWaUrl' => $bookingWaUrl,
        ]);
    }
}
