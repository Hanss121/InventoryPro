@extends('layouts.app')

@section('content')
    <div class="mx-auto -mt-3 sm:mt-0">
        <div class="mb-3 md:mb-6">
            <h1 class="flex items-center gap-2 text-2xl font-bold text-gray-900 md:text-3xl">
                📦 Pilih Produk
                <span class="inline-block animate-bounce">✨</span>
            </h1>
            <p class="text-xs text-gray-500 md:text-sm">Pilih produk yang akan ditambahkan ke transaksi</p>
        </div>

        <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-2">
            <button class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white sm:w-auto sm:text-base"
                id="normalBtn" type="button">Normal</button>
            <button
                class="w-full rounded-lg bg-gray-200 px-4 py-2 text-sm font-semibold text-gray-700 sm:w-auto sm:text-base"
                id="preOrderBtn" type="button">Pre-Order</button>
        </div>

        <input id="modeInput" name="mode" type="hidden" value="normal">

        <div class="mt-2 flex-1 md:mt-0 md:flex-none">
            <div class="relative w-full">
                <i class="fa fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                <input
                    class="w-full rounded-xl border border-gray-300 px-4 py-1 pl-10 shadow-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-400 sm:py-2"
                    id="searchInput" type="text" placeholder="Cari produk...">
            </div>
        </div>

        <div class="scrollbar-hide w-[350px] overflow-x-auto py-5 sm:w-[1000px] sm:py-5" id="kategoriWrapper">
            <div class="flex min-w-max space-x-4" id="kategoriList"></div>
        </div>

        <form id="productForm" action="{{ route('transactions.create') }}" method="GET">
            <div id="product-list">
                <p class="text-center text-gray-500">Loading produk...</p>
            </div>

            <div id="hiddenSelectedProducts"></div>

            <div class="mt-4 flex items-center justify-center space-x-2 text-sm" id="pagination"></div>

            <div class="mt-4 hidden justify-end sm:flex">
                <button
                    class="rounded-xl bg-green-600 px-6 py-2 font-medium text-white shadow transition disabled:cursor-not-allowed disabled:opacity-50"
                    id="submitBtn" type="submit" disabled>
                    Tambah ke Transaksi
                </button>
            </div>
        </form>

        <button
            class="fixed bottom-20 left-1/2 -translate-x-1/2 rounded-full bg-blue-600 px-6 py-3 font-bold text-white shadow-lg disabled:cursor-not-allowed disabled:opacity-50 sm:hidden"
            id="fabBtn" type="button">
            Tambah
        </button>
    </div>
@endsection

