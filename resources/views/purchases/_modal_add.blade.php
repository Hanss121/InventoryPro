<!-- Modal Tambah Purchase -->
<div class="fixed inset-0 z-50 hidden items-center justify-center bg-black bg-opacity-40" id="addPurchaseModal">
    <div
        class="w-full max-w-3xl scale-95 transform overflow-hidden rounded-2xl bg-white p-6 shadow-2xl transition-all duration-200">
        <div class="flex items-center justify-between border-b border-gray-200 pb-3">
            <h5 class="text-lg font-semibold text-gray-800">Tambah Purchase</h5>
            <button class="text-gray-400 hover:text-gray-600" onclick="closeModal('addPurchaseModal')">&times;</button>
        </div>

        <form class="mt-4 space-y-4" action="{{ route('purchases.store') }}" method="POST">
            @csrf

            <!-- Tanggal & Supplier -->
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Tanggal Purchase</label>
                    <input
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-400"
                        name="tanggal_purchase" type="datetime-local" value="{{ date('Y-m-d\TH:i') }}" required>

                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Supplier</label>
                    <input
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-400"
                        name="supplier" type="text" placeholder="Nama supplier" required>
                </div>
            </div>

            <!-- Account & Category -->
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Akun Pembayaran</label>
                    <select class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2" name="kode_account"
                        required>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->kode_account }}">{{ $account->nama_account }}</option>
                        @endforeach
                    </select>
                </div>
                <input name="kode_kategori" type="hidden" value="CAT001">
            </div>

            <!-- Produk -->
            <h6 class="pt-2 text-sm font-semibold text-gray-800">Produk</h6>
            <div class="overflow-x-auto rounded border border-gray-200 shadow-sm">
                <table class="w-full text-xs md:text-sm" id="productsTable">
                    <thead class="bg-gray-50">
                        <tr class="text-[0.65rem] font-semibold uppercase text-gray-600 md:text-xs">
                            <th class="px-3 py-2 text-left">Produk</th>
                            <th class="px-3 py-2 text-left">Jumlah</th>
                            <th class="px-3 py-2 text-left">Harga Beli (Rp)</th>
                            <th class="px-3 py-2 text-left">Total (Rp)</th>
                            <th class="px-3 py-2 text-left">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="productsTableBody"></tbody>
                </table>
            </div>

            <button
                class="mt-3 inline-flex items-center gap-2 rounded-lg bg-gray-700 px-4 py-2 text-sm font-medium text-white shadow hover:bg-gray-800"
                id="addRow" type="button">
                <i class="fa fa-plus"></i> Tambah Produk
            </button>

            <!-- Footer -->
            <div class="flex justify-end gap-3 border-t border-gray-200 pt-4">
                <button class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-medium text-white shadow hover:bg-blue-700"
                    type="submit">Simpan</button>
                <button class="rounded-lg bg-gray-400 px-5 py-2 text-sm font-medium text-white shadow hover:bg-gray-500"
                    type="button" onclick="closeModal('addPurchaseModal')">Batal</button>
            </div>
        </form>
    </div>
</div>
