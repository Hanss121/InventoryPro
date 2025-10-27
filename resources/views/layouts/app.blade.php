<!DOCTYPE html>
<html lang="id">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>InventoryPro</title>

        <link href="{{ asset('css/output.css') }}" rel="stylesheet">
        @vite('resources/css/app.css')
        <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css" rel="stylesheet" />

        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>
        <meta name="csrf-token" content="{{ csrf_token() }}">
    </head>

    <body class="overflow-x-hidden bg-gray-50">
        <div class="flex min-h-screen max-w-full overflow-x-hidden">

            <!-- Sidebar -->
            <aside
                class="fixed inset-y-0 left-0 z-50 hidden w-64 -translate-x-[105%] transform bg-white shadow-md transition-transform duration-300 sm:flex md:relative md:flex md:translate-x-0 md:flex-col"
                id="sidebar">
                <div class="flex flex-col items-center border-b border-gray-200 px-4 py-6">
                    <img class="h-16 w-40" src="{{ asset('images/logo.png') }}" alt="Logo">
                    <h3 class="text-lg font-bold text-gray-700">InventoryPro</h3>
                    <small class="text-xs text-gray-500">Sistem Manajemen Inventori</small>
                </div>

                <nav class="flex-1 space-y-1 px-3 py-4">
                    <p class="mb-3 text-xs font-semibold text-gray-400">MENU UTAMA</p>

                    @auth
                        <div class="mt-6 flex items-center gap-3 rounded-lg bg-gray-100 px-3 py-2">
                            <i class="fa fa-user text-lg text-gray-600"></i>
                            <span class="text-sm font-medium text-gray-700">{{ Auth::user()->name }}</span>
                        </div>
                    @endauth

                    @if (Auth::check() && Auth::user()->role === 'admin')
                        <a class="{{ request()->is('dashboard') ? 'bg-blue-50 text-blue-600' : 'text-gray-700 hover:bg-gray-100' }} flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium"
                            href="{{ route('dashboard') }}">
                            <i class="fa fa-chart-line"></i> Dashboard
                        </a>
                    @endif

                    <a class="{{ request()->is('products*') ? 'bg-blue-50 text-blue-600' : 'text-gray-700 hover:bg-gray-100' }} flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium"
                        href="{{ route('products.index') }}">
                        <i class="fa fa-box"></i> Data Barang
                    </a>

                    <a class="{{ request()->is('transactions*') ? 'bg-blue-50 text-blue-600' : 'text-gray-700 hover:bg-gray-100' }} flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium"
                        href="{{ route('transactions.index') }}">
                        <i class="fa fa-money-bill-wave"></i> Transaksi
                    </a>

                    <a class="{{ request()->is('purchases*') ? 'bg-blue-50 text-blue-600' : 'text-gray-700 hover:bg-gray-100' }} flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium"
                        href="{{ route('purchases.index') }}">
                        <i class="fa fa-cart-shopping"></i> Purchase
                    </a>

                    <a class="{{ request()->is('cash_flows*') ? 'bg-blue-50 text-blue-600' : 'text-gray-700 hover:bg-gray-100' }} flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium"
                        href="{{ route('cash_flows.index') }}">
                        <i class="fa fa-wallet"></i> Arus Keuangan
                    </a>

                    <a class="{{ request()->is('hutang-piutang*') ? 'bg-blue-50 text-blue-600' : 'text-gray-700 hover:bg-gray-100' }} flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium"
                        href="{{ route('hutang_piutang.index') }}">
                        <i class="fa fa-hand-holding-dollar"></i> Hutang & Piutang
                    </a>
                </nav>

                <div class="border-t border-gray-300 p-4">
                    @auth
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button
                                class="flex w-full items-center justify-center gap-2 rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:border-red-300 hover:bg-red-50 hover:text-red-600"
                                type="submit">
                                <i class="fa fa-right-from-bracket"></i> Logout
                            </button>
                        </form>
                    @else
                        <a class="flex w-full items-center justify-center gap-2 rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-600"
                            href="{{ route('login') }}">
                            <i class="fa fa-right-from-bracket"></i> Login
                        </a>
                    @endauth
                </div>
            </aside>

            <!-- Main Content -->
            <main class="max-w-full flex-1 overflow-x-hidden pb-16 md:pb-0">
                <!-- Top Bar (Mobile) -->
                <div class="flex items-center justify-between border-b bg-white px-4 py-2 md:hidden">
                    <button class="text-xl text-gray-600 hover:text-gray-900" id="openSidebar">☰</button>
                    <h1 class="text-lg font-bold">InventoryPro</h1>
                    <div class="flex items-center gap-3 rounded-lg bg-gray-100 px-3 py-1">
                        <i class="fa fa-user text-lg text-gray-600"></i>
                        <span class="text-sm font-medium text-gray-700">{{ Auth::user()->name }}</span>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button
                                class="flex items-center justify-center rounded-lg border border-gray-300 px-2 py-1 text-sm font-medium text-gray-700 hover:border-red-300 hover:bg-red-50 hover:text-red-600"
                                type="submit">
                                <i class="fa fa-right-from-bracket"></i>
                            </button>
                        </form>
                    </div>
                </div>

                <div class="max-w-full overflow-x-hidden p-5">
                    @yield('content')
                </div>
            </main>
        </div>

        <!-- Overlay for Mobile Sidebar -->
        <div class="fixed inset-0 z-40 hidden bg-black bg-opacity-40 md:hidden" id="sidebarOverlay"></div>

        <!-- Bottom Navbar (Mobile Only) -->
        <nav class="fixed bottom-0 left-0 right-0 z-40 flex justify-around border-t border-gray-200 bg-white py-0 md:hidden"
            id="mobileNavbar">
            @php
                $navItems = [
                    [
                        'route' => 'dashboard',
                        'icon' => 'fa-chart-line',
                        'label' => 'Dashboard',
                        'show' => Auth::check() && Auth::user()->role === 'admin',
                    ],
                    ['route' => 'products.index', 'icon' => 'fa-box', 'label' => 'Produk'],
                    ['route' => 'transactions.index', 'icon' => 'fa-money-bill-wave', 'label' => 'Transaksi'],
                    ['route' => 'purchases.index', 'icon' => 'fa-cart-shopping', 'label' => 'Pembelian'],
                    ['route' => 'cash_flows.index', 'icon' => 'fa-wallet', 'label' => 'Arus Kas'],
                    [
                        'route' => 'hutang_piutang.index',
                        'icon' => 'fa-hand-holding-dollar',
                        'label' => 'Hutang Piutang',
                    ],
                ];
            @endphp

            @foreach ($navItems as $item)
                @if ($item['show'] ?? true)
                    @php $isActive = request()->routeIs($item['route']); @endphp
                    <a class="relative flex flex-col items-center gap-0.5 text-xs transition"
                        href="{{ route($item['route']) }}">
                        <div
                            class="{{ $isActive ? 'bg-blue-600 text-white h-16 w-16 -translate-y-4' : 'bg-white text-gray-500 h-12 w-12' }} flex items-center justify-center rounded-full shadow-md transition-all duration-300">
                            <i class="fa {{ $item['icon'] }} text-lg"></i>
                        </div>
                        <span
                            class="{{ $isActive ? 'text-blue-600 -translate-y-4' : 'text-gray-500' }} text-[11px] font-medium transition-colors">
                            {{ $item['label'] }}
                        </span>
                    </a>
                @endif
            @endforeach
        </nav>

        <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

        <script>
            // Sidebar toggle (mobile)
            document.addEventListener('DOMContentLoaded', function() {
                const sidebar = document.getElementById('sidebar');
                const overlay = document.getElementById('sidebarOverlay');
                const openBtn = document.getElementById('openSidebar');

                function openSidebar() {
                    sidebar.classList.remove('-translate-x-[105%]');
                    sidebar.classList.add('translate-x-0');
                    overlay.classList.remove('hidden');
                }

                function closeSidebar() {
                    sidebar.classList.add('-translate-x-[105%]');
                    sidebar.classList.remove('translate-x-0');
                    overlay.classList.add('hidden');
                }

                openBtn?.addEventListener('click', openSidebar);
                overlay?.addEventListener('click', closeSidebar);
            });

            // Fungsi untuk modal transaksi
            function openTransactionModal(kode) {
                document.getElementById(`transactionModal-${kode}`).classList.remove('hidden');
                document.getElementById('mobileNavbar')?.classList.add('hidden');
            }

            function closeTransactionModal(kode) {
                document.getElementById(`transactionModal-${kode}`).classList.add('hidden');
                document.getElementById('mobileNavbar')?.classList.remove('hidden');
            }

            // Loader tombol submit
            document.addEventListener('DOMContentLoaded', function() {
                document.querySelectorAll('.payment-form').forEach(form => {
                    form.addEventListener('submit', function() {
                        const btn = form.querySelector('button[type="submit"]');
                        const btnText = btn.querySelector('.btn-text');
                        const btnSpinner = btn.querySelector('.btn-spinner');
                        btn.disabled = true;
                        btnText.classList.add('hidden');
                        btnSpinner.classList.remove('hidden');
                    });
                });
            });

            // Modal error handler
            window.closeErrorModal = function() {
                const modal = document.getElementById('errorModal');
                if (modal) modal.classList.add('hidden');
            };
        </script>

        @yield('scripts')
    </body>

</html>
