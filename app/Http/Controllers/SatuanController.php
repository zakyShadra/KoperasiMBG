<?php

namespace App\Http\Controllers;

use App\Models\Satuan;
use Illuminate\Http\Request;

class SatuanController extends Controller
{
    public function index(Request $request)
    {
        $satuan = Satuan::when($request->q, fn ($query) => $query->where('NAMA_SATUAN', 'like', '%'.$request->q.'%'))
            ->orderBy('NAMA_SATUAN')
            ->paginate(10)
            ->withQueryString();

        return view('satuan.index', ['satuan' => $satuan, 'q' => $request->q]);
    }

    public function create()
    {
        return view('satuan.form', ['satuan' => new Satuan]);
    }

    public function store(Request $request)
    {
        Satuan::create($request->validate([
            'NAMA_SATUAN' => ['required', 'string', 'max:50'],
            'SINGKATAN' => ['nullable', 'string', 'max:10'],
        ]));

        return redirect()->route('satuan.index')->with('sukses', 'Satuan berhasil ditambahkan.');
    }

    public function edit(Satuan $satuan)
    {
        return view('satuan.form', ['satuan' => $satuan]);
    }

    public function update(Request $request, Satuan $satuan)
    {
        $satuan->update($request->validate([
            'NAMA_SATUAN' => ['required', 'string', 'max:50'],
            'SINGKATAN' => ['nullable', 'string', 'max:10'],
        ]));

        return redirect()->route('satuan.index')->with('sukses', 'Satuan berhasil diubah.');
    }

    public function destroy(Satuan $satuan)
    {
        if ($satuan->koperasiProducts()->exists() || $satuan->warkopProducts()->exists()) {
            return back()->withErrors(['satuan' => 'Satuan masih dipakai produk, tidak bisa dihapus.']);
        }

        $satuan->delete();

        return redirect()->route('satuan.index')->with('sukses', 'Satuan berhasil dihapus.');
    }
}
