<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\TransactionController;

use App\Http\Controllers\CashFlowController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PrintController;
use App\Http\Controllers\TransactionReturnController;
use App\Http\Controllers\HutangPiutangController;
use App\Http\Controllers\StrukController;
use App\Http\Controllers\Auth\LoginController;

// ----------------- Routes login/logout -----------------
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.post');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// ----------------- Semua route harus login -----------------
Route::middleware('auth')->group(function () {


    Route::prefix('returns')->group(function () {
        Route::get('{kode_transaksi}/create', [TransactionReturnController::class, 'create'])->name('returns.create');
        Route::post('{kode_transaksi}', [TransactionReturnController::class, 'store'])->name('returns.store');
        Route::get('{kode_transaksi_return}', [TransactionReturnController::class, 'show'])->name('returns.show');
    });



    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/export/pdf', [DashboardController::class, 'exportPdf'])->name('dashboard.export.pdf');
    Route::get('/dashboard/export/excel', [DashboardController::class, 'exportExcel'])->name('dashboard.export.excel');

    // Produk
    Route::resource('products', ProductController::class);
    Route::get('/api/products', [ProductController::class, 'search'])->name('products.search');
    Route::get('/products/export/excel', [ProductController::class, 'exportExcel'])->name('products.export.excel');

    // All standard resource routes kecuali 'show' karena show akan manual atau ajax
    Route::resource('purchases', PurchaseController::class)->except(['show']);

    // Show purchase detail (AJAX atau detail view)
    Route::get('/purchases/{purchase}', [PurchaseController::class, 'show'])->name('purchases.show');

    // Partial payment
    // Route pembayaran bertahap
    Route::post('/purchases/{kodePurchase}/bayar', [PurchaseController::class, 'bayarPurchase'])
        ->name('purchases.bayar.submit');

    // Force delete / hard delete
    Route::delete('/purchases/{purchase}/force', [PurchaseController::class, 'forceDelete'])->name('purchases.forceDelete');


    Route::prefix('transactions')->group(function () {
        // Index
        Route::get('/', [TransactionController::class, 'index'])->name('transactions.index');
        // Lazy load API
        Route::get('/api/transactions', [TransactionController::class, 'lazyLoad'])->name('transactions.lazyLoad');

        // Create
        Route::get('/create', [TransactionController::class, 'create'])->name('transactions.create');
        Route::post('/', [TransactionController::class, 'store'])->name('transactions.store');
        Route::post('/preorder', [TransactionController::class, 'storePreorder'])->name('transactions.storePreorder');

        // Select products
        Route::get('/select-products', [TransactionController::class, 'selectProducts'])->name('transactions.selectProducts');
        Route::get('/select-products-ajax', [TransactionController::class, 'selectProducts'])->name('transactions.selectProducts.ajax');

        // Custom actions (pakai prefix supaya aman, tidak ketabrak /{transaction})
        Route::patch('/transactions/{kode_transaksi}/update-status', [TransactionController::class, 'updateStatus'])
            ->name('transactions.updateStatus');
        Route::patch('/cancel/{transaction}', [TransactionController::class, 'cancel'])->name('transactions.cancel');
        Route::patch('/pay-partial/{transaction}', [TransactionController::class, 'payPartial'])->name('transactions.payPartial');

        Route::get('/export-pdf/{transaction}', [TransactionController::class, 'exportPdf'])->name('transactions.exportPdf');

        // Step 2
        Route::post('/step2', [TransactionController::class, 'step2'])->name('transactions.step2');
        Route::post('/data', [TransactionController::class, 'data'])->name('transactions.data');

        // Step 3
        Route::get('/details/{kode_transaksi}', [TransactionController::class, 'show'])->name('transactions.details');
        Route::post('/details/{kode_transaksi}', [TransactionController::class, 'storeDetails'])->name('transactions.storeDetails');

        // Step 4
        Route::get('/payment/{kode_transaksi}', [TransactionController::class, 'payment'])->name('transactions.payment');
        Route::post('/payment/{kode_transaksi}', [TransactionController::class, 'processPayment'])->name('transactions.processPayment');

        // Show & delete terakhir (biar tidak bentrok)
        Route::get('/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');
        Route::delete('/{transaction}', [TransactionController::class, 'destroy'])->name('transactions.destroy');
        // Form edit transaksi
        Route::patch('/{kode_transaksi}/add-products', [TransactionController::class, 'addProducts'])
            ->name('transactions.addProducts');
    });

    Route::prefix('hutang-piutang')->group(function () {
        Route::get('/', [HutangPiutangController::class, 'index'])->name('hutang_piutang.index');

        Route::post('/hutang', [HutangPiutangController::class, 'storeHutang'])->name('hutang_piutang.storeHutang');
        Route::post('/piutang', [HutangPiutangController::class, 'storePiutang'])->name('hutang_piutang.storePiutang');

        Route::post('/hutang/{hutang}/bayar', [HutangPiutangController::class, 'bayarHutang'])->name('hutang_piutang.bayarHutang');
        Route::post('/piutang/{piutang}/bayar', [HutangPiutangController::class, 'bayarPiutang'])->name('hutang_piutang.bayarPiutang');
        Route::get('/hutang/{id}/riwayat', [HutangPiutangController::class, 'riwayatHutang'])->name('hutang_piutang.riwayatHutang');
        Route::get('/piutang/{id}/riwayat', [HutangPiutangController::class, 'riwayatPiutang'])->name('hutang_piutang.riwayatPiutang');
    });


    Route::get('/print/struk/{kode}', function ($kode) {
        $transaction = \App\Models\Transaction::with(['products', 'returns', 'user'])->where('kode_transaksi', $kode)->firstOrFail();
        return view('print.struk', compact('transaction'));
    })->name('print.struk');

    Route::get('/struk/{kodeTransaksi}', [StrukController::class, 'cetak'])->name('struk.cetak');
    Route::get('/struksuratjalan/{kodeTransaksi}', [StrukController::class, 'cetaksuratjalan'])->name('struk.cetaksuratjalan');

    // Tampilkan form edit
    Route::get('/transactions/{kode_transaksi}/edit', [TransactionController::class, 'edit'])
        ->name('transactions.edit');

    // Full update via AJAX atau form PUT
    Route::put('/transactions/{kode_transaksi}/full-update', [TransactionController::class, 'fullUpdate'])
        ->name('transactions.fullUpdate');

    // ==============================
    // 🔹 ROUTE PEMBAYARAN TRANSAKSI
    // ==============================

    // Edit & update banyak pembayaran (sudah ada)
    Route::patch('/transactions/{kode_transaksi}/payments/update', [TransactionController::class, 'updatePayments'])
        ->name('transactions.updatePayments');

    // 🔸 Form edit satu pembayaran (halaman terpisah)
    Route::get('/transactions/payments/{id}/edit', [TransactionController::class, 'editPayment'])
        ->name('transactions.editPayment');

    // 🔸 Simpan perubahan dari halaman edit pembayaran
    Route::patch('/transactions/payments/{id}', [TransactionController::class, 'updateSinglePayment'])
        ->name('transactions.updateSinglePayment');

    // 🔸 Batalkan (hapus) satu pembayaran dan rollback saldo + cashflow
    Route::delete('/transactions/payments/{id}', [TransactionController::class, 'cancelPayment'])
        ->name('transactions.cancelPayment');





    // CashFlow
    Route::get('cash_flows', [CashFlowController::class, 'index'])->name('cash_flows.index');
    Route::post('cash_flows/store', [CashFlowController::class, 'storeCashFlow'])->name('cash_flows.storeCashFlow');
    Route::delete('cash_flows/{cashFlow}', [CashFlowController::class, 'destroyCashFlow'])->name('cash_flows.destroy');
    Route::get('cash_flows/sync', [CashFlowController::class, 'syncCashFlow'])->name('cash_flows.sync');

    Route::delete('/cash_flows/{cashFlow}', [CashFlowController::class, 'destroyCashFlow'])
        ->name('cash_flows.destroyCashFlow');

    // Category
    Route::post('categories/store', [CashFlowController::class, 'storeCategory'])->name('cash_flows.storeCategory');
    Route::put('categories/{category}', [CashFlowController::class, 'updateCategory'])->name('cash_flows.updateCategory');
    Route::delete('categories/{category}', [CashFlowController::class, 'destroyCategory'])->name('cash_flows.destroyCategory');

    // Account
    Route::post('accounts/store', [CashFlowController::class, 'storeAccount'])->name('cash_flows.storeAccount');
    Route::put('accounts/{account}', [CashFlowController::class, 'updateAccount'])->name('cash_flows.updateAccount');
    Route::delete('accounts/{account}', [CashFlowController::class, 'destroyAccount'])->name('cash_flows.destroyAccount');

    // Route::view('/offline', 'offline')->name('offline');


    // Redirect root
    Route::get('/', function () {
        return redirect()->route('products.index');
    });
});
