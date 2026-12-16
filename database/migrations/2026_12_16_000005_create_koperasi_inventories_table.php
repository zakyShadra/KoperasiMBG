<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('koperasi_inventories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('koperasi_product_id')->unique()->constrained('koperasi_products')->cascadeOnDelete();
            $table->unsignedInteger('current_stock')->default(0);
            $table->timestamp('last_movement_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('koperasi_inventories');
    }
};
