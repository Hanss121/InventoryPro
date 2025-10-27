@extends('layouts.app')

@section('content')
    <!-- Header Judul (selalu tampil di semua mode) -->
    <div class="mb-4 flex items-center justify-between md:mb-6">
        <div>
            <h3 class="text-xl font-bold text-gray-800 md:text-2xl">📦 Data Barang</h3>
            <p class="text-xs text-gray-500 md:text-sm">Kelola inventori produk Anda dengan mudah</p>
        </div>



        <!-- Export Excel (selalu tampil kanan judul, tapi styled beda di mobile/desktop) -->
        <a class="inline-flex items-center gap-2 rounded-lg bg-green-600 px-3 py-1.5 text-sm text-white shadow-sm transition hover:bg-green-700 focus:ring-2 focus:ring-green-400 md:px-4 md:py-2"
            href="{{ route('products.export.excel') }}">
            <i class="fa fa-file-excel"></i>
            <span class="hidden md:inline">Export Excel</span>
        </a>
    </div>
    @if (session('success'))
        <div class="mb-3 rounded border border-green-400 bg-green-100 px-4 py-3 text-green-800">
            <strong>Sukses:</strong> {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="mb-3 rounded border border-red-400 bg-red-100 px-4 py-3 text-red-700">
            <strong>Error:</strong> {{ session('error') }}
        </div>
    @endif
    <!-- Container Utama -->
    <div class="mb-4 flex flex-col gap-2 md:flex-row md:items-center md:justify-between">

        <!-- Tombol Tambah Produk -->
        <button
            class="hidden items-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-blue-700 focus:ring-2 focus:ring-blue-400 sm:flex"
            onclick="openModal('addProductModal')">
            <i class="fa fa-plus mr-2"></i>
            Tambah Produk
        </button>
        <form class="flex flex-wrap items-center gap-2" method="GET" action="{{ route('products.index') }}">
            <!-- Search -->
            <div class="relative min-w-[200px] flex-1">
                <i class="fa fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                <input
                    class="w-full rounded-lg border border-gray-300 bg-white py-1.5 pl-9 pr-3 text-sm shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-400 md:py-2 md:pl-10 md:pr-4"
                    name="search" type="text" value="{{ request('search') }}"
                    placeholder="Cari nama atau kode barang...">
            </div>

            <!-- Tombol -->
            <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700"
                type="submit">
                Cari
            </button>
        </form>


        <!-- Filter & Search Form -->
        <form class="flex flex-wrap items-center gap-2 md:ml-4 md:flex-nowrap" action="{{ route('products.index') }}"
            method="GET">

            <!-- Harga Beli Min -->
            <input class="w-32 rounded border px-2 py-1" name="harga_min" type="number" value="{{ request('harga_min') }}"
                placeholder="Harga Min" min="0">

            <!-- Harga Beli Max -->
            <input class="w-32 rounded border px-2 py-1" name="harga_max" type="number" value="{{ request('harga_max') }}"
                placeholder="Harga Max" min="0">

            <!-- Submit Filter -->
            <button class="rounded bg-blue-500 px-4 py-1 text-white" type="submit">
                Filter
            </button>
        </form>
    </div>


    <div class="scrollbar-hide mb-0 w-[350px] overflow-x-auto py-1 sm:mb-5 sm:w-[1000px]">
        <div class="flex min-w-max space-x-4">
            <!-- Tombol Semua -->
            <a class="{{ request('category') ? 'bg-gray-100 text-gray-700 hover:bg-gray-200' : 'bg-blue-600 text-white' }} flex-shrink-0 rounded-full px-3 py-1 text-sm font-medium"
                href="{{ route('products.index') }}">
                Semua
            </a>

            <!-- Kategori -->
            @foreach ($categories as $kategori)
                <a class="{{ request('category') == $kategori ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }} flex-shrink-0 rounded-full px-3 py-1 text-sm font-medium"
                    href="{{ route('products.index', ['category' => $kategori]) }}">
                    {{ $kategori }}
                </a>
            @endforeach
        </div>
    </div>

    <!-- Desktop Table -->
    <div class="hidden overflow-x-auto md:block">
        <table class="w-full border-collapse rounded-lg border border-gray-200 text-sm shadow-sm">
            <thead class="bg-gray-100 text-xs uppercase text-gray-600">
                <tr>
                    <th class="px-3 py-2 text-left">Kode</th>
                    <th class="px-3 py-2 text-left">Nama Produk</th>
                    <th class="px-3 py-2 text-left">Kategori</th>
                    <th class="px-3 py-2 text-center">Stok</th>
                    <th class="px-3 py-2 text-right">Harga</th>
                    <th class="px-3 py-2 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-green-50 bg-white">
                @forelse ($products as $product)
                    @php
                        $stokClass =
                            $product->stok <= 5
                                ? 'bg-red-100 text-red-600'
                                : ($product->stok <= 10
                                    ? 'bg-yellow-100 text-yellow-600'
                                    : 'bg-green-100 text-green-600');
                    @endphp
                    <tr class="hover:bg-green-50">
                        <td class="px-3 py-2 font-medium">{{ $product->kode_produk }}</td>
                        <td class="px-3 py-2">{{ $product->nama_produk }}</td>
                        <td class="px-3 py-2 text-gray-600">{{ $product->kategori }}</td>
                        <td class="px-3 py-2 text-center">
                            <span class="{{ $stokClass }} rounded px-2 py-0.5 text-xs font-semibold">
                                {{ $product->stok }}
                            </span>
                        </td>
                        <td class="px-3 py-2 text-right">Rp {{ number_format($product->harga_umum, 0, ',', '.') }}</td>
                        <td class="space-x-1 px-3 py-2 text-center">
                            <button class="rounded bg-yellow-100 px-2 py-1 text-xs text-yellow-700"
                                onclick="openModal('editProductModal{{ $product->kode_produk }}')">Edit</button>
                            <button class="rounded bg-blue-100 px-2 py-1 text-xs text-blue-700"
                                onclick="openModal('detailProductModal{{ $product->kode_produk }}')">Detail</button>
                            <button class="rounded bg-red-100 px-2 py-1 text-xs text-red-700"
                                onclick="openModal('deleteProductModal{{ $product->kode_produk }}')">Hapus</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="px-3 py-2 text-center text-gray-500" colspan="6">Tidak ada daftar produk</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <!-- Pagination -->
        <div class="mt-4">
            {{ $products->links('pagination::tailwind') }}
        </div>
    </div>
    <!-- Mobile List -->
    <div class="mt-3 space-y-2 md:hidden">
        @foreach ($products as $product)
            @php
                $stokColor =
                    $product->stok < 5
                        ? 'text-red-600 bg-red-100'
                        : ($product->stok <= 10
                            ? 'text-yellow-600 bg-yellow-100'
                            : 'text-green-600 bg-green-100');
            @endphp
            <div class="swipe-container relative overflow-hidden">
                <!-- Tombol Aksi -->
                <div
                    class="action-buttons absolute bottom-0 right-0 top-0 flex items-center gap-1 bg-white pr-3 opacity-0 transition-opacity duration-300">
                    <button class="rounded-full bg-yellow-100 p-1.5 text-yellow-600 hover:bg-yellow-200"
                        onclick="openModal('editProductModal{{ $product->kode_produk }}')">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="rounded-full bg-blue-100 p-1.5 text-blue-600 hover:bg-blue-200"
                        onclick="openModal('detailProductModal{{ $product->kode_produk }}')">
                        <i class="fas fa-info-circle"></i>
                    </button>
                    <button class="rounded-full bg-red-100 p-1.5 text-red-600 hover:bg-red-200"
                        onclick="openModal('deleteProductModal{{ $product->kode_produk }}')">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>

                <!-- Konten Produk -->
                <div
                    class="product-content flex items-center justify-between rounded-lg border border-gray-200 bg-white px-3 py-2 shadow-sm transition-transform duration-300">
                    <!-- Info produk -->
                    <div class="flex flex-col">
                        <span class="text-sm font-medium text-gray-800">{{ $product->nama_produk }}</span>
                        <span class="text-[11px] text-gray-500">#{{ $product->kode_produk }} •
                            {{ $product->kategori }}</span>
                        <div class="mt-1 flex items-center gap-3 text-[11px]">
                            <span class="{{ $stokColor }} flex items-center gap-1 rounded-full px-2 py-0.5 font-medium">
                                <i class="fas fa-box-open"></i> {{ $product->stok }}
                            </span>
                            <span class="flex items-center gap-1 text-gray-600">
                                <i class="fas fa-tag text-gray-400"></i> Rp
                                {{ number_format($product->harga_umum, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
        <!-- Pagination -->
        <div class="mt-4">
            {{ $products->links('pagination::tailwind') }}
        </div>
    </div>
    <!-- FAB Tambah Produk (Mobile Only, Tengah Bawah) -->
    <div class="fixed bottom-24 left-1/2 z-50 -translate-x-1/2 md:hidden">
        <button
            class="flex h-14 w-14 items-center justify-center rounded-full bg-blue-600 text-white shadow-lg transition hover:bg-blue-700"
            onclick="openModal('addProductModal')">
            <i class="fa fa-plus text-lg"></i>
        </button>
    </div>



    @include('products._modals')
@endsection


@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const swipeContainers = document.querySelectorAll('.swipe-container');

            swipeContainers.forEach(container => {
                const productContent = container.querySelector('.product-content');
                const actionButtons = container.querySelector('.action-buttons');
                let startX = 0;
                let currentX = 0;
                let isDragging = false;
                let buttonWidth = 0;

                // Hitung lebar tombol aksi
                function calculateButtonWidth() {
                    buttonWidth = actionButtons.offsetWidth;
                }

                // Inisialisasi lebar tombol
                calculateButtonWidth();
                window.addEventListener('resize', calculateButtonWidth);

                // Touch events
                productContent.addEventListener('touchstart', handleStart, {
                    passive: true
                });
                productContent.addEventListener('touchmove', handleMove, {
                    passive: true
                });
                productContent.addEventListener('touchend', handleEnd);

                // Mouse events untuk desktop testing
                productContent.addEventListener('mousedown', handleStart);
                productContent.addEventListener('mousemove', handleMove);
                productContent.addEventListener('mouseup', handleEnd);
                productContent.addEventListener('mouseleave', handleEnd);

                function handleStart(e) {
                    isDragging = true;
                    startX = e.type.includes('mouse') ? e.clientX : e.touches[0].clientX;
                    productContent.style.transition = 'none';
                }

                function handleMove(e) {
                    if (!isDragging) return;

                    e.preventDefault();
                    currentX = e.type.includes('mouse') ? e.clientX : e.touches[0].clientX;
                    const diffX = currentX - startX;

                    // Batasi pergerakan hanya ke kiri (negatif) dan maksimal sampai tombol terlihat penuh
                    if (diffX < 0 && diffX > -buttonWidth) {
                        productContent.style.transform = `translateX(${diffX}px)`;
                        actionButtons.style.opacity = Math.min(1, Math.abs(diffX) / (buttonWidth * 0.5));
                    }
                }

                function handleEnd() {
                    if (!isDragging) return;

                    isDragging = false;
                    productContent.style.transition = 'transform 0.3s ease';

                    const diffX = currentX - startX;

                    // Jika digeser lebih dari 40% lebar tombol, tampilkan tombol sepenuhnya
                    if (diffX < -buttonWidth * 0.4) {
                        productContent.style.transform = `translateX(-${buttonWidth}px)`;
                        actionButtons.style.opacity = '1';
                    } else {
                        // Kembali ke posisi awal
                        productContent.style.transform = 'translateX(0)';
                        actionButtons.style.opacity = '0';
                    }
                }

                document.addEventListener('click', function(e) {
                    if (!container.contains(e.target)) {
                        productContent.style.transform = 'translateX(0)';
                        actionButtons.style.opacity = '0';
                    }
                });
            });
        });

        function openModal(id) {
            const modal = document.getElementById(id);
            modal.classList.remove('hidden');
            setTimeout(() => {
                modal.firstElementChild.classList.remove('scale-95');
                modal.firstElementChild.classList.add('scale-100');
            }, 10);
        }

        function closeModal(id) {
            const modal = document.getElementById(id);
            modal.firstElementChild.classList.add('scale-95');
            modal.firstElementChild.classList.remove('scale-100');
            setTimeout(() => {
                modal.classList.add('hidden');
            }, 200);
        }

        $(document).ready(function() {
            $('.select2').select2({
                width: '100%'
            });
        });
    </script>
@endsection
