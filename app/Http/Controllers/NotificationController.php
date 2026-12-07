<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function index()
    {
        $notifikasi = Notification::where('ID_USER', Auth::id())
            ->orderByDesc('TANGGAL')
            ->paginate(15);

        return view('notifikasi.index', ['notifikasi' => $notifikasi]);
    }
}
