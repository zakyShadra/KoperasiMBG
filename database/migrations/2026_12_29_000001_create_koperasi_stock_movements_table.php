<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('koperasi_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('koperasi_product_id')->constrained('koperasi_products')->restrictOnDelete();
            // goods_receipt, manual_in, sale, manual_out, stocktake_adjustment
            $table->string('type', 30)->index();
            // Jumlah sesuai input pengguna (dalam satuan yang dipilih).
            $table->unsignedInteger('quantity');
            $table->foreignId('unit_id')->nullable()->constrained('units')->restrictOnDelete();
            $table->unsignedInteger('conversion_factor')->default(1);
            // Perubahan stok dalam satuan dasar: positif = masuk, negatif = keluar (BR-09).
            $table->integer('base_quantity');
            $table->unsignedInteger('stock_before');
            $table->unsignedInteger('stock_after');
            $table->text('reason')->nullable();
            // Sumber perubahan (penerimaan barang, opname, dll.), polimorfik.
            $table->nullableMorphs('reference');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('moved_at')->index();
            $table->timestamps();

            $table->index(['koperasi_product_id', 'moved_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('koperasi_stock_movements');
    }
};
