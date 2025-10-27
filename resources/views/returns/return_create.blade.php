@extends('layouts.app')

@section('content')
    <div class="space-y-6">

        <!-- Header -->
        <div class="rounded-lg bg-gradient-to-r from-purple-600 to-indigo-600 p-6 text-white shadow-lg">
            <h3 class="text-2xl font-bold">↩️ Return Transaksi</h3>
            <p class="mt-1 text-sm text-purple-200">
                Pilih produk yang ingin dikembalikan dari transaksi
                <strong>{{ $transaction->kode_transaksi }}</strong>
            </p>
        </div>

        <!-- Error Validation -->
        @if ($errors->any())
            <div class="rounded-lg bg-red-100 p-4 text-red-700 shadow">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Info Transaksi -->
        <div class="grid grid-cols-1 gap-4 rounded-lg bg-gray-50 p-4 shadow-md md:grid-cols-2">
            <div class="space-y-1">
                <p><strong>Kode Transaksi:</strong> {{ $transaction->kode_transaksi }}</p>
                <p><strong>Tanggal:</strong>
                    {{ \Carbon\Carbon::parse($transaction->tanggal_transaksi)->translatedFormat('d F Y H:i') }}</p>
            </div>
            <div class="space-y-1">
                <p><strong>Total Transaksi:</strong> Rp
                    {{ number_format($transaction->products->sum(fn($p) => $p->pivot->total), 0, ',', '.') }}</p>
                <p><strong>Total Bayar:</strong> Rp {{ number_format($transaction->nominal_pembayaran ?? 0, 0, ',', '.') }}
                </p>
                <p><strong>Sisa Bayar:</strong> Rp
                    {{ number_format(max(0, $transaction->total_transaksi - $transaction->nominal_pembayaran), 0, ',', '.') }}
                </p>
            </div>
        </div>

        <!-- Form Return -->
        <form action="{{ route('returns.store', $transaction->kode_transaksi) }}" method="POST">
            @csrf

            <!-- Opsi Return dengan Tombol Card -->
            <div class="mt-4">
                <label class="mb-2 block text-sm font-medium text-gray-700">Opsi Return</label>
                <div class="flex justify-between sm:flex sm:flex-row sm:gap-4">
                    <label
                        class="flex-1 cursor-pointer rounded-lg border border-gray-300 bg-white p-4 text-center transition hover:border-indigo-500 hover:shadow-sm">
                        <input class="hidden" name="return_option" type="radio" value="refund"
                            {{ old('return_option', 'refund') === 'refund' ? 'checked' : '' }}>
                        <div class="text-sm font-medium">Kembalikan Uang</div>
                    </label>

                    <label
                        class="ml-5 flex-1 cursor-pointer rounded-lg border border-gray-300 bg-white p-4 text-center transition hover:border-indigo-500 hover:shadow-sm sm:ml-0">
                        <input class="hidden" name="return_option" type="radio" value="no_refund"
                            {{ old('return_option') === 'no_refund' ? 'checked' : '' }}>
                        <div class="text-sm font-medium">Return saja</div>
                    </label>
                </div>
            </div>

            <!-- Pilihan Akun Refund -->
            <div class="mt-4" id="refund_accounts" style="display:none;">
                <label class="mb-1 block text-sm font-medium text-gray-700">Pilih Akun untuk Refund</label>
                <select
                    class="mt-1 block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 shadow-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 sm:text-sm"
                    name="refund_account">
                    @foreach ($accounts as $account)
                        <option value="{{ $account->kode_account }}"
                            {{ old('refund_account') == $account->kode_account ? 'selected' : '' }}>
                            {{ $account->nama_account }} (Saldo: Rp {{ number_format($account->saldo, 0, ',', '.') }})
                        </option>
                    @endforeach

                </select>
                <p class="mt-1 text-xs text-gray-400">Refund akan dikembalikan sesuai tipe pembayaran yang dipilih.</p>
            </div>

            <!-- Produk Return ListView Compact -->
            <div class="mt-4 space-y-2">
                @foreach ($transaction->products as $product)
                    @php
                        $sudahReturn = $transaction->returns
                            ->where('kode_produk', $product->kode_produk)
                            ->sum('jumlah');
                        $maxReturn = $product->pivot->jumlah - $sudahReturn;
                    @endphp
                    <div
                        class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gray-200 bg-white p-3 shadow-sm">

                        <!-- Nama Produk -->
                        <div class="min-w-[120px] flex-1">
                            <p class="truncate text-sm font-semibold text-gray-700">{{ $product->nama_produk }}</p>
                        </div>

                        <!-- Qty & Return Input -->
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-gray-600">Qty: <strong>{{ $product->pivot->jumlah }}</strong></span>
                            <div>
                                <input
                                    class="w-16 rounded border border-gray-300 px-1 py-1 text-center text-xs shadow-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-300"
                                    name="return[{{ $product->kode_produk }}]" type="number"
                                    value="{{ old("return.$product->kode_produk", 0) }}" min="0"
                                    max="{{ $maxReturn }}">
                                <p class="mt-0.5 text-[10px] text-gray-400">Maks: {{ $maxReturn }}</p>
                            </div>
                        </div>

                        <!-- Subtotal -->
                        <div class="min-w-[80px] text-right text-sm font-semibold text-gray-700">
                            Rp {{ number_format($product->pivot->total, 0, ',', '.') }}
                        </div>
                    </div>
                @endforeach
            </div>



            <!-- Catatan -->
            <div class="mt-4">
                <label class="mb-1 block text-sm font-medium text-gray-700" for="catatan">Catatan (opsional)</label>
                <textarea
                    class="w-full rounded border border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-300"
                    id="catatan" name="catatan" rows="3" placeholder="Alasan return atau catatan tambahan...">{{ old('catatan') }}</textarea>
            </div>

            <!-- Tombol -->
            <div class="mt-4 flex flex-col justify-end gap-3 sm:flex-row">
                <a class="rounded-lg bg-gray-200 px-5 py-2 text-center text-gray-700 hover:bg-gray-300"
                    href="{{ route('transactions.index') }}">Batal</a>
                <button class="rounded-lg bg-indigo-600 px-5 py-2 text-white transition hover:bg-indigo-700"
                    type="submit">Proses Return</button>
            </div>
        </form>
    </div>

    <script>
        const radios = document.querySelectorAll('input[name="return_option"]');
        const refundAccounts = document.getElementById('refund_accounts');

        function toggleRefundAccounts() {
            const selected = document.querySelector('input[name="return_option"]:checked').value;
            refundAccounts.style.display = selected === 'refund' ? 'block' : 'none';

            // Update card background
            radios.forEach(radio => {
                const card = radio.parentElement;
                if (radio.checked) {
                    card.classList.remove('bg-white', 'text-gray-700');
                    card.classList.add('bg-indigo-600', 'text-white', 'shadow');
                } else {
                    card.classList.remove('bg-indigo-600', 'text-white', 'shadow');
                    card.classList.add('bg-white', 'text-gray-700');
                }
            });
        }

        // Jalankan saat load
        toggleRefundAccounts();

        // Event listener untuk semua radio
        radios.forEach(radio => radio.addEventListener('change', toggleRefundAccounts));
    </script>
@endsection
