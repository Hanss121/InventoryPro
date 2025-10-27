<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_payments', function (Blueprint $table) {
            $table->id();
            $table->string('kode_purchase');
            $table->foreign('kode_purchase')
                ->references('kode_purchase')->on('purchases')
                ->onDelete('cascade');
            $table->decimal('jumlah', 15, 2);
            $table->date('tanggal_bayar');
            $table->string('kode_account');
            $table->foreign('kode_account')
                ->references('kode_account')->on('accounts')
                ->onDelete('cascade');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_payments');
    }
};
