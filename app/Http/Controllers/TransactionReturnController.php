<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\Product;
use App\Models\TransactionReturn;
use App\Models\Account;
use App\Models\CashFlow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class TransactionReturnController extends Controller
{
    public function create($kode_transaksi)
    {
        $transaction = Transaction::with(['products', 'payments'])
            ->where('kode_transaksi', $kode_transaksi)
            ->firstOrFail();
        $accounts = Account::all();

        return view('returns.return_create', compact('transaction', 'accounts'));
    }

    public function store(Request $request, $kode_transaksi)
    {
        $request->validate([
            'return'        => 'required|array',
            'return.*'      => 'integer|min:0',
            'catatan'       => 'nullable|string',
            'return_option' => 'required|in:refund,no_refund',
            'refund_account' => 'nullable|string|exists:accounts,kode_account'
        ]);

        $transaction = Transaction::with(['products', 'payments'])
            ->where('kode_transaksi', $kode_transaksi)
            ->firstOrFail();

        DB::beginTransaction();

        try {
            $pivotUpdates = [];
            $totalReturn = 0;

            foreach ($request->return as $kodeProduk => $jumlahReturn) {
                $product = $transaction->products->where('kode_produk', $kodeProduk)->first();
                if (!$product || $jumlahReturn <= 0) continue;

                $jumlahReturn = min($jumlahReturn, $product->pivot->jumlah);
                $total = $jumlahReturn * $product->pivot->harga;

                $kodeReturn = 'RET-' . now()->format('YmdHis') . '-' . $kodeProduk;
                TransactionReturn::create([
                    'kode_return'    => $kodeReturn,
                    'kode_transaksi' => $transaction->kode_transaksi,
                    'kode_produk'    => $product->kode_produk,
                    'jumlah'         => $jumlahReturn,
                    'harga'          => $product->pivot->harga,
                    'total'          => $total,
                    'catatan'        => $request->catatan,
                    'user_id'        => Auth::id(),
                ]);

                $totalReturn += $total;

                if ($transaction->status_barang != 'pre-order') {
                    $product->increment('stok', $jumlahReturn);
                }

                $newJumlah = $product->pivot->jumlah - $jumlahReturn;
                $pivotUpdates[$kodeProduk] = [
                    'jumlah' => $newJumlah,
                    'harga'  => $product->pivot->harga,
                    'total'  => $newJumlah * $product->pivot->harga,
                    'laba'   => $product->pivot->laba
                ];
            }

            if (!empty($pivotUpdates)) {
                $transaction->products()->syncWithoutDetaching($pivotUpdates);
            }

            $transaction->load('products');

            $totalTransaksi = $transaction->products->sum(fn($p) => $p->pivot->total)
                - ($transaction->diskon_transaksi ?? 0)
                + ($transaction->ongkir ?? 0);
            $transaction->total_transaksi = $totalTransaksi;

            // Refund
            if ($request->return_option === 'refund' && $totalReturn > 0) {
                $refundAccount = $request->refund_account;

                CashFlow::create([
                    'kode'          => 'CF-' . now()->format('YmdHis'),
                    'tanggal'       => now(),
                    'tipe'          => 'Pengeluaran',
                    'judul'         => 'Refund Return',
                    'jumlah'        => $totalReturn,
                    'kode_account'  => $refundAccount,
                    'kode_kategori' => null,
                    'sumber_tabel'  => 'transaction_returns',
                    'kode_sumber'   => null,
                ]);

                // Kurangi saldo akun
                $account = Account::where('kode_account', $refundAccount)->first();
                $account->decrement('saldo', $totalReturn);
            }

            $sisa = $totalTransaksi - ($transaction->nominal_pembayaran ?? 0);
            $transaction->status_pembayaran = $sisa <= 0 ? 'LUNAS' : 'PENDING';
            $transaction->save();

            DB::commit();

            return redirect()->route('transactions.index')
                ->with('success', "Return berhasil diproses. Sisa pembayaran: Rp " . number_format(max($sisa, 0), 0, ',', '.'));
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Gagal memproses return: ' . $e->getMessage()]);
        }
    }
}
