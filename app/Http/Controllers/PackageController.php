<?php
namespace App\Http\Controllers;

use App\Models\Package;
use Illuminate\Http\Request;

class PackageController extends Controller
{
    public function index(Request $r)
    {
        $packages = Package::when($r->category, fn ($q, $c) => $q->where('category', $c))->orderBy('category')->orderBy('sort')->orderBy('name')->get();
        return view('packages.index', compact('packages'));
    }
    public function create() { return view('packages.form', ['package' => new Package(['is_published' => true])]); }
    public function store(Request $r) { Package::create($this->data($r)); return redirect()->route('packages.index')->with('ok', 'Paket ditambahkan.'); }
    public function edit(Package $package) { return view('packages.form', compact('package')); }
    public function update(Request $r, Package $package) { $package->update($this->data($r)); return redirect()->route('packages.index')->with('ok', 'Paket diperbarui.'); }
    public function destroy(Package $package) { $package->delete(); return back()->with('ok', 'Paket dihapus.'); }
    public function toggle(Package $package) { $package->update(['is_published' => !$package->is_published]); return back(); }

    private function data(Request $r): array
    {
        $d = $r->validate([
            'name' => 'required|string|max:150', 'category' => 'required|in:' . implode(',', array_keys(Package::CATEGORIES)),
            'price' => 'required|integer|min:0', 'description' => 'nullable|string', 'items' => 'nullable|string', 'sort' => 'nullable|integer|min:0',
        ]);
        $d['is_published'] = $r->boolean('is_published');
        $d['sort'] = $d['sort'] ?? 0;
        return $d;
    }
}
