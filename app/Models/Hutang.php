<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Hutang extends Model
{
    use HasFactory;

    protected $primaryKey = 'kode_hutang'; // sesuaikan primary key
    public $incrementing = true;           // auto-increment
    protected $keyType = 'int';

    protected $fillable = [
        'nama',
        'no_hp',
        'alamat',
        'total',
        'sisa',
        'kode_account',
    ];

    // Relasi ke account (pengeluaran)
    public function account()
    {
        return $this->belongsTo(Account::class, 'kode_account', 'kode_account');
    }
}
