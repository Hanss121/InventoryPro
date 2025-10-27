<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hutangs', function (Blueprint $table) {
            $table->bigIncrements('kode_hutang'); // primary key
            $table->string('nama');
            $table->string('no_hp')->nullable();
            $table->string('alamat')->nullable();
            $table->decimal('total', 15, 2);
            $table->decimal('sisa', 15, 2); // sisa hutang
            $table->string('kode_account', 50); // account pengeluaran
            $table->timestamps();

            $table->foreign('kode_account')->references('kode_account')->on('accounts')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hutangs');
    }
};
