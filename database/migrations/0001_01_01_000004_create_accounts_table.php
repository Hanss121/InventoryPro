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
        Schema::create('accounts', function (Blueprint $table) {
            $table->string('kode_account')->primary(); // kode unik sebagai primary key
            $table->string('nama_account')->unique(); // Cash, Bank BCA, BRI, dll
            $table->decimal('saldo_awal', 15, 2)->default(0); // saldo awal 10.000.000
            $table->decimal('saldo', 15, 2)->default(0); // saldo saat ini 10.000.000
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};
