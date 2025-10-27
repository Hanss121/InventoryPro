@extends('layouts.app')

@section('styles')
    <style>
        /* Gaya umum */
        .dashboard-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .stat-card {
            transition: all 0.3s ease;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.1);
        }

        .stat-card.income {
            border-left: 4px solid #10B981;
        }

        .stat-card.expense {
            border-left: 4px solid #EF4444;
        }

        .stat-card.balance {
            border-left: 4px solid #3B82F6;
        }

        .filter-section {
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
            border-radius: 12px;
            padding: 1.25rem;
            margin-bottom: 1.5rem;
        }

        .transaction-item {
            transition: all 0.2s ease;
        }

        .transaction-item:hover {
            background-color: #f9fafb;
        }

        .fab-menu {
            transition: all 0.3s cubic-bezier(0.68, -0.55, 0.265, 1.55);
        }

        .fab-menu.hidden {
            opacity: 0;
            transform: scale(0);
        }

        .fab-menu.visible {
            opacity: 1;
            transform: scale(1);
        }

        .modal-content {
            animation: modalFadeIn 0.3s ease;
        }

        @keyframes modalFadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .section-title {
            position: relative;
            padding-left: 1rem;
            font-weight: 600;
        }

        .section-title::before {
            content: '';
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            height: 70%;
            width: 4px;
            background-color: #3B82F6;
            border-radius: 2px;
        }

        .chart-container {
            height: 250px;
            margin-bottom: 2rem;
            background: #f9fafb;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Gaya untuk desktop */
        @media (min-width: 768px) {
            .desktop-only {
                display: block;
            }

            .mobile-only {
                display: none;
            }

            .stat-card {
                padding: 1.5rem;
            }

            .stat-card .text-2xl {
                font-size: 1.5rem;
            }

            .filter-section {
                padding: 1.5rem;
            }

            .chart-container {
                height: 300px;
            }

            .section-title {
                font-size: 1.25rem;
            }
        }

        /* Gaya untuk mobile */
        @media (max-width: 767px) {
            .desktop-only {
                display: none;
            }

            .mobile-only {
                display: block;
            }

            .dashboard-container {
                padding: 1rem;
            }

            .stat-card {
                padding: 1rem;
                margin-bottom: 1rem;
            }

            .stat-card .text-2xl {
                font-size: 1.25rem;
            }

            .filter-section {
                padding: 1rem;
                margin-bottom: 1rem;
            }

            .chart-container {
                height: 200px;
                margin-bottom: 1rem;
            }

            .section-title {
                font-size: 1.1rem;
            }

            .mobile-card-transaction {
                border-radius: 8px;
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
                margin-bottom: 0.75rem;
            }

            .mobile-card-transaction .flex {
                align-items: flex-start;
            }

            .fab-menu button {
                width: 48px;
                height: 48px;
            }

            #fabMain {
                width: 56px;
                height: 56px;
            }
        }
    </style>
@endsection

