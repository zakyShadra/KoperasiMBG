<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\KoperasiInventory;
use App\Models\KoperasiProduct;
use App\Models\Satuan;
use App\Models\WarkopInventory;
use App\Models\WarkopProduct;
use App\Models\WarkopTable;
use App\Services\StockService;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $kategori = [];
        foreach ([
            ['NAMA_KATEGORI' => 'Makanan', 'DESKRIPSI' => 'Bahan makanan dan makanan kemasan.'],
            ['NAMA_KATEGORI' => 'Minuman', 'DESKRIPSI' => 'Minuman kemasan dan bahan minuman.'],
            ['NAMA_KATEGORI' => 'ATK', 'DESKRIPSI' => 'Alat tulis kantor.'],
            ['NAMA_KATEGORI' => 'Kebersihan', 'DESKRIPSI' => 'Peralatan dan bahan kebersihan.'],
            ['NAMA_KATEGORI' => 'Peralatan', 'DESKRIPSI' => 'Peralatan dapur dan warkop.'],
        ] as $data) {
            $kategori[$data['NAMA_KATEGORI']] = Kategori::create($data)->ID_KATEGORI;
        }

        $satuan = [];
        foreach ([
            ['NAMA_SATUAN' => 'Pcs', 'SINGKATAN' => 'pcs'],
            ['NAMA_SATUAN' => 'Box', 'SINGKATAN' => 'box'],
            ['NAMA_SATUAN' => 'Kilogram', 'SINGKATAN' => 'kg'],
            ['NAMA_SATUAN' => 'Liter', 'SINGKATAN' => 'L'],
        ] as $data) {
            $satuan[$data['SINGKATAN']] = Satuan::create($data)->ID_SATUAN;
        }

        $produkKoperasi = [
            ['kode' => 'KOP-001', 'nama' => 'Beras', 'barcode' => '899100000001', 'kategori' => 'Makanan', 'satuan' => 'kg', 'beli' => 12000, 'jual' => 14000, 'stok' => 50, 'min' => 10],
            ['kode' => 'KOP-002', 'nama' => 'Gula', 'barcode' => '899100000002', 'kategori' => 'Makanan', 'satuan' => 'kg', 'beli' => 16000, 'jual' => 18000, 'stok' => 40, 'min' => 10],
            ['kode' => 'KOP-003', 'nama' => 'Minyak Goreng', 'barcode' => '899100000003', 'kategori' => 'Makanan', 'satuan' => 'L', 'beli' => 35000, 'jual' => 40000, 'stok' => 30, 'min' => 5],
            ['kode' => 'KOP-004', 'nama' => 'Mie Instan', 'barcode' => '899100000004', 'kategori' => 'Makanan', 'satuan' => 'pcs', 'beli' => 2800, 'jual' => 3500, 'stok' => 100, 'min' => 20],
            ['kode' => 'KOP-005', 'nama' => 'Teh', 'barcode' => '899100000005', 'kategori' => 'Minuman', 'satuan' => 'box', 'beli' => 8000, 'jual' => 10000, 'stok' => 25, 'min' => 5],
            ['kode' => 'KOP-006', 'nama' => 'Kopi', 'barcode' => '899100000006', 'kategori' => 'Minuman', 'satuan' => 'pcs', 'beli' => 12000, 'jual' => 15000, 'stok' => 20, 'min' => 10],
            ['kode' => 'KOP-007', 'nama' => 'Sabun', 'barcode' => '899100000007', 'kategori' => 'Kebersihan', 'satuan' => 'pcs', 'beli' => 4000, 'jual' => 5000, 'stok' => 10, 'min' => 10],
            ['kode' => 'KOP-008', 'nama' => 'Buku Tulis', 'barcode' => '899100000008', 'kategori' => 'ATK', 'satuan' => 'pcs', 'beli' => 5000, 'jual' => 7000, 'stok' => 60, 'min' => 15],
        ];

        foreach ($produkKoperasi as $data) {
            $produk = KoperasiProduct::create([
                'ID_KATEGORI' => $kategori[$data['kategori']],
                'ID_SATUAN' => $satuan[$data['satuan']],
                'KODE_BARANG' => $data['kode'],
                'NAMA_BARANG' => $data['nama'],
                'BARCODE' => $data['barcode'],
                'HARGA_BELI' => $data['beli'],
                'HARGA_JUAL' => $data['jual'],
            ]);

            KoperasiInventory::create([
                'ID_PRODUK_KOPERASI' => $produk->ID_PRODUK_KOPERASI,
                'STOK_SAAT_INI' => $data['stok'],
                'STOK_MINIMUM' => $data['min'],
                'TERAKHIR_DIPERBARUI' => now(),
            ]);

            StockService::checkLowKoperasi($produk);
        }

        $produkWarkop = [
            ['kode' => 'WRK-001', 'nama' => 'Kopi Tubruk', 'kategori' => 'Minuman', 'satuan' => 'pcs', 'jual' => 8000, 'stok' => 40, 'min' => 10],
            ['kode' => 'WRK-002', 'nama' => 'Es Teh', 'kategori' => 'Minuman', 'satuan' => 'pcs', 'jual' => 5000, 'stok' => 30, 'min' => 10],
            ['kode' => 'WRK-003', 'nama' => 'Indomie Goreng', 'kategori' => 'Makanan', 'satuan' => 'pcs', 'jual' => 12000, 'stok' => 50, 'min' => 10],
            ['kode' => 'WRK-004', 'nama' => 'Nasi Goreng', 'kategori' => 'Makanan', 'satuan' => 'pcs', 'jual' => 15000, 'stok' => 20, 'min' => 5],
            ['kode' => 'WRK-005', 'nama' => 'Pisang Goreng', 'kategori' => 'Makanan', 'satuan' => 'pcs', 'jual' => 10000, 'stok' => 25, 'min' => 5],
        ];

        foreach ($produkWarkop as $data) {
            $produk = WarkopProduct::create([
                'ID_KATEGORI' => $kategori[$data['kategori']],
                'ID_SATUAN' => $satuan[$data['satuan']],
                'KODE_BARANG' => $data['kode'],
                'NAMA_MENU' => $data['nama'],
                'HARGA_JUAL' => $data['jual'],
                'STATUS_TERSEDIA' => true,
            ]);

            WarkopInventory::create([
                'ID_PRODUK_WARKOP' => $produk->ID_PRODUK_WARKOP,
                'STOK_SAAT_INI' => $data['stok'],
                'STOK_MINIMUM' => $data['min'],
                'TERAKHIR_DIPERBARUI' => now(),
            ]);

            StockService::checkLowWarkop($produk);
        }

        WarkopTable::create([
            'NOMOR_MEJA' => '1',
            'KODE_QR' => 'MEJA-01',
            'STATUS' => 'tersedia',
        ]);
    }
}
