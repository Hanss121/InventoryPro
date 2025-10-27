<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->string('kode_transaksi')->primary();
            $table->dateTime('tanggal_transaksi');
            $table->enum('tipe_transaksi', ['UMUM', 'Distributor', 'Khusus']);
            $table->string('kode_account');
            $table->foreign('kode_account')->references('kode_account')->on('accounts')->onDelete('cascade');
            $table->enum('status_pembayaran', ['LUNAS', 'PENDING']);
            $table->decimal('total_transaksi', 15, 2)->default(0);
            $table->decimal('nominal_pembayaran', 15, 2)->default(0);
            $table->decimal('diskon_transaksi', 15, 2)->default(0);
            $table->decimal('ongkir', 15, 2)->default(0);
            $table->string('nama_pembeli')->nullable();
            $table->string('no_hp')->nullable();
            $table->text('catatan')->nullable();
            $table->enum('status_barang', ['pre-order', 'antri', 'kirim', 'diambil'])->default('antri');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('kode_kategori')->nullable();
            $table->foreign('kode_kategori')->references('kode_kategori')->on('categories')->onDelete('set null');
            $table->enum('status_transaksi', ['AKTIF', 'BATAL'])->default('AKTIF');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