@section('content')
    <div class="dashboard-container px-0 py-0 sm:px-4 sm:py-6">
        <!-- Header Section -->
        <div class="mb-6 md:mb-8">
            <h1 class="flex items-center gap-2 text-xl font-bold text-gray-800 md:text-2xl lg:text-3xl">
                <i class="fas fa-chart-line text-blue-600"></i>
                Dashboard Keuangan
            </h1>
            <p class="mt-1 text-sm text-gray-600 md:text-base">Pantau dan kelola arus keuangan Anda secara efisien</p>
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
        <!-- Modal Error -->
        <div class="fixed inset-0 z-50 flex hidden items-center justify-center bg-black bg-opacity-40" id="errorModal">
            <div class="w-96 rounded-lg bg-white p-6 shadow-lg">
                <h3 class="mb-4 text-lg font-bold text-red-600">Saldo Tidak Cukup</h3>
                <p class="text-gray-700">{{ session('error') }}</p>
                <div class="mt-6 flex justify-end">
                    <button class="rounded-lg bg-red-600 px-4 py-2 text-white hover:bg-red-700"
                        onclick="document.getElementById('errorModal').classList.add('hidden')">
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        @if (session('error'))
            <script>
                document.addEventListener("DOMContentLoaded", () => {
                    document.getElementById('errorModal').classList.remove('hidden');
                });
            </script>
        @endif

        <!-- Filters and Action Buttons -->
        <div class="filter-section mb-6">
            <div class="flex flex-col items-start justify-between gap-4 md:flex-row md:items-center">
                <!-- Action Buttons (Desktop) -->
                <div class="hidden flex-1 gap-2 sm:flex">
                    <button
                        class="modal-btn flex-1 rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700 md:text-base"
                        data-type="cashFlow">+ Cash Flow</button>
                    <button
                        class="modal-btn flex-1 rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700 md:text-base"
                        data-type="account">+ Account</button>
                    <button
                        class="modal-btn flex-1 rounded bg-yellow-500 px-4 py-2 text-sm text-white hover:bg-yellow-600 md:text-base"
                        data-type="category">+ Category</button>
                </div>
            </div>
        </div>


        <!-- Stats Cards -->
        <div class="mb-6 grid grid-cols-1 gap-4 md:mb-8 md:grid-cols-3 md:gap-6">
            <div class="stat-card income bg-white p-4 md:p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500">Total Pemasukan</p>
                        <p class="mt-1 text-xl font-bold text-gray-800 md:text-2xl">Rp
                            {{ number_format($totalMasuk, 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-lg bg-green-100 p-2 md:p-3">
                        <i class="fas fa-arrow-down text-lg text-green-600 md:text-xl"></i>
                    </div>
                </div>
            </div>

            <div class="stat-card expense bg-white p-4 md:p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500">Total Pengeluaran</p>
                        <p class="mt-1 text-xl font-bold text-gray-800 md:text-2xl">Rp
                            {{ number_format($totalKeluar, 0, ',', '.') }}
                        </p>
                    </div>
                    <div class="rounded-lg bg-red-100 p-2 md:p-3">
                        <i class="fas fa-arrow-up text-lg text-red-600 md:text-xl"></i>
                    </div>
                </div>
            </div>

            <div class="stat-card balance bg-white p-4 md:p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500">Saldo Akhir</p>
                        <p class="mt-1 text-xl font-bold text-gray-800 md:text-2xl">Rp
                            {{ number_format($saldo, 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-lg bg-blue-100 p-2 md:p-3">
                        <i class="fas fa-wallet text-lg text-blue-600 md:text-xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filter-section mb-6">
            <div class="flex flex-col items-start justify-between gap-4 md:flex-row md:items-center">
                <div class="flex w-full flex-col gap-3 sm:flex-row md:w-auto">
                    <!-- Account -->
                    <div class="w-full sm:w-48">
                        <label class="mb-1 block text-sm font-medium text-gray-700">Account</label>
                        <select
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-blue-500"
                            id="filterAccount">
                            <option value="">Semua Account</option>
                            @foreach ($accounts as $account)
                                <option value="{{ $account->kode_account }}"
                                    {{ request('kode_account') == $account->kode_account ? 'selected' : '' }}>
                                    {{ $account->nama_account }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Category -->
                    <div class="w-full sm:w-48">
                        <label class="mb-1 block text-sm font-medium text-gray-700">Kategori</label>
                        <select
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-blue-500"
                            id="filterCategory">
                            <option value="">Semua Kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->kode_kategori }}"
                                    {{ request('kode_kategori') == $category->kode_kategori ? 'selected' : '' }}>
                                    {{ $category->nama_kategori }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Time Filter -->
                    <div class="w-full sm:w-48">
                        <label class="mb-1 block text-sm font-medium text-gray-700">Waktu</label>
                        <select
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-blue-500"
                            id="filterTime">
                            <option value="">Semua Waktu</option>
                            <option value="daily" {{ request('filter') == 'daily' ? 'selected' : '' }}>Harian</option>
                            <option value="weekly" {{ request('filter') == 'weekly' ? 'selected' : '' }}>Mingguan</option>
                            <option value="monthly" {{ request('filter') == 'monthly' ? 'selected' : '' }}>Bulanan</option>
                        </select>
                    </div>

                    <!-- Custom Range -->
                    <div class="w-full sm:w-80">
                        <label class="mb-1 block text-sm font-medium text-gray-700">Custom Range</label>
                        <div class="flex gap-2">
                            <input
                                class="w-1/2 rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:ring-blue-500"
                                id="startDate" type="date" value="{{ request('start_date') }}">
                            <input
                                class="w-1/2 rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:ring-blue-500"
                                id="endDate" type="date" value="{{ request('end_date') }}">
                            {{-- <button class="rounded bg-blue-600 px-3 text-white" id="applyFiltersBtn"
                                type="button">Terapkan</button> --}}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Transaction List -->
        <div class="mb-8 overflow-hidden rounded-xl bg-white shadow">
            <div class="border-b border-gray-200 px-4 py-3 md:px-5 md:py-4">
                <h2 class="section-title text-base text-gray-800 md:text-lg">Riwayat Transaksi</h2>
            </div>

            <!-- Desktop Table View -->
            <div class="hidden overflow-x-auto md:block">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500"
                                scope="col">Tanggal</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500"
                                scope="col">Account</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500"
                                scope="col">Deskripsi</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500"
                                scope="col">Kategori</th>
                            <th class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500"
                                scope="col">Jumlah</th>
                            {{-- <th class="px-6 py-3 text-center text-xs font-medium uppercase tracking-wider text-gray-500"
                                scope="col">Aksi</th> --}}
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @foreach ($cashFlows as $cf)
                            @php
                                $isIncome = $cf->tipe === 'Pemasukan';
                                $displayJumlah =
                                    ($isIncome ? '+ ' : '- ') . 'Rp ' . number_format($cf->jumlah, 0, ',', '.');
                                $color = $isIncome ? 'text-green-600' : 'text-red-600';
                                $icon = $isIncome ? 'fas fa-arrow-down' : 'fas fa-arrow-up';
                                $account = $accounts->firstWhere('kode_account', $cf->kode_account);
                            @endphp
                            <tr class="transaction-item">
                                <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                    {{ $cf->tanggal->locale('id')->isoFormat('dddd, D MMMM YYYY HH:mm') }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900">
                                    {{ $account->nama_account ?? '-' }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    <div class="flex items-center">
                                        <i class="{{ $icon }} {{ $color }} mr-2"></i>
                                        {{ $cf->judul }}
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                    {{ $cf->category->nama_kategori ?? '-' }}
                                </td>
                                <td
                                    class="{{ $color }} whitespace-nowrap px-6 py-4 text-right text-sm font-medium">
                                    {{ $displayJumlah }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-center text-sm font-medium">
                                    <div class="flex justify-center space-x-2">

                                        <form class="inline"
                                            action="{{ route('cash_flows.destroyCashFlow', $cf->kode) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button class="text-red-600 hover:text-red-900" type="submit">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Mobile Card View -->
            <div class="divide-y divide-gray-200 md:hidden">
                @foreach ($cashFlows as $cf)
                    @php
                        $isIncome = $cf->tipe === 'Pemasukan';
                        $displayJumlah = ($isIncome ? '+ ' : '- ') . 'Rp ' . number_format($cf->jumlah, 0, ',', '.');
                        $color = $isIncome ? 'text-green-600' : 'text-red-600';
                        $bgColor = $isIncome ? 'bg-green-50' : 'bg-red-50';
                        $icon = $isIncome ? 'fas fa-arrow-down' : 'fas fa-arrow-up';
                        $label = $isIncome ? 'Pemasukan' : 'Pengeluaran';
                        $account = $accounts->firstWhere('kode_account', $cf->kode_account);
                    @endphp
                    <div class="mobile-card-transaction transaction-item p-4">
                        <!-- Judul di atas -->
                        <h3 class="w-56 truncate font-medium text-gray-900 sm:w-48" title="{{ $cf->judul }}">
                            {{ $cf->judul }}
                        </h3>
                        <div class="flex items-start justify-between">
                            <div class="flex items-center">
                                <div class="{{ $bgColor }} mr-3 rounded-lg p-2">
                                    <i class="{{ $icon }} {{ $color }}"></i>
                                </div>
                                <p class="text-sm text-gray-500">{{ $account->nama_account ?? '-' }}</p>
                            </div>
                            <div class="text-right">
                                <div class="{{ $color }} font-semibold">{{ $displayJumlah }}</div>
                                <div class="text-xs text-gray-500">
                                    {{ $cf->tanggal->locale('id')->isoFormat('dddd, D MMMM YYYY HH:mm') }}
                                </div>
                            </div>
                        </div>

                        <div class="mt-3 flex items-center justify-between">
                            <span
                                class="{{ $bgColor }} {{ $color }} inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium">
                                {{ $label }}
                            </span>
                            <div class="flex space-x-3">
                                <form action="{{ route('cash_flows.destroyCashFlow', $cf->kode) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-red-600 hover:text-red-800" type="submit">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>


            <!-- Pagination -->
            <div
                class="flex flex-col items-center justify-between border-t border-gray-200 bg-white px-4 py-3 md:flex-row md:px-5 md:py-4">
                <div class="text-sm text-gray-700">
                    Showing <span class="font-medium">1</span> to <span
                        class="font-medium">{{ $cashFlows->count() }}</span> of{' '}
                    <span class="font-medium">{{ $cashFlows->total() }}</span> results
                </div>
                <div class="mt-2 flex space-x-2 md:mt-0">
                    {{ $cashFlows->links() }}
                </div>
            </div>
        </div>
    </div>

    <!-- FAB for Mobile -->
    <div class="fixed bottom-24 right-6 z-50 md:hidden">
        <div class="fab-menu mb-3 hidden flex-col items-end space-y-3" id="fabMenu">
            <button
                class="modal-btn flex h-12 w-12 items-center justify-center rounded-full bg-blue-600 text-white shadow-lg transition-colors hover:bg-blue-700"
                data-type="cashFlow" title="Tambah Cash Flow">
                <i class="fas fa-money-bill-wave"></i>
            </button>
            <button
                class="modal-btn flex h-12 w-12 items-center justify-center rounded-full bg-green-600 text-white shadow-lg transition-colors hover:bg-green-700"
                data-type="account" title="Tambah Account">
                <i class="fas fa-user"></i>
            </button>
            <button
                class="modal-btn flex h-12 w-12 items-center justify-center rounded-full bg-yellow-500 text-white shadow-lg transition-colors hover:bg-yellow-600"
                data-type="category" title="Tambah Category">
                <i class="fas fa-tags"></i>
            </button>
        </div>

        <button
            class="flex h-14 w-14 items-center justify-center rounded-full bg-blue-600 text-white shadow-lg transition-all duration-300 hover:bg-blue-700"
            id="fabMain">
            <i class="fas fa-plus text-xl"></i>
        </button>
    </div>

    <!-- Modal -->
    <div class="fixed inset-0 z-50 hidden items-center justify-center bg-black bg-opacity-50 p-4" id="modal">
        <div class="modal-content relative w-full max-w-md rounded-xl bg-white shadow-xl">
            <div class="border-b border-gray-200 px-6 py-4">
                <h3 class="text-xl font-semibold text-gray-800" id="modalTitle"></h3>
            </div>
            <form class="px-6 py-4" id="modalForm" method="POST">
                @csrf
                <div class="space-y-4" id="modalContent"></div>
                <div class="mt-6 flex justify-end space-x-3">
                    <button
                        class="rounded-lg bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-gray-300"
                        id="modalClose" type="button">
                        Batal
                    </button>
                    <button
                        class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500"
                        type="submit">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // ==================== FAB ====================
            const fabMain = document.getElementById('fabMain');
            const fabMenu = document.getElementById('fabMenu');

            fabMain.addEventListener('click', () => {
                fabMenu.classList.toggle('hidden');
                if (!fabMenu.classList.contains('hidden')) {
                    fabMenu.classList.remove('hidden');
                    setTimeout(() => {
                        fabMenu.classList.add('visible');
                    }, 10);
                } else {
                    fabMenu.classList.remove('visible');
                    setTimeout(() => {
                        fabMenu.classList.add('hidden');
                    }, 300);
                }
            });

            // ==================== Modal ====================
            const modal = document.getElementById('modal');
            const modalTitle = document.getElementById('modalTitle');
            const modalContent = document.getElementById('modalContent');
            const modalForm = document.getElementById('modalForm');
            const modalClose = document.getElementById('modalClose');

            modalClose.addEventListener('click', () => modal.classList.add('hidden'));
            modal.addEventListener('click', e => {
                if (e.target === modal) modal.classList.add('hidden');
            });

            function openModal(type) {
                modal.classList.remove('hidden');

                if (type === 'cashFlow') {
                    modalTitle.textContent = 'Tambah Cash Flow';
                    modalForm.action = '{{ route('cash_flows.storeCashFlow') }}';
                    modalContent.innerHTML = `
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal</label>
                    <input name="tanggal" type="datetime-local" value="{{ date('Y-m-d\TH:i') }}" class="w-full rounded-lg border px-3 py-2 focus:ring-blue-500 focus:border-blue-500" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Account</label>
                    <select class="w-full rounded-lg border px-3 py-2 focus:ring-blue-500 focus:border-blue-500" name="kode_account" required>
                        @foreach ($accounts as $account)
                        <option value="{{ $account->kode_account }}">{{ $account->nama_account }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Kategori</label>
                    <select class="w-full rounded-lg border px-3 py-2 focus:ring-blue-500 focus:border-blue-500" name="kode_kategori">
                        @foreach ($categories->whereNotIn('kode_kategori', ['CAT001', 'CAT002', 'KTG003', 'KTG004']) as $category)
                        <option value="{{ $category->kode_kategori }}">{{ $category->nama_kategori }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tipe</label>
                    <select class="w-full rounded-lg border px-3 py-2 focus:ring-blue-500 focus:border-blue-500" name="tipe" required>
                        <option value="Pemasukan">Pemasukan</option>
                        <option value="Pengeluaran">Pengeluaran</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Jumlah</label>
                    <input class="w-full rounded-lg border px-3 py-2 focus:ring-blue-500 focus:border-blue-500" name="jumlah" type="number" min="0" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Judul</label>
                    <input class="w-full rounded-lg border px-3 py-2 focus:ring-blue-500 focus:border-blue-500" name="judul" type="text">
                </div>
            `;
                }

                if (type === 'account') {
                    modalTitle.textContent = 'Tambah Account';
                    modalForm.action = '{{ route('cash_flows.storeAccount') }}';
                    modalContent.innerHTML = `
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nama Account</label>
                    <input class="w-full rounded-lg border px-3 py-2 focus:ring-blue-500 focus:border-blue-500" name="nama_account" type="text" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Saldo Awal</label>
                    <input class="w-full rounded-lg border px-3 py-2 focus:ring-blue-500 focus:border-blue-500" name="saldo_awal" type="number" min="0" required>
                </div>
            `;
                }

                if (type === 'category') {
                    modalTitle.textContent = 'Tambah Category';
                    modalForm.action = '{{ route('cash_flows.storeCategory') }}';
                    modalContent.innerHTML = `
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nama Category</label>
                    <input class="w-full rounded-lg border px-3 py-2 focus:ring-blue-500 focus:border-blue-500" name="nama_kategori" type="text" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tipe</label>
                    <select class="w-full rounded-lg border px-3 py-2 focus:ring-blue-500 focus:border-blue-500" name="tipe" required>
                        <option value="Pemasukan">Pemasukan</option>
                        <option value="Pengeluaran">Pengeluaran</option>
                    </select>
                </div>
            `;
                }
            }

            document.querySelectorAll('.modal-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    openModal(this.dataset.type);
                    if (!fabMenu.classList.contains('hidden')) {
                        fabMenu.classList.remove('visible');
                        setTimeout(() => fabMenu.classList.add('hidden'), 300);
                    }
                });
            });

            // ==================== Filter ====================
            function applyFilters() {
                const account = document.getElementById('filterAccount')?.value;
                const category = document.getElementById('filterCategory')?.value;
                const filterTime = document.getElementById('filterTime')?.value;
                const startDate = document.getElementById('startDate')?.value;
                const endDate = document.getElementById('endDate')?.value;

                const url = new URL(window.location.href);

                // Account
                if (account) url.searchParams.set('kode_account', account);
                else url.searchParams.delete('kode_account');

                // Category
                if (category) url.searchParams.set('kode_kategori', category);
                else url.searchParams.delete('kode_kategori');

                // Custom Range > override filterTime jika ada
                if (startDate || endDate) {
                    url.searchParams.delete('filter'); // hapus daily/weekly/monthly
                    if (startDate) url.searchParams.set('start_date', startDate);
                    else url.searchParams.delete('start_date');

                    if (endDate) url.searchParams.set('end_date', endDate);
                    else url.searchParams.delete('end_date');
                } else {
                    // Gunakan preset waktu jika custom range kosong
                    if (filterTime) url.searchParams.set('filter', filterTime);
                    else url.searchParams.delete('filter');
                    url.searchParams.delete('start_date');
                    url.searchParams.delete('end_date');
                }

                // Reset pagination
                url.searchParams.delete('page');

                window.location.href = url.toString();
            }

            // Elemen yang memicu filter
            ['filterAccount', 'filterCategory', 'filterTime', 'startDate', 'endDate', 'applyFiltersBtn'].forEach(
                id => {
                    const el = document.getElementById(id);
                    if (!el) return;

                    if (el.tagName === 'INPUT' || el.tagName === 'SELECT') {
                        el.addEventListener('change', applyFilters);
                    }
                    if (el.tagName === 'BUTTON') {
                        el.addEventListener('click', applyFilters);
                    }
                });


        });
    </script>
@endsection
