{{-- MODAL TAMBAH PRODUK --}}
<div class="modal fixed inset-0 z-50 flex hidden items-center justify-center bg-black bg-opacity-40" id="addProductModal">
    <div class="w-full max-w-lg scale-95 transform rounded-lg bg-white shadow-xl transition-transform duration-200">
        <!-- Header -->
        <div class="flex items-center justify-between rounded-t-lg bg-gradient-to-r from-blue-600 to-blue-400 px-5 py-3">
            <h3 class="flex items-center gap-3 text-lg font-semibold text-white">
                <i class="fas fa-box-plus"></i> Tambah Produk Baru
            </h3>
            <button class="text-2xl text-white" onclick="closeModal('addProductModal')">&times;</button>
        </div>
        <!-- Body -->
        <form class="space-y-3 px-5 py-4" action="{{ route('products.store') }}" method="POST">
            @csrf
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <input name="kode_produk" type="hidden" value="">

                <div>
                    <label class="block text-xs font-medium text-gray-600">Kategori</label>
                    <select
                        class="mt-1 w-full rounded-md border border-gray-200 px-3 py-2 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                        id="kategoriTambah" name="kategori">
                        <option value="">-- Pilih Kategori --</option>
                        @foreach ($categories as $kategori)
                            <option value="{{ $kategori }}">{{ $kategori }}</option>
                        @endforeach
                        <option value="_new">+ Tambah kategori baru...</option>
                    </select>
                    <input
                        class="mt-2 hidden w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                        id="newKategoriTambah" name="kategori_baru" type="text"
                        placeholder="Masukkan kategori baru" />
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-medium text-gray-600">Nama Produk</label>
                    <input
                        class="mt-1 w-full rounded-md border border-gray-200 px-3 py-2 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                        name="nama_produk" type="text" placeholder="Nama Produk">
                </div>
                <input name="stok" type="hidden" value="0">
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div>
                    <label class="block text-xs font-medium text-gray-600">Harga Beli</label>
                    <input class="mt-1 w-full rounded-md border border-gray-200 px-3 py-2 text-sm" name="harga_beli"
                        type="number" placeholder="0">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600">Harga Umum</label>
                    <input class="mt-1 w-full rounded-md border border-gray-200 px-3 py-2 text-sm" name="harga_umum"
                        type="number" placeholder="0">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600">Harga Distributor</label>
                    <input class="mt-1 w-full rounded-md border border-gray-200 px-3 py-2 text-sm"
                        name="harga_distributor" type="number" placeholder="0">
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button class="rounded-md bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-200"
                    type="button" onclick="closeModal('addProductModal')">Batal</button>
                <button
                    class="save-btn inline-flex items-center gap-2 rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700"
                    id="saveProductBtn" type="submit">
                    <span class="btn-text"><i class="fas fa-save"></i> Simpan</span>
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
</div>

