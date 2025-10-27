<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('piutangs', function (Blueprint $table) {
            $table->bigIncrements('kode_piutang'); // primary key
            $table->string('nama');
            $table->string('no_hp')->nullable();
            $table->string('alamat')->nullable();
            $table->decimal('total', 15, 2);
            $table->decimal('sisa', 15, 2); // sisa piutang
            $table->string('kode_account', 50); // account pemasukan
            $table->timestamps();

            $table->foreign('kode_account')->references('kode_account')->on('accounts')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('piutangs');
    }
};
