<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $primaryKey = 'kode_transaksi';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $casts = [
        'tanggal_transaksi' => 'datetime', // sekarang otomatis jadi Carbon
    ];


    protected $fillable = [
        'kode_transaksi',
        'tanggal_transaksi',
        'tipe_transaksi',
        'status_pembayaran',
        'status_transaksi',
        'total_transaksi',
        'nominal_pembayaran',
        'diskon_transaksi',
        'ongkir',
        'nama_pembeli',
        'no_hp',
        'catatan',
        'status_barang',
        'user_id',
        'kode_account',
        'kode_kategori',
    ];

    // relasi ke produk (pivot)
    public function products()
    {
        return $this->belongsToMany(Product::class, 'transaction_product', 'kode_transaksi', 'kode_produk')
            ->withPivot(['jumlah', 'harga', 'harga_modal', 'total', 'laba', 'total_terbayar', 'laba_terbayar'])
            ->withTimestamps();
    }

    // relasi ke pembayaran
    public function payments()
    {
        return $this->hasMany(TransactionPayment::class, 'kode_transaksi', 'kode_transaksi');
    }

    // relasi ke return
    public function returns()
    {
        return $this->hasMany(TransactionReturn::class, 'kode_transaksi', 'kode_transaksi');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getRouteKeyName()
    {
        return 'kode_transaksi';
    }
    public function category()
    {
        return $this->belongsTo(Category::class, 'kode_kategori', 'kode_kategori');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'kode_account', 'kode_account');
    }
}
