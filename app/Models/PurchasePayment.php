<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchasePayment extends Model
{
    protected $table = 'purchase_payments';
    protected $casts = [
        'tanggal_bayar' => 'date',
    ];


    protected $fillable = [
        'kode_purchase',
        'jumlah',
        'tanggal_bayar',
        'kode_account',
    ];

    // Relasi ke purchase
    public function purchase()
    {
        return $this->belongsTo(Purchase::class, 'kode_purchase', 'kode_purchase');
    }

    // Relasi ke account
    public function account()
    {
        return $this->belongsTo(Account::class, 'kode_account', 'kode_account');
    }
}
