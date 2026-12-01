<?php
namespace App\Http\Controllers;

use App\Models\{Costume, Package, VendorProfile};

class PublicController extends Controller
{
    public function companyProfile()
    {
        $packages = Package::where('is_published', true)->where('category', 'penari')->orderBy('sort')->orderBy('price')->get();
        $groups = $packages->groupBy('category');
        $costumes = Costume::where('is_published', true)->orderBy('sort')->orderBy('id')->get();
        return view('public.company-profile', [
            'packages' => $packages,
            'groups' => $groups,
            'costumes' => $costumes,
            'v' => VendorProfile::current(),
        ]);
    }
}
