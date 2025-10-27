@extends('layouts.app')

@section('title', 'Edit Transaksi ' . $transaction->kode_transaksi)

@section('content')
    <div class="container mx-auto p-2">
        @if (session('success'))
            <div class="mb-3 rounded-lg border border-green-400 bg-green-100 px-4 py-3 text-green-800">
                <strong>Sukses:</strong> {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="mb-3 rounded-lg border border-red-400 bg-red-100 px-4 py-3 text-red-700">
                <strong>Error:</strong> {{ session('error') }}
            </div>
        @endif

        <form class="space-y-6" id="formEditTransaksi"
            action="{{ route('transactions.fullUpdate', $transaction->kode_transaksi) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="rounded-2xl border border-gray-200 bg-white shadow-sm transition hover:shadow-md">
                <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                    <h2 class="text-lg font-semibold text-gray-800">🧾 Informasi Transaksi</h2>
                    <span class="text-xs font-medium text-gray-500">
                        ID Transaksi: {{ $transaction->kode_transaksi ?? '—' }}
                    </span>
                </div>

                <div class="grid grid-cols-1 gap-5 p-6 md:grid-cols-2">
                    {{-- Tanggal --}}
                    <div>
                        <label class="text-sm font-medium text-gray-600">Tanggal Transaksi</label>
                        <input class="w-full rounded-xl border-gray-300 bg-gray-50 p-2.5 text-sm focus:border-blue-500"
                            name="tanggal_transaksi" type="datetime-local"
                            value="{{ \Carbon\Carbon::parse($transaction->tanggal_transaksi)->format('Y-m-d\TH:i') }}" />
                    </div>

                    {{-- Nama Pembeli --}}
                    <div>
                        <label class="text-sm font-medium text-gray-600">Nama Pembeli</label>
                        <input class="w-full rounded-xl border-gray-300 bg-gray-50 p-2.5 text-sm focus:border-blue-500"
                            name="nama_pembeli" type="text" value="{{ $transaction->nama_pembeli }}" />
                    </div>

                    {{-- No HP --}}
                    <div>
                        <label class="text-sm font-medium text-gray-600">No HP</label>
                        <input class="w-full rounded-xl border-gray-300 bg-gray-50 p-2.5 text-sm focus:border-blue-500"
                            name="no_hp" type="text" value="{{ $transaction->no_hp }}" />
                    </div>

                    {{-- Diskon --}}
                    <div>
                        <label class="text-sm font-medium text-gray-600">Diskon (Rp)</label>
                        <input class="w-full rounded-xl border-gray-300 bg-gray-50 p-2.5 text-sm focus:border-blue-500"
                            name="diskon_transaksi" type="number" value="{{ $transaction->diskon_transaksi }}" />
                    </div>

                    {{-- Ongkir --}}
                    <div>
                        <label class="text-sm font-medium text-gray-600">Ongkir (Rp)</label>
                        <input class="w-full rounded-xl border-gray-300 bg-gray-50 p-2.5 text-sm focus:border-blue-500"
                            name="ongkir" type="number" value="{{ $transaction->ongkir }}" />
                    </div>

                    {{-- Catatan --}}
                    <div class="md:col-span-2">
                        <label class="text-sm font-medium text-gray-600">Catatan</label>
                        <textarea class="w-full rounded-xl border-gray-300 bg-gray-50 p-2.5 text-sm focus:border-blue-500" name="catatan"
                            rows="2">{{ $transaction->catatan }}</textarea>
                    </div>

                    {{-- Hidden --}}
                    <input name="tipe_transaksi" type="hidden" value="{{ $transaction->tipe_transaksi }}">
                    <input name="kode_account" type="hidden" value="{{ $transaction->kode_account }}">
                    <input name="status_barang" type="hidden" value="{{ $transaction->status_barang }}">
                    <input id="statusPembayaran" name="status_pembayaran" type="hidden"
                        value="{{ $transaction->status_pembayaran }}">
                    <input name="status_transaksi" type="hidden" value="{{ $transaction->status_transaksi }}">
                </div>
            </div>

            <div class="rounded-lg bg-white p-4 shadow">
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="font-semibold text-gray-700">Produk</h3>
                    <button class="rounded bg-green-600 px-3 py-1 text-sm font-medium text-white hover:bg-green-700"
                        id="btnTambahProduk" type="button">
                        + Tambah Produk
                    </button>
                </div>

                <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white shadow-sm">
                    <table class="w-full min-w-[800px] text-sm text-gray-700">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="p-3">Kode</th>
                                <th class="p-3">Nama Produk</th>
                                <th class="p-3 text-center">Jumlah</th>
                                <th class="p-3 text-right">Harga</th>
                                <th class="p-3 text-right">Total</th>
                                <th class="p-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100" id="produkList">
                            @foreach ($transaction->products as $i => $p)
                                <tr>
                                    <td class="p-2">
                                        <input class="w-full rounded-md border-gray-300 bg-gray-50 p-1 text-sm"
                                            name="produk[{{ $i }}][kode_produk]" value="{{ $p->kode_produk }}"
                                            readonly>
                                    </td>
                                    <td class="p-2">
                                        <input class="w-full rounded-md border-gray-300 bg-gray-50 p-1 text-sm"
                                            name="produk[{{ $i }}][nama_produk]" value="{{ $p->nama_produk }}"
                                            readonly>
                                    </td>
                                    <td class="p-2 text-center">
                                        <input class="jumlah w-20 rounded-md border-gray-300 p-1 text-center text-sm"
                                            name="produk[{{ $i }}][jumlah]" type="number"
                                            value="{{ $p->pivot->jumlah }}">
                                    </td>
                                    <td class="p-2 text-right">
                                        <input class="harga w-24 rounded-md border-gray-300 p-1 text-right text-sm"
                                            name="produk[{{ $i }}][harga]" type="number"
                                            value="{{ $p->pivot->harga }}">
                                    </td>
                                    <td class="total p-2 text-right font-medium">
                                        {{ number_format($p->pivot->total, 0, ',', '.') }}
                                    </td>
                                    <td class="p-2 text-center">
                                        <button class="btnHapusProduk text-red-500 hover:text-red-700"
                                            type="button">🗑️</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div
                class="flex flex-col items-start justify-between rounded-lg bg-white p-4 shadow md:flex-row md:items-center">
                <p class="font-semibold text-gray-700">
                    Total Transaksi:
                    <span class="text-blue-600" id="totalTransaksi">
                        Rp{{ number_format($transaction->total_transaksi, 0, ',', '.') }}
                    </span>
                </p>
                <input id="inputTotalTransaksi" name="total_transaksi" type="hidden"
                    value="{{ $transaction->total_transaksi }}">
                <button class="rounded bg-blue-600 px-4 py-2 font-medium text-white hover:bg-blue-700"
                    type="submit">Simpan Perubahan</button>
            </div>
        </form>
    </div>

    <div class="fixed inset-0 z-50 hidden items-center justify-center bg-black bg-opacity-40" id="modalPilihProduk">
        <div class="w-full max-w-3xl rounded-lg bg-white p-5 shadow-lg">
            <div class="mb-3 flex items-center justify-between">
                <h3 class="text-lg font-semibold text-gray-700">Pilih Produk</h3>
                <button class="text-gray-500 hover:text-gray-700" id="btnCloseModal">✖</button>
            </div>

            <input class="mb-3 w-full rounded-md border-gray-300 p-2 text-sm" id="searchProduk" type="text"
                placeholder="Cari produk...">

            <div class="max-h-80 overflow-y-auto border-t">
                <table class="w-full text-sm text-gray-700">
                    <thead class="sticky top-0 bg-gray-50">
                        <tr>
                            <th class="p-2 text-center">✔</th>
                            <th class="p-2">Kode</th>
                            <th class="p-2">Nama</th>
                            <th class="p-2 text-right">Harga</th>
                            <th class="p-2 text-center">Stok</th>
                        </tr>
                    </thead>
                    <tbody id="daftarProdukModal">
                        @foreach ($allProducts as $prod)
                            @php $canSelect = $prod->stok > 0 && $prod->harga_beli > 0; @endphp
                            <tr class="{{ !$canSelect ? 'bg-gray-100 opacity-60' : '' }} border-b hover:bg-gray-50">
                                <td class="p-2 text-center">
                                    <input class="checkboxPilihProduk" data-kode="{{ $prod->kode_produk }}"
                                        data-nama="{{ $prod->nama_produk }}" data-harga="{{ $prod->harga_umum }}"
                                        data-stok="{{ $prod->stok }}" type="checkbox"
                                        {{ !$canSelect ? 'disabled' : '' }}>
                                </td>
                                <td class="p-2">{{ $prod->kode_produk }}</td>
                                <td class="p-2">{{ $prod->nama_produk }}</td>
                                <td class="p-2 text-right">{{ number_format($prod->harga_umum, 0, ',', '.') }}</td>
                                <td class="p-2 text-center">{{ $prod->stok }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4 flex justify-end">
                <button class="rounded bg-green-600 px-4 py-2 text-white hover:bg-green-700"
                    id="btnTambahProdukTerpilih">Tambahkan Produk Terpilih</button>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const btnTambahProduk = document.getElementById('btnTambahProduk');
            const modal = document.getElementById('modalPilihProduk');
            const btnCloseModal = document.getElementById('btnCloseModal');
            const btnTambahProdukTerpilih = document.getElementById('btnTambahProdukTerpilih');
            const produkList = document.getElementById('produkList');
            const totalTransaksi = document.getElementById('totalTransaksi');
            const inputTotalTransaksi = document.getElementById('inputTotalTransaksi');
            const statusPembayaranInput = document.getElementById('statusPembayaran');
            const nominalBayar = {{ $transaction->nominal_pembayaran ?? 0 }};

            btnTambahProduk.addEventListener('click', () => modal.classList.remove('hidden'));
            btnCloseModal.addEventListener('click', () => modal.classList.add('hidden'));

            document.getElementById('searchProduk').addEventListener('input', e => {
                const keyword = e.target.value.toLowerCase();
                document.querySelectorAll('#daftarProdukModal tr').forEach(tr => {
                    tr.style.display = tr.textContent.toLowerCase().includes(keyword) ? '' : 'none';
                });
            });

            btnTambahProdukTerpilih.addEventListener('click', () => {
                const checked = document.querySelectorAll('.checkboxPilihProduk:checked');
                if (checked.length === 0) {
                    alert('Pilih minimal 1 produk.');
                    return;
                }

                checked.forEach(chk => {
                    const index = produkList.querySelectorAll('tr').length;
                    const row = document.createElement('tr');
                    row.innerHTML = `
                <td class="p-2"><input name="produk[${index}][kode_produk]" readonly
                    class="w-full rounded-md border-gray-300 bg-gray-50 p-1 text-sm"
                    value="${chk.dataset.kode}"></td>
                <td class="p-2"><input name="produk[${index}][nama_produk]" readonly
                    class="w-full rounded-md border-gray-300 bg-gray-50 p-1 text-sm"
                    value="${chk.dataset.nama}"></td>
                <td class="p-2 text-center"><input name="produk[${index}][jumlah]" type="number"
                    class="jumlah w-20 rounded-md border-gray-300 p-1 text-center text-sm" value="1" min="1" max="${chk.dataset.stok}"></td>
                <td class="p-2 text-right"><input name="produk[${index}][harga]" type="number"
                    class="harga w-24 rounded-md border-gray-300 p-1 text-right text-sm"
                    value="${chk.dataset.harga}"></td>
                <td class="total p-2 text-right font-medium">0</td>
                <td class="p-2 text-center">
                    <button type="button" class="btnHapusProduk text-red-500 hover:text-red-700">🗑️</button>
                </td>`;
                    produkList.appendChild(row);
                    chk.checked = false;
                });

                updateTotal();
                modal.classList.add('hidden');
            });

            document.body.addEventListener('click', e => {
                if (e.target.classList.contains('btnHapusProduk')) {
                    e.target.closest('tr').remove();
                    updateTotal();
                }
            });

            document.body.addEventListener('input', e => {
                if (e.target.classList.contains('jumlah') || e.target.classList.contains('harga') || [
                        'diskon_transaksi', 'ongkir'
                    ].includes(e.target.name)) updateTotal();
            });

            function updateTotal() {
                let totalProduk = 0;
                produkList.querySelectorAll('tr').forEach(tr => {
                    const jumlah = parseFloat(tr.querySelector('.jumlah')?.value || 0);
                    const harga = parseFloat(tr.querySelector('.harga')?.value || 0);
                    const tdTotal = tr.querySelector('.total');
                    const totalItem = jumlah * harga;
                    tdTotal.textContent = totalItem.toLocaleString('id-ID');
                    totalProduk += totalItem;
                });

                const diskon = parseFloat(document.querySelector('input[name="diskon_transaksi"]').value) || 0;
                const ongkir = parseFloat(document.querySelector('input[name="ongkir"]').value) || 0;
                const totalFinal = totalProduk - diskon + ongkir;

                totalTransaksi.textContent = "Rp" + totalFinal.toLocaleString('id-ID');
                inputTotalTransaksi.value = totalFinal;
                statusPembayaranInput.value = nominalBayar >= totalFinal ? 'LUNAS' : 'PENDING';
            }

            updateTotal();
        });
    </script>
@endsection
