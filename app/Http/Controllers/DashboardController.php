<?php

namespace App\Http\Controllers;

use App\Models\KoperasiProduct;
use App\Models\Notification;
use App\Models\Stocktake;
use App\Models\WarkopOrder;
use App\Models\WarkopProduct;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $pengingatOpname = false;

        if ($user->role?->NAMA_ROLE === 'gudang' && today()->isFriday()) {
            $pengingatOpname = ! Stocktake::where('STATUS', 'diserahkan')
                ->whereBetween('TANGGAL_OPNAME', [now()->startOfWeek()->toDateString(), now()->endOfWeek()->toDateString()])
                ->exists();
        }

        return view('dashboard', [
            'pengingatOpname' => $pengingatOpname,
            'totalProdukKoperasi' => KoperasiProduct::count(),
            'totalProdukWarkop' => WarkopProduct::count(),
            'pesananHariIni' => WarkopOrder::whereDate('TANGGAL_PESANAN', today())->count(),
            'notifikasiBelumDibaca' => Notification::where('ID_USER', $user->ID_USER)->where('STATUS_BACA', 0)->count(),
            'notifikasi' => Notification::where('ID_USER', $user->ID_USER)->orderByDesc('TANGGAL')->limit(5)->get(),
        ]);
    }
}
