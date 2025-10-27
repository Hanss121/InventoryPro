@foreach ($transactions as $transaction)
    @php
        $subtotal = $transaction->products->sum(fn($p) => $p->pivot->total);
        $totalReturn = $transaction->returns->sum(fn($r) => ($r->jumlah ?? 0) * ($r->product->harga ?? 0));

        $diskon = $transaction->diskon_transaksi ?? 0;
        $ongkir = $transaction->ongkir ?? 0;

        $totalTransaksi = max($subtotal - $totalReturn - $diskon + $ongkir, 0);

        $nominalBayar = $transaction->payments->sum('jumlah_bayar');

        $sisaBayar = max($totalTransaksi - $nominalBayar, 0);
        $kembalian = max($nominalBayar - $totalTransaksi, 0);

        $statusColor =
            bccomp($transaction->nominal_pembayaran, $transaction->total_transaksi, 2) >= 0
                ? 'bg-green-500 text-white'
                : 'bg-yellow-500 text-white';

    @endphp

    <div class="fixed inset-0 z-50 flex hidden items-center justify-center bg-black bg-opacity-50 p-2"
        id="transactionModal-{{ $transaction->kode_transaksi }}">
        <div class="relative max-h-[90vh] w-full max-w-md overflow-y-auto rounded-lg bg-white shadow-lg md:max-w-3xl">

            <!-- Header -->
            <div class="flex items-center justify-between rounded-t-lg bg-blue-600 px-4 py-2 text-white">
                <span class="truncate font-semibold">{{ $transaction->kode_transaksi }}</span>
                <span class="ml-4 flex-1 truncate">
                    {{ \Carbon\Carbon::parse($transaction->tanggal_transaksi)->format('d F Y H:i') }}
                </span>
                <button class="text-lg font-bold hover:text-gray-200"
                    onclick="closeTransactionModal('{{ $transaction->kode_transaksi }}')">&times;</button>
            </div>

            <!-- Content -->
            <div class="space-y-4 p-4 text-sm text-gray-700">

                <!-- Info Transaksi -->
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="flex-1 truncate">{{ $transaction->tipe_transaksi }}</span>
                        <span class="{{ $statusColor }} flex-1 truncate rounded-full px-2 py-0.5 text-center">
                            {{ $transaction->status_pembayaran }}
                        </span>
                        <button
                            onclick="window.open('{{ route('struk.cetak', $transaction->kode_transaksi) }}', '_blank')">Cetak
                            Struk</button>
                        <button
                            onclick="window.open('{{ route('struk.cetaksuratjalan', $transaction->kode_transaksi) }}', '_blank')">Cetak
                            Surat Jalan</button>
                        <a class="inline-flex items-center rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white transition hover:bg-blue-700 focus:ring-2 focus:ring-blue-300"
                            href="{{ route('transactions.edit', $transaction->kode_transaksi) }}">
                            <i class="fa fa-edit mr-1"></i> Edit Transaksi
                        </a>
                    </div>
                    <div>Kasir: <span class="font-semibold">{{ $transaction->user->name ?? '-' }}</span></div>
                    <div>Pembeli: <span class="font-semibold">{{ $transaction->nama_pembeli ?? '-' }}</span></div>
                </div>

                <hr class="border-gray-200">

                <!-- Produk -->
                <div>
                    <h4 class="mb-2 font-semibold text-gray-800">Produk</h4>
                    <div class="space-y-2">
                        @foreach ($transaction->products as $product)
                            <div class="rounded-lg border border-gray-200 bg-white p-3 text-xs sm:text-sm">
                                <div class="font-semibold text-gray-800">{{ $product->nama_produk }}</div>
                                <div class="mt-1 flex items-center justify-between text-gray-700">
                                    <span>Rp{{ number_format($product->pivot->harga, 0, ',', '.') }} ×
                                        {{ $product->pivot->jumlah }}</span>
                                    <span
                                        class="font-semibold text-gray-900">Rp{{ number_format($product->pivot->total, 0, ',', '.') }}</span>
                                </div>
                            </div>
                        @endforeach

                        @if ($transaction->returns->count() > 0)
                            <h5 class="mt-4 font-semibold text-red-600">Produk yang Direturn</h5>
                            @foreach ($transaction->returns as $return)
                                <div
                                    class="flex justify-between rounded-lg border border-red-200 bg-red-50 p-3 text-xs sm:text-sm">
                                    <span class="font-semibold text-red-700">{{ $return->product->nama_produk ?? '-' }}
                                    </span>
                                    <span class="text-red-700">Jumlah : {{ $return->jumlah }}</span>
                                    <span class="text-red-700">Total :
                                        Rp{{ number_format($return->total, 0, ',', '.') }}</span>

                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>

                <hr class="border-gray-200">

                <!-- Ringkasan Transaksi -->
                <div class="space-y-2 rounded-lg bg-white p-3 text-sm text-gray-800 shadow-sm">
                    <div class="flex justify-between">
                        <span>Total Transaksi</span><span>Rp{{ number_format($totalTransaksi, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Pembayaran</span><span>Rp{{ number_format($nominalBayar, 0, ',', '.') }}</span>
                    </div>
                    @if ($kembalian > 0)
                        <div class="text-green-600">Kembalian: Rp{{ number_format($kembalian, 0, ',', '.') }}</div>
                    @endif
                    @if ($sisaBayar > 0)
                        <div class="text-red-600">Sisa Bayar: Rp{{ number_format($sisaBayar, 0, ',', '.') }}</div>
                    @endif
                </div>

                <!-- Riwayat Pembayaran -->
                @if ($transaction->payments->count() > 0)
                    <div class="mt-4">
                        <h4 class="font-semibold text-gray-800">Riwayat Pembayaran</h4>
                        <div class="divide-y rounded-lg bg-gray-50 p-2 text-sm">
                            @foreach ($transaction->payments as $pay)
                                <div class="flex flex-wrap items-center justify-between py-2">
                                    <div class="flex flex-col">
                                        {{-- Tanggal pembayaran
                                        <span class="text-gray-700">
                                            {{ $pay->tanggal ? \Carbon\Carbon::parse($pay->tanggal)->format('d-m-Y H:i') : '-' }}
                                        </span> --}}

                                        {{-- Waktu dibuat --}}
                                        <span class="text-xs text-gray-500">
                                            Dibuat:
                                            {{ $pay->tanggal ? \Carbon\Carbon::parse($pay->tanggal)->format('d-m-Y H:i') : '-' }}

                                        </span>
                                    </div>

                                    <span
                                        class="font-semibold text-gray-800">Rp{{ number_format($pay->jumlah_bayar, 0, ',', '.') }}</span>
                                    <span class="text-gray-600">{{ $pay->account->nama_account ?? '-' }}</span>
                                    <div class="flex items-center gap-2">
                                        <a class="font-medium text-blue-500 hover:text-blue-700"
                                            href="{{ route('transactions.editPayment', $pay->id) }}">Edit</a>
                                        <span class="text-gray-400">|</span>
                                        <form action="{{ route('transactions.cancelPayment', $pay->id) }}"
                                            method="POST"
                                            onsubmit="return confirm('Yakin ingin membatalkan pembayaran ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="font-medium text-red-500 hover:text-red-700"
                                                type="submit">Batalkan</button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @php
                    $sisaBayar = max($transaction->total_transaksi - $transaction->nominal_pembayaran, 0);
                @endphp

                @if ($transaction->status_pembayaran === 'PENDING' && $sisaBayar > 0)
                    <form class="mt-4 space-y-2 rounded-lg bg-white p-4 shadow-sm"
                        action="{{ route('transactions.payPartial', $transaction->kode_transaksi) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <h4 class="text-lg font-semibold text-gray-800">Pembayaran</h4>

                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                            <!-- Nominal Pembayaran -->
                            <input class="w-full flex-1 rounded border px-2 py-2 text-sm" name="nominal_tambahan"
                                type="number" value="{{ $sisaBayar }}" min="1"
                                placeholder="Nominal tambahan" required>

                            <!-- Akun Pembayaran -->
                            <select class="w-full flex-1 rounded border px-2 py-2 text-sm" name="kode_account" required>
                                @foreach ($accounts as $account)
                                    <option value="{{ $account->kode_account }}">{{ $account->nama_account }}</option>
                                @endforeach
                            </select>

                            <!-- Tanggal Pembayaran -->
                            <input class="w-full flex-1 rounded border px-2 py-2 text-sm" name="tanggal"
                                type="datetime-local" value="{{ now()->format('Y-m-d\TH:i') }}" required>

                            <input name="kode_kategori" type="hidden" value="CAT002">

                            <button class="w-full rounded bg-yellow-500 px-4 py-2 text-white sm:w-auto"
                                type="submit">Bayar</button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endforeach



@section('scripts')
    <script src="{{ asset('js/detail.js') }}"></script>
    <script>
        function cetakStruk(transaction) {
            const totalTransaksi = Number(transaction.total_transaksi ?? 0);
            const nominalBayar = Number(transaction.nominal_pembayaran ?? 0);

            const sisaBayar = Math.max(totalTransaksi - nominalBayar, 0);
            const kembalian = Math.max(nominalBayar - totalTransaksi, 0);

            const t = new Date(transaction.tanggal_transaksi);
            const tanggal =
                `${String(t.getDate()).padStart(2, "0")}/${String(t.getMonth()+1).padStart(2,"0")}/${t.getFullYear()} pukul ${String(t.getHours()).padStart(2,"0")}:${String(t.getMinutes()).padStart(2,"0")}`;

            const data = {
                kode: transaction.kode_transaksi,
                tanggal: tanggal,
                kasir: transaction.user?.name ?? "-",
                pembeli: transaction.nama_pembeli?.trim() || "-",
                produk: transaction.products.map(p => ({
                    nama: p.nama_produk,
                    jumlah: p.pivot.jumlah,
                    harga: p.pivot.harga,
                    total: p.pivot.total
                })),
                totalTransaksi,
                nominalBayar,
                sisaBayar,
                kembalian
            };

            localStorage.setItem("strukData", JSON.stringify(data));
            window.open("/struk.html", "_blank");
        }
    </script>
@endsection
