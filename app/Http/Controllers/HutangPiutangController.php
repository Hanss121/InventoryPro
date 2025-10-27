<?php

namespace App\Http\Controllers;

use App\Models\Hutang;
use App\Models\Piutang;
use App\Models\Account;
use App\Models\CashFlow;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class HutangPiutangController extends Controller
{
    // ----------------------------
    // TAMPILAN INDEX
    // ----------------------------
    public function index()
    {
        $hutangs = Hutang::with('account')->orderByDesc('created_at')->get();
        $piutangs = Piutang::with('account')->orderByDesc('created_at')->get();
        $accounts = Account::all();

        return view('hutang_piutang.index', compact('hutangs', 'piutangs', 'accounts'));
    }

    // ----------------------------
    // TAMBAH HUTANG
    // ----------------------------
    public function storeHutang(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'no_hp' => 'nullable|string|max:20',
            'alamat' => 'nullable|string|max:255',
            'total' => 'required|numeric|min:0',
            'kode_account' => 'required|exists:accounts,kode_account',
        ]);

        $validated['sisa'] = $validated['total'];

        Hutang::create($validated);

        return back()->with('success', 'Hutang berhasil ditambahkan.');
    }

    // ----------------------------
    // TAMBAH PIUTANG
    // ----------------------------
    public function storePiutang(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'no_hp' => 'nullable|string|max:20',
            'alamat' => 'nullable|string|max:255',
            'total' => 'required|numeric|min:0',
            'kode_account' => 'required|exists:accounts,kode_account',
        ]);

        $validated['sisa'] = $validated['total'];

        Piutang::create($validated);

        return back()->with('success', 'Piutang berhasil ditambahkan.');
    }

    // ----------------------------
    // BAYAR HUTANG
    // ----------------------------
    public function bayarHutang(Request $request, $kode_hutang)
    {
        $hutang = Hutang::where('kode_hutang', $kode_hutang)->firstOrFail();

        $validated = $request->validate([
            'jumlah' => 'required|numeric|min:0|max:' . $hutang->sisa,
            'kode_account' => 'required|exists:accounts,kode_account',
        ]);

        DB::transaction(function () use ($hutang, $validated) {
            // Kurangi sisa hutang
            $hutang->sisa -= $validated['jumlah'];
            $hutang->save();

            // Ambil akun
            $account = Account::where('kode_account', $validated['kode_account'])->firstOrFail();

            // ✅ Kurangi saldo
            $saldoAwal = $account->saldo;
            $account->saldo = $account->saldo - $validated['jumlah'];
            $account->save();


            // Catat cashflow
            CashFlow::create([
                'tanggal' => now(),
                'tipe' => 'Pengeluaran',
                'judul' => 'Bayar Hutang: ' . $hutang->nama,
                'jumlah' => $validated['jumlah'],
                'kode_account' => $account->kode_account,
                'kode_kategori' => 'CAT003',
                'sumber_tabel' => 'hutangs',
                'kode_sumber' => $hutang->kode_hutang,
            ]);
        });

        return back()->with('success', 'Pembayaran hutang berhasil.');
    }



    // ----------------------------
    // BAYAR PIUTANG
    // ----------------------------
    public function bayarPiutang(Request $request, Piutang $piutang)
    {
        $validated = $request->validate([
            'jumlah' => 'required|numeric|min:0|max:' . $piutang->sisa,
            'kode_account' => 'required|exists:accounts,kode_account',
        ]);

        DB::transaction(function () use ($piutang, $validated) {
            // Kurangi sisa piutang
            $piutang->sisa -= $validated['jumlah'];
            $piutang->save();

            // Saldo masuk (terima pembayaran)
            $account = Account::where('kode_account', $validated['kode_account'])->firstOrFail();


            $account->saldo += $validated['jumlah'];
            $account->save();

            // ✅ Catat cashflow
            CashFlow::create([
                'tanggal' => now(),
                'tipe' => 'Pemasukan',
                'judul' => 'Terima Piutang: ' . $piutang->nama,
                'jumlah' => $validated['jumlah'],
                'kode_account' => $account->kode_account,
                'kode_kategori' => 'CAT004',
                'sumber_tabel' => 'piutangs',
                'kode_sumber' => $piutang->kode_piutang, // pakai PK piutang
            ]);
        });

        return back()->with('success', 'Pembayaran piutang berhasil.');
    }

    // ----------------------------
    // RIWAYAT PEMBAYARAN (untuk modal detail)
    // ----------------------------
    // ----------------------------
    // RIWAYAT PEMBAYARAN HUTANG
    // ----------------------------
    public function riwayatHutang($kode_hutang)
    {
        $hutang = Hutang::where('kode_hutang', $kode_hutang)->firstOrFail();

        $riwayat = CashFlow::with('account')
            ->where('sumber_tabel', 'hutangs')
            ->where('kode_sumber', $hutang->kode_hutang) // ✅ konsisten pakai kode_hutang
            ->orderBy('tanggal', 'asc')
            ->get()
            ->map(function ($item) {
                return [
                    'tanggal' => $item->tanggal ? $item->tanggal->format('d/m/Y H:i') : '-',
                    'jumlah' => $item->jumlah,
                    'account' => $item->account->nama_account ?? '-',
                ];
            });

        return response()->json($riwayat);
    }

    // ----------------------------
    // RIWAYAT PEMBAYARAN PIUTANG
    // ----------------------------
    public function riwayatPiutang($kode_piutang)
    {
        $piutang = Piutang::where('kode_piutang', $kode_piutang)->firstOrFail();

        $riwayat = CashFlow::with('account')
            ->where('sumber_tabel', 'piutangs')
            ->where('kode_sumber', $piutang->kode_piutang) // ✅ konsisten pakai kode_piutang
            ->orderBy('tanggal', 'asc')
            ->get()
            ->map(function ($item) {
                return [
                    'tanggal' => $item->tanggal ? $item->tanggal->format('d/m/Y H:i') : '-',
                    'jumlah' => $item->jumlah,
                    'account' => $item->account->nama_account ?? '-',
                ];
            });

        return response()->json($riwayat);
    }
}
