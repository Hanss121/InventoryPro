@extends('layouts.app')
<style>
    [x-cloak] {
        display: none !important;
    }
</style>
@section('content')
    <div class="mb-4">
        <h3 class="text-xl font-bold text-gray-800 md:text-2xl">💰 Riwayat Transaksi</h3>
        <p class="text-xs text-gray-500 md:text-sm">Kelola semua transaksi inventori Anda dengan mudah</p>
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

    <div class="mb-2 hidden gap-2 md:flex">
        <a class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-blue-700 focus:ring-2 focus:ring-blue-400"
            href="{{ route('transactions.selectProducts') }}">
            <i class="fa fa-plus"></i> Tambah Transaksi
        </a>
        <!-- Search -->
        <form class="relative mt-2 w-full md:mt-0 md:w-1/2" id="filterForm" action="{{ route('transactions.index') }}"
            method="GET">
            <i class="fa fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
            <input
                class="w-full rounded-lg border border-gray-300 bg-white py-2 pl-10 pr-4 text-sm shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-400"
                name="q" type="text" value="{{ request('q') }}" placeholder="Cari kode, tipe, atau status...">
        </form>
    </div>
    @if (session('statusError'))
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-40" id="errorModal"
            onclick="if(event.target.id === 'errorModal') closeErrorModal()">
            <div class="w-96 rounded-lg bg-white p-6 shadow-lg">
                <div class="flex items-center gap-3 border-b border-gray-200 pb-3">
                    <i class="fas fa-exclamation-circle text-2xl text-red-500"></i>
                    <h3 class="text-lg font-bold text-gray-800">Gagal Update Status</h3>
                </div>
                <div class="mt-4 text-sm text-gray-600">
                    {{ session('statusError') }}
                </div>
                <div class="mt-6 flex justify-end">
                    <button class="rounded bg-red-600 px-4 py-2 text-white hover:bg-red-700" onclick="closeErrorModal()">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif


    <div class="mb-4 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <div class="flex w-full flex-row flex-wrap gap-2 sm:flex-nowrap sm:gap-3">
            <select
                class="min-w-[120px] flex-1 rounded border border-blue-500 bg-white px-2 py-1 text-center text-sm shadow-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-400"
                name="status" form="filterForm" onchange="this.form.submit()">
                <option value="">Semua Pembayaran</option>
                <option value="LUNAS" {{ request('status') == 'LUNAS' ? 'selected' : '' }}>LUNAS</option>
                <option value="PENDING" {{ request('status') == 'PENDING' ? 'selected' : '' }}>PENDING</option>
            </select>

            <select
                class="min-w-[120px] flex-1 rounded border border-green-500 bg-white px-2 py-1 text-center text-sm shadow-sm focus:border-green-500 focus:ring-1 focus:ring-green-400"
                name="transaction_status" form="filterForm" onchange="this.form.submit()">
                <option value="AKTIF" {{ request('transaction_status', 'AKTIF') == 'AKTIF' ? 'selected' : '' }}>AKTIF
                </option>
                <option value="BATAL" {{ request('transaction_status') == 'BATAL' ? 'selected' : '' }}>BATAL</option>
                <option value="">Semua</option>
            </select>

            <!-- Range -->
            <div class="mt-2 flex flex-wrap gap-1 sm:mt-0 md:gap-2">
                @foreach (['daily' => 'Harian', 'weekly' => 'Mingguan', 'monthly' => 'Bulanan', 'all' => 'Semua'] as $key => $label)
                    <a class="{{ request('range', 'daily') == $key ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700' }} rounded px-3 py-1 text-sm"
                        href="{{ route('transactions.index', array_merge(request()->except('page'), ['range' => $key])) }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <!-- Custom Date Filter -->
            <div class="mt-2 flex gap-1 sm:mt-0">
                <input class="rounded border border-gray-300 px-2 py-1 text-sm shadow-sm" name="start_date"
                    form="filterForm" type="date" value="{{ request('start_date') }}">
                <input class="rounded border border-gray-300 px-2 py-1 text-sm shadow-sm" name="end_date" form="filterForm"
                    type="date" value="{{ request('end_date') }}">
                <button class="rounded bg-blue-500 px-3 py-1 text-sm text-white hover:bg-blue-600" form="filterForm"
                    type="submit">
                    Filter
                </button>
            </div>
        </div>

    </div>
    <!-- Statistik -->
    <div class="mb-2 flex flex-wrap justify-between gap-2 rounded bg-gray-50 px-3 py-2 text-sm shadow-sm">
        <span>Total: <span class="font-semibold">Rp {{ number_format($totalTransaksiHariIni, 0, ',', '.') }}</span></span>
        <span>Jumlah: <span class="font-semibold">{{ $jumlahTransaksiHariIni }}</span></span>
    </div>

    <!-- Table Desktop -->
    <div class="hidden overflow-x-auto rounded-lg bg-white shadow md:block">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-500">Return</th>
                    {{-- <th class="px-4 py-2 text-left text-sm font-medium text-gray-500">Kode</th> --}}
                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-500">Tanggal</th>
                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-500">Status Barang</th>
                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-500">Tipe</th>
                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-500">Pembayaran</th>
                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-500">Total</th>
                    @if (Auth::user()->role === 'admin')
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-500">Laba</th>
                    @endif
                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-500">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($transactions as $transaction)
                    @php
                        $subtotal = $transaction->products->sum(fn($p) => $p->pivot->total);
                        $totalModal = $transaction->products->sum(
                            fn($p) => ($p->pivot->harga_modal ?? 0) * $p->pivot->jumlah,
                        );
                        $diskon = $transaction->diskon_transaksi ?? 0;
                        $ongkir = $transaction->ongkir ?? 0;
                        $totalTransaksi = $subtotal - $diskon + $ongkir;
                        $laba = $totalTransaksi - $totalModal;
                        $statusBarang = $transaction->status_barang ?? 'antri';

                        $statusClasses = [
                            'pre-order' => 'bg-purple-100 text-purple-600 hover:bg-purple-200',
                            'antri' => 'bg-red-100 text-red-600 hover:bg-red-200',
                            'kirim' => 'bg-yellow-100 text-yellow-600 hover:bg-yellow-200',
                            'diambil' => 'bg-green-100 text-green-600 hover:bg-green-200',
                        ];

                        $statusIcons = [
                            'pre-order' => 'fa-box-open',
                            'antri' => 'fa-clock',
                            'kirim' => 'fa-truck',
                            'diambil' => 'fa-check-circle',
                        ];

                        $statusClass = $statusClasses[$statusBarang] ?? 'bg-gray-100 text-gray-600 hover:bg-gray-200';
                        $statusIcon = $statusIcons[$statusBarang] ?? 'fa-question-circle';
                    @endphp
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-2 text-sm">
                            @if ($transaction->returns->count() > 0)
                                <span class="rounded bg-red-100 px-2 py-1 text-red-600">
                                    {{ $transaction->returns->sum('jumlah') }} item
                                </span>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        {{-- <td class="px-4 py-2 text-sm">{{ $transaction->kode_transaksi }}</td> --}}
                        <td class="px-4 py-2 text-sm">
                            {{ \Carbon\Carbon::parse($transaction->tanggal_transaksi)->translatedFormat('d F Y H:i') }}
                        </td>
                        <td class="px-4 py-2">
                            <button class="{{ $statusClass }} flex items-center gap-2 rounded px-2 py-1 font-medium"
                                type="button" x-data
                                @click="$dispatch('open-status-modal', { kode: '{{ $transaction->kode_transaksi }}', status: '{{ $statusBarang }}' })">
                                <i class="fas {{ $statusIcon }}"></i>
                                <span>{{ ucfirst($statusBarang) }}</span>
                            </button>
                        </td>
                        <td class="px-4 py-2 text-sm">{{ $transaction->tipe_transaksi }}</td>
                        <td class="px-4 py-2">
                            <span
                                class="{{ $transaction->status_pembayaran === 'LUNAS' ? 'bg-green-500' : 'bg-yellow-500' }} rounded-full px-2 py-1 text-xs font-semibold text-white">
                                {{ $transaction->status_pembayaran }}
                            </span>
                        </td>
                        <td class="px-4 py-2 text-sm">Rp {{ number_format($totalTransaksi, 0, ',', '.') }}</td>
                        @if (Auth::user()->role === 'admin')
                            <td class="px-4 py-2 text-sm font-semibold text-indigo-700">
                                Rp {{ number_format($laba, 0, ',', '.') }}
                            </td>
                        @endif
                        <td class="flex gap-1 px-4 py-2">
                            <!-- Detail -->
                            <button class="rounded bg-blue-100 px-2 py-1 text-blue-600 hover:bg-blue-200" type="button"
                                onclick="openTransactionModal('{{ $transaction->kode_transaksi }}')">
                                <i class="fa fa-eye"></i>
                            </button>

                            <!-- Return -->
                            @if (
                                $transaction->status_transaksi === 'AKTIF' &&
                                    $transaction->returns->sum('jumlah') < $transaction->products->sum('pivot.jumlah'))
                                <a class="rounded bg-purple-100 px-2 py-1 text-purple-600 hover:bg-purple-200"
                                    href="{{ route('returns.create', $transaction->kode_transaksi) }}">
                                    <i class="fa fa-undo"></i> Return
                                </a>
                            @endif

                            <!-- Batal / Hapus -->
                            @if ($transaction->status_transaksi === 'AKTIF')
                                <form action="{{ route('transactions.cancel', $transaction->kode_transaksi) }}"
                                    method="POST" onsubmit="return confirm('Yakin ingin membatalkan transaksi ini?')">
                                    @csrf @method('PATCH')
                                    <button class="rounded bg-yellow-100 px-2 py-1 text-yellow-600 hover:bg-yellow-200">
                                        <i class="fa fa-times"></i> Batal
                                    </button>
                                </form>
                            @elseif($transaction->status_transaksi === 'BATAL')
                                <form action="{{ route('transactions.destroy', $transaction->kode_transaksi) }}"
                                    method="POST" onsubmit="return confirm('Hapus permanen transaksi ini?')">
                                    @csrf @method('DELETE')
                                    <button class="rounded bg-red-100 px-2 py-1 text-red-600 hover:bg-red-200">
                                        <i class="fa fa-trash"></i> Hapus
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="px-4 py-2 text-center text-gray-500" colspan="8">Tidak ada transaksi</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="mt-4">
            {{ $transactions->appends(request()->except('page'))->links() }}
        </div>
    </div>


    @forelse ($transactions as $transaction)
        @php
            $subtotal = $transaction->products->sum(fn($p) => $p->pivot->total);
            $totalModal = $transaction->products->sum(fn($p) => ($p->pivot->harga_modal ?? 0) * $p->pivot->jumlah);
            $diskon = $transaction->diskon_transaksi ?? 0;
            $ongkir = $transaction->ongkir ?? 0;
            $totalTransaksi = $subtotal - $diskon + $ongkir;
            $laba = $totalTransaksi - $totalModal;
            $statusBarang = $transaction->status_barang ?? 'antri';
            $hasReturn = $transaction->returns->sum('jumlah') > 0;

            $statusClasses = [
                'pre-order' => 'bg-purple-100 text-purple-600 hover:bg-purple-200',
                'antri' => 'bg-red-100 text-red-600 hover:bg-red-200',
                'kirim' => 'bg-yellow-100 text-yellow-600 hover:bg-yellow-200',
                'diambil' => 'bg-green-100 text-green-600 hover:bg-green-200',
            ];

            $statusIcons = [
                'pre-order' => 'fa-box-open',
                'antri' => 'fa-clock',
                'kirim' => 'fa-truck',
                'diambil' => 'fa-check-circle',
            ];

            $statusClass = $statusClasses[$statusBarang] ?? 'bg-gray-100 text-gray-600 hover:bg-gray-200';
            $statusIcon = $statusIcons[$statusBarang] ?? 'fa-question-circle';
        @endphp

        <!-- Mobile Card -->
        <div class="relative m-0 mb-2 overflow-hidden rounded-lg bg-white shadow sm:hidden" x-data="{ startX: 0, endX: 0, open: false }"
            x-on:touchstart="startX = $event.touches[0].clientX"
            x-on:touchend="
        endX = $event.changedTouches[0].clientX;
        if (startX - endX > 50) open = true;
        if (endX - startX > 50) open = false;
            ">

            <!-- Tombol Aksi (belakang card) -->
            <div class="absolute inset-0 z-0 flex items-center justify-end gap-2 bg-gray-100 pr-2 transition-all duration-300"
                :class="open ? 'translate-x-0' : 'translate-x-full'">
                <!-- Return -->
                @if (
                    $transaction->status_transaksi === 'AKTIF' &&
                        $transaction->returns->sum('jumlah') < $transaction->products->sum('pivot.jumlah'))
                    <a class="rounded bg-purple-500 px-3 py-2 text-white hover:bg-purple-600"
                        href="{{ route('returns.create', $transaction->kode_transaksi) }}" @click.stop>
                        <i class="fa fa-undo"></i>
                    </a>
                @endif

                <!-- Update Status -->
                <button class="rounded bg-blue-500 px-3 py-2 text-white hover:bg-blue-600 active:bg-blue-700"
                    type="button" x-data
                    @click.stop="$dispatch('open-status-modal', { kode: '{{ $transaction->kode_transaksi }}', status: '{{ $statusBarang }}' })">
                    <i class="fas fa-sync-alt"></i>
                </button>

                <!-- Batal / Hapus -->
                @if ($transaction->status_transaksi === 'AKTIF')
                    <form action="{{ route('transactions.cancel', $transaction->kode_transaksi) }}" method="POST"
                        onsubmit="return confirm('Yakin ingin membatalkan transaksi ini?')" @click.stop>
                        @csrf @method('PATCH')
                        <button class="rounded bg-yellow-500 px-3 py-2 text-white hover:bg-yellow-600">
                            <i class="fa fa-times"></i>
                        </button>
                    </form>
                @elseif($transaction->status_transaksi === 'BATAL')
                    <form action="{{ route('transactions.destroy', $transaction->kode_transaksi) }}" method="POST"
                        onsubmit="return confirm('Hapus permanen transaksi ini?')" @click.stop>
                        @csrf @method('DELETE')
                        <button class="rounded bg-red-500 px-3 py-2 text-white hover:bg-red-600">
                            <i class="fa fa-trash"></i>
                        </button>
                    </form>
                @endif
            </div>

            <!-- Konten Card -->
            <div class="{{ $hasReturn ? 'bg-orange-50' : 'bg-white' }} relative m-0 overflow-hidden rounded-lg p-2 shadow sm:hidden"
                :class="open ? '-translate-x-40' : 'translate-x-0'"
                @click="openTransactionModal('{{ $transaction->kode_transaksi }}')">

                <!-- Baris atas: Nama + Tanggal + Status -->
                <div class="flex items-center justify-between gap-2">
                    <!-- Tanggal -->
                    <span class="w-[35%] text-center text-xs text-gray-500 sm:text-sm">
                        {{ \Carbon\Carbon::parse($transaction->tanggal_transaksi)->translatedFormat('d F Y H:i') }}
                    </span>
                    <!-- Nama Pembeli -->
                    <p class="w-[40%] truncate text-sm font-semibold text-blue-600 sm:text-base">
                        {{ $transaction->nama_pembeli ?? 'Tanpa Nama' }}
                    </p>

                    <!-- Status Pembayaran -->
                    <span
                        class="{{ $transaction->status_pembayaran === 'LUNAS' ? 'bg-green-500' : 'bg-yellow-500' }} w-[25%] rounded-full px-2 py-0.5 text-center text-[10px] font-semibold text-white sm:text-xs">
                        {{ $transaction->status_pembayaran }}
                    </span>
                </div>

                <!-- Total, Status Barang, dan Laba -->
                <div class="mt-1 flex items-center justify-between gap-2 sm:mt-2">
                    <!-- Total -->
                    <p class="w-[40%] text-sm font-medium text-gray-800 sm:text-base">
                        Rp {{ number_format($totalTransaksi, 0, ',', '.') }}
                    </p>

                    <!-- Status Barang -->
                    <span
                        class="{{ $statusClass }} sm:text-md flex w-[35%] items-center justify-center gap-1 rounded px-1.5 py-0.5 text-center text-[10px] font-medium sm:px-2 sm:py-1">
                        <i class="fas {{ $statusIcon }} sm:text-md text-[10px]"></i>
                        {{ ucfirst($statusBarang) }}
                    </span>

                    <!-- Laba -->
                    @if (Auth::user()->role === 'admin')
                        <p class="w-[25%] text-right text-xs font-medium text-indigo-800 sm:text-base">
                            Rp {{ number_format($laba, 0, ',', '.') }}
                        </p>
                    @endif
                </div>
            </div>

        </div>
    @empty
    @endforelse
    <!-- Pagination Mobile -->
    <div class="mt-4 sm:hidden">
        {{ $transactions->appends(request()->except('page'))->links() }}
    </div>

    <!-- Modal Update Status -->
    <div x-data="{
        open: false,
        kode: '',
        status: '',
        newStatus: '',
        statusOptions: ['pre-order', 'antri', 'kirim', 'diambil'],
        get filteredOptions() {
            return this.status !== 'pre-order' ?
                this.statusOptions.filter(opt => opt !== 'pre-order') :
                this.statusOptions;
        }
    }" x-cloak
        @open-status-modal.window="
        open = true;
        kode = $event.detail.kode;
        status = $event.detail.status;
        newStatus = $event.detail.status;
    ">

        <!-- Overlay -->
        <div class="fixed inset-0 z-40 bg-black/50" x-show="open" x-transition.opacity x-cloak></div>

        <!-- Modal -->
        <div class="fixed inset-0 z-50 flex items-center justify-center" x-show="open"
            x-transition.opacity.duration.200ms x-cloak>
            <div class="w-full max-w-md rounded-lg bg-white p-5 shadow-xl" @click.away="open = false">
                <h2 class="mb-3 text-lg font-semibold text-gray-700">Ubah Status Barang</h2>
                <p class="mb-3 text-sm text-gray-500" x-text="'Kode Transaksi: ' + kode"></p>

                <form x-bind:action="'{{ route('transactions.updateStatus', '__KODE__') }}'.replace('__KODE__', kode)"
                    method="POST">
                    @csrf
                    @method('PATCH')

                    <label class="mb-1 block text-sm font-medium text-gray-700">
                        Pilih Status Baru
                    </label>

                    <!-- Pilihan Status -->
                    <div class="mt-2 flex flex-wrap gap-2">
                        <template x-for="opt in filteredOptions" :key="opt">
                            <button class="rounded-lg border px-3 py-1 text-sm" type="button"
                                :class="newStatus === opt ?
                                    'bg-indigo-600 text-white border-indigo-600' :
                                    'border-gray-300 text-gray-700 hover:bg-gray-100'"
                                @click="newStatus = opt" x-text="opt.charAt(0).toUpperCase() + opt.slice(1)"></button>
                        </template>
                    </div>

                    <input name="status_barang" type="hidden" x-model="newStatus">

                    <div class="mt-5 flex justify-end gap-2">
                        <button class="rounded bg-gray-200 px-3 py-1 text-sm text-gray-700 hover:bg-gray-300"
                            type="button" @click="open = false">
                            Batal
                        </button>
                        <button class="rounded bg-indigo-600 px-3 py-1 text-sm text-white hover:bg-indigo-700"
                            type="submit">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>



    <!-- FAB Mobile -->
    <div class="fixed bottom-24 left-1/2 z-50 -translate-x-1/2 md:hidden">

        <a class="flex h-14 w-14 items-center justify-center rounded-full bg-blue-600 text-white shadow-lg hover:bg-blue-700"
            href="{{ route('transactions.selectProducts') }}">
            <i class="fa fa-plus text-lg"></i>
        </a>
    </div>
    @include('transactions._details')
