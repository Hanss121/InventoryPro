<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('cash_flows', function (Blueprint $table) {
            $table->string('kode')->primary(); // primary key berupa kode unik
            $table->dateTime('tanggal');
            $table->enum('tipe', ['Pemasukan', 'Pengeluaran']);
            $table->string('judul')->nullable(); // tanpa ->change()
            $table->decimal('jumlah', 15, 2);
            $table->string('kode_account'); // account terkait misal Cash, Bank BRI , Bank BCA
            $table->foreign('kode_account')->references('kode_account')->on('accounts')->onDelete('cascade');

            $table->string('kode_kategori')->nullable(); // Transaksi: Pemasukan, Purchase: Pengeluaran, Return: Pengeluaran
            $table->foreign('kode_kategori')->references('kode_kategori')->on('categories')->onDelete('set null');

            $table->string('sumber_tabel')->nullable(); // misal: transactions, purchases, 
            $table->string('kode_sumber')->nullable(); // kode dari tabel sumber
            $table->timestamps();
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cash_flows');
    }
};
