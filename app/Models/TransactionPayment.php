<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransactionPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'kode_transaksi',
        'tanggal', // ✅ tambahkan ini
        'jumlah_bayar',
        'kode_account',
    ];


    // Relasi ke akun
    public function account()
    {
        return $this->belongsTo(Account::class, 'kode_account', 'kode_account');
    }

    // Relasi ke cash flow (opsional)
    public function cashFlow()
    {
        return $this->hasOne(CashFlow::class, 'kode_sumber', 'id')
            ->where('sumber_tabel', 'transaction_payments');
    }

    // Relasi ke transaksi
    public function transaction()
    {
        return $this->belongsTo(Transaction::class, 'kode_transaksi', 'kode_transaksi');
    }
}
