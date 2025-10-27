<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Mike42\Escpos\Printer;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;
use App\Models\Transaction;
use Carbon\Carbon;

class PrintController extends Controller
{
    public function printStruk($kode_transaksi)
    {
        $transaction = Transaction::with('products', 'user', 'payments')->where('kode_transaksi', $kode_transaksi)->firstOrFail();

        $connector = new WindowsPrintConnector("RPP02N"); // nama printer
        $printer = new Printer($connector);

        // Copy-paste kode struk yang sudah kita buat sebelumnya
        $subtotal = $transaction->products->sum(fn($p) => $p->pivot->total);
        $diskon = $transaction->diskon_transaksi ?? 0;
        $ongkir = $transaction->ongkir ?? 0;
        $totalTransaksi = $subtotal - $diskon + $ongkir;
        $nominalBayar = $transaction->nominal_pembayaran ?? 0;
        $kembalian = max($nominalBayar - $totalTransaksi, 0);
        $sisaBayar = max($totalTransaksi - $nominalBayar, 0);

        $printer->setJustification(Printer::JUSTIFY_CENTER);
        $printer->setEmphasis(true);
        $printer->text("Toko ABC\n");
        $printer->text("Jl. Contoh No.123\n");
        $printer->text("No: 081234567890\n");
        $printer->feed();

        $printer->setEmphasis(false);
        $printer->setJustification(Printer::JUSTIFY_LEFT);
        $printer->text("Kasir: " . ($transaction->user->name ?? '-') . "\n");
        $printer->text("Kode: {$transaction->kode_transaksi}\n");

        $dt = Carbon::parse($transaction->tanggal_transaksi);
        $printer->text("Tanggal: " . $dt->format('d-m-Y H:i') . "\n");
        $printer->text("--------------------------------\n");

        foreach ($transaction->products as $product) {
            $line = str_pad($product->nama_produk, 16) .
                str_pad($product->pivot->jumlah, 3, ' ', STR_PAD_LEFT) .
                str_pad(number_format($product->pivot->total, 0, ',', '.'), 7, ' ', STR_PAD_LEFT);
            $printer->text($line . "\n");
        }

        $printer->text("--------------------------------\n");
        $printer->setEmphasis(true);
        $printer->text(str_pad("TOTAL", 20, ' ', STR_PAD_LEFT) . str_pad(number_format($totalTransaksi, 0, ',', '.'), 10, ' ', STR_PAD_LEFT) . "\n");
        $printer->text(str_pad("BAYAR", 20, ' ', STR_PAD_LEFT) . str_pad(number_format($nominalBayar, 0, ',', '.'), 10, ' ', STR_PAD_LEFT) . "\n");
        if ($kembalian > 0) {
            $printer->text(str_pad("KEMBALI", 20, ' ', STR_PAD_LEFT) . str_pad(number_format($kembalian, 0, ',', '.'), 10, ' ', STR_PAD_LEFT) . "\n");
        } elseif ($sisaBayar > 0) {
            $printer->text(str_pad("SISA BAYAR", 20, ' ', STR_PAD_LEFT) . str_pad(number_format($sisaBayar, 0, ',', '.'), 10, ' ', STR_PAD_LEFT) . "\n");
        }
        $printer->setEmphasis(false);
        $printer->feed(2);
        $printer->text("Terima kasih atas kunjungannya!\n");
        $printer->cut();

        $printer->close();

        return back()->with('success', 'Struk berhasil dicetak');
    }
}
