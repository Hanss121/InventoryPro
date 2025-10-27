@extends('layouts.app')

@section('content')
    <div class="container mx-auto px-0 py-0 sm:px-3 sm:py-4">

        <!-- ================== DESKTOP LAYOUT ================== -->
        <div class="hidden space-y-6 md:block">

            <!-- Header & Export -->
            <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                <h2 class="text-3xl font-bold text-gray-800">📊 Dashboard Inventory</h2>
                <div class="flex gap-2">
                    <a class="rounded-lg bg-red-600 px-4 py-2 text-white shadow hover:bg-red-700"
                        href="{{ route('dashboard.export.pdf') }}">📄 Export PDF</a>
                    <a class="rounded-lg bg-green-600 px-4 py-2 text-white shadow hover:bg-green-700"
                        href="{{ route('dashboard.export.excel') }}">📊 Export Excel</a>
                </div>
            </div>

            <!-- Filter -->
            <form class="grid grid-cols-4 gap-4 rounded-xl bg-white p-4 shadow-lg" method="GET">
                <div class="flex flex-col">
                    <label class="text-sm font-medium text-gray-700">📅 Tanggal Mulai</label>
                    <input class="rounded-lg border p-2 focus:ring-2 focus:ring-blue-200" name="start_date" type="date"
                        value="{{ $start->format('Y-m-d') }}">
                </div>
                <div class="flex flex-col">
                    <label class="text-sm font-medium text-gray-700">📅 Tanggal Akhir</label>
                    <input class="rounded-lg border p-2 focus:ring-2 focus:ring-blue-200" name="end_date" type="date"
                        value="{{ $end->format('Y-m-d') }}">
                </div>
                <div class="flex flex-col">
                    <label class="text-sm font-medium text-gray-700">🔍 Filter Stok</label>
                    <select class="rounded-lg border p-2 focus:ring-2 focus:ring-blue-200" name="stok_filter">
                        <option value="">Semua</option>
                        <option value="habis" {{ request('stok_filter') == 'habis' ? 'selected' : '' }}>Habis</option>
                        <option value="rendah" {{ request('stok_filter') == 'rendah' ? 'selected' : '' }}>Rendah</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button class="rounded-lg bg-blue-600 px-4 py-2 text-white hover:bg-blue-700" type="submit">🔎
                        Filter</button>
                </div>
            </form>

            <!-- KPI Cards Desktop -->
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                @php
                    $kpi = [
                        [
                            'title' => '🛒 Total Penjualan',
                            'value' => $totalPenjualan,
                            'color' => 'from-blue-500 to-blue-600',
                            'icon' => 'fa-shopping-cart',
                        ],
                        [
                            'title' => '📈 Total Keuntungan',
                            'value' => $totalKeuntungan,
                            'color' => 'from-green-500 to-green-600',
                            'icon' => 'fa-chart-line',
                        ],
                        [
                            'title' => '🛒 Total Purchase',
                            'value' => $totalPurchase,
                            'color' => 'from-yellow-500 to-yellow-600',
                            'icon' => 'fa-shopping-cart',
                        ],
                        [
                            'title' => '📦 Total Aset',
                            'value' => $totalAset,
                            'color' => 'from-purple-500 to-purple-600',
                            'icon' => 'fa-boxes',
                        ],
                        [
                            'title' => '📅 Penjualan Hari Ini',
                            'value' => $totalPenjualanHarian,
                            'color' => 'from-indigo-500 to-indigo-600',
                            'icon' => 'fa-calendar-day',
                        ],
                        [
                            'title' => '📅 Keuntungan Hari Ini',
                            'value' => $totalKeuntunganHarian,
                            'color' => 'from-pink-500 to-pink-600',
                            'icon' => 'fa-calendar-check',
                        ],
                    ];
                @endphp

                @foreach ($kpi as $item)
                    <div
                        class="{{ $item['color'] }} flex items-center justify-between rounded-xl bg-gradient-to-r p-4 text-white shadow-lg hover:scale-105 hover:shadow-xl">
                        <div>
                            <p class="text-sm font-medium">{{ $item['title'] }}</p>
                            <p class="mt-1 text-xl font-bold">Rp {{ number_format($item['value'], 0, ',', '.') }}</p>
                        </div>
                        <div class="text-3xl"><i class="fas {{ $item['icon'] }}"></i></div>
                    </div>
                @endforeach
            </div>


            <!-- Tables Desktop -->
            <div class="mt-4 grid grid-cols-2 gap-4">
                <!-- Top Produk -->
                <div class="overflow-x-auto rounded-xl bg-white p-4 shadow-lg">
                    <h5 class="mb-2 font-semibold">🔥 Top Produk Terlaris</h5>
                    <table class="w-full table-auto text-left text-sm">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="px-2 py-2">Produk</th>
                                <th class="px-2 py-2 text-center">Jumlah</th>
                                <th class="px-2 py-2 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach ($topProduk as $nama => $data)
                                <tr class="transition-colors hover:bg-gray-50">
                                    <td class="px-2 py-2">{{ $nama }}</td>
                                    <td class="px-2 py-2 text-center">{{ $data['jumlah'] }}</td>
                                    <td class="px-2 py-2 text-right font-bold text-green-600">Rp
                                        {{ number_format($data['total'], 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Produk Stok Rendah -->
                <div class="overflow-x-auto rounded-xl bg-white p-4 shadow-lg">
                    <h5 class="mb-2 font-semibold">⚠️ Produk Stok Rendah</h5>
                    <table class="w-full table-auto text-left text-sm">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="px-2 py-2">Produk</th>
                                <th class="px-2 py-2 text-center">Stok</th>
                                <th class="px-2 py-2 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse($produkStokRendah as $p)
                                <tr class="transition-colors hover:bg-gray-50">
                                    <td class="px-2 py-2">{{ $p->nama_produk }}</td>
                                    <td class="px-2 py-2 text-center font-bold text-red-600">{{ $p->stok }}</td>
                                    <td class="px-2 py-2 text-center">
                                        @if ($p->stok == 0)
                                            <span
                                                class="rounded-full bg-red-100 px-2 py-1 text-xs text-red-700">Habis</span>
                                        @elseif($p->stok < 10)
                                            <span
                                                class="rounded-full bg-yellow-100 px-2 py-1 text-xs text-yellow-700">Rendah</span>
                                        @else
                                            <span
                                                class="rounded-full bg-green-100 px-2 py-1 text-xs text-green-700">Normal</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="py-4 text-center text-gray-500" colspan="3">Tidak ada produk stok rendah
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ================== MOBILE LAYOUT ================== -->
        <div class="space-y-2 md:hidden">

            <!-- Header -->
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-bold text-gray-800">📊 Dashboard</h2>
                <button class="rounded-full bg-blue-600 p-2 text-white shadow hover:bg-blue-700" id="mobileFilterBtn">
                    <i class="fas fa-filter"></i>
                </button>
            </div>

            <!-- KPI Mobile: 2 kolom dengan gradasi & mini progress bar -->
            <div class="grid grid-cols-2 gap-2">
                @foreach ($kpi as $item)
                    <div class="{{ $item['color'] }} rounded-lg bg-gradient-to-r p-3 text-white shadow">
                        <p class="text-xs">{{ $item['title'] }}</p>
                        <p class="text-sm font-bold">Rp {{ number_format($item['value'], 0, ',', '.') }}</p>
                        <!-- Mini progress bar -->
                        <div class="mt-2 h-1 rounded-full bg-white/30">
                            @php
                                // Progress: 0-100% berdasarkan nilai / max value (disesuaikan)
                                $maxValue = max(array_column($kpi, 'value'));
                                $progress = $maxValue > 0 ? ($item['value'] / $maxValue) * 100 : 0;
                            @endphp
                            <div class="h-1 rounded-full bg-white" style="width: {{ $progress }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>


            <!-- Tables Mobile: scrollable -->
            <div class="overflow-x-auto">
                <h5 class="mb-2 font-semibold">🔥 Top Produk</h5>
                <table class="w-full text-xs">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-2 py-1">Produk</th>
                            <th class="px-2 py-1 text-center">Jumlah</th>
                            <th class="px-2 py-1 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($topProduk as $nama => $data)
                            <tr class="border-b">
                                <td class="px-2 py-1">{{ $nama }}</td>
                                <td class="px-2 py-1 text-center">{{ $data['jumlah'] }}</td>
                                <td class="px-2 py-1 text-right">Rp {{ number_format($data['total'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="overflow-x-auto">
                <h5 class="mb-2 font-semibold">⚠️ Stok Rendah</h5>
                <table class="w-full text-xs">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-2 py-1">Produk</th>
                            <th class="px-2 py-1 text-center">Stok</th>
                            <th class="px-2 py-1 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($produkStokRendah as $p)
                            <tr class="border-b">
                                <td class="px-2 py-1">{{ $p->nama_produk }}</td>
                                <td class="px-2 py-1 text-center font-bold text-red-600">{{ $p->stok }}</td>
                                <td class="px-2 py-1 text-center">
                                    @if ($p->stok == 0)
                                        <span
                                            class="rounded-full bg-red-100 px-2 py-1 text-[10px] text-red-700">Habis</span>
                                    @elseif($p->stok < 10)
                                        <span
                                            class="rounded-full bg-yellow-100 px-2 py-1 text-[10px] text-yellow-700">Rendah</span>
                                    @else
                                        <span
                                            class="rounded-full bg-green-100 px-2 py-1 text-[10px] text-green-700">Normal</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="py-2 text-center text-gray-500" colspan="3">Tidak ada produk stok rendah
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ================== MOBILE FILTER MODAL ================== -->
        <div class="fixed inset-0 z-50 hidden items-center justify-center bg-black bg-opacity-50" id="mobileFilterModal">
            <div class="w-11/12 max-w-sm rounded-lg bg-white p-4">
                <h5 class="mb-2 font-semibold">Filter</h5>
                <form class="space-y-2" method="GET">
                    <input class="w-full rounded-lg border p-2" name="start_date" type="date"
                        value="{{ $start->format('Y-m-d') }}">
                    <input class="w-full rounded-lg border p-2" name="end_date" type="date"
                        value="{{ $end->format('Y-m-d') }}">
                    <select class="w-full rounded-lg border p-2" name="stok_filter">
                        <option value="">Semua</option>
                        <option value="habis" {{ request('stok_filter') == 'habis' ? 'selected' : '' }}>Habis</option>
                        <option value="rendah" {{ request('stok_filter') == 'rendah' ? 'selected' : '' }}>Rendah</option>
                    </select>
                    <div class="mt-2 flex justify-end">
                        <button class="rounded-lg bg-blue-600 px-4 py-2 text-white" type="submit">Apply</button>
                        <button class="ml-2 rounded-lg border px-4 py-2" id="closeFilterModal"
                            type="button">Cancel</button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    <!-- ================== SCRIPT MODAL ================== -->
    <script>
        document.getElementById('mobileFilterBtn').addEventListener('click', function() {
            document.getElementById('mobileFilterModal').classList.remove('hidden');
            document.getElementById('mobileFilterModal').classList.add('flex');
        });
        document.getElementById('closeFilterModal').addEventListener('click', function() {
            document.getElementById('mobileFilterModal').classList.remove('flex');
            document.getElementById('mobileFilterModal').classList.add('hidden');
        });
    </script>
@endsection
