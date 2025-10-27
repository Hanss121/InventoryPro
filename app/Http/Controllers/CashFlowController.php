<?php

namespace App\Http\Controllers;

use App\Models\CashFlow;
use App\Models\Account;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CashFlowController extends Controller
{
    // ----------------------------
    // CASH FLOW
    // ----------------------------
    public function index(Request $request)
    {
        $query = CashFlow::with(['account', 'category'])->orderBy('tanggal', 'desc');

        // -----------------------
        // FILTER TANGGAL CUSTOM RANGE
        // -----------------------
        if ($request->filled('start_date') && $request->filled('end_date')) {
            try {
                $start = Carbon::createFromFormat('Y-m-d', $request->start_date)->startOfDay();
                $end = Carbon::createFromFormat('Y-m-d', $request->end_date)->endOfDay();
                $query->whereBetween('tanggal', [$start, $end]);
            } catch (\Exception $e) {
                // fallback jika format tanggal salah
                $query->whereDate('tanggal', Carbon::today());
            }
        }
        // -----------------------
        // FILTER PRESET (daily, weekly, monthly)
        // -----------------------
        elseif ($request->filled('filter')) {
            switch ($request->filter) {
                case 'daily':
                    $query->whereDate('tanggal', Carbon::today());
                    break;
                case 'weekly':
                    $query->whereBetween('tanggal', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
                    break;
                case 'monthly':
                    $query->whereMonth('tanggal', Carbon::now()->month)
                        ->whereYear('tanggal', Carbon::now()->year);
                    break;
            }
        }

        // -----------------------
        // FILTER ACCOUNT & CATEGORY
        // -----------------------
        if ($request->filled('kode_account')) {
            $query->where('kode_account', $request->kode_account);
        }

        if ($request->filled('kode_kategori')) {
            $query->where('kode_kategori', $request->kode_kategori);
        }

        // -----------------------
        // TOTAL & SALDO
        // -----------------------
        $totalQuery = clone $query;
        $totalMasuk = (clone $totalQuery)->where('tipe', 'Pemasukan')->sum('jumlah');
        $totalKeluar = (clone $totalQuery)->where('tipe', 'Pengeluaran')->sum('jumlah');
        $saldo = $totalMasuk - $totalKeluar;

        $cashFlows = $query->paginate(50);
        $accounts = Account::all();
        $categories = Category::all();

        // -----------------------
        // DATA GRAFIK PER BULAN
        // -----------------------
        $chartData = CashFlow::select(
            DB::raw("DATE_FORMAT(tanggal, '%Y-%m') as bulan"),
            DB::raw("SUM(CASE WHEN tipe='Pemasukan' THEN jumlah ELSE 0 END) as total_masuk"),
            DB::raw("SUM(CASE WHEN tipe='Pengeluaran' THEN jumlah ELSE 0 END) as total_keluar")
        )
            ->groupBy('bulan')
            ->orderBy('bulan')
            ->get();

        return view('cash_flows.index', compact(
            'cashFlows',
            'totalMasuk',
            'totalKeluar',
            'saldo',
            'accounts',
            'categories',
            'chartData'
        ));
    }


    public function storeCashFlow(Request $request)
    {
        $request->validate([
            'tanggal' => 'required|date_format:Y-m-d\TH:i', // format datetime-local
            'kode_account' => 'required|exists:accounts,kode_account',
            'kode_kategori' => 'nullable|exists:categories,kode_kategori',
            'tipe' => 'required|in:Pemasukan,Pengeluaran',
            'jumlah' => 'required|numeric|min:0',
            'judul' => 'nullable|string',
        ]);

        try {
            DB::transaction(function () use ($request) {
                // Generate kode cashflow
                $lastCashFlow = CashFlow::orderBy('kode', 'desc')->first();
                $number = $lastCashFlow ? (int) substr($lastCashFlow->kode, 3) + 1 : 1;
                $kode = 'CSF' . str_pad($number, 3, '0', STR_PAD_LEFT);

                // Simpan cashflow
                $cashflow = CashFlow::create([
                    'kode' => $kode,
                    'tanggal' => Carbon::parse($request->tanggal),
                    'kode_account' => $request->kode_account,
                    'kode_kategori' => $request->kode_kategori,
                    'tipe' => $request->tipe,
                    'jumlah' => $request->jumlah,
                    'judul' => $request->judul,
                ]);

                // Update saldo account
                $account = Account::findOrFail($request->kode_account);
                if ($request->tipe === 'Pemasukan') {
                    $account->saldo += $request->jumlah;
                } else {
                    if ($account->saldo < $request->jumlah) {
                        throw new \Exception('Saldo akun "' . $account->nama_account . '" tidak cukup untuk pengeluaran.');
                    }
                    $account->saldo -= $request->jumlah;
                }
                $account->save();
            });

            return redirect()->back()->with('success', 'Arus kas berhasil ditambahkan.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function destroyCashFlow(CashFlow $cashFlow)
    {
        DB::transaction(function () use ($cashFlow) {
            $account = Account::findOrFail($cashFlow->kode_account);

            if ($cashFlow->tipe === 'Pemasukan') {
                $account->saldo -= $cashFlow->jumlah;
            } else {
                $account->saldo += $cashFlow->jumlah;
            }

            $account->save();
            $cashFlow->delete();
        });

        return redirect()->back()->with('success', 'Arus kas berhasil dihapus.');
    }

    // ----------------------------
    // CATEGORY
    // ----------------------------
    public function storeCategory(Request $request)
    {
        $request->validate([
            'nama_kategori' => 'required|string|max:255',
            'tipe' => 'required|in:Pemasukan,Pengeluaran',
        ]);

        DB::transaction(function () use ($request) {
            $lastCategory = Category::orderBy('kode_kategori', 'desc')->first();
            $number = $lastCategory ? (int) substr($lastCategory->kode_kategori, 3) + 1 : 1;
            $kode_kategori = 'KTG' . str_pad($number, 3, '0', STR_PAD_LEFT);

            Category::create([
                'kode_kategori' => $kode_kategori,
                'nama_kategori' => $request->nama_kategori,
                'tipe' => $request->tipe,
            ]);
        });

        return redirect()->back()->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function updateCategory(Request $request, Category $category)
    {
        $request->validate([
            'nama_kategori' => 'required|string|max:255',
            'tipe' => 'required|in:Pemasukan,Pengeluaran',
        ]);

        $category->update([
            'nama_kategori' => $request->nama_kategori,
            'tipe' => $request->tipe,
        ]);

        return redirect()->back()->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroyCategory(Category $category)
    {
        $category->delete();
        return redirect()->back()->with('success', 'Kategori berhasil dihapus.');
    }

    // ----------------------------
    // ACCOUNT
    // ----------------------------
    public function storeAccount(Request $request)
    {
        $request->validate([
            'nama_account' => 'required|string|max:255',
            'saldo_awal'   => 'required|numeric|min:0',
            'tanggal_awal' => 'nullable|date_format:Y-m-d\TH:i', // optional datetime for initial cashflow
        ]);

        DB::transaction(function () use ($request) {
            // Generate kode account baru
            $lastAccount = Account::orderBy('kode_account', 'desc')->first();
            $number = $lastAccount ? (int) substr($lastAccount->kode_account, 3) + 1 : 1;
            $kode_account = 'ACC' . str_pad($number, 3, '0', STR_PAD_LEFT);

            $saldoAwal = $request->saldo_awal;

            // Simpan account baru
            $account = Account::create([
                'kode_account' => $kode_account,
                'nama_account' => $request->nama_account,
                'saldo_awal' => $saldoAwal,
                'saldo' => 0,
            ]);

            // Cash flow awal jika saldo awal > 0
            if ($saldoAwal > 0) {
                $lastCashFlow = CashFlow::orderBy('kode', 'desc')->first();
                $numberCF = $lastCashFlow ? (int) substr($lastCashFlow->kode, 3) + 1 : 1;
                $kodeCF = 'CSF' . str_pad($numberCF, 3, '0', STR_PAD_LEFT);

                $tanggalAwal = $request->filled('tanggal_awal') ? Carbon::parse($request->tanggal_awal) : now();

                CashFlow::create([
                    'kode' => $kodeCF,
                    'tanggal' => $tanggalAwal,
                    'tipe' => 'Pemasukan',
                    'judul' => 'Saldo awal akun ' . $account->nama_account,
                    'jumlah' => $saldoAwal,
                    'kode_account' => $account->kode_account,
                    'kode_kategori' => null,
                    'sumber_tabel' => 'accounts',
                    'kode_sumber' => $account->kode_account,
                ]);

                $account->saldo += $saldoAwal;
                $account->save();
            }
        });

        return redirect()->back()->with('success', 'Akun berhasil ditambahkan beserta cash flow awal.');
    }

    public function updateAccount(Request $request, Account $account)
    {
        $request->validate([
            'nama_account' => 'required|string|max:255',
            'saldo_awal'   => 'required|numeric|min:0',
            'tanggal_awal' => 'nullable|date_format:Y-m-d\TH:i',
        ]);

        DB::transaction(function () use ($request, $account) {
            $newSaldoAwal = $request->saldo_awal;

            $account->update([
                'nama_account' => $request->nama_account,
                'saldo_awal' => $newSaldoAwal,
            ]);

            $cashFlowAwal = CashFlow::where('sumber_tabel', 'accounts')
                ->where('kode_sumber', $account->kode_account)
                ->where('tipe', 'Pemasukan')
                ->first();

            $tanggalAwal = $request->filled('tanggal_awal') ? Carbon::parse($request->tanggal_awal) : now();

            if ($cashFlowAwal) {
                $cashFlowAwal->update([
                    'jumlah' => $newSaldoAwal,
                    'judul' => 'Saldo awal akun ' . $account->nama_account,
                    'tanggal' => $tanggalAwal,
                ]);
            } else if ($newSaldoAwal > 0) {
                $lastCashFlow = CashFlow::orderBy('kode', 'desc')->first();
                $numberCF = $lastCashFlow ? (int) substr($lastCashFlow->kode, 3) + 1 : 1;
                $kodeCF = 'CSF' . str_pad($numberCF, 3, '0', STR_PAD_LEFT);

                CashFlow::create([
                    'kode' => $kodeCF,
                    'tanggal' => $tanggalAwal,
                    'tipe' => 'Pemasukan',
                    'judul' => 'Saldo awal akun ' . $account->nama_account,
                    'jumlah' => $newSaldoAwal,
                    'kode_account' => $account->kode_account,
                    'kode_kategori' => null,
                    'sumber_tabel' => 'accounts',
                    'kode_sumber' => $account->kode_account,
                ]);
            }

            // Hitung ulang saldo
            $totalMasuk = CashFlow::where('kode_account', $account->kode_account)
                ->where('tipe', 'Pemasukan')
                ->sum('jumlah');

            $totalKeluar = CashFlow::where('kode_account', $account->kode_account)
                ->where('tipe', 'Pengeluaran')
                ->sum('jumlah');

            $account->saldo = $totalMasuk - $totalKeluar;
            $account->save();
        });

        return redirect()->back()->with('success', 'Akun berhasil diperbarui beserta cash flow awal.');
    }

    public function destroyAccount(Account $account)
    {
        $account->delete();
        return redirect()->back()->with('success', 'Akun berhasil dihapus.');
    }
}
