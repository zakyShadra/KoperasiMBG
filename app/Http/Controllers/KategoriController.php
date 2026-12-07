<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use Illuminate\Http\Request;

class KategoriController extends Controller
{
    public function index(Request $request)
    {
        $kategori = Kategori::when($request->q, fn ($query) => $query->where('NAMA_KATEGORI', 'like', '%'.$request->q.'%'))
            ->orderBy('NAMA_KATEGORI')
            ->paginate(10)
            ->withQueryString();

        return view('kategori.index', ['kategori' => $kategori, 'q' => $request->q]);
    }

    public function create()
    {
        return view('kategori.form', ['kategori' => new Kategori]);
    }

    public function store(Request $request)
    {
        Kategori::create($request->validate([
            'NAMA_KATEGORI' => ['required', 'string', 'max:100'],
            'DESKRIPSI' => ['nullable', 'string', 'max:255'],
        ]));

        return redirect()->route('kategori.index')->with('sukses', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Kategori $kategori)
    {
        return view('kategori.form', ['kategori' => $kategori]);
    }

    public function update(Request $request, Kategori $kategori)
    {
        $kategori->update($request->validate([
            'NAMA_KATEGORI' => ['required', 'string', 'max:100'],
            'DESKRIPSI' => ['nullable', 'string', 'max:255'],
        ]));

        return redirect()->route('kategori.index')->with('sukses', 'Kategori berhasil diubah.');
    }

    public function destroy(Kategori $kategori)
    {
        if ($kategori->koperasiProducts()->exists() || $kategori->warkopProducts()->exists()) {
            return back()->withErrors(['kategori' => 'Kategori masih dipakai produk, tidak bisa dihapus.']);
        }

        $kategori->delete();

        return redirect()->route('kategori.index')->with('sukses', 'Kategori berhasil dihapus.');
    }
}
