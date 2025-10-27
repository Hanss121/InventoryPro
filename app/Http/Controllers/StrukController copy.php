<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaction;
use FPDF; // <- import yang benar

class StrukController extends Controller
{
    public function cetak($kodeTransaksi)
    {
        $transaction = Transaction::with(['products', 'returns', 'payments', 'user'])
            ->where('kode_transaksi', $kodeTransaksi)->firstOrFail();

        $subtotal = $transaction->products->sum(fn($p) => $p->pivot->total);
        $totalReturn = $transaction->returns->sum('total');
        $diskon = $transaction->diskon_transaksi ?? 0;
        $ongkir = $transaction->ongkir ?? 0;
        $totalSetelahReturn = $subtotal - $diskon + $ongkir - $totalReturn;
        $pembayaran = $transaction->nominal_pembayaran ?? 0;
        $kembalian = max($pembayaran - $totalSetelahReturn, 0);
        $sisaBayar = max($totalSetelahReturn - $pembayaran, 0);
        $jumlahProduk = $transaction->products->count();

        $pdf = new \FPDF('P', 'mm', [110 + (9 * $jumlahProduk), 58]); // <- gunakan \FPDF
        $pdf->AddPage();
        $pdf->SetMargins(1, 0, 2);
        $pdf->SetAutoPageBreak(true, 2);

        $pdf->SetFont('Arial', 'B', 12);
        // Nama Toko di tengah
        $pdf->SetY(5);
        $pdf->SetX(5);
        $pdf->Cell(0, 5, 'TOKO AB ROOF & TRUSSS', 0, 1, 'C');
        // $pdf->Cell(20, 5, 'Toko ', 0, 1, 'C');


        $pdf->SetFont('Arial', '', 12);
        // Alamat di tengah, wrap jika terlalu panjang
        $alamat = "Gang Gapura Bata, Dusun Dempel Kulon Kali, RT.05 / RW.09, Kebonbatur, Mranggen, Demak, 59567";
        $pdf->MultiCell(0, 5, $alamat, 0, 'C'); // MultiCell untuk alamat panjang

        $pdf->Ln(2); // beri jarak

        // Info transaksi rata kiri
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(0, 5, 'Struk Transaksi', 0, 1, 'L');

        $pdf->SetFont('Arial', '', 12);
        $pdf->Cell(0, 5, "Tanggal: " . \Carbon\Carbon::parse($transaction->tanggal_transaksi)->format('d/m/Y H:i'), 0, 1, 'L');
        $pdf->Cell(0, 5, "Kasir: " . ($transaction->user->name ?? '-'), 0, 1, 'L');
        $pdf->Cell(0, 5, "Pembeli: " . ($transaction->nama_pembeli ?? '-'), 0, 1, 'L');

        $pdf->Ln(2); // jarak sebelum garis atau produk
        $pdf->Line(2, $pdf->GetY(), 56, $pdf->GetY()); // garis horizontal
        $pdf->Ln(2);



        foreach ($transaction->products as $p) {
            $pdf->SetFont('Arial', '', 12);
            $pdf->Cell(0, 5, $p->nama_produk, 0, 1);
            $pdf->SetFont('Arial', '', 12);
            $pdf->Cell(20, 5, "{$p->pivot->jumlah} x Rp" . number_format($p->pivot->harga, 0, ',', '.'), 0, 0);
            $pdf->SetFont('Arial', 'B', 12);
            $pdf->Cell(0, 5, "Rp" . number_format($p->pivot->total, 0, ',', '.'), 0, 1, 'R');
        }

        $pdf->Ln(2);
        $pdf->Line(2, $pdf->GetY(), 56, $pdf->GetY());
        $pdf->Ln(2);

        $pdf->Cell(0, 5, 'Subtotal: ', 0, 0);
        $pdf->Cell(0, 5, 'Rp' . number_format($subtotal, 0, ',', '.'), 0, 1, 'R');
        if ($diskon > 0) {
            $pdf->Cell(0, 5, 'Diskon:', 0, 0);
            $pdf->Cell(0, 5, 'Rp' . number_format($diskon, 0, ',', '.'), 0, 1, 'R');
        }

        if ($ongkir > 0) {
            $pdf->Cell(0, 5, 'Ongkir:', 0, 0);
            $pdf->Cell(0, 5, 'Rp' . number_format($ongkir, 0, ',', '.'), 0, 1, 'R');
        }

        if ($totalReturn > 0) {
            $pdf->Cell(0, 5, 'Return:', 0, 0);
            $pdf->Cell(0, 5, 'Rp' . number_format($totalReturn, 0, ',', '.'), 0, 1, 'R');
        }
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(0, 5, 'Total: ', 0, 0);
        $pdf->Cell(0, 5, 'Rp' . number_format($totalSetelahReturn, 0, ',', '.'), 0, 1, 'R');

        $pdf->SetFont('Arial', '', 12);

        // Pembayaran (selalu tampil)
        $pdf->Cell(0, 5, 'Pembayaran:', 0, 0);
        $pdf->Cell(0, 5, 'Rp' . number_format($pembayaran, 0, ',', '.'), 0, 1, 'R');

        // Kembalian (tampil jika ada)
        if ($kembalian > 0) {
            $pdf->Cell(0, 5, 'Kembalian:', 0, 0);
            $pdf->Cell(0, 5, 'Rp' . number_format($kembalian, 0, ',', '.'), 0, 1, 'R');
        }

        // Sisa Bayar (tampil jika ada)
        if ($sisaBayar > 0) {
            $pdf->Cell(0, 5, 'Sisa Bayar:', 0, 0);
            $pdf->Cell(0, 5, 'Rp' . number_format($sisaBayar, 0, ',', '.'), 0, 1, 'R');
        }

        $pdf->Ln(2);
        $pdf->Cell(0, 4, 'Terima kasih ', 0, 1, 'C');
        $pdf->Cell(0, 4, 'atas kunjungan Anda! ', 0, 1, 'C');

        return response($pdf->Output('S'), 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', "inline; filename=Struk_{$kodeTransaksi}.pdf");
    }
    public function cetaksuratjalan($kodeTransaksi)
    {
        $transaction = Transaction::with(['products', 'returns', 'payments', 'user'])
            ->where('kode_transaksi', $kodeTransaksi)->firstOrFail();

        $subtotal = $transaction->products->sum(fn($p) => $p->pivot->total);
        $totalReturn = $transaction->returns->sum('total');
        $diskon = $transaction->diskon_transaksi ?? 0;
        $ongkir = $transaction->ongkir ?? 0;
        $totalSetelahReturn = $subtotal - $diskon + $ongkir - $totalReturn;
        $pembayaran = $transaction->nominal_pembayaran ?? 0;
        $kembalian = max($pembayaran - $totalSetelahReturn, 0);
        $sisaBayar = max($totalSetelahReturn - $pembayaran, 0);
        $jumlahProduk = $transaction->products->count();

        $pdf = new \FPDF('P', 'mm', [80 + (3 * $jumlahProduk), 58]); // <- gunakan \FPDF
        $pdf->AddPage();
        $pdf->SetMargins(2, 0, 2);
        $pdf->SetAutoPageBreak(true, 2);

        $pdf->SetFont('Arial', 'B', 10);
        // Nama Toko di tengah
        $pdf->SetY(5);
        $pdf->SetX(10);
        $pdf->Cell(38, 5, 'Toko AB ROOF & TRUSSS', 0, 1, 'C');
        // $pdf->Cell(20, 5, 'Toko ', 0, 1, 'C');


        $pdf->SetFont('Arial', '', 7);
        // Alamat di tengah, wrap jika terlalu panjang
        $alamat = "Gang Gapura Bata, Dusun Dempel Kulon Kali, RT.05 / RW.09, Kebonbatur, Mranggen, Demak, 59567";
        $pdf->MultiCell(0, 4, $alamat, 0, 'C'); // MultiCell untuk alamat panjang

        $pdf->Ln(2); // beri jarak

        // Info transaksi rata kiri
        $pdf->SetFont('Arial', 'B', 8);
        $pdf->Cell(0, 4, 'Struk Transaksi', 0, 1, 'L');

        $pdf->SetFont('Arial', '', 7);
        $pdf->Cell(0, 4, "Tanggal: " . \Carbon\Carbon::parse($transaction->tanggal_transaksi)->format('d/m/Y H:i'), 0, 1, 'L');
        $pdf->Cell(0, 4, "Kasir: " . ($transaction->user->name ?? '-'), 0, 1, 'L');
        $pdf->Cell(0, 4, "Pembeli: " . ($transaction->nama_pembeli ?? '-'), 0, 1, 'L');

        $pdf->Ln(2); // jarak sebelum garis atau produk
        $pdf->Line(2, $pdf->GetY(), 56, $pdf->GetY()); // garis horizontal
        $pdf->Ln(2);



        $pdf->SetFont('Arial', 'B', 7);
        foreach ($transaction->products as $p) {
            $pdf->Cell(5, 4, "{$p->pivot->jumlah} x ", 0, 0);
            // $pdf->SetFont('Arial', '', 7);
            $pdf->Cell(0, 4, $p->nama_produk, 0, 1);
            // $pdf->Cell(0, 4, "Rp" . number_format($p->pivot->total, 0, ',', '.'), 0, 1, 'R');
        }

        $pdf->Ln(2);
        $pdf->Line(2, $pdf->GetY(), 56, $pdf->GetY());
        $pdf->Ln(2);

        // $pdf->Cell(0, 4, 'Subtotal: Rp' . number_format($subtotal, 0, ',', '.'), 0, 1);
        // if ($diskon > 0) $pdf->Cell(0, 4, 'Diskon: - Rp' . number_format($diskon, 0, ',', '.'), 0, 1);
        // if ($ongkir > 0) $pdf->Cell(0, 4, 'Ongkir: + Rp' . number_format($ongkir, 0, ',', '.'), 0, 1);
        // if ($totalReturn > 0) $pdf->Cell(0, 4, 'Return: - Rp' . number_format($totalReturn, 0, ',', '.'), 0, 1);

        // $pdf->SetFont('Arial', 'B', 8);
        // $pdf->Cell(0, 4, 'Total: Rp' . number_format($totalSetelahReturn, 0, ',', '.'), 0, 1, 'R');

        // $pdf->SetFont('Arial', '', 7);
        // $pdf->Cell(0, 4, 'Pembayaran: Rp' . number_format($pembayaran, 0, ',', '.'), 0, 1, 'R');
        // if ($kembalian > 0) $pdf->Cell(0, 4, 'Kembalian: Rp' . number_format($kembalian, 0, ',', '.'), 0, 1, 'R');
        // if ($sisaBayar > 0) $pdf->Cell(0, 4, 'Sisa Bayar: Rp' . number_format($sisaBayar, 0, ',', '.'), 0, 1, 'R');

        $pdf->Ln(4);
        $pdf->Cell(0, 4, 'Terima kasih atas kunjungan Anda!', 0, 1, 'C');

        return response($pdf->Output('S'), 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', "inline; filename=Struk_{$kodeTransaksi}.pdf");
    }
}
