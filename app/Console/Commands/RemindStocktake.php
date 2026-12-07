<?php

namespace App\Console\Commands;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Console\Command;

class RemindStocktake extends Command
{
    protected $signature = 'opname:ingatkan';

    protected $description = 'Kirim pengingat stock opname ke semua user Gudang setiap Jumat';

    public function handle(): int
    {
        if (! today()->isFriday()) {
            $this->info('Hari ini bukan Jumat, pengingat tidak dikirim.');

            return self::SUCCESS;
        }

        $sudahAda = Notification::where('JENIS_NOTIFIKASI', 'pengingat_opname')
            ->whereDate('TANGGAL', today())
            ->exists();

        if ($sudahAda) {
            $this->info('Pengingat opname hari ini sudah dikirim.');

            return self::SUCCESS;
        }

        $gudangIds = User::whereHas('role', fn ($query) => $query->where('NAMA_ROLE', 'gudang'))->pluck('ID_USER');

        foreach ($gudangIds as $userId) {
            Notification::create([
                'ID_USER' => $userId,
                'JENIS_NOTIFIKASI' => 'pengingat_opname',
                'JUDUL' => 'Pengingat stock opname mingguan',
                'PESAN' => 'Hari ini Jumat. Buat dan serahkan stock opname minggu ini bila belum ada.',
                'STATUS_BACA' => 0,
                'TANGGAL' => now(),
            ]);
        }

        $this->info("Pengingat opname dikirim ke {$gudangIds->count()} user Gudang.");

        return self::SUCCESS;
    }
}
