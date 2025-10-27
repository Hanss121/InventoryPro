<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    use HasFactory;

    protected $primaryKey = 'kode_account';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'kode_account',
        'nama_account',
        'saldo_awal',
        'saldo',
    ];

    public function transactionPayments()
    {
        return $this->hasMany(TransactionPayment::class);
    }



    public function cashFlows()
    {
        return $this->hasMany(CashFlow::class);
    }
}
