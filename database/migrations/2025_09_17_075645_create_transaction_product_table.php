<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('transaction_product', function (Blueprint $table) {
            $table->id();
            $table->string('kode_transaksi');
            $table->string('kode_produk');
            $table->integer('jumlah');
            $table->decimal('harga', 15, 2);
            $table->decimal('total', 15, 2);
            $table->decimal('harga_modal', 15, 2)->default(0);
            $table->decimal('laba', 15, 2)->default(0);
            $table->decimal('laba_terbayar', 15, 2)->default(0);
            $table->decimal('total_terbayar', 15, 2)->default(0);
            $table->timestamps();

            $table->foreign('kode_transaksi')->references('kode_transaksi')->on('transactions')->onDelete('cascade');
            $table->foreign('kode_produk')->references('kode_produk')->on('products')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_product');
    }
};
