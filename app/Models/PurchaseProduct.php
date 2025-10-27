<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseProduct extends Model
{
    // Nama tabel sesuai dengan yang ada
    protected $table = 'purchase_product';

    // Kolom yang bisa diisi massal
    protected $fillable = [
        'kode_purchase',
        'kode_produk',
        'jumlah',
        'harga_beli',
        'total',
    ];

    // Relasi ke Purchase
    public function purchase()
    {
        return $this->belongsTo(Purchase::class, 'kode_purchase', 'kode_purchase');
    }

    // Relasi ke Product
    public function product()
    {
        return $this->belongsTo(Product::class, 'kode_produk', 'kode_produk');
    }
}
