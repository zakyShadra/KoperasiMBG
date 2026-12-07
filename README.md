# Aplikasi Koperasi MBG

Aplikasi koperasi dan warkop untuk Proyek 3 (GejasGejus), dibangun dengan Laravel 13, PHP 8.5, dan SQLite. Mencakup pencatatan stok koperasi, alur pembelian dengan approval, stock opname, keuangan, laporan, serta katalog dan pesanan warkop.

![Dashboard Manager](docs/shot-dashboard.png)

## Menjalankan dari clone segar

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

Lalu buka http://127.0.0.1:8000.

Catatan:

- Folder `public/build` masuk `.gitignore`, jadi `npm run build` wajib dijalankan, kalau tidak halaman tampil tanpa CSS.
- Pengingat stock opname dijadwalkan setiap Jumat pukul 08.00 (`opname:ingatkan`). Supaya berjalan otomatis, pasang cron yang memanggil `php artisan schedule:run` setiap menit. Tanpa cron, pengingat tidak terkirim sendiri, tapi perintahnya tetap bisa dijalankan manual: `php artisan opname:ingatkan`.
- Pengujian: `php artisan test` (69 test, 425 assertions).

## Akun demo

Semua akun memakai password `koperasi123`:

| Email | Role |
| --- | --- |
| direktur@koperasi.test | Direktur |
| manager@koperasi.test | Manager |
| finance@koperasi.test | Finance |
| gudang@koperasi.test | Gudang |
| barista@koperasi.test | Barista |

Meja demo warkop: MEJA-01, tautan pesan http://127.0.0.1:8000/warkop/meja/MEJA-01.

## Fitur per role

- **Direktur:** melihat dashboard dan semua laporan, tanpa bisa mengubah data apa pun (read-only).
- **Manager:** menyetujui atau menolak pengajuan pembelian, melihat board pesanan barista tanpa bisa mengubah status, menerima notifikasi pengajuan, penjualan, dan opname.
- **Finance:** membuat pengajuan pembelian, mencatat transaksi keuangan (uang masuk dan keluar), memverifikasi atau mengembalikan stock opname dengan catatan.
- **Gudang:** mengelola master data (kategori, satuan, produk) dan stok, membuat permintaan kebutuhan, menerima barang (goods receipt), serta membuat dan menyerahkan stock opname.
- **Barista:** mengelola board pesanan warkop (baru, diproses, selesai, batal), mencatat pesanan manual walk-in dan ShopeeFood, serta melihat daftar meja.
- **Publik (tanpa login):** melihat katalog warkop, memesan dine-in dari tautan meja, dan melihat status pesanan.

![Katalog Warkop](docs/shot-warkop.png)

## Alur utama

**Pembelian:** Gudang membuat permintaan kebutuhan dan mengajukannya. Finance membuat pengajuan pembelian dari permintaan itu (atau mandiri) lalu men-submit. Manager menyetujui atau menolak. Kalau disetujui, Gudang mencatat penerimaan barang (goods receipt, bisa sebagian), stok bertambah dan pengajuan selesai saat jumlah terpenuhi. Goods receipt sebelum persetujuan ditolak.

**Stock opname:** Gudang membuat draft opname (stok sistem terisi otomatis, selisih dihitung), lalu menyerahkan ke Finance. Finance memverifikasi (stok menyesuaikan hasil hitung fisik dan tercatat sebagai movement) atau mengembalikan dengan catatan wajib; opname yang dikembalikan tidak bisa diedit, Gudang membuat opname baru. Setiap Jumat ada pengingat opname untuk Gudang.

**Warkop:** Pelanggan pesan dine-in dari tautan meja tanpa login (atau Barista mencatat pesanan walk-in dan ShopeeFood secara manual). Pesanan muncul di board Barista, lalu diproses sampai selesai. Pesanan warkop hanya memakai stok warkop dan tidak mengubah stok koperasi, begitu pula sebaliknya.

## Laporan

Empat laporan di menu Laporan: RPT-01 Persediaan, RPT-02 Pergerakan Stok, RPT-03 Keuangan, RPT-04 Stock Opname. Semua laporan bisa difilter (pencarian, tanggal, jenis) dan diekspor; filter ikut terbawa saat berpindah halaman (pagination).

## Catatan jujur

- **Ekspor Excel berupa CSV**, bukan file `.xlsx` asli. Ekspor PDF tersedia untuk laporan keuangan dan laporan lainnya yang menyediakan tombol PDF.
- **QR meja berupa tautan**, bukan gambar QR. Pelanggan membuka tautan meja (misalnya `/warkop/meja/MEJA-01`) untuk memesan; tidak ada gambar QR yang dicetak dari aplikasi.
- **Barcode diinput manual** lewat kolom barcode pada form barang masuk dan penerimaan barang (atau pilih produk dari daftar). Tidak ada integrasi scanner hardware.
- **Pembayaran ShopeeFood tidak diproses aplikasi.** Pesanan ShopeeFood hanya dicatat tanpa nama pelanggan dan tanpa pembayaran.
- **Penomoran dokumen dari hitungan harian** (misalnya `PR-20261207-001` dihitung dari jumlah dokumen hari itu ditambah satu). Dua dokumen yang dibuat bersamaan di hari yang sama bisa mendapat nomor yang sama.
- **Pembayaran pesanan warkop yang dibatalkan tidak di-refund** oleh aplikasi; stok dikembalikan, tapi pembayaran yang sudah tercatat tetap ada.
- **Notifikasi stok menipis** didedup berdasarkan nama produk, jadi produk yang namanya sama bisa berbagi satu notifikasi.
- Total nilai selisih pada **RPT-04** dihitung sebagai jumlah nilai absolut selisih tiap item dikali harga beli.
- Aplikasi memakai `dompdf` yang dipasang dengan `--ignore-platform-req` karena batasan versi PHP pada salah satu dependensinya; jangan jalankan `composer update` untuk paket itu tanpa memeriksa ulang.
