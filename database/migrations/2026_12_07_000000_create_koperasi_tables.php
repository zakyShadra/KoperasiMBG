<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('KATEGORI', function (Blueprint $table) {
            $table->increments('ID_KATEGORI');
            $table->string('NAMA_KATEGORI', 100);
            $table->string('DESKRIPSI', 255)->nullable();
        });

        Schema::create('SATUAN', function (Blueprint $table) {
            $table->increments('ID_SATUAN');
            $table->string('NAMA_SATUAN', 50);
            $table->string('SINGKATAN', 10)->nullable();
        });

        Schema::create('WARKOP_TABLE', function (Blueprint $table) {
            $table->increments('ID_MEJA');
            $table->string('NOMOR_MEJA', 10);
            $table->string('KODE_QR', 100);
            $table->string('STATUS', 20);
        });

        Schema::create('KOPERASI_PRODUCT', function (Blueprint $table) {
            $table->increments('ID_PRODUK_KOPERASI');
            $table->integer('ID_KATEGORI');
            $table->integer('ID_SATUAN');
            $table->string('KODE_BARANG', 50);
            $table->string('NAMA_BARANG', 150);
            $table->string('BARCODE', 50)->nullable();
            $table->decimal('HARGA_BELI', 15, 2)->nullable();
            $table->decimal('HARGA_JUAL', 15, 2);
            $table->foreign('ID_KATEGORI')->references('ID_KATEGORI')->on('KATEGORI');
            $table->foreign('ID_SATUAN')->references('ID_SATUAN')->on('SATUAN');
        });

        Schema::create('WARKOP_PRODUCT', function (Blueprint $table) {
            $table->increments('ID_PRODUK_WARKOP');
            $table->integer('ID_KATEGORI');
            $table->integer('ID_SATUAN');
            $table->string('KODE_BARANG', 50)->nullable();
            $table->string('NAMA_MENU', 150);
            $table->string('BARCODE', 50)->nullable();
            $table->decimal('HARGA_JUAL', 15, 2);
            $table->boolean('STATUS_TERSEDIA');
            $table->foreign('ID_KATEGORI')->references('ID_KATEGORI')->on('KATEGORI');
            $table->foreign('ID_SATUAN')->references('ID_SATUAN')->on('SATUAN');
        });

        Schema::create('KOPERASI_INVENTORY', function (Blueprint $table) {
            $table->integer('ID_PRODUK_KOPERASI')->primary();
            $table->integer('STOK_SAAT_INI');
            $table->integer('STOK_MINIMUM');
            $table->dateTime('TERAKHIR_DIPERBARUI')->nullable();
            $table->foreign('ID_PRODUK_KOPERASI')->references('ID_PRODUK_KOPERASI')->on('KOPERASI_PRODUCT');
        });

        Schema::create('WARKOP_INVENTORY', function (Blueprint $table) {
            $table->integer('ID_PRODUK_WARKOP')->primary();
            $table->integer('STOK_SAAT_INI');
            $table->integer('STOK_MINIMUM');
            $table->dateTime('TERAKHIR_DIPERBARUI')->nullable();
            $table->foreign('ID_PRODUK_WARKOP')->references('ID_PRODUK_WARKOP')->on('WARKOP_PRODUCT');
        });

        Schema::create('PURCHASE_REQUEST', function (Blueprint $table) {
            $table->increments('ID_PERMINTAAN');
            $table->integer('ID_USER_GUDANG');
            $table->string('NOMOR_PERMINTAAN', 30);
            $table->date('TANGGAL_PERMINTAAN');
            $table->string('STATUS', 30);
            $table->text('CATATAN')->nullable();
            $table->foreign('ID_USER_GUDANG')->references('ID_USER')->on('USER');
        });

        Schema::create('PURCHASE_REQUEST_ITEM', function (Blueprint $table) {
            $table->integer('ID_PERMINTAAN');
            $table->integer('ID_PRODUK_KOPERASI');
            $table->integer('JUMLAH_DIMINTA');
            $table->string('KETERANGAN', 255)->nullable();
            $table->primary(['ID_PERMINTAAN', 'ID_PRODUK_KOPERASI']);
            $table->foreign('ID_PERMINTAAN')->references('ID_PERMINTAAN')->on('PURCHASE_REQUEST');
            $table->foreign('ID_PRODUK_KOPERASI')->references('ID_PRODUK_KOPERASI')->on('KOPERASI_PRODUCT');
        });

        Schema::create('PURCHASE_ORDER', function (Blueprint $table) {
            $table->increments('ID_PENGAJUAN');
            $table->integer('ID_PERMINTAAN')->nullable();
            $table->integer('ID_USER_FINANCE');
            $table->integer('ID_USER_MANAGER')->nullable();
            $table->string('NOMOR_PENGAJUAN', 30);
            $table->date('TANGGAL_PENGAJUAN');
            $table->string('STATUS', 30);
            $table->date('TANGGAL_KEPUTUSAN')->nullable();
            $table->string('CATATAN_KEPUTUSAN', 255)->nullable();
            $table->foreign('ID_PERMINTAAN')->references('ID_PERMINTAAN')->on('PURCHASE_REQUEST');
            $table->foreign('ID_USER_FINANCE')->references('ID_USER')->on('USER');
            $table->foreign('ID_USER_MANAGER')->references('ID_USER')->on('USER');
        });

        Schema::create('PURCHASE_ORDER_ITEM', function (Blueprint $table) {
            $table->integer('ID_PENGAJUAN');
            $table->integer('ID_PRODUK_KOPERASI');
            $table->integer('JUMLAH_DIPESAN');
            $table->decimal('HARGA_SATUAN', 15, 2);
            $table->decimal('SUBTOTAL', 15, 2)->nullable();
            $table->primary(['ID_PENGAJUAN', 'ID_PRODUK_KOPERASI']);
            $table->foreign('ID_PENGAJUAN')->references('ID_PENGAJUAN')->on('PURCHASE_ORDER');
            $table->foreign('ID_PRODUK_KOPERASI')->references('ID_PRODUK_KOPERASI')->on('KOPERASI_PRODUCT');
        });

        Schema::create('GOODS_RECEIPT', function (Blueprint $table) {
            $table->increments('ID_PENERIMAAN');
            $table->integer('ID_PENGAJUAN');
            $table->integer('ID_USER_GUDANG');
            $table->string('NOMOR_PENERIMAAN', 30);
            $table->date('TANGGAL_TERIMA');
            $table->string('CATATAN', 255)->nullable();
            $table->foreign('ID_PENGAJUAN')->references('ID_PENGAJUAN')->on('PURCHASE_ORDER');
            $table->foreign('ID_USER_GUDANG')->references('ID_USER')->on('USER');
        });

        Schema::create('GOODS_RECEIPT_ITEM', function (Blueprint $table) {
            $table->integer('ID_PENERIMAAN');
            $table->integer('ID_PRODUK_KOPERASI');
            $table->integer('JUMLAH_DITERIMA');
            $table->primary(['ID_PENERIMAAN', 'ID_PRODUK_KOPERASI']);
            $table->foreign('ID_PENERIMAAN')->references('ID_PENERIMAAN')->on('GOODS_RECEIPT');
            $table->foreign('ID_PRODUK_KOPERASI')->references('ID_PRODUK_KOPERASI')->on('KOPERASI_PRODUCT');
        });

        Schema::create('STOCKTAKE', function (Blueprint $table) {
            $table->increments('ID_OPNAME');
            $table->integer('ID_USER_GUDANG');
            $table->integer('ID_USER_FINANCE')->nullable();
            $table->string('NOMOR_OPNAME', 30);
            $table->date('TANGGAL_OPNAME');
            $table->string('STATUS', 30);
            $table->string('CATATAN_FINANCE', 255)->nullable();
            $table->date('TANGGAL_VERIFIKASI')->nullable();
            $table->foreign('ID_USER_GUDANG')->references('ID_USER')->on('USER');
            $table->foreign('ID_USER_FINANCE')->references('ID_USER')->on('USER');
        });

        Schema::create('STOCKTAKE_ITEM', function (Blueprint $table) {
            $table->integer('ID_OPNAME');
            $table->integer('ID_PRODUK_KOPERASI');
            $table->integer('STOK_SISTEM');
            $table->integer('STOK_FISIK');
            $table->integer('SELISIH');
            $table->primary(['ID_OPNAME', 'ID_PRODUK_KOPERASI']);
            $table->foreign('ID_OPNAME')->references('ID_OPNAME')->on('STOCKTAKE');
            $table->foreign('ID_PRODUK_KOPERASI')->references('ID_PRODUK_KOPERASI')->on('KOPERASI_PRODUCT');
        });

        Schema::create('KOPERASI_STOCK_MOVEMENT', function (Blueprint $table) {
            $table->increments('ID_PERGERAKAN_KOPERASI');
            $table->integer('ID_PRODUK_KOPERASI');
            $table->integer('ID_USER');
            $table->string('JENIS_PERGERAKAN', 20);
            $table->integer('JUMLAH');
            $table->integer('STOK_SEBELUM')->nullable();
            $table->integer('STOK_SESUDAH')->nullable();
            $table->string('SUMBER', 30)->nullable();
            $table->integer('REFERENSI_ID')->nullable();
            $table->dateTime('TANGGAL');
            $table->foreign('ID_PRODUK_KOPERASI')->references('ID_PRODUK_KOPERASI')->on('KOPERASI_PRODUCT');
            $table->foreign('ID_USER')->references('ID_USER')->on('USER');
        });

        Schema::create('WARKOP_STOCK_MOVEMENT', function (Blueprint $table) {
            $table->increments('ID_PERGERAKAN_WARKOP');
            $table->integer('ID_PRODUK_WARKOP');
            $table->integer('ID_USER')->nullable();
            $table->string('JENIS_PERGERAKAN', 20);
            $table->integer('JUMLAH');
            $table->integer('STOK_SEBELUM')->nullable();
            $table->integer('STOK_SESUDAH')->nullable();
            $table->string('SUMBER', 30)->nullable();
            $table->integer('REFERENSI_ID')->nullable();
            $table->dateTime('TANGGAL');
            $table->foreign('ID_PRODUK_WARKOP')->references('ID_PRODUK_WARKOP')->on('WARKOP_PRODUCT');
            $table->foreign('ID_USER')->references('ID_USER')->on('USER');
        });

        Schema::create('WARKOP_ORDER', function (Blueprint $table) {
            $table->increments('ID_PESANAN');
            $table->integer('ID_MEJA')->nullable();
            $table->integer('ID_USER_BARISTA')->nullable();
            $table->string('NOMOR_PESANAN', 30);
            $table->string('NAMA_PELANGGAN', 100)->nullable();
            $table->string('SUMBER_PESANAN', 20);
            $table->string('STATUS', 30);
            $table->decimal('TOTAL_HARGA', 15, 2);
            $table->dateTime('TANGGAL_PESANAN');
            $table->foreign('ID_MEJA')->references('ID_MEJA')->on('WARKOP_TABLE');
            $table->foreign('ID_USER_BARISTA')->references('ID_USER')->on('USER');
        });

        Schema::create('WARKOP_ORDER_ITEM', function (Blueprint $table) {
            $table->integer('ID_PESANAN');
            $table->integer('ID_PRODUK_WARKOP');
            $table->integer('JUMLAH');
            $table->decimal('HARGA_SATUAN', 15, 2);
            $table->decimal('SUBTOTAL', 15, 2)->nullable();
            $table->primary(['ID_PESANAN', 'ID_PRODUK_WARKOP']);
            $table->foreign('ID_PESANAN')->references('ID_PESANAN')->on('WARKOP_ORDER');
            $table->foreign('ID_PRODUK_WARKOP')->references('ID_PRODUK_WARKOP')->on('WARKOP_PRODUCT');
        });

        Schema::create('PAYMENT', function (Blueprint $table) {
            $table->increments('ID_PEMBAYARAN');
            $table->integer('ID_PESANAN');
            $table->string('METODE_PEMBAYARAN', 20);
            $table->decimal('JUMLAH_BAYAR', 15, 2);
            $table->string('STATUS', 20);
            $table->dateTime('TANGGAL_BAYAR')->nullable();
            $table->foreign('ID_PESANAN')->references('ID_PESANAN')->on('WARKOP_ORDER');
        });

        Schema::create('KOPERASI_SALE', function (Blueprint $table) {
            $table->increments('ID_PENJUALAN');
            $table->integer('ID_USER_GUDANG');
            $table->string('NOMOR_PENJUALAN', 30);
            $table->string('NAMA_PEMBELI', 100);
            $table->string('JENIS_PEMBELI', 50)->nullable();
            $table->dateTime('TANGGAL_PENJUALAN');
            $table->decimal('TOTAL_HARGA', 15, 2);
            $table->string('STATUS', 20);
            $table->foreign('ID_USER_GUDANG')->references('ID_USER')->on('USER');
        });

        Schema::create('KOPERASI_SALE_ITEM', function (Blueprint $table) {
            $table->integer('ID_PENJUALAN');
            $table->integer('ID_PRODUK_KOPERASI');
            $table->integer('JUMLAH');
            $table->decimal('HARGA_SATUAN', 15, 2);
            $table->decimal('SUBTOTAL', 15, 2)->nullable();
            $table->primary(['ID_PENJUALAN', 'ID_PRODUK_KOPERASI']);
            $table->foreign('ID_PENJUALAN')->references('ID_PENJUALAN')->on('KOPERASI_SALE');
            $table->foreign('ID_PRODUK_KOPERASI')->references('ID_PRODUK_KOPERASI')->on('KOPERASI_PRODUCT');
        });

        Schema::create('FINANCIAL_TRANSACTION', function (Blueprint $table) {
            $table->increments('ID_TRANSAKSI_KEUANGAN');
            $table->integer('ID_USER_FINANCE');
            $table->integer('ID_PENJUALAN')->nullable();
            $table->integer('ID_PENGAJUAN')->nullable();
            $table->string('JENIS_TRANSAKSI', 20);
            $table->date('TANGGAL_TRANSAKSI');
            $table->decimal('NOMINAL', 15, 2);
            $table->string('KETERANGAN', 255)->nullable();
            $table->foreign('ID_USER_FINANCE')->references('ID_USER')->on('USER');
            $table->foreign('ID_PENJUALAN')->references('ID_PENJUALAN')->on('KOPERASI_SALE');
            $table->foreign('ID_PENGAJUAN')->references('ID_PENGAJUAN')->on('PURCHASE_ORDER');
        });

        Schema::create('NOTIFICATION', function (Blueprint $table) {
            $table->increments('ID_NOTIFIKASI');
            $table->integer('ID_USER');
            $table->string('JENIS_NOTIFIKASI', 30);
            $table->string('JUDUL', 150);
            $table->text('PESAN')->nullable();
            $table->boolean('STATUS_BACA');
            $table->dateTime('TANGGAL');
            $table->foreign('ID_USER')->references('ID_USER')->on('USER');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('NOTIFICATION');
        Schema::dropIfExists('FINANCIAL_TRANSACTION');
        Schema::dropIfExists('KOPERASI_SALE_ITEM');
        Schema::dropIfExists('KOPERASI_SALE');
        Schema::dropIfExists('PAYMENT');
        Schema::dropIfExists('WARKOP_ORDER_ITEM');
        Schema::dropIfExists('WARKOP_ORDER');
        Schema::dropIfExists('WARKOP_STOCK_MOVEMENT');
        Schema::dropIfExists('KOPERASI_STOCK_MOVEMENT');
        Schema::dropIfExists('STOCKTAKE_ITEM');
        Schema::dropIfExists('STOCKTAKE');
        Schema::dropIfExists('GOODS_RECEIPT_ITEM');
        Schema::dropIfExists('GOODS_RECEIPT');
        Schema::dropIfExists('PURCHASE_ORDER_ITEM');
        Schema::dropIfExists('PURCHASE_ORDER');
        Schema::dropIfExists('PURCHASE_REQUEST_ITEM');
        Schema::dropIfExists('PURCHASE_REQUEST');
        Schema::dropIfExists('WARKOP_INVENTORY');
        Schema::dropIfExists('KOPERASI_INVENTORY');
        Schema::dropIfExists('WARKOP_PRODUCT');
        Schema::dropIfExists('KOPERASI_PRODUCT');
        Schema::dropIfExists('WARKOP_TABLE');
        Schema::dropIfExists('SATUAN');
        Schema::dropIfExists('KATEGORI');
    }
};