{{-- MODAL EDIT, DETAIL, HAPUS PRODUK --}}
@foreach ($products as $product)
    <div class="modal fixed inset-0 z-50 flex hidden items-center justify-center bg-black bg-opacity-40"
        id="editProductModal{{ $product->kode_produk }}">
        <div class="w-full max-w-lg scale-95 transform rounded-lg bg-white shadow-xl transition-transform duration-200">
            <div
                class="flex items-center justify-between rounded-t-lg bg-gradient-to-r from-indigo-600 to-indigo-400 px-5 py-3">
                <h3 class="flex items-center gap-3 text-lg font-semibold text-white">
                    <i class="fas fa-edit"></i> Edit Produk
                </h3>
                <button class="text-2xl text-white"
                    onclick="closeModal('editProductModal{{ $product->kode_produk }}')">&times;</button>
            </div>
            <form class="space-y-3 px-5 py-4" action="{{ route('products.update', $product) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-medium text-gray-600">Kode Produk</label>
                        <input class="mt-1 w-full rounded-md border border-gray-200 bg-gray-50 px-3 py-2 text-sm"
                            name="kode_produk" type="text" value="{{ $product->kode_produk }}" readonly>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600">Kategori</label>
                        <select
                            class="mt-1 w-full rounded-md border border-gray-200 px-3 py-2 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                            id="kategoriEdit{{ $product->kode_produk }}" name="kategori">
                            <option value="">-- Pilih Kategori --</option>
                            @foreach ($categories as $kategori)
                                <option value="{{ $kategori }}"
                                    {{ $product->kategori == $kategori ? 'selected' : '' }}>
                                    {{ $kategori }}
                                </option>
                            @endforeach
                            <option value="_new">+ Tambah kategori baru...</option>
                        </select>
                        <input
                            class="mt-2 hidden w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                            id="newKategoriEdit{{ $product->kode_produk }}" name="kategori_baru" type="text"
                            placeholder="Masukkan kategori baru" />
                    </div>
                    <div class="sm:col-span-1">
                        <label class="block text-xs font-medium text-gray-600">Nama Produk</label>
                        <input class="mt-1 w-full rounded-md border border-gray-200 px-3 py-2 text-sm"
                            name="nama_produk" type="text" value="{{ $product->nama_produk }}">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600">Stok</label>
                        <input class="mt-1 w-full rounded-md border border-gray-200 px-3 py-2 text-sm" name="stok"
                            type="number" value="{{ $product->stok }}">
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-600">Harga Beli</label>
                        <input class="mt-1 w-full rounded-md border border-gray-200 px-3 py-2 text-sm"
                            name="harga_beli" type="number" value="{{ $product->harga_beli }}">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600">Harga Umum</label>
                        <input class="mt-1 w-full rounded-md border border-gray-200 px-3 py-2 text-sm"
                            name="harga_umum" type="number" value="{{ $product->harga_umum }}">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600">Harga Distributor</label>
                        <input class="mt-1 w-full rounded-md border border-gray-200 px-3 py-2 text-sm"
                            name="harga_distributor" type="number" value="{{ $product->harga_distributor }}">
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button
                        class="rounded-md bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-200"
                        type="button"
                        onclick="closeModal('editProductModal{{ $product->kode_produk }}')">Batal</button>
                    <button
                        class="save-btn inline-flex items-center gap-2 rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700"
                        id="saveProductBtn" type="submit">
                        <span class="btn-text"><i class="fas fa-save"></i> Simpan</span>
                        <span class="btn-spinner hidden">
                            <svg class="h-4 w-4 animate-spin text-white" xmlns="http://www.w3.org/2000/svg"
                                fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10"
                                    stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z">
                                </path>
                            </svg>
                        </span>
                    </button>

                </div>
            </form>
        </div>
    </div>

    {{-- MODAL DETAIL PRODUK --}}
    <div class="modal fixed inset-0 z-50 flex hidden items-center justify-center bg-black bg-opacity-40"
        id="detailProductModal{{ $product->kode_produk }}">
        <div
            class="w-full max-w-lg scale-95 transform rounded-lg bg-white shadow-xl transition-transform duration-200">
            <div
                class="flex items-center justify-between rounded-t-lg bg-gradient-to-r from-indigo-600 to-indigo-400 px-5 py-3">
                <h3 class="flex items-center gap-3 text-lg font-semibold text-white">
                    <i class="fas fa-info-circle"></i> Detail Produk
                </h3>
                <button class="text-2xl text-white"
                    onclick="closeModal('detailProductModal{{ $product->kode_produk }}')">&times;</button>
            </div>
            <div class="space-y-3 px-5 py-4">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-medium text-gray-600">Kode Produk</label>
                        <input class="mt-1 w-full rounded-md border border-gray-200 bg-gray-50 px-3 py-2 text-sm"
                            type="text" value="{{ $product->kode_produk }}" readonly>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600">Kategori</label>
                        <input class="mt-1 w-full rounded-md border border-gray-200 px-3 py-2 text-sm" type="text"
                            value="{{ $product->kategori }}" readonly>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600">Nama Produk</label>
                        <input class="mt-1 w-full rounded-md border border-gray-200 px-3 py-2 text-sm" type="text"
                            value="{{ $product->nama_produk }}" readonly>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600">Stok</label>
                        <input class="mt-1 w-full rounded-md border border-gray-200 px-3 py-2 text-sm" type="text"
                            value="{{ $product->stok }}" readonly>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-600">Harga Beli</label>
                        <input class="mt-1 w-full rounded-md border border-gray-200 px-3 py-2 text-sm" type="number"
                            value="{{ $product->harga_beli }}" readonly>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600">Harga Umum</label>
                        <input class="mt-1 w-full rounded-md border border-gray-200 px-3 py-2 text-sm" type="number"
                            value="{{ $product->harga_umum }}" readonly>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600">Harga Distributor</label>
                        <input class="mt-1 w-full rounded-md border border-gray-200 px-3 py-2 text-sm" type="number"
                            value="{{ $product->harga_distributor }}" readonly>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL HAPUS PRODUK --}}
    <div class="modal fixed inset-0 z-50 flex hidden items-center justify-center bg-black bg-opacity-40"
        id="deleteProductModal{{ $product->kode_produk }}">
        <div
            class="w-full max-w-sm scale-95 transform rounded-lg bg-white p-6 shadow-lg transition-transform duration-200">
            <h3 class="mb-2 text-lg font-bold text-red-600">Hapus Produk?</h3>
            <p class="mb-4 text-sm text-gray-600">Yakin ingin menghapus <strong>{{ $product->nama_produk }}</strong>?
            </p>
            <div class="flex justify-end gap-2">
                <button class="rounded-md bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-200"
                    type="button"
                    onclick="closeModal('deleteProductModal{{ $product->kode_produk }}')">Batal</button>
                <form action="{{ route('products.destroy', $product) }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <button class="rounded-md bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700"
                        type="submit">Hapus</button>
                </form>
            </div>
        </div>
    </div>