@endsection
<script src="{{ asset('js/transaction.js') }}"></script>


@section('scripts')
    <script>
        (function() {
            // init() akan mendefinisikan fungsi-fungsi global
            function init() {
                // === MODAL STATUS ===
                window.openStatusModal = function(kode, status) {
                    const modal = document.getElementById('statusModal');
                    if (!modal) return;
                    const kodeInput = document.getElementById('modal_kode_transaksi');
                    const statusInput = document.getElementById('modal_status_barang');
                    if (kodeInput) kodeInput.value = kode;
                    if (statusInput) statusInput.value = status;
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                };

                window.closeStatusModal = function() {
                    const modal = document.getElementById('statusModal');
                    if (!modal) return;
                    modal.classList.remove('flex');
                    modal.classList.add('hidden');
                };

                window.setStatus = function(status, btn) {
                    const statusInput = document.getElementById('modal_status_barang');
                    if (statusInput) statusInput.value = status;
                    document.querySelectorAll('.status-btn').forEach(el =>
                        el.classList.remove('ring-2', 'ring-offset-2', 'ring-blue-500')
                    );
                    if (btn) btn.classList.add('ring-2', 'ring-offset-2', 'ring-blue-500');
                };


            }

            // Pastikan init() dijalankan walau DOMContentLoaded sudah lewat
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', init);
            } else {
                init();
            }
        })();
    </script>
@endsection
