<?php

namespace App\Observers;

use App\Models\Purchase;
use App\Models\CashFlow;
use App\Models\Account;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class PurchaseObserver
{


    public function deleted(Purchase $purchase)
    {
        DB::transaction(function () use ($purchase) {

            // Kembalikan saldo account
            $account = Account::find($purchase->kode_account);
            if ($account) {
                $total = $purchase->products->sum(fn($p) => $p->pivot->total);
                $account->saldo += $total;
                $account->save();
            }

            // Kurangi stok produk
            foreach ($purchase->products as $product) {
                $product->decrement('stok', $product->pivot->jumlah);
            }

            // Hapus cashflow terkait
            CashFlow::where('sumber_tabel', 'purchases')
                ->where('kode_sumber', $purchase->kode_purchase)
                ->delete();
        });
    }
}
