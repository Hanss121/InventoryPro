<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Purchase extends Model
{
    protected $table = 'purchases';
    protected $primaryKey = 'kode_purchase';
    public $incrementing = false; // karena kode_purchase string
    protected $keyType = 'string';
    protected $casts = [
        'tanggal_purchase' => 'datetime', // otomatis jadi Carbon
    ];


    protected $fillable = [
        'kode_purchase',
        'tanggal_purchase',
        'supplier',
        'kode_account',
        'kode_kategori',
        'status_transaksi',
        'status_pembayaran',
    ];

    // Relasi many-to-many ke products (pivot table)
    public function products()
    {
        return $this->belongsToMany(Product::class, 'purchase_product', 'kode_purchase', 'kode_produk')
            ->withPivot('jumlah', 'harga_beli', 'total')
            ->withTimestamps();
    }

    // Relasi ke kategori
    public function category()
    {
        return $this->belongsTo(Category::class, 'kode_kategori', 'kode_kategori');
    }

    // Relasi ke account
    public function account()
    {
        return $this->belongsTo(Account::class, 'kode_account', 'kode_account');
    }

    // Relasi ke pembayaran bertahap
    public function payments()
    {
        return $this->hasMany(PurchasePayment::class, 'kode_purchase', 'kode_purchase');
    }
}
