<meta name="viewport" content="width=device-width, initial-scale=1.0">

@extends('layouts.app')

@section('content')
    <div class="space-y-6">

        @if ($errors->any())
            <div class="mb-4 rounded-lg bg-red-100 p-4 text-red-700">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form class="space-y-6" id="transactionForm" data-route-normal="{{ route('transactions.store') }}"
            data-route-preorder="{{ route('transactions.storePreorder') }}" action="{{ route('transactions.store') }}"
            method="POST">
            @csrf

            <input id="modeInput" name="mode" type="hidden" value="normal">

            <!-- Data Transaksi Ringkas -->
            <div class="rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="flex items-center gap-2 border-b border-gray-200 bg-gray-50 px-4 py-3">
                    <i class="fas fa-file-invoice text-blue-500"></i>
                    <h4 class="text-sm font-semibold text-gray-700">Data Transaksi</h4>
                </div>

                <div class="flex flex-wrap items-end gap-4 p-5">
                    <!-- Tanggal -->
                    <div class="flex w-full flex-col sm:w-auto">
                        <label class="flex items-center gap-1 text-xs font-medium text-gray-600">
                            <i class="fas fa-calendar-alt"></i> Tanggal
                        </label>
                        <input
                            class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-400 sm:w-48"
                            name="tanggal_transaksi" type="datetime-local"
                            value="{{ \Carbon\Carbon::now()->format('Y-m-d\TH:i') }}">
                    </div>

                    <!-- Akun Penerima -->
                    <div class="flex w-full flex-col sm:w-auto">
                        <label class="block text-sm font-medium text-gray-700">Akun Penerima</label>
                        <select
                            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-400 sm:w-56"
                            name="kode_account" required>
                            @foreach ($accounts as $account)
                                <option value="{{ $account->kode_account }}"
                                    {{ $account->nama_account === 'Cash' ? 'selected' : '' }}>
                                    {{ $account->nama_account }} (Saldo: Rp {{ number_format($account->saldo, 0) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <input name="tanggal" type="hidden" value="{{ now()->format('Y-m-d\TH:i') }}">



                    <!-- Tombol Modal -->
                    <div class="flex w-full flex-wrap gap-2 sm:w-auto">
                        <button
                            class="flex flex-1 items-center gap-2 rounded-md border px-3 py-2 text-sm text-gray-600 hover:bg-gray-100 sm:flex-none"
                            data-modal="modalNama" type="button">
                            <i class="fas fa-user text-blue-500"></i>Pembeli
                        </button>
                        <button
                            class="flex flex-1 items-center gap-2 rounded-md border px-3 py-2 text-sm text-gray-600 hover:bg-gray-100 sm:flex-none"
                            data-modal="modalHp" type="button">
                            <i class="fas fa-phone text-green-500"></i>No HP
                        </button>
                        <button
                            class="flex flex-1 items-center gap-2 rounded-md border px-3 py-2 text-sm text-gray-600 hover:bg-gray-100 sm:flex-none"
                            data-modal="modalCatatan" type="button">
                            <i class="fas fa-sticky-note text-yellow-500"></i>Catatan
                        </button>
                    </div>

                    <!-- Tipe Transaksi -->
                    <div class="flex w-full flex-col sm:w-auto">
                        <label class="mb-1 text-sm font-semibold text-gray-700">Tipe Transaksi</label>
                        <div class="flex flex-wrap gap-2">
                            <button
                                class="tipe-btn rounded-lg border bg-blue-500 px-4 py-2 text-sm text-white hover:opacity-90"
                                data-value="UMUM" type="button">UMUM</button>
                            <button class="tipe-btn rounded-lg border px-4 py-2 text-sm hover:bg-gray-100"
                                data-value="Distributor" type="button">Distributor</button>
                            <button class="tipe-btn rounded-lg border px-4 py-2 text-sm hover:bg-gray-100"
                                data-value="Khusus" type="button">Khusus</button>
                        </div>
                        <input id="tipeInput" name="tipe_transaksi" type="hidden" value="UMUM">
                    </div>

                    <!-- Status Barang -->
                    <div class="flex w-full flex-col sm:w-auto">
                        <label class="mb-1 text-sm font-semibold text-gray-700">Status Barang</label>
                        <div class="flex flex-wrap gap-2">
                            <button
                                class="status-btn rounded-lg border bg-blue-500 px-4 py-2 text-sm text-white hover:opacity-90"
                                data-value="antri" type="button">Antri</button>
                            <button class="status-btn rounded-lg border px-4 py-2 text-sm hover:bg-gray-100"
                                data-value="kirim" type="button">Kirim</button>
                            <button class="status-btn rounded-lg border px-4 py-2 text-sm hover:bg-gray-100"
                                data-value="diambil" type="button">Diambil</button>
                            <button class="status-btn rounded-lg border px-4 py-2 text-sm hover:bg-gray-100"
                                data-value="preorder" type="button">Preorder</button>
                        </div>
                        <input id="statusInput" name="status_barang" type="hidden" value="antri">
                    </div>
                </div>
            </div>

            <!-- Produk -->
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-md">
                <!-- Header -->
                <div class="flex items-center gap-3 rounded-t-xl border-b border-gray-200 bg-gray-50 px-4 py-3">
                    <i class="fas fa-box-open text-green-500"></i>
                    <h4 class="font-semibold text-gray-700">Produk</h4>
                </div>

                <!-- Tabel Produk -->
                <table class="w-full table-fixed border-collapse text-xs sm:text-sm">
                    <tbody id="productsTableBody">
                        @foreach ($products as $index => $product)
                            @php
                                $selected = $selectedProducts[$product->kode_produk] ?? null;
                                $stokInput = $selected['stok'] ?? 1;
                                $modeInput = $selected['mode'] ?? 'normal';
                            @endphp

                            <tr class="product-row border-b border-gray-100 transition hover:bg-gray-50"
                                data-stok-asli="{{ $product->stok }}" data-stok="{{ $product->stok }}">
                                <td class="p-2 align-top sm:p-3">
                                    <div
                                        class="product-card grid grid-cols-1 items-center gap-2 rounded-lg border border-gray-200 bg-white p-2 shadow-sm transition hover:shadow-md sm:grid-cols-3 sm:p-3">

                                        <!-- Hidden Inputs -->
                                        <input class="productCode" name="products[{{ $index }}][kode_produk]"
                                            type="hidden" value="{{ $product->kode_produk }}">
                                        <input class="hargaUmum" type="hidden" value="{{ $product->harga_umum }}">
                                        <input class="hargaDistributor" type="hidden"
                                            value="{{ $product->harga_distributor }}">
                                        <input class="hargaModal" type="hidden" value="{{ $product->harga_beli }}">
                                        <input class="labaProduk" name="products[{{ $index }}][laba]"
                                            type="hidden" value="0">
                                        <input name="products[{{ $index }}][mode]" type="hidden"
                                            value="{{ $modeInput }}">

                                        <!-- Nama Produk -->
                                        <div class="text-[0.85rem] font-semibold text-gray-800 sm:text-sm">
                                            {{ $product->nama_produk }}
                                        </div>

                                        <!-- Input Section -->
                                        <div class="flex w-full gap-2">
                                            <input
                                                class="jumlah w-1/3 min-w-0 rounded-md border border-blue-300 px-2 py-1 text-center text-[0.8rem] focus:border-blue-500 focus:ring-1 focus:ring-blue-400 sm:text-sm"
                                                name="products[{{ $index }}][jumlah]" type="number"
                                                value="{{ $stokInput }}" min="1">

                                            <input
                                                class="harga w-1/3 min-w-0 rounded-md border border-blue-300 px-2 py-1 text-center text-[0.8rem] focus:border-blue-500 focus:ring-1 focus:ring-blue-400 sm:text-sm"
                                                name="products[{{ $index }}][harga]"
                                                data-default="{{ $product->harga_umum }}" type="number"
                                                value="{{ $product->harga_umum }}">

                                            <input
                                                class="total w-1/3 min-w-0 border-0 bg-transparent text-right text-[0.8rem] font-semibold text-gray-700 sm:text-sm"
                                                name="products[{{ $index }}][total]" type="text"
                                                value="{{ $product->harga_umum * $stokInput }}" readonly>
                                        </div>

                                        <!-- Total (mobile hanya muncul di bawah nama produk) -->
                                        <div
                                            class="hidden text-end text-[0.8rem] font-semibold text-gray-700 sm:block sm:text-sm">
                                            Total: Rp{{ number_format($product->harga_umum * $stokInput, 0, ',', '.') }}
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

            </div>



            {{-- <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-md">
                <div class="flex items-center gap-3 rounded-t-xl border-b border-gray-200 bg-gray-50 px-6 py-3">
                    <i class="fas fa-box-open text-green-500"></i>
                    <h4 class="font-semibold text-gray-700">Produk</h4>
                </div>
                <table class="w-full table-auto text-sm">
                    <tbody id="productsTableBody">
                        @foreach ($products as $index => $product)
                            @php
                                $selected = $selectedProducts[$product->kode_produk] ?? null;
                                $stokInput = $selected['stok'] ?? 1; // default 1 kalau kosong
                                $modeInput = $selected['mode'] ?? 'normal';
                            @endphp

                            <tr class="product-row" data-stok-asli="{{ $product->stok }}" data-stok="{{ $product->stok }}">
                                <td class="p-3">
                                    <!-- Nama Produk -->
                                    <div class="mb-2 font-semibold text-gray-800">
                                        Nama Produk : {{ $product->nama_produk }}
                                    </div>

                                    <!-- Hidden inputs tetap -->
                                    <input class="productCode" name="products[{{ $index }}][kode_produk]"
                                        type="hidden" value="{{ $product->kode_produk }}">
                                    <input class="hargaUmum" type="hidden" value="{{ $product->harga_umum }}">
                                    <input class="hargaDistributor" type="hidden"
                                        value="{{ $product->harga_distributor }}">
                                    <input class="hargaModal" type="hidden" value="{{ $product->harga_beli }}">
                                    <input class="labaProduk" name="products[{{ $index }}][laba]" type="hidden"
                                        value="0">
                                    <input name="products[{{ $index }}][mode]" type="hidden"
                                        value="{{ $modeInput }}">

                                    <!-- Tambahkan class wrapper khusus untuk input -->
                                    <div class="input-wrapper mb-2 flex gap-2">
                                        <input
                                            class="jumlah flex-1 rounded-lg border border-blue-300 py-1 text-center text-sm"
                                            name="products[{{ $index }}][jumlah]" type="number"
                                            value="{{ $stokInput }}" min="1">

                                        <input
                                            class="harga flex-1 rounded-lg border border-blue-300 py-1 text-center text-sm"
                                            name="products[{{ $index }}][harga]"
                                            data-default="{{ $product->harga_umum }}" type="number"
                                            value="{{ $product->harga_umum }}">
                                    </div>

                                    <!-- Total -->
                                    <div class="text-end font-semibold text-gray-700">
                                        <input
                                            class="total pointer-events-none inline-block border-0 bg-transparent text-end font-bold text-gray-700"
                                            name="products[{{ $index }}][total]" type="text"
                                            value="{{ $product->harga_umum * $stokInput }}" readonly />
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div> --}}

            <!-- Ringkasan Pembayaran -->
            <div class="rounded-xl border border-gray-200 bg-white shadow-md">
                <div class="flex items-center gap-3 rounded-t-xl border-b border-gray-200 bg-gray-50 px-6 py-3">
                    <i class="fas fa-cash-register text-purple-500"></i>
                    <h4 class="font-semibold text-gray-700">Ringkasan Pembayaran</h4>
                </div>

                <div class="grid gap-6 p-6 md:grid-cols-2">
                    <!-- Input Kolom -->
                    <div class="flex w-full flex-col gap-4 md:flex-row md:gap-4">
                        <div class="flex-1">
                            <label class="flex items-center gap-1 text-sm font-medium text-gray-700">
                                <i class="fas fa-percent text-gray-400"></i> Diskon (Rp)
                            </label>
                            <input
                                class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-green-500 focus:ring-green-400"
                                id="diskonTransaksi" name="diskon_transaksi" type="number" value="0"
                                min="0">
                        </div>
                        <div class="flex-1">
                            <label class="flex items-center gap-1 text-sm font-medium text-gray-700">
                                <i class="fas fa-truck text-gray-400"></i> Ongkir (Rp)
                            </label>
                            <input
                                class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-purple-500 focus:ring-purple-400"
                                id="ongkir" name="ongkir" type="number" value="0" min="0">
                        </div>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="flex items-center gap-1 text-sm font-medium text-gray-700">
                            <i class="fas fa-money-bill-wave text-gray-400"></i> Nominal Pembayaran
                        </label>
                        <input
                            class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-green-500 focus:ring-green-400"
                            id="nominalPembayaran" name="nominal_pembayaran" type="number" value="0"
                            min="0" required>
                    </div>

                    <!-- Ringkasan Hitung -->
                    <div class="flex flex-col justify-center space-y-3 rounded-lg bg-gray-50 p-4 shadow-inner">
                        <div class="flex items-center justify-between">
                            <span class="flex items-center gap-1 text-gray-600">
                                <i class="fas fa-shopping-cart text-blue-400"></i> Total Transaksi:
                            </span>
                            <span class="text-lg font-bold text-gray-800" id="grandTotal">Rp 0</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="flex items-center gap-1 text-gray-600" id="selisihLabel">
                                <i class="fas fa-balance-scale-left text-yellow-400"></i> Selisih:
                            </span>
                            <span class="text-lg font-bold text-gray-800" id="selisih">Rp 0</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="flex items-center gap-1 text-gray-600">
                                <i class="fas fa-wallet text-yellow-500"></i> Sisa Pembayaran:
                            </span>
                            <span class="text-lg font-bold text-gray-800" id="sisaPembayaran">Rp 0</span>
                        </div>
                    </div>
                </div>
            </div>
            <input name="kode_kategori" type="hidden" value="CAT002">
            <!-- Modal Nama Pembeli -->
            <div class="fixed inset-0 z-50 flex hidden items-center justify-center bg-black/50" id="modalNama">
                <div class="w-80 rounded-lg bg-white p-4 shadow-lg">
                    <h5 class="mb-2 font-semibold text-gray-700">Nama Pembeli</h5>
                    <input class="w-full rounded-md border-gray-300 px-2 py-1 focus:border-blue-500 focus:ring-blue-400"
                        name="nama_pembeli" type="text">
                    <div class="mt-3 flex justify-end gap-2">
                        <button class="close-modal rounded bg-gray-200 px-3 py-1 text-sm" type="button">Batal</button>
                        <button class="close-modal rounded bg-blue-600 px-3 py-1 text-sm text-white"
                            type="button">Simpan</button>
                    </div>
                </div>
            </div>

            <!-- Modal No HP -->
            <div class="fixed inset-0 z-50 flex hidden items-center justify-center bg-black/50" id="modalHp">
                <div class="w-80 rounded-lg bg-white p-4 shadow-lg">
                    <h5 class="mb-2 font-semibold text-gray-700">No HP</h5>
                    <input class="w-full rounded-md border-gray-300 px-2 py-1 focus:border-blue-500 focus:ring-blue-400"
                        name="no_hp" type="text">
                    <div class="mt-3 flex justify-end gap-2">
                        <button class="close-modal rounded bg-gray-200 px-3 py-1 text-sm" type="button">Batal</button>
                        <button class="close-modal rounded bg-blue-600 px-3 py-1 text-sm text-white"
                            type="button">Simpan</button>
                    </div>
                </div>
            </div>

            <!-- Modal Catatan -->
            <div class="fixed inset-0 z-50 flex hidden items-center justify-center bg-black/50" id="modalCatatan">
                <div class="w-80 rounded-lg bg-white p-4 shadow-lg">
                    <h5 class="mb-2 font-semibold text-gray-700">Catatan</h5>
                    <input class="w-full rounded-md border-gray-300 px-2 py-1 focus:border-blue-500 focus:ring-blue-400"
                        name="catatan" type="text">
                    <div class="mt-3 flex justify-end gap-2">
                        <button class="close-modal rounded bg-gray-200 px-3 py-1 text-sm" type="button">Batal</button>
                        <button class="close-modal rounded bg-blue-600 px-3 py-1 text-sm text-white"
                            type="button">Simpan</button>
                    </div>
                </div>
            </div>


            <input id="statusPembayaran" name="status_pembayaran" type="hidden" value="PENDING">

            <!-- Tombol Submit Desktop -->
            <div class="hidden justify-end md:flex">
                <button
                    class="flex items-center gap-2 rounded-lg bg-blue-600 px-6 py-3 font-semibold text-white shadow transition hover:bg-blue-700"
                    id="submitTransactionBtn" type="submit">
                    <span class="btn-text"><i class="fas fa-save"></i> Simpan Transaksi</span>
                    <span class="btn-spinner hidden">
                        <svg class="h-4 w-4 animate-spin text-white" xmlns="http://www.w3.org/2000/svg" fill="none"
                            viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                    </span>
                </button>
            </div>
        </form>
    </div>

    <!-- FAB Mobile Tengah -->
    <div class="fixed bottom-20 left-1/2 z-50 -translate-x-1/2 transform md:hidden">
        <button
            class="flex items-center gap-2 rounded-full bg-blue-600 px-6 py-3 font-semibold text-white shadow-lg transition hover:bg-blue-700 sm:px-10 sm:py-4"
            id="submitTransactionBtnMobile" form="transactionForm" type="submit">
            <span class="btn-text"><i class="fas fa-save"></i> Simpan Transaksi</span>
            <span class="btn-spinner hidden">
                <svg class="h-5 w-5 animate-spin text-white" xmlns="http://www.w3.org/2000/svg" fill="none"
                    viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                        stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                </svg>
            </span>
        </button>
    </div>


@endsection

@section('scripts')
    <script src="{{ asset('js/create.js') }}"></script>
@endsection
