<?php

namespace App\Http\Controllers;

use App\Models\WarkopTable;

class BaristaTableController extends Controller
{
    public function index()
    {
        return view('barista.meja.index', [
            'meja' => WarkopTable::orderBy('NOMOR_MEJA')->get(),
        ]);
    }
}
