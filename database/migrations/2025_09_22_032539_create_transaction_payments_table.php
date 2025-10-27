<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction_payments', function (Blueprint $table) {
            $table->id();
            $table->dateTime('tanggal');
            $table->string('kode_transaksi');
            $table->string('kode_account');
            $table->foreign('kode_account')->references('kode_account')->on('accounts')->onDelete('cascade');
            $table->decimal('jumlah_bayar', 15, 2);
            $table->timestamps();

            $table->foreign('kode_transaksi')
                ->references('kode_transaksi')
                ->on('transactions')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_payments');
    }
};
