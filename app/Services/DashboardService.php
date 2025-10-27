<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\Purchase;
use App\Models\Product;
use Carbon\Carbon;

class DashboardService
{
    public function getDashboardData($start, $end, $stokFilter = null, $sortByTopProduk = 'jumlah')
    {
        // Ambil transaksi aktif dalam periode
        $transactionsAktif = Transaction::with(['products', 'payments'])
            ->whereBetween('tanggal_transaksi', [$start, $end])
            ->where('status_transaksi', 'AKTIF')
            ->get();

        $totalPenjualan = 0;
        $totalKeuntungan = 0;
        $penjualanHarian = collect();
        $keuntunganHarian = collect();

        foreach ($transactionsAktif as $t) {
            // Hitung total transaksi (subtotal - diskon + ongkir)
            $subtotal = $t->products->sum(fn($p) => $p->pivot->total);
            $diskon   = $t->diskon_transaksi ?? 0;
            $ongkir   = $t->ongkir ?? 0;
            $totalTransaksi = $subtotal - $diskon + $ongkir;

            // Ambil modal
            $totalModal = $t->products->sum(
                fn($p) => ($p->pivot->harga_modal ?? 0) * $p->pivot->jumlah
            );

            // Hitung laba total
            $labaTotal = $totalTransaksi - $totalModal;

            // Ambil nominal pembayaran masuk
            $nominalBayar = $t->payments->sum('jumlah_bayar');

            // Proporsi pembayaran (berguna jika cicilan)
            $proporsi = $totalTransaksi > 0 ? $nominalBayar / $totalTransaksi : 0;

            // Jika mau tampilkan laba yang sudah terealisasi berdasarkan pembayaran
            $labaTerbayar = $labaTotal * $proporsi;

            // === Akumulasi dashboard ===
            $totalPenjualan   += $totalTransaksi; // omzet sesuai transaksi
            $totalKeuntungan  += $labaTotal;      // profit total

            // Harian
            $tanggal = Carbon::parse($t->tanggal_transaksi)->format('Y-m-d');
            $penjualanHarian[$tanggal]  = ($penjualanHarian[$tanggal] ?? 0) + $totalTransaksi;
            $keuntunganHarian[$tanggal] = ($keuntunganHarian[$tanggal] ?? 0) + $labaTotal;
        }

        // Total Pembelian periode tertentu, hanya yang AKTIF
        $totalPurchase = Purchase::with('products')
            ->whereBetween('created_at', [$start, $end])
            ->where('status_transaksi', 'AKTIF')
            ->get()
            ->sum(fn($p) => $p->products->sum(fn($prod) => $prod->pivot->total ?? 0));

        // Total Aset (stok saat ini × harga beli rata-rata)
        $totalAset = Product::selectRaw(
            'SUM(stok * (COALESCE(harga_beli, (harga_umum + harga_distributor)/2))) as total_aset'
        )->value('total_aset');

        // Produk stok rendah dengan filter
        $produkQuery = Product::query();
        if ($stokFilter === 'habis') {
            $produkQuery->where('stok', 0);
        } elseif ($stokFilter === 'rendah') {
            $produkQuery->whereBetween('stok', [1, 9]);
        } else {
            $produkQuery->where('stok', '<=', 10);
        }
        $produkStokRendah = $produkQuery->orderBy('stok', 'asc')->take(10)->get();

        // Data harian
        $today = Carbon::today()->format('Y-m-d');
        $totalPenjualanHarian  = $penjualanHarian[$today] ?? 0;
        $totalKeuntunganHarian = $keuntunganHarian[$today] ?? 0;

        // Penjualan per tipe (tetap pakai total_transaksi, bukan nominal bayar)
        $totalPenjualanUmum = $transactionsAktif
            ->where('tipe_transaksi', 'UMUM')
            ->sum(function ($t) {
                $subtotal = $t->products->sum(fn($p) => $p->pivot->total);
                $diskon   = $t->diskon_transaksi ?? 0;
                $ongkir   = $t->ongkir ?? 0;
                return $subtotal - $diskon + $ongkir;
            });

        $totalPenjualanDistributor = $transactionsAktif
            ->where('tipe_transaksi', 'Distributor')
            ->sum(function ($t) {
                $subtotal = $t->products->sum(fn($p) => $p->pivot->total);
                $diskon   = $t->diskon_transaksi ?? 0;
                $ongkir   = $t->ongkir ?? 0;
                return $subtotal - $diskon + $ongkir;
            });

        // Top 5 produk terlaris
        $topProduk = $transactionsAktif->flatMap(function ($t) {
            return $t->products->map(fn($p) => [
                'nama'   => $p->nama_produk,
                'stok'   => $p->stok, // stok terkini
                'jumlah' => $p->pivot->jumlah ?? 0,
                'total'  => $p->pivot->total ?? 0,
            ]);
        })->groupBy('nama')->map(fn($group) => [
            'stok'   => $group->first()['stok'],
            'jumlah' => $group->sum('jumlah'),
            'total'  => $group->sum('total'),
        ]);

        if ($sortByTopProduk === 'total') {
            $topProduk = $topProduk->sortByDesc('total')->take(5);
        } else {
            $topProduk = $topProduk->sortByDesc('jumlah')->take(5);
        }

        return compact(
            'totalPenjualan',
            'totalKeuntungan',
            'totalPurchase',
            'totalAset',
            'produkStokRendah',
            'penjualanHarian',
            'keuntunganHarian',
            'topProduk',
            'totalPenjualanHarian',
            'totalKeuntunganHarian',
            'totalPenjualanUmum',
            'totalPenjualanDistributor'
        );
    }
}
