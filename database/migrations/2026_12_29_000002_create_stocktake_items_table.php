<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stocktake_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stocktake_id')->constrained('stocktakes')->cascadeOnDelete();
            $table->foreignId('koperasi_product_id')->constrained('koperasi_products')->restrictOnDelete();
            $table->unsignedInteger('system_stock');
            $table->unsignedInteger('physical_stock');
            $table->integer('difference')->default(0);
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->unique(['stocktake_id', 'koperasi_product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stocktake_items');
    }
};
