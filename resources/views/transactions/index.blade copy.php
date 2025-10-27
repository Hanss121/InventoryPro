@extends('layouts.app')

@section('content')
<!-- Judul -->
<div class="mb-4">
    <h3 class="text-xl font-bold text-gray-800 md:text-2xl">💰 Riwayat Transaksi</h3>
    <p class="text-xs text-gray-500 md:text-sm">Kelola semua transaksi inventori Anda dengan mudah</p>
</div>

<!-- Tambah Transaksi & Export -->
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
<!-- Modal Notifikasi Error -->
@if (session('statusError'))
<div class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-40" id="errorModal">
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


<!-- Filter + Search -->
<div class="mb-4 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
    <div class="flex w-full flex-row flex-wrap gap-2 sm:flex-nowrap sm:gap-3">
        <!-- Status Pembayaran -->
        <select
            class="min-w-[120px] flex-1 rounded border border-blue-500 bg-white px-2 py-1 text-center text-sm shadow-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-400"
            name="status" form="filterForm" onchange="this.form.submit()">
            <option value="">Semua Pembayaran</option>
            <option value="LUNAS" {{ request('status') == 'LUNAS' ? 'selected' : '' }}>LUNAS</option>
            <option value="PENDING" {{ request('status') == 'PENDING' ? 'selected' : '' }}>PENDING</option>
        </select>

        <!-- Status Transaksi -->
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
            @foreach (['daily' => 'Harian', 'weekly' => 'Mingguan', 'monthly' => 'Bulanan', 'all' => 'Semua'] as $key =>
            $label)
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
                        type="button"
                        onclick="openStatusModal('{{ $transaction->kode_transaksi }}', '{{ $statusBarang }}')">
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
                        <form action="{{ route('transactions.cancel', $transaction->kode_transaksi) }}" method="POST"
                            onsubmit="return confirm('Yakin ingin membatalkan transaksi ini?')">
                            @csrf @method('PATCH')
                            <button class="rounded bg-yellow-100 px-2 py-1 text-yellow-600 hover:bg-yellow-200">
                                <i class="fa fa-times"></i> Batal
                            </button>
                        </form>
                        @elseif($transaction->status_transaksi === 'BATAL')
                        <form action="{{ route('transactions.destroy', $transaction->kode_transaksi) }}" method="POST"
                            onsubmit="return confirm('Hapus permanen transaksi ini?')">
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
<div class="relative m-0 overflow-hidden rounded-lg bg-white shadow sm:hidden"
    x-data="{ startX: 0, endX: 0, open: false }" x-on:touchstart="startX = $event.touches[0].clientX" x-on:touchend="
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
            <button class="rounded bg-blue-400 px-3 py-2 text-white hover:bg-blue-500" type="button"
                @click.stop="openStatusModal('{{ $transaction->kode_transaksi }}', '{{ $statusBarang }}')">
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
    <div class="relative z-10 bg-white p-2 transition-transform duration-300"
        :class="open ? '-translate-x-40' : 'translate-x-0'"
        @click="openTransactionModal('{{ $transaction->kode_transaksi }}')">
        <div class="flex items-center justify-between">
            <span class="text-sm text-gray-500">
                {{ \Carbon\Carbon::parse($transaction->tanggal_transaksi)->translatedFormat('d F Y H:i') }}
            </span>

            <span
                class="{{ $transaction->status_pembayaran === 'LUNAS' ? 'bg-green-500' : 'bg-yellow-500' }} rounded-full px-2 py-0.5 text-xs font-semibold text-white">
                {{ $transaction->status_pembayaran }}
            </span>
        </div>

        <div class="mt-2 flex items-center justify-between">
            <p class="font-medium text-gray-800">Rp {{ number_format($totalTransaksi, 0, ',', '.') }}</p>
            <span class="{{ $statusClass }} flex items-center gap-1 rounded px-2 py-1 font-medium">
                <i class="fas {{ $statusIcon }}"></i>
                {{ ucfirst($statusBarang) }}
            </span>

            @if (Auth::user()->role === 'admin')
            <p class="font-medium text-indigo-800">Rp {{ number_format($laba, 0, ',', '.') }}</p>
            @endif
        </div>
    </div>
</div>

@empty
@endforelse


<!-- Modal Update Status -->
<div class="fixed inset-0 z-50 flex hidden items-center justify-center bg-black bg-opacity-40" id="statusModal">
    <div class="w-120 rounded-lg bg-white p-6">
        <h3 class="mb-4 text-lg font-bold">Update Status Barang</h3>
        <form id="statusForm" method="POST">
            @csrf
            @method('PATCH')
            <input id="modal_kode_transaksi" name="kode_transaksi" type="hidden">
            <input id="modal_status_barang" name="status_barang" type="hidden">

            <div class="mb-4 flex flex-wrap gap-2">
                {{-- Tombol pre-order disembunyikan saat update --}}
                <button class="status-btn rounded bg-purple-500 px-3 py-2 text-white hover:bg-purple-600"
                    id="btn-preorder" type="button" onclick="setStatus('pre-order', this)">
                    <i class="fas fa-box-open"></i> Pre-Order
                </button>

                <button class="status-btn rounded bg-red-500 px-3 py-2 text-white hover:bg-red-600" type="button"
                    onclick="setStatus('antri', this)">
                    <i class="fas fa-clock"></i> Antri
                </button>
                <button class="status-btn rounded bg-yellow-500 px-3 py-2 text-white hover:bg-yellow-600" type="button"
                    onclick="setStatus('kirim', this)">
                    <i class="fas fa-truck"></i> Kirim
                </button>
                <button class="status-btn rounded bg-blue-500 px-3 py-2 text-white hover:bg-blue-600" type="button"
                    onclick="setStatus('diambil', this)">
                    <i class="fas fa-check-circle"></i> Diambil
                </button>
            </div>

            <div class="flex justify-end gap-2">
                <button class="rounded bg-gray-200 px-4 py-2 hover:bg-gray-300" type="button"
                    onclick="closeStatusModal()">Batal</button>
                <button class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700" type="submit">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- FAB Mobile -->
<div class="fab-buttons fixed bottom-24 right-5 z-50 flex flex-col items-end gap-3 md:hidden">

    <a class="flex h-14 w-14 items-center justify-center rounded-full bg-blue-600 text-white shadow-lg hover:bg-blue-700"
        href="{{ route('transactions.selectProducts') }}">
        <i class="fa fa-plus text-lg"></i>
    </a>
</div>
@include('transactions._details')
@endsection
<script src="{{ asset('js/transaction.js') }}"></script>


@section('scripts')
{{-- <script>
        document.addEventListener('DOMContentLoaded', () => {
            window.openStatusModal = function(kode, status) {
                const modal = document.getElementById('statusModal');
                if (!modal) return;
                document.getElementById('modal_kode_transaksi').value = kode;
                document.getElementById('modal_status_barang').value = status;
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }

            window.closeStatusModal = function() {
                const modal = document.getElementById('statusModal');
                if (!modal) return;
                modal.classList.remove('flex');
                modal.classList.add('hidden');
            }

            window.setStatus = function(status, btn) {
                document.getElementById('modal_status_barang').value = status;
                document.querySelectorAll('.status-btn').forEach(el =>
                    el.classList.remove('ring-2', 'ring-offset-2', 'ring-blue-500')
                );
                btn.classList.add('ring-2', 'ring-offset-2', 'ring-blue-500');
            }
        });
    </script> --}}
@endsection