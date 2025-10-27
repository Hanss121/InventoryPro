<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('purchase_product', function (Blueprint $table) {
            $table->id();
            $table->string('kode_purchase');
            $table->string('kode_produk');
            $table->integer('jumlah');
            $table->decimal('harga_beli', 15, 2);
            $table->decimal('total', 15, 2);
            $table->timestamps();

            $table->foreign('kode_purchase')->references('kode_purchase')->on('purchases')->onDelete('cascade');
            $table->foreign('kode_produk')->references('kode_produk')->on('products')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_product');
    }
};
