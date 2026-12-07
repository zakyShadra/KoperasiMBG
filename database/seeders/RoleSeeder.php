<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        Role::insert([
            ['NAMA_ROLE' => 'direktur', 'DESKRIPSI' => 'Pimpinan koperasi, hanya bisa melihat data.'],
            ['NAMA_ROLE' => 'manager', 'DESKRIPSI' => 'Mengelola operasional dan menyetujui pengajuan.'],
            ['NAMA_ROLE' => 'finance', 'DESKRIPSI' => 'Mengelola keuangan dan pengajuan pembelian.'],
            ['NAMA_ROLE' => 'gudang', 'DESKRIPSI' => 'Mengelola stok, permintaan, dan penerimaan barang.'],
            ['NAMA_ROLE' => 'barista', 'DESKRIPSI' => 'Melayani pesanan warkop.'],
            ['NAMA_ROLE' => 'pelanggan', 'DESKRIPSI' => 'Pelanggan warkop, tidak login ke dashboard.'],
        ]);
    }
}
