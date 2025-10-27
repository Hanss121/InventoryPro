<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaction;
use FPDF;

class StrukController extends Controller
{
    public function cetak($kodeTransaksi)
    {
        $transaction = Transaction::with(['products', 'returns', 'payments', 'user'])
            ->where('kode_transaksi', $kodeTransaksi)
            ->firstOrFail();

        $subtotal = $transaction->products->sum(fn($p) => $p->pivot->total);
        $diskon = $transaction->diskon_transaksi ?? 0;
        $ongkir = $transaction->ongkir ?? 0;
        $totalReturn = $transaction->returns->sum('total');

        $totalTransaksi = $subtotal - $diskon + $ongkir;
        $pembayaran = $transaction->nominal_pembayaran ?? 0;

        $kembalian = max($pembayaran - $totalTransaksi, 0);
        $sisaBayar = max($totalTransaksi - $pembayaran, 0);

        $jumlahProduk = $transaction->products->count();
        $tinggiKertas = 105 + ($jumlahProduk * 9);
        $tinggiKertas = min($tinggiKertas, 400);

        $pdf = new FPDF('P', 'mm', [58, $tinggiKertas]);
        $pdf->AddPage();
        $pdf->SetMargins(1, 0, 2);
        $pdf->SetAutoPageBreak(true, 3);

        // Nama toko
        $pdf->SetFont('Courier', 'B', 12);
        $pdf->Cell(0, 5, 'TOKO AB ROOF & TRUSSS', 0, 1, 'C');

        // Alamat
        $pdf->SetFont('Courier', '', 10);
        $alamat = "Gang Gapura Bata, Dusun Dempel Kulon Kali, RT.05 / RW.09, Kebonbatur, Mranggen, Demak, 59567";
        $pdf->MultiCell(0, 5, $alamat, 0, 'C');

        $pdf->Ln(2);

        // Info transaksi
        $pdf->SetFont('Courier', 'B', 12);
        $pdf->Cell(0, 5, 'Struk Transaksi', 0, 1, 'L');
        $pdf->SetFont('Courier', '', 12);
        $pdf->Cell(0, 5, "Tanggal: " . $transaction->tanggal_transaksi->format('d/m/Y H:i'), 0, 1, 'L');
        $pdf->Cell(0, 5, "Kasir: " . ($transaction->user->name ?? '-'), 0, 1, 'L');
        $pdf->Cell(0, 5, "Pembeli: " . ($transaction->nama_pembeli ?? '-'), 0, 1, 'L');

        $pdf->Ln(2);
        $pdf->Line(2, $pdf->GetY(), 56, $pdf->GetY());
        $pdf->Ln(2);

        foreach ($transaction->products as $p) {
            $pdf->SetFont('Courier', '', 12);
            $pdf->Cell(0, 5, $p->nama_produk, 0, 1);
            $pdf->SetFont('Courier', '', 12);
            $pdf->Cell(20, 5, "{$p->pivot->jumlah} x " . number_format($p->pivot->harga, 0, ',', '.'), 0, 0);
            $pdf->SetFont('Courier', 'B', 12);
            $pdf->Cell(0, 5, number_format($p->pivot->total, 0, ',', '.'), 0, 1, 'R');
        }

        $pdf->Ln(2);
        $pdf->Line(2, $pdf->GetY(), 56, $pdf->GetY());
        $pdf->Ln(2);

        $pdf->Cell(0, 5, 'Subtotal: ', 0, 0);
        $pdf->Cell(0, 5, number_format($subtotal, 0, ',', '.'), 0, 1, 'R');
        if ($diskon > 0) {
            $pdf->Cell(0, 5, 'Diskon: ', 0, 0);
            $pdf->Cell(0, 5, number_format($diskon, 0, ',', '.'), 0, 1, 'R');
        }
        if ($ongkir > 0) {
            $pdf->Cell(0, 5, 'Ongkir: ', 0, 0);
            $pdf->Cell(0, 5, number_format($ongkir, 0, ',', '.'), 0, 1, 'R');
        }
        if ($totalReturn > 0) {
            $pdf->Cell(0, 5, 'Return: ', 0, 0);
            $pdf->Cell(0, 5, number_format($totalReturn, 0, ',', '.'), 0, 1, 'R');
        }

        $pdf->SetFont('Courier', 'B', 12);
        $pdf->Cell(0, 5, 'Total: ', 0, 0);
        $pdf->Cell(0, 5, number_format($totalTransaksi, 0, ',', '.'), 0, 1, 'R');

        $pdf->SetFont('Courier', '', 12);
        $pdf->Cell(0, 5, 'Pembayaran: ', 0, 0);
        $pdf->Cell(0, 5, number_format($pembayaran, 0, ',', '.'), 0, 1, 'R');

        if ($kembalian > 0) {
            $pdf->Cell(0, 5, 'Kembalian: ', 0, 0);
            $pdf->Cell(0, 5, number_format($kembalian, 0, ',', '.'), 0, 1, 'R');
        }

        if ($sisaBayar > 0) {
            $pdf->Cell(0, 5, 'Sisa Bayar: ', 0, 0);
            $pdf->Cell(0, 5, number_format($sisaBayar, 0, ',', '.'), 0, 1, 'R');
        }

        $pdf->Ln(2);
        $pdf->Cell(0, 4, 'Terima kasih atas kunjungan Anda!', 0, 1, 'C');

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

        $tinggiKertas = 80 + ($jumlahProduk * 9);
        $tinggiKertas = min($tinggiKertas, 400);

        $pdf = new \FPDF('P', 'mm', [58, $tinggiKertas]);
        $pdf->AddPage();
        $pdf->SetMargins(1, 0, 2);
        $pdf->SetAutoPageBreak(true, 3);

        $pdf->SetFont('Courier', 'B', 12);
        $pdf->SetY(5);
        $pdf->SetX(5);
        $pdf->Cell(0, 5, 'TOKO AB ROOF & TRUSSS', 0, 1, 'C');


        $pdf->SetFont('Courier', '', 12);
        $alamat = "Baja Ringan dan Plavon PVC";
        $pdf->SetFont('Courier', '', 10);
        $alamat = "0895365204345 /088200232986";
        $pdf->MultiCell(0, 5, $alamat, 0, 'C');
        $pdf->SetFont('Courier', '', 10);
        $alamat = "Gang Gapura Bata, Dusun Dempel Kulon Kali, RT.05 / RW.09, Kebonbatur, Mranggen, Demak, 59567";
        $pdf->MultiCell(0, 5, $alamat, 0, 'C');

        $pdf->Ln(2);

        $pdf->SetFont('Courier', 'B', 12);
        $pdf->Cell(0, 5, 'Struk Surat Jalan', 0, 1, 'L');

        $pdf->SetFont('Courier', '', 12);
        $pdf->Cell(0, 4, "Tanggal: " . \Carbon\Carbon::parse($transaction->tanggal_transaksi)->format('d/m/Y H:i'), 0, 1, 'L');
        $pdf->Cell(0, 4, "Kasir: " . ($transaction->user->name ?? '-'), 0, 1, 'L');
        $pdf->Cell(0, 4, "Pembeli: " . ($transaction->nama_pembeli ?? '-'), 0, 1, 'L');

        $pdf->Ln(2);
        $pdf->Line(2, $pdf->GetY(), 56, $pdf->GetY());
        $pdf->Ln(2);

        foreach ($transaction->products as $p) {
            $pdf->SetFont('Courier', '', 12);

            $x = $pdf->GetX();
            $y = $pdf->GetY();

            $widthNama = 43;
            $lineHeight = 5;

            $pdf->MultiCell($widthNama, $lineHeight, $p->nama_produk, 0, 'L');

            $afterY = $pdf->GetY();

            $pdf->SetXY($x + $widthNama, $y);
            $pdf->Cell(0, $lineHeight, "{$p->pivot->jumlah} X", 0, 0, 'R');

            $pdf->SetY($afterY);
            $pdf->Ln(1);
        }


        $pdf->Ln(2);
        $pdf->Line(2, $pdf->GetY(), 56, $pdf->GetY());
        $pdf->Ln(2);

        // $pdf->Cell(0, 4, 'Subtotal: Rp' . number_format($subtotal, 0, ',', '.'), 0, 1);
        // if ($diskon > 0) $pdf->Cell(0, 4, 'Diskon: - Rp' . number_format($diskon, 0, ',', '.'), 0, 1);
        // if ($ongkir > 0) $pdf->Cell(0, 4, 'Ongkir: + Rp' . number_format($ongkir, 0, ',', '.'), 0, 1);
        // if ($totalReturn > 0) $pdf->Cell(0, 4, 'Return: - Rp' . number_format($totalReturn, 0, ',', '.'), 0, 1);

        // $pdf->SetFont('Courier', 'B', 8);
        // $pdf->Cell(0, 4, 'Total: Rp' . number_format($totalSetelahReturn, 0, ',', '.'), 0, 1, 'R');

        // $pdf->SetFont('Courier', '', 7);
        // $pdf->Cell(0, 4, 'Pembayaran: Rp' . number_format($pembayaran, 0, ',', '.'), 0, 1, 'R');
        // if ($kembalian > 0) $pdf->Cell(0, 4, 'Kembalian: Rp' . number_format($kembalian, 0, ',', '.'), 0, 1, 'R');
        // if ($sisaBayar > 0) $pdf->Cell(0, 4, 'Sisa Bayar: Rp' . number_format($sisaBayar, 0, ',', '.'), 0, 1, 'R');

        $pdf->Ln(2);
        $pdf->Cell(0, 4, 'Terima kasih ', 0, 1, 'C');
        $pdf->Cell(0, 4, 'atas kunjungan Anda! ', 0, 1, 'C');

        return response($pdf->Output('S'), 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', "inline; filename=Struk_{$kodeTransaksi}.pdf");
    }
}
