<?php
namespace App\Http\Controllers;

use App\Models\VendorProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Schema, Storage};

class VendorController extends Controller
{
    public function edit() { return view('vendor.edit', ['v' => VendorProfile::current()]); }

    public function update(Request $r)
    {
        $v = VendorProfile::current();
        $d = $r->validate([
            'name' => 'required|string|max:150', 'tagline' => 'nullable|string|max:200', 'address' => 'nullable|string',
            'email' => 'nullable|email', 'whatsapp' => 'nullable|string|max:30',
            'wa_gateway_url' => 'nullable|url|max:255', 'wa_gateway_token' => 'nullable|string|max:255',
            'bank_name' => 'nullable|string|max:80',
            'bank_account' => 'nullable|string|max:50', 'bank_holder' => 'nullable|string|max:100', 'signer_name' => 'nullable|string|max:100',
            'dana_number' => 'nullable|string|max:50', 'dana_holder' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:80', 'invoice_note' => 'nullable|string',
            'photo' => 'nullable|image|max:3072', 'signature' => 'nullable|image|max:2048',
        ]);
        foreach (['photo', 'signature'] as $f) {
            if ($r->hasFile($f)) {
                if ($v->$f) Storage::disk('public')->delete($v->$f);
                $d[$f] = $r->file($f)->store('vendor', 'public');
            } else unset($d[$f]);
        }
        if (!Schema::hasColumn('vendor_profiles', 'dana_number')) {
            unset($d['dana_number'], $d['dana_holder']);
        }
        $v->update($d);
        return back()->with('ok', 'Profil vendor disimpan.');
    }
}
