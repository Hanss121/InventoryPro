@extends('layouts.app')

@section('content')
    <!-- Header -->
    <div class="mb-4 md:mb-6">
        <h3 class="text-xl font-bold text-gray-800 md:text-2xl">📦 Riwayat Purchase</h3>
        <p class="text-xs text-gray-500 md:text-sm">Kelola riwayat pembelian produk Anda</p>
    </div>
    @if ($errors->any())
        <div class="mb-4 rounded-lg bg-red-100 p-4 text-red-700">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('modal_error'))
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-40" id="errorModal">
            <div class="w-96 rounded-lg bg-white p-6 shadow-lg">
                <h3 class="mb-4 text-lg font-bold text-red-600">Saldo Tidak Cukup</h3>
                <p class="text-gray-700">{{ session('modal_error') }}</p>
                <div class="mt-6 text-right">
                    <button class="rounded-lg bg-red-600 px-4 py-2 text-white hover:bg-red-700"
                        onclick="document.getElementById('errorModal').remove()">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- Search, Filter, Tambah Purchase -->
    <div class="mb-4 flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
        <!-- Search & Filter Container -->
        <div class="flex w-full gap-2 md:w-1/2">
            <!-- Search -->
            <form class="relative flex-1" action="{{ route('purchases.index') }}" method="GET">
                <i class="fa fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                <input
                    class="w-full rounded-lg border border-gray-300 py-1.5 pl-9 pr-3 text-sm shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-400 md:py-2 md:pl-10 md:pr-4"
                    name="q" type="text" value="{{ request('q') }}" placeholder="Cari purchase...">
            </form>

            <!-- Status Filter -->
            <form class="w-36 flex-shrink-0" method="GET">
                <label class="sr-only" for="status_transaksi">Filter Status Transaksi</label>
                <select
                    class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm transition focus:border-blue-500 focus:ring-1 focus:ring-blue-400"
                    id="status_transaksi" name="status_transaksi" onchange="this.form.submit()">
                    <option value="">-- Semua Status --</option>
                    <option value="AKTIF" {{ request('status_transaksi') == 'AKTIF' ? 'selected' : '' }}>AKTIF</option>
                    <option value="BATAL" {{ request('status_transaksi') == 'BATAL' ? 'selected' : '' }}>BATAL</option>
                </select>
            </form>
        </div>

        <!-- Tambah Purchase Button -->
        <div class="hidden justify-end sm:flex md:ml-4 md:justify-start">
            <button
                class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-blue-700"
                onclick="openModal('addPurchaseModal')">
                <i class="fa fa-plus"></i> Tambah Purchase
            </button>
        </div>
    </div>





    <!-- Tabel Desktop -->
    <div class="hidden overflow-x-auto md:block">
        <table class="w-full min-w-[800px] border-collapse rounded-lg border border-gray-200 text-sm shadow-sm">
            <thead class="bg-gray-100 text-xs uppercase text-gray-600">
                <tr>
                    <th class="px-3 py-2 text-left">Kode Purchase</th>
                    <th class="px-3 py-2 text-left">Tanggal</th>
                    <th class="px-3 py-2 text-left">Supplier</th>
                    <th class="px-3 py-2 text-right">Total</th>
                    <th class="px-3 py-2 text-center">Status Pembayaran</th> <!-- tambahan -->
                    <th class="px-3 py-2 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-green-50 bg-white">
                @forelse($purchases as $purchase)
                    <tr class="hover:bg-green-50">
                        <td class="px-3 py-2 font-medium">{{ $purchase->kode_purchase }}</td>
                        <td class="px-3 py-2">
                            {{ \Carbon\Carbon::parse($purchase->tanggal_purchase)->format('d-m-Y H:i') }}
                        </td>
                        <td class="px-3 py-2 text-gray-600">{{ $purchase->supplier }}</td>
                        <td class="px-3 py-2 text-right">Rp
                            {{ number_format($purchase->products->sum('pivot.total'), 0, ',', '.') }}</td>
                        <td class="px-3 py-2 text-center">
                            @if ($purchase->status_pembayaran == 'LUNAS')
                                <span class="rounded-full bg-green-100 px-2 py-1 text-xs text-green-700">LUNAS</span>
                            @else
                                <span class="rounded-full bg-yellow-100 px-2 py-1 text-xs text-yellow-700">PENDING</span>
                            @endif
                        </td>
                        <td class="space-x-1 px-3 py-2 text-center">
                            <button class="detailPurchaseBtn rounded bg-blue-100 px-2 py-1 text-xs text-blue-700"
                                onclick="openModal('detailPurchaseModal-{{ $purchase->kode_purchase }}')">
                                Detail
                            </button>

                            @if ($purchase->status_transaksi == 'AKTIF')
                                <form class="inline" action="{{ route('purchases.destroy', $purchase) }}" method="POST"
                                    onsubmit="return confirm('Yakin ingin Membatalkan purchase ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="rounded bg-red-100 px-2 py-1 text-xs text-red-700">Batal</button>
                                </form>
                            @else
                                <form class="inline" action="{{ route('purchases.forceDelete', $purchase) }}"
                                    method="POST"
                                    onsubmit="return confirm('Yakin ingin Menghapus purchase ini secara permanen?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="rounded bg-gray-100 px-2 py-1 text-xs text-gray-700">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="px-3 py-2 text-center text-gray-500" colspan="6">Tidak ada data purchase.</td>
                    </tr>
                @endforelse
            </tbody>

        </table>
        <div class="mt-4">
            {{ $purchases->appends(request()->except('page'))->links() }}
        </div>
    </div>

    <!-- Mobile List -->
    <div class="mt-3 space-y-2 md:hidden">
        @forelse($purchases as $purchase)
            <div class="relative rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="font-medium text-gray-800">{{ $purchase->kode_purchase }}</span>
                    <span
                        class="text-[11px] text-gray-500">{{ \Carbon\Carbon::parse($purchase->tanggal_purchase)->format('d-m-Y') }}</span>
                </div>
                <span class="mt-1 block truncate text-[11px] text-gray-600">Supplier: {{ $purchase->supplier }}</span>
                <span class="mt-1 block text-[11px] font-semibold text-gray-600">
                    Total: Rp {{ number_format($purchase->products->sum('pivot.total'), 0, ',', '.') }}
                </span>
                <span class="mt-1 block text-[11px] font-semibold">
                    Status Pembayaran:
                    @if ($purchase->status_pembayaran == 'LUNAS')
                        <span class="rounded-full bg-green-100 px-2 py-1 text-xs text-green-700">LUNAS</span>
                    @else
                        <span class="rounded-full bg-yellow-100 px-2 py-1 text-xs text-yellow-700">PENDING</span>
                    @endif
                </span>

                <div class="absolute bottom-2 right-2 flex gap-2">
                    <button class="detailPurchaseBtn rounded-full bg-blue-100 p-2 text-blue-600 hover:bg-blue-200"
                        onclick="openModal('detailPurchaseModal-{{ $purchase->kode_purchase }}')">
                        <i class="fas fa-info-circle text-sm"></i>
                    </button>
                    <form action="{{ route('purchases.destroy', $purchase) }}" method="POST"
                        onsubmit="return confirm('Yakin ingin menghapus purchase ini?')">
                        @csrf
                        @method('DELETE')
                        <button class="rounded-full bg-red-100 p-2 text-red-600 hover:bg-red-200">
                            <i class="fas fa-trash text-sm"></i>
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <p class="text-center text-gray-500">Tidak ada data purchase.</p>
        @endforelse
    </div>

    <!-- FAB Mobile -->
    <div class="fixed bottom-24 right-5 z-50 flex flex-col items-end gap-3 md:hidden">
        <button
            class="flex h-14 w-14 items-center justify-center rounded-full bg-blue-600 text-white shadow-lg hover:bg-blue-700"
            onclick="openModal('addPurchaseModal')">
            <i class="fa fa-plus text-lg"></i>
        </button>
    </div>



    <!-- Include Add Purchase Modal -->
    @include('purchases._modal_add')

    @foreach ($purchases as $purchase)
        <div class="fixed inset-0 z-50 hidden bg-black bg-opacity-50"
            id="detailPurchaseModal-{{ $purchase->kode_purchase }}">
            <div class="absolute inset-0 flex items-center justify-center p-4">
                <div
                    class="max-h-[90vh] w-full max-w-2xl scale-95 transform overflow-auto rounded-lg bg-white p-6 shadow-lg transition-all">

                    <!-- Header -->
                    <div class="flex items-center justify-between border-b pb-3">
                        <h5 class="text-lg font-semibold">Detail Purchase - {{ $purchase->kode_purchase }}</h5>
                        <button class="text-gray-400 hover:text-gray-600"
                            onclick="closeModal('detailPurchaseModal-{{ $purchase->kode_purchase }}')">&times;</button>
                    </div>

                    <!-- Info Purchase -->
                    <div class="mt-4 grid grid-cols-1 gap-3 text-sm md:grid-cols-2 md:text-base">
                        <div class="flex justify-between md:block">
                            <span class="font-semibold text-gray-700">Kode Purchase:</span>
                            <span class="text-gray-800 md:inline">{{ $purchase->kode_purchase }}</span>
                        </div>
                        <div class="flex justify-between md:block">
                            <span class="font-semibold text-gray-700">Tanggal:</span>
                            <span
                                class="text-gray-800 md:inline">{{ $purchase->tanggal_purchase->format('d-m-Y') }}</span>
                        </div>
                        <div class="flex justify-between md:block">
                            <span class="font-semibold text-gray-700">Supplier:</span>
                            <span class="text-gray-800 md:inline">{{ $purchase->supplier }}</span>
                        </div>
                        <div class="flex justify-between md:block">
                            <span class="font-semibold text-gray-700">Status Pembayaran:</span>
                            <span class="md:inline">
                                @if ($purchase->status_pembayaran == 'LUNAS')
                                    <span class="rounded-full bg-green-100 px-2 py-1 text-xs text-green-700">LUNAS</span>
                                @else
                                    <span
                                        class="rounded-full bg-yellow-100 px-2 py-1 text-xs text-yellow-700">PENDING</span>
                                @endif
                            </span>
                        </div>
                        <div class="flex justify-between md:block">
                            <span class="font-semibold text-gray-700">Total Purchase:</span>
                            <span class="font-bold text-green-600 md:inline">Rp
                                {{ number_format($purchase->products->sum(fn($p) => $p->pivot->total), 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <!-- Tabel Produk -->
                    <h5 class="mb-3 mt-6 text-lg font-semibold text-gray-800">Produk</h5>
                    <div class="overflow-x-auto rounded-lg border border-gray-200 shadow-sm">
                        <table class="w-full min-w-[600px] text-sm md:text-base">
                            <thead class="bg-gray-50 text-xs uppercase text-gray-600 md:text-sm">
                                <tr>
                                    <th class="px-4 py-2 text-left">Nama Produk</th>
                                    <th class="px-4 py-2 text-center">Jumlah</th>
                                    <th class="px-4 py-2 text-right">Harga Beli (Rp)</th>
                                    <th class="px-4 py-2 text-right">Total (Rp)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach ($purchase->products as $product)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-2 text-gray-800">{{ $product->nama_produk }}</td>
                                        <td class="px-4 py-2 text-center text-gray-700">{{ $product->pivot->jumlah }}</td>
                                        <td class="px-4 py-2 text-right text-gray-700">
                                            {{ number_format($product->pivot->harga_beli, 0, ',', '.') }}</td>
                                        <td class="px-4 py-2 text-right font-semibold text-gray-800">
                                            {{ number_format($product->pivot->total, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td class="px-4 py-2 text-right font-semibold" colspan="3">Grand Total</td>
                                    <td class="px-4 py-2 text-right font-bold text-green-600">Rp
                                        {{ number_format($purchase->products->sum(fn($p) => $p->pivot->total), 0, ',', '.') }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <!-- Tabel Pembayaran Bertahap -->
                    <h5 class="mb-3 mt-6 text-lg font-semibold text-gray-800">Pembayaran</h5>
                    <div class="overflow-x-auto rounded-lg border border-gray-200 shadow-sm">
                        <table class="w-full text-sm md:text-base">
                            <thead class="bg-gray-50 text-xs uppercase text-gray-600 md:text-sm">
                                <tr>
                                    <th class="px-4 py-2 text-left">Tanggal Bayar</th>
                                    <th class="px-4 py-2 text-left">Akun</th>
                                    <th class="px-4 py-2 text-right">Jumlah (Rp)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @forelse($purchase->payments as $payment)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-2 text-gray-800">{{ $payment->tanggal_bayar->format('d-m-Y') }}
                                        </td>
                                        <td class="px-4 py-2 text-gray-700">{{ $payment->account->nama_account }}</td>
                                        <td class="px-4 py-2 text-right text-gray-800">
                                            {{ number_format($payment->jumlah, 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td class="px-4 py-2 text-center text-gray-500" colspan="3">Belum ada
                                            pembayaran</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td class="px-4 py-2 text-right font-semibold" colspan="2">Total Bayar</td>
                                    <td class="px-4 py-2 text-right font-bold text-green-600">Rp
                                        {{ number_format($purchase->payments->sum('jumlah'), 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td class="px-4 py-2 text-right font-semibold" colspan="2">Sisa Bayar</td>
                                    <td class="px-4 py-2 text-right font-bold text-red-600">Rp
                                        {{ number_format($purchase->products->sum(fn($p) => $p->pivot->total) - $purchase->payments->sum('jumlah'), 0, ',', '.') }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <!-- Form Pembayaran Bertahap (hanya jika PENDING) -->
                    @if ($purchase->status_pembayaran == 'PENDING')
                        <h5 class="mb-3 mt-6 text-lg font-semibold text-gray-800">Bayar Purchase</h5>
                        <form action="{{ route('purchases.bayar.submit', $purchase->kode_purchase) }}" method="POST">
                            @csrf
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Jumlah Bayar</label>
                                    <input
                                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-400"
                                        name="jumlah" type="number" min="1"
                                        max="{{ $purchase->products->sum(fn($p) => $p->pivot->total) - $purchase->payments->sum('jumlah') }}"
                                        required>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Tanggal Bayar</label>
                                    <input
                                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-400"
                                        name="tanggal_bayar" type="date" value="{{ date('Y-m-d') }}" required>
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700">Akun Pembayaran</label>
                                    <select
                                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-400"
                                        name="kode_account" required>
                                        @foreach ($accounts as $account)
                                            <option value="{{ $account->kode_account }}">{{ $account->nama_account }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="mt-4 flex justify-end gap-3">
                                <button
                                    class="rounded-lg bg-green-600 px-4 py-2 text-sm font-medium text-white shadow hover:bg-green-700"
                                    type="submit">Bayar</button>
                                <button
                                    class="rounded-lg bg-gray-400 px-4 py-2 text-sm font-medium text-white shadow hover:bg-gray-500"
                                    type="button"
                                    onclick="closeModal('detailPurchaseModal-{{ $purchase->kode_purchase }}')">Batal</button>
                            </div>
                        </form>
                    @endif

                </div>
            </div>
        </div>
    @endforeach

@endsection
@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // =====================
            // Bagian Add Purchase
            // =====================
            const addRowBtn = document.getElementById('addRow');
            const tableBody = document.getElementById('productsTableBody');
            let rowIndex = 0;
            const products = @json($products);

            function createRow() {
                const row = document.createElement('tr');
                row.innerHTML = `
            <td colspan="5" class="py-3 px-3">
                <select name="products[${rowIndex}][kode_produk]" 
                        class="productSelect py-3 select2 block w-full rounded-md border-gray-300 shadow-sm mb-2 text-xs" 
                        required>
                    <option value="">Pilih Produk</option>
                    ${products.map(p => `
                                                                                                                                                <option value="${p.kode_produk}" 
                                                                                                                                                        data-harga="${p.harga_beli}" 
                                                                                                                                                        data-stok="${p.stok}">
                                                                                                                                                    ${p.nama_produk} (Stok: ${p.stok})
                                                                                                                                                </option>
                                                                                                                                            `).join('')}                                                                                                                             
                </select>

                <div class="grid grid-cols-4 mt-3 gap-2">
                    <div>
                        <input type="number" name="products[${rowIndex}][jumlah]" 
                               class="jumlah border border-2 text-center py-2 block w-full rounded-md border-gray-300 shadow-sm text-xs" 
                               value="1" min="1" required>
                    </div>
                    <div>
                        <input type="number" name="products[${rowIndex}][harga_beli]" 
                               class="harga border border-2 text-center py-2 block w-full rounded-md border-gray-300 shadow-sm text-xs" 
                               step="0.01" readonly>
                    </div>
                    <div>
                        <input type="number" name="products[${rowIndex}][total]" 
                               class="total border border-2 text-center py-2 block w-full rounded-md border-gray-300 shadow-sm text-xs" 
                               step="0.01" readonly>
                    </div>
                    <div>
                        <button type="button" 
                                class="removeRow rounded bg-red-500 px-2 py-2 text-white font-semibold hover:bg-red-400 w-full text-xs">
                            Hapus
                        </button>
                    </div>
                </div>
            </td>
        `;
                tableBody.appendChild(row);
                $(row).find('.select2').select2({
                    dropdownParent: $('#addPurchaseModal'),
                    placeholder: "Cari produk...",
                    allowClear: true
                });

                const productSelect = row.querySelector('.productSelect');
                const jumlahInput = row.querySelector('.jumlah');
                const hargaInput = row.querySelector('.harga');
                const totalInput = row.querySelector('.total');

                function updateRowTotal() {
                    const selected = productSelect.querySelector('option:checked');
                    if (!selected || !selected.value) {
                        hargaInput.value = '';
                        totalInput.value = '';
                        return;
                    }

                    const harga = parseFloat(selected.getAttribute('data-harga') || 0);
                    let jumlah = parseInt(jumlahInput.value || 0);

                    if (jumlah < 1 || isNaN(jumlah)) {
                        jumlah = 1;
                        jumlahInput.value = 1;
                    }

                    hargaInput.value = harga.toFixed(2);
                    totalInput.value = (harga * jumlah).toFixed(2);
                }

                $(productSelect).on('change', updateRowTotal);
                jumlahInput.addEventListener('input', updateRowTotal);

                row.querySelector('.removeRow').addEventListener('click', () => {
                    row.remove();
                });

                rowIndex++;
            }

            addRowBtn.addEventListener('click', createRow);
        });

        // Modal helper functions
        function openModal(id) {
            const modal = document.getElementById(id);
            modal.classList.remove('hidden');
            modal.classList.add('flex'); // pastikan modal menggunakan flex
            setTimeout(() => {
                modal.firstElementChild.classList.remove('scale-95');
                modal.firstElementChild.classList.add('scale-100');
            }, 10);
        }

        function closeModal(id) {
            const modal = document.getElementById(id);
            modal.firstElementChild.classList.remove('scale-100');
            modal.firstElementChild.classList.add('scale-95');
            setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }, 200);
        }
    </script>
@endsection