@endforeach
<!-- Tambahkan ini di body halaman, misal sebelum </body> -->
<div class="fixed right-5 top-5 z-50 flex flex-col gap-2" id="toastContainer"></div>

<script>
    document.addEventListener('DOMContentLoaded', function() {

        // Fungsi menampilkan toast
        function showToast(message, type = 'success', duration = 3000) {
            const toastContainer = document.getElementById('toastContainer');
            if (!toastContainer) return;

            const toast = document.createElement('div');
            toast.className = `
            max-w-xs w-full px-4 py-2 rounded shadow text-white
            ${type === 'success' ? 'bg-green-500' : 'bg-red-500'}
            animate-slideIn
        `;
            toast.textContent = message;
            toastContainer.appendChild(toast);

            setTimeout(() => {
                toast.classList.add('opacity-0');
                setTimeout(() => toast.remove(), 500);
            }, duration);
        }

        // Fungsi modal
        window.closeModal = function(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) modal.classList.add('hidden');
        }

        // Fungsi setup kategori baru
        function setupKategori(selectId, inputId) {
            const select = document.getElementById(selectId);
            const input = document.getElementById(inputId);
            if (!select || !input) return;
            select.addEventListener('change', function() {
                if (this.value === '_new') {
                    input.classList.remove('hidden');
                    input.focus();
                } else {
                    input.classList.add('hidden');
                    input.value = '';
                }
            });
        }

        setupKategori('kategoriTambah', 'newKategoriTambah');
        @foreach ($products as $product)
            setupKategori('kategoriEdit{{ $product->kode_produk }}',
                'newKategoriEdit{{ $product->kode_produk }}');
        @endforeach

        // Spinner tombol submit dengan AJAX
        document.querySelectorAll('.save-btn').forEach(btn => {
            const form = btn.closest('form');
            const btnText = btn.querySelector('.btn-text');
            const btnSpinner = btn.querySelector('.btn-spinner');

            form.addEventListener('submit', function(e) {
                e.preventDefault();

                btnText.classList.add('hidden');
                btnSpinner.classList.remove('hidden');
                btn.disabled = true;

                const formData = new FormData(form);

                fetch(form.action, {
                        method: form.method,
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(res => {
                        if (res.ok) return res.text();
                        return res.text().then(t => {
                            throw new Error(t);
                        });
                    })
                    .then(() => {
                        btnText.classList.remove('hidden');
                        btnSpinner.classList.add('hidden');
                        btn.disabled = false;
                        closeModal(form.closest('.modal').id);
                        showToast('Produk berhasil disimpan!', 'success');

                        // Tunggu 1.5 detik sebelum reload supaya toast terlihat
                        setTimeout(() => {
                            location.reload();
                        }, 2000);
                    })

                    .catch(err => {
                        console.error(err);
                        btnText.classList.remove('hidden');
                        btnSpinner.classList.add('hidden');
                        btn.disabled = false;
                        showToast('Terjadi kesalahan saat menyimpan data!', 'error');
                    });
            });
        });

    });
</script>

<style>
    @keyframes slideIn {
        0% {
            transform: translateX(100%);
            opacity: 0;
        }

        100% {
            transform: translateX(0);
            opacity: 1;
        }
    }

    .animate-slideIn {
        animation: slideIn 0.5s ease forwards;
        transition: opacity 0.5s;
    }
</style>
