<?php

namespace App\Http\Controllers;

use App\Models\Costume;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CostumeController extends Controller
{
    public function index(Request $r)
    {
        $costumes = Costume::when($r->category, fn ($q, $c) => $q->where('category', $c))
            ->orderBy('sort')->orderBy('id')->get();
        return view('costumes.index', compact('costumes'));
    }

    public function create()
    {
        return view('costumes.form', ['costume' => new Costume(['is_published' => true, 'category' => 'lakon'])]);
    }

    public function store(Request $r)
    {
        $d = $this->data($r);
        if ($r->hasFile('photo')) {
            $d['photo'] = $r->file('photo')->store('costumes', 'public');
        }
        Costume::create($d);
        return redirect()->route('costumes.index')->with('ok', 'Katalog tokoh / kostum ditambahkan.');
    }

    public function edit(Costume $costume)
    {
        return view('costumes.form', compact('costume'));
    }

    public function update(Request $r, Costume $costume)
    {
        $d = $this->data($r);
        if ($r->hasFile('photo')) {
            if ($costume->photo) Storage::disk('public')->delete($costume->photo);
            $d['photo'] = $r->file('photo')->store('costumes', 'public');
        }
        $costume->update($d);
        return redirect()->route('costumes.index')->with('ok', 'Katalog tokoh / kostum diperbarui.');
    }

    public function destroy(Costume $costume)
    {
        if ($costume->photo) Storage::disk('public')->delete($costume->photo);
        $costume->delete();
        return back()->with('ok', 'Item katalog dihapus.');
    }

    public function toggle(Costume $costume)
    {
        $costume->update(['is_published' => !$costume->is_published]);
        return back();
    }

    private function data(Request $r): array
    {
        $d = $r->validate([
            'name' => 'required|string|max:150',
            'category' => 'required|in:' . implode(',', array_keys(Costume::CATEGORIES)),
            'description' => 'nullable|string|max:2000',
            'photo' => 'nullable|image|max:5120',
            'sort' => 'nullable|integer|min:0',
        ]);
        unset($d['photo']);
        $d['is_published'] = $r->boolean('is_published');
        $d['sort'] = $d['sort'] ?? 0;
        return $d;
    }
}
