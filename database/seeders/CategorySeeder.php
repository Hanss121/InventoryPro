<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CategorySeeder extends Seeder
{
    public function run()
    {
        $now = Carbon::now();

        $categories = [
            ['kode_kategori' => 'CAT001', 'nama_kategori' => 'Purchase',   'tipe' => 'Pengeluaran'],
            ['kode_kategori' => 'CAT002', 'nama_kategori' => 'Transaksi',  'tipe' => 'Pemasukan'],
            ['kode_kategori' => 'CAT003', 'nama_kategori' => 'Hutang',  'tipe' => 'Pengeluaran'],
            ['kode_kategori' => 'CAT004', 'nama_kategori' => 'Piutang',  'tipe' => 'Pemasukan'],
            ['kode_kategori' => 'CAT005', 'nama_kategori' => 'Tabungan',   'tipe' => 'Pemasukan'],
            ['kode_kategori' => 'CAT006', 'nama_kategori' => 'Gaji',       'tipe' => 'Pengeluaran'],
            ['kode_kategori' => 'CAT007', 'nama_kategori' => 'Bensin',     'tipe' => 'Pengeluaran'],
        ];

        foreach ($categories as $category) {
            DB::table('categories')->insert([
                'kode_kategori' => $category['kode_kategori'],
                'nama_kategori' => $category['nama_kategori'],
                'tipe'          => $category['tipe'],
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }
    }
}
