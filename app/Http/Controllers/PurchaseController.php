<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\Account;
use App\Models\Category;
use App\Models\CashFlow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;


class PurchaseController extends Controller
{
    public function index(Request $request)
    {
        $query = Purchase::with('products', 'account', 'category');

        // Filter pencarian
        if ($request->filled('q')) {
            $keyword = $request->q;
            $query->where(function ($q) use ($keyword) {
                $q->where('kode_purchase', 'like', "%$keyword%")
                    ->orWhere('supplier', 'like', "%$keyword%")
                    ->orWhereDate('tanggal_purchase', $keyword);
            });
        }

        // Filter status_transaksi
        if ($request->filled('status_transaksi') && in_array($request->status_transaksi, ['AKTIF', 'BATAL'])) {
            $query->where('status_transaksi', $request->status_transaksi);
        } else {
            $query->where('status_transaksi', 'AKTIF');
        }

        $purchases  = $query->latest()->paginate(10);
        $products   = Product::all();
        $accounts   = Account::all();
        $categories = Category::all();

        return view('purchases.index', compact('purchases', 'products', 'accounts', 'categories'));
    }



    // 1. STORE PURCHASE
    public function store(Request $request)
    {
        $request->validate([
            'tanggal_purchase'       => 'required|date',
            'supplier'               => 'required|string|max:255',
            'kode_account'           => 'required|exists:accounts,kode_account',
            'kode_kategori'          => 'required|exists:categories,kode_kategori',
            'products'               => 'required|array|min:1',
            'products.*.kode_produk' => 'required|exists:products,kode_produk',
            'products.*.jumlah'      => 'required|integer|min:1',
            'products.*.harga_beli'  => 'required|numeric|min:0',
        ]);

        DB::beginTransaction();

        try {
            $last = Purchase::orderBy('created_at', 'desc')->first();
            $newNumber = $last ? intval(substr($last->kode_purchase, 3)) + 1 : 1;
            $kodePurchase = 'PRC' . str_pad($newNumber, 3, '0', STR_PAD_LEFT);

            // Simpan purchase
            $purchase = Purchase::create([
                'kode_purchase'     => $kodePurchase,
                'tanggal_purchase'  => $request->tanggal_purchase,
                'supplier'          => $request->supplier,
                'kode_account'      => $request->kode_account,
                'kode_kategori'     => $request->kode_kategori,
                'status_transaksi'  => 'AKTIF',
                'status_pembayaran' => 'PENDING',
            ]);

            // Simpan pivot products dan tambah stok langsung
            foreach ($request->products as $item) {
                $subtotal = $item['jumlah'] * $item['harga_beli'];
                $purchase->products()->attach($item['kode_produk'], [
                    'jumlah'     => $item['jumlah'],
                    'harga_beli' => $item['harga_beli'],
                    'total'      => $subtotal,
                ]);

                // Tambah stok produk
                $product = Product::findOrFail($item['kode_produk']);
                $product->increment('stok', $item['jumlah']);
            }

            DB::commit();

            return redirect()->route('purchases.index')->with('success', 'Purchase berhasil ditambahkan dan stok sudah bertambah (PENDING).');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menambahkan purchase: ' . $e->getMessage());
        }
    }


    public function bayarPurchase(Request $request, $kodePurchase)
    {
        $request->validate([
            'jumlah' => 'required|numeric|min:1',
            'tanggal_bayar' => 'required|date',
            'kode_account' => 'required|exists:accounts,kode_account'
        ]);

        DB::beginTransaction();

        try {
            $purchase = Purchase::with('products', 'payments')->findOrFail($kodePurchase);

            $totalPurchase = $purchase->products->sum(fn($p) => $p->pivot->total);

            $totalBayar = $purchase->payments->sum('jumlah');
            $sisaBayar = $totalPurchase - $totalBayar;

            if ($request->jumlah > $sisaBayar) {
                return redirect()->back()->with('error', 'Jumlah bayar melebihi sisa pembayaran.');
            }

            // Kurangi saldo account
            $account = Account::findOrFail($request->kode_account);
            if ($account->saldo < $request->jumlah) {
                return redirect()->back()->with('error', 'Saldo akun tidak cukup.');
            }
            $account->saldo -= $request->jumlah;
            $account->save();

            // Simpan pembayaran
            $payment = $purchase->payments()->create([
                'jumlah' => $request->jumlah,
                'tanggal_bayar' => $request->tanggal_bayar,
                'kode_account' => $request->kode_account,
            ]);

            // Buat cashflow
            $cashflowKode = 'CF' . str_pad(CashFlow::count() + 1, 4, '0', STR_PAD_LEFT);
            CashFlow::create([
                'kode' => $cashflowKode,
                'tanggal' => $request->tanggal_bayar,
                'tipe' => 'Pengeluaran',
                'judul' => 'Pembayaran purchase ' . $purchase->kode_purchase,
                'jumlah' => $request->jumlah,
                'kode_account' => $request->kode_account,
                'kode_kategori' => $purchase->kode_kategori,
                'sumber_tabel' => 'purchase_payments',
                'kode_sumber' => $purchase->kode_purchase,
            ]);

            // Update status pembayaran
            $totalBayar += $request->jumlah;
            $purchase->status_pembayaran = $totalBayar >= $totalPurchase ? 'LUNAS' : 'PENDING';
            $purchase->save();

            DB::commit();

            return redirect()->back()->with('success', 'Pembayaran berhasil dicatat.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal melakukan pembayaran: ' . $e->getMessage());
        }
    }



    public function show(Purchase $purchase)
    {
        $purchase->load('products');
        return view('purchases._detail', compact('purchase'));
    }

    public function destroy(Purchase $purchase)
    {
        if ($purchase->status_transaksi == 'BATAL') {
            return redirect()->back()->with('error', 'Purchase sudah dibatalkan.');
        }

        DB::transaction(function () use ($purchase) {
            $purchase->status_transaksi = 'BATAL';
            $purchase->save();

            foreach ($purchase->products as $product) {
                $product->decrement('stok', $product->pivot->jumlah);
            }

            $totalBayar = $purchase->payments->sum('jumlah');
            if ($totalBayar > 0) {
                $account = Account::find($purchase->kode_account);
                if ($account) {
                    $account->saldo += $totalBayar;
                    $account->save();
                }
            }

            CashFlow::where('sumber_tabel', 'purchase_payments')
                ->where('kode_sumber', $purchase->kode_purchase)
                ->delete();

            $purchase->payments()->delete();
        });

        return redirect()->back()->with('success', 'Purchase berhasil dibatalkan.');
    }


    // Hapus permanen / hard delete
    public function forceDelete(Purchase $purchase)
    {
        DB::transaction(function () use ($purchase) {
            $purchase->products()->detach(); // hapus pivot
            $purchase->delete(); // hapus permanen
        });

        return redirect()->route('purchases.index')->with('success', 'Purchase berhasil dihapus permanen.');
    }
}
