<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CashFlow extends Model
{
    use HasFactory;

    protected $primaryKey = 'kode';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $casts = [
        'tanggal' => 'datetime',
    ];
    protected $dates = ['tanggal', 'created_at', 'updated_at'];


    protected $fillable = [
        'kode',
        'tanggal',
        'tipe',
        'judul',
        'jumlah',
        'kode_account',
        'kode_kategori',
        'sumber_tabel',
        'kode_sumber',
    ];

    public function account()
    {
        return $this->belongsTo(Account::class, 'kode_account', 'kode_account');
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'kode_kategori', 'kode_kategori');
    }

    // Relasi dinamis ke sumber data
    public function source()
    {
        return $this->morphTo(null, 'sumber_tabel', 'kode_sumber');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->kode)) {
                $last = self::orderBy('kode', 'desc')->first();
                $num = $last ? intval(substr($last->kode, 3)) + 1 : 1;
                $model->kode = 'CSF' . str_pad($num, 3, '0', STR_PAD_LEFT);
            }
        });
    }
}