@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const productList = document.getElementById('product-list');
            const kategoriList = document.getElementById('kategoriList');
            const paginationEl = document.getElementById('pagination');
            const searchInput = document.getElementById('searchInput');

            const submitBtn = document.getElementById('submitBtn');
            const fabBtn = document.getElementById('fabBtn');
            const normalBtn = document.getElementById('normalBtn');
            const preOrderBtn = document.getElementById('preOrderBtn');
            const modeInput = document.getElementById('modeInput');
            const hiddenWrapper = document.getElementById('hiddenSelectedProducts');

            // Variabel global
            let selectedProductsData = {};
            let currentPage = 1;
            let currentKategori = '';
            let currentSearch = '';
            let isPreOrder = false;
            let productsData = [];

            // Toggle mode
            normalBtn.addEventListener('click', () => toggleMode(false));
            preOrderBtn.addEventListener('click', () => toggleMode(true));

            function toggleMode(preOrder) {
                isPreOrder = preOrder;
                modeInput.value = preOrder ? 'preorder' : 'normal';
                if (preOrder) {
                    preOrderBtn.classList.replace('bg-gray-200', 'bg-blue-600');
                    preOrderBtn.classList.replace('text-gray-700', 'text-white');
                    normalBtn.classList.replace('bg-blue-600', 'bg-gray-200');
                    normalBtn.classList.replace('text-white', 'text-gray-700');
                } else {
                    normalBtn.classList.replace('bg-gray-200', 'bg-blue-600');
                    normalBtn.classList.replace('text-gray-700', 'text-white');
                    preOrderBtn.classList.replace('bg-blue-600', 'bg-gray-200');
                    preOrderBtn.classList.replace('text-white', 'text-gray-700');
                }
                loadProducts();
            }

            // 🧩 Fungsi utama load produk
            function loadProducts(params = {}) {
                // Gabungkan filter aktif + parameter tambahan
                const query = new URLSearchParams({
                    q: currentSearch || "",
                    kategori: currentKategori || "",
                    page: currentPage || 1,
                    ...params
                }).toString();

                fetch("{{ route('transactions.selectProducts') }}?" + query, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(res => res.json())
                    .then(data => {
                        productsData = data.products.data;
                        let filteredProducts = productsData.filter(p => isPreOrder || p.harga_beli > 0);

                        renderProducts(filteredProducts);
                        renderPagination(data.products);
                        renderCategories(data.categories);

                        currentPage = data.products.current_page;
                    })
                    .catch(() => {
                        productList.innerHTML = "<p class='text-red-500 text-center'>Gagal memuat produk</p>";
                    });
            }

            // 🧩 Render Produk
            function renderProducts(products) {
                if (!products.length) {
                    productList.innerHTML = "<p class='text-center text-gray-500'>Tidak ada produk</p>";
                    return;
                }

                // --- DESKTOP TABLE ---
                let desktopHtml = `
            <div class="hidden sm:block overflow-x-auto rounded-lg border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full divide-y divide-gray-200 text-sm text-gray-700">
                    <thead class="bg-gray-50 font-semibold text-gray-600">
                        <tr>
                            <th class="px-5 py-3 text-left">Aksi</th>
                            <th class="px-5 py-3 text-left">Kode</th>
                            <th class="px-5 py-3 text-left">Nama</th>
                            <th class="px-5 py-3 text-center">Jumlah</th>
                            <th class="px-5 py-3 text-left">Stok</th>
                            <th class="px-5 py-3 text-right">Harga Umum</th>
                            <th class="px-5 py-3 text-right">Harga Distributor</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">`;

                products.forEach(p => {
                    let selected = selectedProductsData[p.kode_produk] || {
                        stok: 0,
                        mode: isPreOrder ? 'pre-order' : 'normal',
                        kode_produk: p.kode_produk
                    };
                    let checked = selected.stok > 0;
                    desktopHtml += `
                <tr class="transition hover:bg-gray-50">
                    <td class="px-5 py-3">
                        ${(isPreOrder || p.stok>0) 
                            ? `<button type="button" class="toggleBtn ${checked?'bg-red-600':'bg-green-600'} text-white rounded-lg px-3 py-1" data-kode="${p.kode_produk}">${checked?'Hapus':'Tambah'}</button>` 
                            : `<span class="text-gray-400">Habis</span>`}
                    </td>
                    <td class="px-5 py-3">${p.kode_produk}</td>
                    <td class="px-5 py-3">${p.nama_produk}</td>
                    <td class="px-5 py-3 text-center">
                        <input type="number" min="0" value="${selected.stok}" class="stokInput w-16 text-center border rounded" data-kode="${p.kode_produk}">
                    </td>
                    <td class="px-5 py-3 text-center">${p.stok>0?p.stok:'❌'}</td>
                    <td class="px-5 py-3 text-right">Rp ${new Intl.NumberFormat('id-ID').format(p.harga_umum)}</td>
                    <td class="px-5 py-3 text-right">Rp ${new Intl.NumberFormat('id-ID').format(p.harga_distributor)}</td>
                </tr>`;
                });
                desktopHtml += "</tbody></table></div>";

                // --- MOBILE CARD ---
                let mobileHtml =
                    `<div class="sm:hidden divide-y divide-gray-200 border border-gray-200 rounded-lg bg-white">`;
                products.forEach(p => {
                    let selected = selectedProductsData[p.kode_produk] || {
                        stok: 0,
                        mode: isPreOrder ? 'pre-order' : 'normal',
                        kode_produk: p.kode_produk
                    };
                    let val = selected.stok;
                    mobileHtml += `
                <div class="flex items-stretch justify-between border-b ${p.stok===0&&!isPreOrder?'opacity-40 pointer-events-none':''}">
                    <div class="flex flex-col flex-1 justify-center px-3 py-2 bg-white">
                        <div class="text-sm font-semibold text-gray-800">${p.nama_produk}</div>
                        <div class="text-xs text-gray-500">${p.kode_produk} • ${p.stok} Stok</div>
                        <div class="text-sm text-blue-600 font-medium">Rp ${new Intl.NumberFormat('id-ID').format(p.harga_umum)}</div>
                    </div>
                    <button type="button" class="minusBtn w-16 bg-red-600 text-white text-2xl font-bold flex items-center justify-center rounded-l hidden" data-kode="${p.kode_produk}">−</button>
                    <button type="button" class="plusBtn w-16 text-2xl font-bold flex items-center justify-center rounded-r ${val>0?'bg-green-600 text-white':'bg-gray-100 text-green-600'}" data-kode="${p.kode_produk}">${val>0?val:'+'}</button>
                </div>`;
                });
                mobileHtml += `</div>`;

                productList.innerHTML = desktopHtml + mobileHtml;
                attachRowEvents();
                updateHiddenInputs();
                updateSubmitState();
            }

            // 🧩 Event tombol produk
            function attachRowEvents() {
                // (+) dan (−)
                document.querySelectorAll('.plusBtn').forEach(btn => {
                    btn.addEventListener('click', function() {
                        let kode = this.dataset.kode;
                        let produk = productsData.find(p => p.kode_produk === kode);
                        if (!selectedProductsData[kode]) {
                            selectedProductsData[kode] = {
                                stok: 0,
                                mode: isPreOrder ? 'pre-order' : 'normal',
                                kode_produk: kode
                            };
                        }
                        let current = selectedProductsData[kode].stok;
                        if (!isPreOrder && current >= produk.stok) return;
                        selectedProductsData[kode].stok = current + 1;

                        const plusBtn = this;
                        const minusBtn = document.querySelector(`.minusBtn[data-kode="${kode}"]`);
                        plusBtn.textContent = selectedProductsData[kode].stok;
                        plusBtn.classList.remove('bg-gray-100', 'text-green-600');
                        plusBtn.classList.add('bg-green-600', 'text-white');
                        minusBtn.classList.remove('hidden');

                        updateHiddenInputs();
                        updateSubmitState();
                    });
                });

                document.querySelectorAll('.minusBtn').forEach(btn => {
                    btn.addEventListener('click', function() {
                        let kode = this.dataset.kode;
                        if (!selectedProductsData[kode]) return;
                        let current = selectedProductsData[kode].stok;
                        if (current > 1) {
                            selectedProductsData[kode].stok = current - 1;
                        } else {
                            delete selectedProductsData[kode];
                        }

                        const plusBtn = document.querySelector(`.plusBtn[data-kode="${kode}"]`);
                        const minusBtn = this;

                        if (selectedProductsData[kode]) {
                            plusBtn.textContent = selectedProductsData[kode].stok;
                        } else {
                            plusBtn.textContent = '+';
                            plusBtn.classList.remove('bg-green-600', 'text-white');
                            plusBtn.classList.add('bg-gray-100', 'text-green-600');
                            minusBtn.classList.add('hidden');
                        }
                        updateHiddenInputs();
                        updateSubmitState();
                    });
                });

                // Desktop toggle
                document.querySelectorAll('.toggleBtn').forEach(btn => {
                    btn.addEventListener('click', function() {
                        let kode = this.dataset.kode;
                        if (selectedProductsData[kode] && selectedProductsData[kode].stok > 0) {
                            delete selectedProductsData[kode];
                            this.textContent = 'Tambah';
                            this.classList.remove('bg-red-600');
                            this.classList.add('bg-green-600');
                        } else {
                            selectedProductsData[kode] = {
                                stok: 1,
                                mode: isPreOrder ? 'pre-order' : 'normal',
                                kode_produk: kode
                            };
                            this.textContent = 'Hapus';
                            this.classList.remove('bg-green-600');
                            this.classList.add('bg-red-600');
                        }
                        document.querySelectorAll(`.stokInput[data-kode="${kode}"]`).forEach(i => i
                            .value = selectedProductsData[kode] ? selectedProductsData[kode]
                            .stok : 0);
                        updateHiddenInputs();
                        updateSubmitState();
                    });
                });

                // Input stok manual
                document.querySelectorAll('.stokInput').forEach(input => {
                    input.addEventListener('input', function() {
                        let kode = this.dataset.kode;
                        let rawVal = this.value;
                        let val = parseInt(rawVal);
                        let produk = productsData.find(p => p.kode_produk === kode);
                        let maxStok = produk ? produk.stok : 0;
                        if (!selectedProductsData[kode]) {
                            selectedProductsData[kode] = {
                                stok: 0,
                                mode: isPreOrder ? 'pre-order' : 'normal',
                                kode_produk: kode
                            };
                        }
                        if (rawVal === "") {
                            selectedProductsData[kode].stok = 0;
                            this.value = "";
                        } else if (val > 0) {
                            if (!isPreOrder && val > maxStok) {
                                val = maxStok;
                                this.value = maxStok;
                            }
                            selectedProductsData[kode].stok = val;
                        } else {
                            delete selectedProductsData[kode];
                            this.value = 0;
                        }
                        updateHiddenInputs();
                        updateSubmitState();
                    });
                });
            }

            function updateHiddenInputs() {
                hiddenWrapper.innerHTML = '';
                Object.values(selectedProductsData).forEach(p => {
                    hiddenWrapper.innerHTML += `
                <input type="hidden" name="selected_products[${p.kode_produk}][kode_produk]" value="${p.kode_produk}">
                <input type="hidden" name="selected_products[${p.kode_produk}][stok]" value="${p.stok}">
                <input type="hidden" name="selected_products[${p.kode_produk}][mode]" value="${p.mode}">
            `;
                });
            }

            // Render kategori filter
            function renderCategories(categories) {
                let html = `
            <a href="#" data-kategori="" class="kategori-link ${currentKategori==''?'bg-blue-600 text-white':'bg-gray-100 text-gray-700'} flex-shrink-0 rounded-full px-3 py-1 text-sm font-medium transition">Semua</a>
        `;
                categories.forEach(k => {
                    html += `
                <a href="#" data-kategori="${k}" class="kategori-link ${currentKategori==k?'bg-blue-600 text-white':'bg-gray-100 text-gray-700'} flex-shrink-0 rounded-full px-3 py-1 text-sm font-medium transition">${k}</a>
            `;
                });
                kategoriList.innerHTML = html;

                kategoriList.querySelectorAll('.kategori-link').forEach(link => {
                    link.addEventListener('click', function(e) {
                        e.preventDefault();

                        if (searchInput.value !== '') {
                            searchInput.value = '';
                            currentSearch = '';
                        }

                        currentKategori = this.dataset.kategori;
                        currentPage = 1;

                        kategoriList.querySelectorAll('.kategori-link').forEach(k => {
                            if (k.dataset.kategori === currentKategori) {
                                k.classList.add('bg-blue-600', 'text-white');
                                k.classList.remove('bg-gray-100', 'text-gray-700');
                            } else {
                                k.classList.add('bg-gray-100', 'text-gray-700');
                                k.classList.remove('bg-blue-600', 'text-white');
                            }
                        });

                        loadProducts();
                    });
                });
            }

            // 🧩 Render pagination
            function renderPagination(meta) {
                let html = `
        <div class="flex items-center justify-between w-full mb-5 px-2 sm:px-4">
            <div class="flex-1">
                ${meta.prev_page_url 
                    ? `<button type="button" class="pageBtn bg-blue-600 text-white px-4 py-2 rounded-md shadow-sm hover:bg-blue-700 transition" data-page="${meta.current_page-1}">← Prev</button>`
                    : `<span class="px-4 py-2 rounded-md bg-gray-200 text-gray-500 select-none">← Prev</span>`}
            </div>
            <div class="flex-none text-sm text-gray-600 font-medium text-center">
                Halaman ${meta.current_page} dari ${meta.last_page}
            </div>
            <div class="flex-1 flex justify-end">
                ${meta.next_page_url 
                    ? `<button type="button" class="pageBtn bg-blue-600 text-white px-4 py-2 rounded-md shadow-sm hover:bg-blue-700 transition" data-page="${meta.current_page+1}">Next →</button>`
                    : `<span class="px-4 py-2 rounded-md bg-gray-200 text-gray-500 select-none">Next →</span>`}
            </div>
        </div>`;
                paginationEl.innerHTML = html;

                document.querySelectorAll('.pageBtn').forEach(btn => {
                    btn.addEventListener('click', function() {
                        currentPage = this.dataset.page;
                        loadProducts();
                    });
                });
            }

            function updateSubmitState() {
                let hasStock = Object.values(selectedProductsData).some(p => p.stok > 0);
                submitBtn.disabled = !hasStock;
                fabBtn.disabled = !hasStock;
            }

            // 🔍 Pencarian dengan delay
            let typingTimer;
            searchInput.addEventListener('keyup', function() {
                clearTimeout(typingTimer);
                typingTimer = setTimeout(() => {
                    currentSearch = this.value;
                    currentPage = 1;

                    // 🔥 Reset kategori agar pencarian selalu global
                    if (currentKategori !== '') {
                        currentKategori = '';
                        // Update tampilan kategori agar "Semua" jadi aktif kembali
                        kategoriList.querySelectorAll('.kategori-link').forEach(link => {
                            if (link.dataset.kategori === '') {
                                link.classList.add('bg-blue-600', 'text-white');
                                link.classList.remove('bg-gray-100', 'text-gray-700');
                            } else {
                                link.classList.add('bg-gray-100', 'text-gray-700');
                                link.classList.remove('bg-blue-600', 'text-white');
                            }
                        });
                    }

                    loadProducts();
                }, 400);
            });


            // Tombol floating submit
            fabBtn.addEventListener('click', function() {
                if (!this.disabled) document.getElementById('productForm').submit();
            });

            // Load awal
            loadProducts();
        });
    </script>
@endsection
