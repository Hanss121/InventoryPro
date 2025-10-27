<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $primaryKey = 'kode_produk';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'kode_produk',
        'nama_produk',
        'kategori',
        'stok',
        'harga_beli',
        'harga_umum',
        'harga_distributor'
    ];

    // Relasi ke Purchase (many-to-many)
    // app/Models/Product.php
    public function purchases()
    {
        return $this->belongsToMany(Purchase::class, 'purchase_product', 'kode_produk', 'kode_purchase')
            ->withPivot('jumlah', 'harga_beli', 'total')
            ->withTimestamps();
    }



    // Relasi ke Transaction (many-to-many)
    public function transactions()
    {
        return $this->belongsToMany(Transaction::class, 'transaction_product', 'kode_produk', 'kode_transaksi')
            ->withPivot('jumlah', 'harga', 'total')
            ->withTimestamps();
    }
    // app/Models/Product.php
    public function getHargaPokokAttribute()
    {
        return $this->harga_beli ?? (($this->harga_umum + $this->harga_distributor) / 2);
    }
}
