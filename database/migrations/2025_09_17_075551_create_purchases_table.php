<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('purchases', function (Blueprint $table) {
            $table->string('kode_purchase')->primary();
            $table->dateTime('tanggal_purchase');
            $table->string('supplier');
            $table->string('kode_kategori')->nullable();
            $table->foreign('kode_kategori')->references('kode_kategori')->on('categories')->onDelete('set null');
            $table->string('kode_account');
            $table->foreign('kode_account')->references('kode_account')->on('accounts')->onDelete('cascade');
            $table->enum('status_transaksi', ['AKTIF', 'BATAL'])->default('AKTIF');
            $table->enum('status_pembayaran', ['LUNAS', 'PENDING'])->default('PENDING');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchases');
    }
};
