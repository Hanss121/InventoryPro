<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionPayment;
use App\Models\CashFlow;
use App\Models\Account;
use App\Models\Category;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use function Spatie\Activitylog\activity;

class TransactionController extends Controller
{
    /**
     * List transaksi
     */
    public function index(Request $request)
    {
        // Ambil query utama transaksi beserta relasi
        $query = Transaction::with(['products', 'payments', 'returns.product', 'user']);

        // Filter pencarian
        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('kode_transaksi', 'LIKE', "%{$search}%")
                    ->orWhere('tipe_transaksi', 'LIKE', "%{$search}%")
                    ->orWhere('status_pembayaran', 'LIKE', "%{$search}%");
            });
        }

        // Filter status pembayaran
        $statusFilter = null;
        if ($request->filled('status') && in_array($request->status, ['LUNAS', 'PENDING'])) {
            $query->where('status_pembayaran', $request->status);
            $statusFilter = $request->status;
        }

        // Filter status transaksi (default AKTIF)
        $transactionStatusFilter = $request->filled('transaction_status')
            ? $request->transaction_status
            : 'AKTIF';
        if ($transactionStatusFilter) {
            $query->where('status_transaksi', $transactionStatusFilter);
        }

        // Filter range tanggal
        $startDate = $request->start_date;
        $endDate = $request->end_date;
        $range = $request->range ?? 'daily';

        if ($startDate && $endDate) {
            $rangeStart = Carbon::parse($startDate)->startOfDay();
            $rangeEnd = Carbon::parse($endDate)->endOfDay();
            $query->whereBetween('tanggal_transaksi', [$rangeStart, $rangeEnd]);
        } else {
            switch ($range) {
                case 'daily':
                    $rangeStart = Carbon::today()->startOfDay();
                    $rangeEnd = Carbon::today()->endOfDay();
                    $query->whereDate('tanggal_transaksi', Carbon::today());
                    break;
                case 'weekly':
                    $rangeStart = Carbon::now()->startOfWeek();
                    $rangeEnd = Carbon::now()->endOfWeek();
                    $query->whereBetween('tanggal_transaksi', [$rangeStart, $rangeEnd]);
                    break;
                case 'monthly':
                    $rangeStart = Carbon::now()->startOfMonth();
                    $rangeEnd = Carbon::now()->endOfMonth();
                    $query->whereBetween('tanggal_transaksi', [$rangeStart, $rangeEnd]);
                    break;
                default:
                    $rangeStart = null;
                    $rangeEnd = null;
                    break;
            }
        }

        // Ambil transaksi
        $transactions = $query->orderBy('tanggal_transaksi', 'desc')->paginate(50);

        // Hitung subtotal, total transaksi, nominal bayar, sisa bayar, kembalian, laba
        $transactions->getCollection()->transform(function ($transaction) {
            $subtotal = $transaction->products->sum(fn($p) => $p->pivot->total);

            // Total return = jumlah * harga produk
            $totalReturn = $transaction->returns->sum(fn($r) => ($r->jumlah ?? 0) * ($r->product->harga ?? 0));

            $totalQtyReturn = $transaction->returns->sum('jumlah');
            $totalModal = $transaction->products->sum(fn($p) => ($p->pivot->harga_modal ?? 0) * $p->pivot->jumlah);
            $diskon = $transaction->diskon_transaksi ?? 0;
            $ongkir = $transaction->ongkir ?? 0;

            $totalTransaksi = max(($subtotal - $totalReturn) - $diskon + $ongkir, 0);
            $nominalBayar = $transaction->payments->sum('jumlah_bayar');
            $sisaBayar = max($totalTransaksi - $nominalBayar, 0);
            $kembalian = max($nominalBayar - $totalTransaksi, 0);
            $laba = $totalTransaksi - $totalModal;

            return $transaction->setAttribute('subtotal', $subtotal)
                ->setAttribute('totalReturn', $totalReturn)
                ->setAttribute('totalQtyReturn', $totalQtyReturn)
                ->setAttribute('totalTransaksi', $totalTransaksi)
                ->setAttribute('nominalBayar', $nominalBayar)
                ->setAttribute('sisaBayar', $sisaBayar)
                ->setAttribute('kembalian', $kembalian)
                ->setAttribute('laba', $laba);
        });

        // Statistik transaksi
        $statsQuery = Transaction::with(['products', 'returns.product']);
        if (isset($rangeStart) && isset($rangeEnd)) {
            $statsQuery->whereBetween('tanggal_transaksi', [$rangeStart, $rangeEnd]);
        }
        if ($statusFilter) {
            $statsQuery->where('status_pembayaran', $statusFilter);
        }
        if ($transactionStatusFilter) {
            $statsQuery->where('status_transaksi', $transactionStatusFilter);
        }
        $statsTransactions = $statsQuery->get();

        $calculateTotal = fn($t) => max(
            $t->products->sum(fn($p) => $p->pivot->total)
                - $t->returns->sum(fn($r) => ($r->jumlah ?? 0) * ($r->product->harga ?? 0))
                - ($t->diskon_transaksi ?? 0)
                + ($t->ongkir ?? 0),
            0
        );

        $totalTransaksiHariIni = $statsTransactions->sum($calculateTotal);
        $totalLunas = $statsTransactions->where('status_pembayaran', 'LUNAS')->sum($calculateTotal);
        $totalPending = $statsTransactions->where('status_pembayaran', 'PENDING')->sum($calculateTotal);
        $jumlahTransaksiHariIni = $statsTransactions->count();

        $accounts = Account::all();
        $categories = Category::all();
        $allProducts = Product::where('harga_beli', '>', 0)->get();

        return view('transactions.index', compact(
            'transactions',
            'totalTransaksiHariIni',
            'jumlahTransaksiHariIni',
            'totalLunas',
            'totalPending',
            'range',
            'statusFilter',
            'transactionStatusFilter',
            'accounts',
            'categories',
            'allProducts'
        ));
    }



    public function updateStatus(Request $request, $kode_transaksi)
    {
        $request->validate([
            'status_barang' => 'required|in:pre-order,antri,kirim,diambil'
        ]);

        $transaction = Transaction::with('products')->where('kode_transaksi', $kode_transaksi)->firstOrFail();

        // Jika dari pre-order ke status lain
        if ($transaction->status_barang === 'pre-order' && $request->status_barang !== 'pre-order') {
            foreach ($transaction->products as $product) {
                if ($product->stok < $product->pivot->jumlah) {
                    // Controller
                    return back()->with('statusError', "Stok {$product->nama_produk} belum cukup. Status tetap pre-order.");
                }
            }

            // Kalau semua stok cukup, baru kurangi stok
            foreach ($transaction->products as $product) {
                $product->decrement('stok', $product->pivot->jumlah);
            }
        }

        $transaction->status_barang = $request->status_barang;
        $transaction->save();

        return back()->with('success', 'Status barang berhasil diperbarui.');
    }
    /**
     * Form tambah transaksi
     */
    public function create(Request $request)
    {
        $selectedProducts = $request->input('selected_products', []);

        // Ambil daftar kode_produk
        $kodeProduk = collect($selectedProducts)->pluck('kode_produk')->toArray();

        $products = Product::whereIn('kode_produk', $kodeProduk)->get();

        $accounts = Account::all();
        $categories = Category::all();

        return view('transactions.create', compact('products', 'accounts', 'categories', 'selectedProducts'));
    }

    /**
     * Simpan transaksi baru
     */
    public function store(Request $request)
    {
        $request->validate([
            'nama_pembeli'        => 'nullable|string|max:255',
            'no_hp'               => 'nullable|string|max:20',
            'catatan'             => 'nullable|string',
            'tanggal_transaksi'   => 'required|date_format:Y-m-d\TH:i',
            'tipe_transaksi'      => 'required|in:UMUM,Distributor,Khusus',
            'nominal_pembayaran'  => 'required|numeric|min:0',
            'products'            => 'required|array|min:1',
            'products.*.kode_produk' => 'required|exists:products,kode_produk',
            'products.*.jumlah'   => 'required|integer|min:1',
            'products.*.harga'    => 'required|numeric|min:0',
            'diskon_transaksi'    => 'nullable|numeric|min:0',
            'ongkir'              => 'nullable|numeric|min:0',
            'kode_account'        => 'required|exists:accounts,kode_account',
            'kode_kategori'       => 'required|exists:categories,kode_kategori',
        ]);

        DB::beginTransaction();

        try {
            $totalTransaksi = 0;
            $productsData = [];

            foreach ($request->products as $item) {
                $product = Product::where('kode_produk', $item['kode_produk'])->firstOrFail();

                $jumlah = (int) $item['jumlah'];
                if ($jumlah > $product->stok) {
                    throw new \Exception('Stok ' . $product->nama_produk . ' tidak cukup.');
                }

                $harga = match ($request->tipe_transaksi) {
                    'UMUM' => (float) $product->harga_umum,
                    'Distributor' => (float) $product->harga_distributor,
                    default => (float) ($item['harga'] ?? $product->harga_umum),
                };

                $hargaModal = (float) ($product->harga_beli ?? 0);
                $subtotal = $harga * $jumlah;
                $laba = ($harga - $hargaModal) * $jumlah;

                $productsData[] = [
                    'product' => $product,
                    'jumlah' => $jumlah,
                    'harga' => $harga,
                    'total' => $subtotal,
                    'harga_modal' => $hargaModal,
                    'laba' => $laba,
                ];

                $totalTransaksi += $subtotal;
            }

            $diskon = (float) ($request->diskon_transaksi ?? 0);
            $ongkir = (float) ($request->ongkir ?? 0);
            $totalTransaksi = max($totalTransaksi - $diskon, 0) + $ongkir;

            $nominal = (float) $request->nominal_pembayaran;
            $statusPembayaran = $nominal >= $totalTransaksi ? 'LUNAS' : 'PENDING';
            $statusTransaksi = 'AKTIF';

            // Simpan transaksi
            $transaction = Transaction::create([
                'kode_transaksi'     => $this->generateTransactionCode(),
                'tanggal_transaksi'  => \Carbon\Carbon::createFromFormat('Y-m-d\TH:i', $request->tanggal_transaksi),
                'tipe_transaksi'     => $request->tipe_transaksi,
                'status_pembayaran'  => $statusPembayaran,
                'status_transaksi'   => $statusTransaksi,
                'total_transaksi'    => $totalTransaksi,
                'nominal_pembayaran' => $nominal,
                'diskon_transaksi'   => $diskon,
                'ongkir'             => $ongkir,
                'nama_pembeli'       => $request->nama_pembeli,
                'no_hp'              => $request->no_hp,
                'catatan'            => $request->catatan,
                'status_barang'      => $request->status_barang ?? 'antri',
                'user_id'            => Auth::id(),
                'kode_account'       => $request->kode_account,
                'kode_kategori'      => $request->kode_kategori,
            ]);

            // Attach produk & update stok
            foreach ($productsData as $data) {
                $transaction->products()->attach($data['product']->kode_produk, [
                    'jumlah' => $data['jumlah'],
                    'harga' => $data['harga'],
                    'total' => $data['total'],
                    'harga_modal' => $data['harga_modal'],
                    'laba' => $data['laba'],
                ]);

                $data['product']->decrement('stok', $data['jumlah']);
            }

            // Simpan pembayaran pertama (hanya jika ada uang masuk)
            if ($nominal > 0) {
                $tanggalInput = $request->tanggal
                    ? Carbon::createFromFormat('Y-m-d\TH:i', $request->tanggal)
                    : now();

                $payment = TransactionPayment::create([
                    'kode_transaksi' => $transaction->kode_transaksi,
                    'jumlah_bayar'   => $nominal,
                    'kode_account'   => $request->kode_account,
                    'tanggal'        => $tanggalInput,
                ]);



                // Cashflow hanya sebesar uang yang benar-benar masuk (max total transaksi)
                $cashflowAmount = min($nominal, $totalTransaksi);

                CashFlow::create([
                    'kode'          => 'CF' . now()->format('YmdHis'),
                    'tanggal'       => \Carbon\Carbon::createFromFormat('Y-m-d\TH:i', $request->tanggal_transaksi),
                    'tipe'          => 'Pemasukan',
                    'jumlah'        => $cashflowAmount,
                    'judul'         => 'Pembayaran transaksi ' . $transaction->kode_transaksi,
                    'kode_sumber'   => $payment->id,
                    'sumber_tabel'  => 'transaction_payments',
                    'kode_account'  => $request->kode_account,
                    'kode_kategori' => $request->kode_kategori,
                ]);

                // Update saldo account
                Account::where('kode_account', $request->kode_account)
                    ->increment('saldo', $nominal);
            }

            DB::commit();

            return redirect()->route('transactions.index')->with('success', 'Transaksi berhasil ditambahkan.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->withErrors([
                'error' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    public function storePreorder(Request $request)
    {
        $request->validate([
            'nama_pembeli'        => 'nullable|string|max:255',
            'no_hp'               => 'nullable|string|max:20',
            'catatan'             => 'nullable|string',
            'tanggal_transaksi'   => 'required|date_format:Y-m-d\TH:i',
            'tipe_transaksi'      => 'required|in:UMUM,Distributor,Khusus',
            'nominal_pembayaran'  => 'required|numeric|min:0',
            'products'            => 'required|array|min:1',
            'products.*.kode_produk' => 'required|exists:products,kode_produk',
            'products.*.jumlah'   => 'required|integer|min:1',
            'products.*.harga'    => 'required|numeric|min:0',
            'diskon_transaksi'    => 'nullable|numeric|min:0',
            'ongkir'              => 'nullable|numeric|min:0',
            'kode_account'        => 'required|exists:accounts,kode_account',
            'kode_kategori'       => 'required|exists:categories,kode_kategori',
        ]);

        DB::beginTransaction();

        try {
            $totalTransaksi = 0;
            $productsData = [];

            // Hitung total transaksi & laba
            foreach ($request->products as $item) {
                $product = Product::where('kode_produk', $item['kode_produk'])->firstOrFail();

                $jumlah = (int) $item['jumlah'];

                $harga = match ($request->tipe_transaksi) {
                    'UMUM' => (float) $product->harga_umum,
                    'Distributor' => (float) $product->harga_distributor,
                    default => (float) ($item['harga'] ?? $product->harga_umum),
                };

                $hargaModal = (float) ($product->harga_beli ?? 0);
                $subtotal = $harga * $jumlah;
                $laba = ($harga - $hargaModal) * $jumlah;

                $productsData[] = [
                    'product' => $product,
                    'jumlah' => $jumlah,
                    'harga' => $harga,
                    'total' => $subtotal,
                    'harga_modal' => $hargaModal,
                    'laba' => $laba,
                ];

                $totalTransaksi += $subtotal;
            }

            $diskon = (float) ($request->diskon_transaksi ?? 0);
            $ongkir = (float) ($request->ongkir ?? 0);
            $totalTransaksi = max($totalTransaksi - $diskon, 0) + $ongkir;

            $nominal = (float) $request->nominal_pembayaran;
            $statusPembayaran = $nominal >= $totalTransaksi ? 'LUNAS' : 'PENDING';
            $statusTransaksi = 'AKTIF';

            // Simpan transaksi preorder
            $transaction = Transaction::create([
                'kode_transaksi'     => $this->generateTransactionCode(),
                'tanggal_transaksi'  => \Carbon\Carbon::createFromFormat('Y-m-d\TH:i', $request->tanggal_transaksi),
                'tipe_transaksi'     => $request->tipe_transaksi,
                'status_pembayaran'  => $statusPembayaran,
                'status_transaksi'   => $statusTransaksi,
                'total_transaksi'    => $totalTransaksi,
                'nominal_pembayaran' => $nominal,
                'diskon_transaksi'   => $diskon,
                'ongkir'             => $ongkir,
                'nama_pembeli'       => $request->nama_pembeli,
                'no_hp'              => $request->no_hp,
                'catatan'            => $request->catatan,
                'status_barang'      => 'pre-order',
                'user_id'            => Auth::id(),
                'kode_account'       => $request->kode_account,
                'kode_kategori'      => $request->kode_kategori,
            ]);

            // Attach produk dengan proporsi terbayar sesuai nominal
            $remainingNominal = $nominal;
            foreach ($productsData as $data) {
                $proporsi = $totalTransaksi > 0 ? $data['total'] / $totalTransaksi : 0;
                $terbayar = round($nominal * $proporsi, 2); // nominal dibagi proporsi produk
                $labaTerbayar = round($data['laba'] * ($terbayar / $data['total']), 2);

                $transaction->products()->attach($data['product']->kode_produk, [
                    'jumlah' => $data['jumlah'],
                    'harga' => $data['harga'],
                    'total' => $data['total'],
                    'harga_modal' => $data['harga_modal'],
                    'laba' => $data['laba'],
                    'total_terbayar' => $terbayar,
                    'laba_terbayar' => $labaTerbayar,
                ]);

                $remainingNominal -= $terbayar;
            }

            // Simpan pembayaran
            $tanggalInput = $request->tanggal
                ? Carbon::createFromFormat('Y-m-d\TH:i', $request->tanggal)
                : now();

            $payment = TransactionPayment::create([
                'kode_transaksi' => $transaction->kode_transaksi,
                'jumlah_bayar'   => $nominal,
                'kode_account'   => $request->kode_account,
                'tanggal'        => $tanggalInput,
            ]);

            // Cashflow sesuai nominal masuk (max total transaksi)
            if ($nominal > 0) {
                $cashflowAmount = min($nominal, $totalTransaksi);
                CashFlow::create([
                    'kode'          => 'CF' . now()->format('YmdHis'),
                    'tanggal'       => \Carbon\Carbon::createFromFormat('Y-m-d\TH:i', $request->tanggal_transaksi),
                    'tipe'          => 'Pemasukan',
                    'jumlah'        => $cashflowAmount,
                    'judul'         => 'Pembayaran awal preorder ' . $transaction->kode_transaksi,
                    'kode_sumber'   => $payment->id,
                    'sumber_tabel'  => 'transaction_payments',
                    'kode_account'  => $request->kode_account,
                    'kode_kategori' => $request->kode_kategori,
                ]);

                // Update saldo account
                Account::where('kode_account', $request->kode_account)
                    ->increment('saldo', $nominal);
            }

            DB::commit();

            return redirect()->route('transactions.index')->with('success', 'Pre-Order berhasil ditambahkan.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()
                ->withInput()
                ->withErrors(['error' => 'Terjadi kesalahan: ' . $e->getMessage()]);
        }
    }



    // /**
    //  * Detail transaksi
    //  */
    // public function show($kode_transaksi)
    // {
    //     $transaction = Transaction::with(['products', 'payments'])->where('kode_transaksi', $kode_transaksi)->firstOrFail();

    //     $subtotal = $transaction->products->sum(fn($p) => $p->pivot->total);
    //     $totalModal = $transaction->products->sum(fn($p) => $p->pivot->harga_modal * $p->pivot->jumlah);
    //     $totalLaba = $subtotal - $totalModal;
    //     $diskon = $transaction->diskon_transaksi ?? 0;
    //     $ongkir = $transaction->ongkir ?? 0;
    //     $totalTransaksi = $subtotal - $diskon + $ongkir;
    //     $nominalBayar = $transaction->nominal_pembayaran;
    //     $sisaBayar = max($totalTransaksi - $nominalBayar, 0);
    //     $kembalian = max($nominalBayar - $totalTransaksi, 0);

    //     return view('transactions.show', compact(
    //         'transaction',
    //         'subtotal',
    //         'totalTransaksi',
    //         'nominalBayar',
    //         'sisaBayar',
    //         'kembalian',
    //         'totalModal',
    //         'totalLaba'
    //     ));
    // }

    /**
     * Hapus transaksi dan cash flow terkait
     */
    // Batalkan transaksi
    public function cancel(Transaction $transaction)
    {
        if ($transaction->status_transaksi === 'BATAL') {
            return back()->with('error', 'Transaksi sudah dibatalkan.');
        }

        DB::beginTransaction();

        try {
            // 🔹 Refresh relasi agar data terbaru
            $transaction->load('products', 'returns', 'payments');

            // 🔹 Hitung total return per produk (jumlah barang)
            $returnedQty = [];
            foreach ($transaction->returns as $return) {
                $returnedQty[$return->kode_produk] = ($returnedQty[$return->kode_produk] ?? 0) + $return->jumlah;
            }

            // 🔹 Kembalikan stok produk (jika bukan pre-order)
            if ($transaction->status_barang !== 'pre-order') {
                foreach ($transaction->products as $item) {
                    $jumlahBeli = $item->pivot->jumlah;

                    // Opsi aman: tambahkan semua jumlah transaksi ke stok
                    // Return sebelumnya sudah menambah stok, jadi tidak perlu dikurangi
                    $item->increment('stok', $jumlahBeli);
                }
            }

            // 🔹 Kembalikan saldo akun sesuai nominal pembayaran
            foreach ($transaction->payments as $payment) {
                $account = Account::find($payment->kode_account);
                if ($account) {
                    $account->decrement('saldo', $payment->jumlah_bayar);
                }
            }

            // 🔹 Hapus semua cashflow terkait transaksi & pembayaran
            $cashflows = CashFlow::where(function ($q) use ($transaction) {
                $q->where('sumber_tabel', 'transactions')
                    ->where('kode_sumber', $transaction->kode_transaksi);
            })->orWhere(function ($q) use ($transaction) {
                $q->where('sumber_tabel', 'transaction_payments')
                    ->whereIn('kode_sumber', $transaction->payments->pluck('id'));
            })->get();

            CashFlow::whereIn('kode', $cashflows->pluck('kode'))->delete();

            // 🔹 Hapus semua pembayaran terkait
            foreach ($transaction->payments as $payment) {
                $payment->delete();
            }

            // 🔹 Update status transaksi menjadi BATAL
            $transaction->status_transaksi = 'BATAL';
            $transaction->nominal_pembayaran = 0;
            $transaction->status_pembayaran = 'PENDING'; // karena pembayaran dibatalkan
            $transaction->save();

            DB::commit();

            return back()->with('success', 'Transaksi berhasil dibatalkan. Stok & saldo dikembalikan sesuai jumlah pembayaran.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Gagal membatalkan transaksi: ' . $e->getMessage()]);
        }
    }


    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $transaction = Transaction::with(['products', 'payments'])->findOrFail($id);

            // Hanya boleh hapus kalau status sudah BATAL
            if ($transaction->status_transaksi !== 'BATAL') {
                return back()->withErrors([
                    'error' => 'Transaksi harus dibatalkan dulu sebelum dihapus permanen.'
                ]);
            }

            // Hapus cashflow dari transaksi utama
            CashFlow::where('kode_sumber', $transaction->kode_transaksi)
                ->where('sumber_tabel', 'transactions')
                ->delete();

            // Hapus cashflow dari semua pembayaran
            if ($transaction->payments->isNotEmpty()) {
                CashFlow::whereIn('kode_sumber', $transaction->payments->pluck('kode_transaksi'))
                    ->where('sumber_tabel', 'transaction_payments')
                    ->delete();
            }

            // Hapus semua pembayaran
            $transaction->payments()->delete();

            // Hapus pivot produk
            $transaction->products()->detach();

            // Hapus transaksi
            $transaction->delete();

            DB::commit();
            return back()->with('success', 'Transaksi berhasil dihapus permanen.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function addProducts(Request $request, $kode_transaksi)
    {
        // Validasi input
        $request->validate([
            'new_products' => 'required|array',
            'new_products.*.kode_produk' => 'required|string|exists:products,kode_produk',
            'new_products.*.jumlah' => 'required|integer|min:1',
            'new_products.*.harga' => 'required|numeric|min:0',
        ]);

        DB::beginTransaction();
        try {
            // Ambil transaksi beserta relasi products
            $transaction = Transaction::with('products')->where('kode_transaksi', $kode_transaksi)->firstOrFail();

            foreach ($request->new_products as $np) {
                $product = Product::where('kode_produk', $np['kode_produk'])->firstOrFail();

                // 🔹 Cek stok
                if ($np['jumlah'] > $product->stok) {
                    throw new \Exception("Stok produk {$product->nama_produk} tidak cukup. Tersedia: {$product->stok}");
                }

                $pivotData = [
                    'jumlah' => $np['jumlah'],
                    'harga' => $np['harga'],
                    'total' => $np['jumlah'] * $np['harga'],
                    'laba' => ($np['harga'] - ($product->harga_modal ?? 0)) * $np['jumlah'],
                ];

                // Attach produk ke transaksi
                $transaction->products()->attach($product->kode_produk, $pivotData);

                // 🔹 Kurangi stok produk
                $product->stok -= $np['jumlah'];
                $product->save();
            }

            DB::commit();

            return back()->with('success', 'Produk baru berhasil ditambahkan!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menambahkan produk: ' . $e->getMessage());
        }
    }

    /**
     * Pembayaran bertahap / multi metode
     */
    public function payPartial(Request $request, $kode_transaksi)
    {
        $request->validate([
            'nominal_tambahan' => 'required|numeric|min:0',
            'kode_account'     => 'required|exists:accounts,kode_account',
            'kode_kategori'    => 'nullable|exists:categories,kode_kategori',
            'tanggal'          => 'required|date',
            'new_products'     => 'nullable|array',
            'new_products.*.kode_produk' => 'required_with:new_products|string|exists:products,kode_produk',
            'new_products.*.jumlah'      => 'required_with:new_products|integer|min:1',
            'new_products.*.harga'       => 'required_with:new_products|numeric|min:0',
        ]);

        DB::beginTransaction();

        try {
            $transaction = Transaction::with(['products', 'returns', 'payments'])
                ->where('kode_transaksi', $kode_transaksi)
                ->firstOrFail();

            $nominalTambahan = (float) $request->nominal_tambahan;
            $tanggalPembayaran = Carbon::parse($request->tanggal)->format('Y-m-d H:i:s');

            // Tambahkan produk baru jika ada
            if ($request->filled('new_products')) {
                foreach ($request->new_products as $np) {
                    $product = \App\Models\Product::where('kode_produk', $np['kode_produk'])->firstOrFail();
                    $pivotData = [
                        'jumlah' => $np['jumlah'],
                        'harga'  => $np['harga'],
                        'total'  => $np['jumlah'] * $np['harga'],
                        'laba'   => ($np['harga'] - ($product->harga_modal ?? 0)) * $np['jumlah'],
                    ];
                    $transaction->products()->attach($product->id, $pivotData);
                }
            }

            // Reload relasi agar total terbaru termasuk produk baru
            $transaction->load(['products', 'returns', 'payments']);

            // Hitung total return
            $totalReturn = $transaction->returns->sum(fn($r) => ($r->jumlah ?? 0) * ($r->product->harga ?? 0));

            // Hitung total transaksi
            $totalTransaksi = max(
                $transaction->products->sum(fn($p) => $p->pivot->total)
                    - $totalReturn
                    - ($transaction->diskon_transaksi ?? 0)
                    + ($transaction->ongkir ?? 0),
                0
            );

            // Simpan pembayaran jika ada nominal tambahan
            if ($nominalTambahan > 0) {
                $payment = TransactionPayment::create([
                    'kode_transaksi' => $transaction->kode_transaksi,
                    'jumlah_bayar'   => $nominalTambahan,
                    'kode_account'   => $request->kode_account,
                    'tanggal'        => $tanggalPembayaran,
                ]);

                // Catat cashflow
                CashFlow::create([
                    'kode'          => 'CF' . now()->format('YmdHis'),
                    'tanggal'       => $tanggalPembayaran,
                    'tipe'          => 'Pemasukan',
                    'jumlah'        => $nominalTambahan,
                    'judul'         => 'Pembayaran tambahan transaksi ' . $transaction->kode_transaksi,
                    'kode_sumber'   => $payment->id,
                    'sumber_tabel'  => 'transaction_payments',
                    'kode_account'  => $request->kode_account,
                    'kode_kategori' => $request->kode_kategori,
                ]);

                // Update saldo akun
                Account::where('kode_account', $request->kode_account)->increment('saldo', $nominalTambahan);
            }

            // Update total nominal pembayaran transaksi
            $transaction->nominal_pembayaran = ($transaction->nominal_pembayaran ?? 0) + $nominalTambahan;

            // Hitung sisa bayar dengan presisi 2 desimal
            $sisaBayar = max($totalTransaksi - $transaction->nominal_pembayaran, 0);
            $sisaBayar = round($sisaBayar, 0);

            // Update status pembayaran dengan presisi tinggi
            $transaction->status_pembayaran = bccomp($transaction->nominal_pembayaran, $totalTransaksi, 2) >= 0 ? 'LUNAS' : 'PENDING';
            $transaction->save();

            DB::commit();

            $kembalian = max($transaction->nominal_pembayaran - $totalTransaksi, 0);
            $message = "Pembayaran berhasil!";
            if ($kembalian > 0) $message .= " Kembalian: Rp " . number_format($kembalian, 0, ',', '.');
            if ($sisaBayar > 0) $message .= " Sisa bayar: Rp " . number_format($sisaBayar, 0, ',', '.');

            return back()->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal melakukan pembayaran: ' . $e->getMessage());
        }
    }


    /**
     * Tampilkan form edit pembayaran tertentu
     */
    public function editPayment($id)
    {
        $payment = TransactionPayment::with('transaction')->findOrFail($id);
        $accounts = Account::orderBy('nama_account')->get();

        return view('transactions.edit_payment', compact('payment', 'accounts'));
    }

    /**
     * Update satu pembayaran (halaman terpisah)
     */
    public function updateSinglePayment(Request $request, $id)
    {
        $request->validate([
            'tanggal'      => 'required|date',
            'jumlah_bayar' => 'required|numeric|min:0',
            'kode_account' => 'required|exists:accounts,kode_account',
        ]);

        return DB::transaction(function () use ($request, $id) {
            // Ambil pembayaran beserta transaksi
            $payment = TransactionPayment::with('transaction')->findOrFail($id);
            $transaction = $payment->transaction;

            $oldAccount = $payment->kode_account;
            $oldAmount  = $payment->jumlah_bayar;

            $newAccount = (string) $request->kode_account;
            $newAmount  = (float) $request->jumlah_bayar;

            // Parse tanggal input jadi format Y-m-d H:i:s
            $newDate = Carbon::parse($request->tanggal)->format('Y-m-d H:i:s');

            // 🔹 Update saldo akun
            if ($oldAccount !== $newAccount) {
                Account::where('kode_account', $oldAccount)->decrement('saldo', $oldAmount);
                Account::where('kode_account', $newAccount)->increment('saldo', $newAmount);
            } else {
                $selisih = $newAmount - $oldAmount;
                if ($selisih != 0) {
                    Account::where('kode_account', $oldAccount)->increment('saldo', $selisih);
                }
            }

            // 🔹 Update pembayaran
            $payment->update([
                'tanggal'      => $newDate,
                'jumlah_bayar' => $newAmount,
                'kode_account' => $newAccount,
            ]);

            // 🔹 Update cashflow terkait
            CashFlow::where([
                ['kode_sumber', '=', (string) $payment->id],
                ['sumber_tabel', '=', 'transaction_payments']
            ])->each(function ($cf) use ($newDate, $newAmount, $newAccount) {
                $cf->update([
                    'tanggal'      => $newDate,
                    'jumlah'       => $newAmount,
                    'kode_account' => $newAccount,
                ]);
            });

            // 🔹 Recalculate total transaksi & status pembayaran
            $subtotal       = $transaction->products->sum(fn($p) => $p->pivot->total);
            $totalReturn    = $transaction->returns->sum('total');
            $diskon         = $transaction->diskon_transaksi ?? 0;
            $ongkir         = $transaction->ongkir ?? 0;
            $totalTransaksi = $subtotal - $totalReturn - $diskon + $ongkir;

            $totalTerbayar  = $transaction->payments()->sum('jumlah_bayar');

            $transaction->update([
                'nominal_pembayaran' => $totalTerbayar,
                'status_pembayaran'  => $totalTerbayar >= $totalTransaksi ? 'LUNAS' : 'PENDING',
            ]);

            return redirect()
                ->route('transactions.index', $transaction->kode_transaksi)
                ->with('success', 'Pembayaran berhasil diperbarui dan tanggal + jam sinkron!');
        });
    }

    /**
     * Batalkan satu pembayaran (hapus dan rollback saldo & cashflow)
     */
    public function cancelPayment($id)
    {
        return DB::transaction(function () use ($id) {
            $payment = TransactionPayment::with('transaction.products', 'transaction.returns', 'transaction.payments')->findOrFail($id);
            $transaction = $payment->transaction;

            // 🔹 Kembalikan saldo ke account
            Account::where('kode_account', $payment->kode_account)
                ->decrement('saldo', $payment->jumlah_bayar);

            // 🔹 Hapus cashflow terkait
            CashFlow::where('kode_sumber', (string) $payment->id)
                ->where('sumber_tabel', 'transaction_payments')
                ->delete();

            // 🔹 Hapus pembayaran
            $payment->delete();

            // 🔹 Hitung ulang total transaksi (termasuk return, diskon, ongkir)
            $subtotal       = $transaction->products->sum(fn($p) => $p->pivot->total);
            $totalReturn    = $transaction->returns->sum('total'); // pastikan ini total nominal return
            $diskon         = $transaction->diskon_transaksi ?? 0;
            $ongkir         = $transaction->ongkir ?? 0;
            $totalTransaksi = $subtotal - $totalReturn - $diskon + $ongkir;

            // 🔹 Hitung ulang total pembayaran yang tersisa
            $totalTerbayar  = $transaction->payments()->sum('jumlah_bayar');

            // 🔹 Tentukan status pembayaran otomatis
            if ($totalTerbayar <= 0) {
                $status = 'PENDING';
            } elseif ($totalTerbayar < $totalTransaksi) {
                $status = 'PARTIAL';
            } else {
                $status = 'LUNAS';
            }

            // 🔹 Update transaksi
            $transaction->update([
                'nominal_pembayaran' => $totalTerbayar,
                'status_pembayaran'  => $status,
            ]);

            return redirect()
                ->route('transactions.index', $transaction->kode_transaksi)
                ->with('success', 'Pembayaran berhasil dibatalkan dan status pembayaran diperbarui!');
        });
    }





    /**
     * Generate kode transaksi
     */
    protected function generateTransactionCode()
    {
        $date = date('Ymd'); // Tanggal sekarang
        $last = Transaction::whereDate('created_at', now())
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$last) {
            $number = 1;
        } else {
            preg_match('/TRSKI-' . $date . '-(\d+)/', $last->kode_transaksi, $matches);
            $number = isset($matches[1]) ? intval($matches[1]) + 1 : 1;
        }

        return 'TRSKI-' . $date . '-' . str_pad($number, 3, '0', STR_PAD_LEFT);
    }


    /**
     * Export PDF struk
     */
    public function exportPdf(Transaction $transaction)
    {
        $transaction->load('products', 'payments');

        $subtotal = $transaction->products->sum(fn($p) => $p->pivot->total);
        $totalModal = $transaction->products->sum(fn($p) => $p->pivot->harga_modal * $p->pivot->jumlah);
        $totalLaba = $subtotal - $totalModal;
        $diskon = $transaction->diskon_transaksi ?? 0;
        $ongkir = $transaction->ongkir ?? 0;
        $totalTransaksi = $subtotal - $diskon + $ongkir;
        $kembalian = $transaction->nominal_pembayaran - $totalTransaksi;
        $label = $kembalian >= 0 ? 'Kembalian' : 'Kurang';
        if ($kembalian < 0) $kembalian = abs($kembalian);

        $pdf = Pdf::loadView('transactions.struk_pdf', compact(
            'transaction',
            'subtotal',
            'totalTransaksi',
            'kembalian',
            'label',
            'totalLaba'
        ))->setPaper([0, 0, 165, 450], 'portrait');

        return $pdf->download('struk_' . $transaction->kode_transaksi . '.pdf');
    }

    /**
     * Pilih produk via AJAX
     */
    public function selectProducts(Request $request)
    {
        $query = Product::query();
        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(fn($q) => $q->where('nama_produk', 'like', "%$search%")
                ->orWhere('kode_produk', 'like', "%$search%"));
        }
        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        $products = $query->paginate(10)->withQueryString();
        $categories = Product::whereNotNull('kategori')
            ->where('kategori', '!=', '')
            ->select('kategori')
            ->distinct()
            ->pluck('kategori');

        if ($request->ajax()) {
            return response()->json([
                'products' => $products,
                'categories' => $categories,
            ]);
        }

        return view('transactions.select_products', compact('products', 'categories'));
    }

    public function edit($kode_transaksi)
    {
        $transaction = Transaction::with([
            'products' => function ($q) {
                $q->select('products.*'); // ambil data produk
            },
            'payments',   // relasi pembayaran
            'user',       // relasi user
            'category',   // relasi kategori
            'account'     // relasi akun
        ])->where('kode_transaksi', $kode_transaksi)->firstOrFail();

        // ambil semua data pendukung untuk pilihan di form edit
        $accounts = Account::all();
        $categories = Category::all();
        $products = Product::all();
        $allProducts = Product::all();

        return view('transactions.edit', compact('transaction', 'accounts', 'categories', 'products', 'allProducts'));
    }


    /**
     * Update penuh transaksi: data utama, produk (add/update/delete), pembayaran (add/update/delete)
     */
    public function fullUpdate(Request $request, $kode_transaksi)
    {
        DB::beginTransaction();

        try {
            // Ambil transaksi beserta relasi
            $transaction = Transaction::with(['products', 'payments'])->findOrFail($kode_transaksi);

            // === Update data utama ===
            $transaction->update([
                'tanggal_transaksi' => $request->tanggal_transaksi,
                'tipe_transaksi' => $request->tipe_transaksi,
                'kode_account' => $request->kode_account,
                'diskon_transaksi' => $request->diskon_transaksi ?? 0,
                'ongkir' => $request->ongkir ?? 0,
                'nama_pembeli' => $request->nama_pembeli,
                'no_hp' => $request->no_hp,
                'catatan' => $request->catatan,
                'status_transaksi' => $request->status_transaksi,
                'status_pembayaran' => $request->status_pembayaran,
                'status_barang' => $request->status_barang,
            ]);

            // === Update / Attach produk & stok ===
            $produkInput = $request->input('produk', []);
            $pivotData = [];
            $existingProducts = $transaction->products->keyBy('kode_produk');

            foreach ($produkInput as $p) {
                $kode = $p['kode_produk'] ?? null;
                if (!$kode) continue;

                $jumlah = (float) ($p['jumlah'] ?? 0);
                $harga = (float) ($p['harga'] ?? 0);
                $total = $jumlah * $harga;

                $pivotData[$kode] = [
                    'jumlah' => $jumlah,
                    'harga' => $harga,
                    'total' => $total,
                    'laba' => $p['laba'] ?? 0,
                ];

                // === Update stok ===
                $product = Product::where('kode_produk', $kode)->first();
                if ($product) {
                    $oldJumlah = $existingProducts[$kode]->pivot->jumlah ?? 0;
                    $selisih = $jumlah - $oldJumlah;
                    $product->stok -= $selisih;
                    if ($product->stok < 0) {
                        throw new \Exception("Stok produk {$product->nama_produk} tidak cukup.");
                    }
                    $product->save();
                }
            }

            // Rollback stok produk yang dihapus dari transaksi
            foreach ($existingProducts as $kode => $prod) {
                if (!isset($pivotData[$kode])) {
                    $product = Product::where('kode_produk', $kode)->first();
                    if ($product) {
                        $product->stok += $prod->pivot->jumlah;
                        $product->save();
                    }
                }
            }

            // Sync pivot produk
            $transaction->products()->sync($pivotData);
            $transaction->load('products');

            // === Update pembayaran bertahap ===
            $pembayaranInput = $request->input('pembayaran', []);
            $existingPaymentIds = $transaction->payments->pluck('id')->toArray();
            $processedPaymentIds = [];

            foreach ($pembayaranInput as $pay) {
                $id = $pay['id'] ?? null;
                $jumlah_bayar = (float) ($pay['jumlah_bayar'] ?? 0);
                $tanggal_bayar = $pay['tanggal_bayar'] ?? now();
                $kode_account = $pay['kode_account'] ?? $transaction->kode_account;

                if ($id && in_array($id, $existingPaymentIds)) {
                    // Update pembayaran lama
                    TransactionPayment::where('id', $id)->update([
                        'jumlah_bayar' => $jumlah_bayar,
                        'created_at' => $tanggal_bayar,
                        'kode_account' => $kode_account,
                    ]);
                    $processedPaymentIds[] = $id;
                } else {
                    // Tambah pembayaran baru
                    $newPayment = TransactionPayment::create([
                        'kode_transaksi' => $kode_transaksi,
                        'kode_account' => $kode_account,
                        'jumlah_bayar' => $jumlah_bayar,
                        'created_at' => $tanggal_bayar,
                    ]);
                    $processedPaymentIds[] = $newPayment->id;
                }
            }

            // Hapus pembayaran yang memang user tandai untuk dihapus
            // (Hanya jika ada input 'hapus_payment_ids' dari frontend)
            $hapusPaymentIds = $request->input('hapus_payment_ids', []);
            if (!empty($hapusPaymentIds)) {
                TransactionPayment::whereIn('id', $hapusPaymentIds)->delete();
            }

            // === Hitung total transaksi & nominal terbayar ===
            $transaction->load('payments'); // refresh relasi pembayaran
            $totalTransaksi = $transaction->products->sum('pivot.total') - $transaction->diskon_transaksi + $transaction->ongkir;
            $totalTerbayar = $transaction->payments->sum('jumlah_bayar');

            // === Update status pembayaran otomatis ===
            $statusPembayaran = $totalTerbayar >= $totalTransaksi ? 'LUNAS' : 'PENDING';
            $transaction->update([
                'total_transaksi' => $totalTransaksi,
                'nominal_pembayaran' => $totalTerbayar,
                'status_pembayaran' => $statusPembayaran,
            ]);

            DB::commit();

            return redirect()
                ->route('transactions.index', $kode_transaksi)
                ->with('success', '✅ Transaksi berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Gagal update transaksi {$kode_transaksi}: " . $e->getMessage(), [
                'stack' => $e->getTraceAsString()
            ]);

            return redirect()
                ->back()
                ->with('error', '❌ Gagal memperbarui transaksi: ' . $e->getMessage());
        }
    }
}
