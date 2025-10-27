<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransactionReturn extends Model
{
    protected $fillable = [
        'kode_return',
        'kode_transaksi',
        'kode_produk',
        'jumlah',
        'harga',
        'total',     // ✅ pakai total, bukan total_return
        'catatan',
        'user_id',
    ];

    public function transaction()
    {
        return $this->belongsTo(Transaction::class, 'kode_transaksi', 'kode_transaksi');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'kode_produk', 'kode_produk');
    }


    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
