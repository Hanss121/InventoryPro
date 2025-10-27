@extends('layouts.app')

@section('content')
    <div class="container mx-auto -mt-5 px-2 py-6 sm:mt-0 sm:px-6 sm:py-6" x-data="modalHandler()">

        <!-- HEADER -->
        <div class="mb-6 hidden flex-col gap-3 sm:flex sm:flex-row sm:items-center sm:justify-between">
            <h1 class="text-lg font-bold text-gray-800 sm:text-2xl">💰 Manajemen Hutang & Piutang</h1>
            <div class="flex gap-2">
                <button class="w-full rounded-lg bg-red-500 px-4 py-2 text-white shadow hover:bg-red-600 sm:w-auto"
                    @click="openModal('hutang')">+ Tambah Hutang</button>
                <button class="w-full rounded-lg bg-green-500 px-4 py-2 text-white shadow hover:bg-green-600 sm:w-auto"
                    @click="openModal('piutang')">+ Tambah Piutang</button>
            </div>
        </div>
        <!-- FAB (Mobile Only) -->
        <div class="fixed bottom-24 left-4 z-50 md:hidden" x-data="{ open: false }">
            <!-- Tooltip Menu -->
            <div class="mb-3 flex flex-col items-end space-y-2" x-show="open" x-transition>
                <button
                    class="flex items-center gap-2 rounded-lg bg-red-500 px-3 py-2 text-sm text-white shadow-lg hover:bg-red-600"
                    @click="openModal('hutang'); open=false">
                    <i class="fa fa-minus-circle"></i> Hutang
                </button>
                <button
                    class="flex items-center gap-2 rounded-lg bg-green-500 px-3 py-2 text-sm text-white shadow-lg hover:bg-green-600"
                    @click="openModal('piutang'); open=false">
                    <i class="fa fa-plus-circle"></i> Piutang
                </button>
            </div>

            <!-- FAB Button -->
            <button
                class="flex h-14 w-14 items-center justify-center rounded-full bg-blue-600 text-white shadow-lg transition hover:bg-blue-700"
                @click="open = !open">
                <i class="fa fa-plus text-2xl transition-transform" :class="{ 'rotate-45': open }"></i>
            </button>
        </div>

        <!-- GRID -->
        <div class="grid gap-6 md:grid-cols-1">

            <!-- HUTANG -->
            <div class="overflow-hidden rounded-xl bg-white shadow">
                <div class="flex items-center justify-between border-b p-2 sm:p-4">
                    <h2 class="text-sm font-semibold text-gray-700 sm:text-lg">📉 Daftar Hutang</h2>
                </div>

                <!-- DESKTOP TABLE -->
                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm text-gray-600">
                        <thead class="bg-gray-100 text-xs uppercase text-gray-700">
                            <tr>
                                <th class="px-4 py-3">Nama</th>
                                <th class="px-4 py-3">Alamat</th>
                                <th class="px-4 py-3">Total</th>
                                <th class="px-4 py-3">Sisa</th>
                                <th class="px-4 py-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($hutangs as $h)
                                <tr class="border-b hover:bg-gray-50">
                                    <td class="px-4 py-3">{{ $h->nama }}</td>
                                    <td class="px-4 py-3">{{ $h->alamat }}</td>
                                    <td class="px-4 py-3">Rp {{ number_format($h->total, 0, ',', '.') }}</td>
                                    <td class="{{ $h->sisa == 0 ? 'text-gray-500' : 'text-red-600' }} px-4 py-3">
                                        {{ $h->sisa == 0 ? 'Lunas' : 'Rp ' . number_format($h->sisa, 0, ',', '.') }}
                                    </td>
                                    <td class="space-x-2 px-4 py-3">
                                        @if ($h->sisa > 0)
                                            <button class="rounded bg-blue-500 px-3 py-1 text-white hover:bg-blue-600"
                                                @click="bayarModal('hutang','{{ $h->kode_hutang }}','{{ $h->sisa }}')">
                                                Bayar
                                            </button>
                                        @else
                                            <button class="cursor-not-allowed rounded bg-gray-400 px-3 py-1 text-white"
                                                disabled>
                                                Lunas
                                            </button>
                                        @endif

                                        <button class="rounded bg-gray-500 px-3 py-1 text-white hover:bg-gray-600"
                                            @click="riwayatModal('hutang','{{ $h->kode_hutang }}')">Riwayat</button>
                                        <button class="rounded bg-purple-500 px-3 py-1 text-white hover:bg-purple-600"
                                            @click="detailModal('hutang',{
                                    nama:'{{ $h->nama }}',
                                    no_hp:'{{ $h->no_hp }}',
                                    alamat:'{{ $h->alamat }}',
                                    total:'{{ $h->total }}',
                                    sisa:'{{ $h->sisa }}'
                                })">Detail</button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="py-4 text-center text-gray-500" colspan="5">Belum ada data hutang</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- MOBILE LIST (COMPACT & ELEGANT, NAMA & TOTAL SEJAJAR) -->
                <div class="block space-y-3 md:hidden">
                    @forelse($hutangs as $h)
                        <div
                            class="rounded-xl border border-gray-200 bg-white p-4 shadow-md transition-shadow duration-200 hover:shadow-lg">
                            <!-- Info utama -->
                            <div class="flex items-center justify-between">
                                <div class="flex-1 pr-3">
                                    <!-- Nama & Total sejajar -->
                                    <div class="flex items-center justify-between">
                                        <div class="truncate text-base font-semibold text-gray-800">{{ $h->nama }}
                                        </div>
                                        <div class="truncate text-sm font-medium text-green-600">
                                            Rp {{ number_format($h->total, 0, ',', '.') }}
                                        </div>
                                    </div>

                                    <!-- Alamat -->
                                    <div class="mt-1 truncate text-[12px] text-gray-500">{{ $h->alamat }}</div>

                                    <!-- Sisa -->
                                    <div
                                        class="{{ $h->sisa == 0 ? 'text-gray-400' : 'text-red-600' }} mt-1 text-sm font-medium">
                                        Sisa: {{ $h->sisa == 0 ? 'Lunas' : 'Rp ' . number_format($h->sisa, 0, ',', '.') }}
                                    </div>
                                </div>

                                <!-- Tombol utama (Bayar / Lunas) -->
                                @if ($h->sisa > 0)
                                    <button
                                        class="flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-br from-blue-500 to-blue-600 text-white shadow-lg transition-all hover:from-blue-600 hover:to-blue-700"
                                        @click="bayarModal('hutang','{{ $h->kode_hutang }}','{{ $h->sisa }}')">
                                        <i class="fa fa-money-bill-wave text-lg"></i>
                                    </button>
                                @else
                                    <button
                                        class="flex h-10 w-10 cursor-not-allowed items-center justify-center rounded-md bg-green-500 text-white"
                                        disabled>
                                        <i class="fa fa-check text-lg"></i>
                                    </button>
                                @endif
                            </div>

                            <!-- Tombol tambahan -->
                            <div class="mt-3 flex justify-end gap-2 text-[12px]">
                                <button
                                    class="flex items-center gap-1 rounded-lg bg-gray-100 px-3 py-1 text-gray-600 transition-all hover:bg-gray-200">
                                    <i class="fa fa-clock"></i> Riwayat
                                </button>
                                <button
                                    class="flex items-center gap-1 rounded-lg bg-gray-100 px-3 py-1 text-gray-600 transition-all hover:bg-gray-200"
                                    @click="detailModal('hutang', {
                                        nama:'{{ $h->nama }}',
                                        no_hp:'{{ $h->no_hp }}',
                                        alamat:'{{ $h->alamat }}',
                                        total:'{{ $h->total }}',
                                        sisa:'{{ $h->sisa }}'
                                    })">
                                    <i class="fa fa-info-circle"></i> Detail
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-sm italic text-gray-500">Belum ada data hutang</div>
                    @endforelse
                </div>

            </div>

            <!-- PIUTANG -->
            <div class="overflow-hidden rounded-xl bg-white shadow">
                <div class="flex items-center justify-between border-b p-2 sm:p-4">
                    <h2 class="text-sm font-semibold text-gray-700 sm:text-lg">📈 Daftar Piutang</h2>
                </div>

                <!-- DESKTOP TABLE -->
                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm text-gray-600">
                        <thead class="bg-gray-100 text-xs uppercase text-gray-700">
                            <tr>
                                <th class="px-4 py-3">Nama</th>
                                <th class="px-4 py-3">Alamat</th>
                                <th class="px-4 py-3">Total</th>
                                <th class="px-4 py-3">Sisa</th>
                                <th class="px-4 py-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($piutangs as $p)
                                <tr class="border-b hover:bg-gray-50">
                                    <td class="px-4 py-3">{{ $p->nama }}</td>
                                    <td class="px-4 py-3">{{ $p->alamat }}</td>
                                    <td class="px-4 py-3">Rp {{ number_format($p->total, 0, ',', '.') }}</td>
                                    <td class="{{ $p->sisa == 0 ? 'text-gray-500' : 'text-green-600' }} px-4 py-3">
                                        {{ $p->sisa == 0 ? 'Lunas' : 'Rp ' . number_format($p->sisa, 0, ',', '.') }}
                                    </td>
                                    <td class="space-x-2 px-4 py-3">
                                        @if ($p->sisa > 0)
                                            <button class="rounded bg-blue-500 px-3 py-1 text-white hover:bg-blue-600"
                                                @click="bayarModal('piutang','{{ $p->kode_piutang }}','{{ $p->sisa }}')">
                                                Bayar
                                            </button>
                                        @else
                                            <button class="cursor-not-allowed rounded bg-gray-400 px-3 py-1 text-white"
                                                disabled>
                                                Lunas
                                            </button>
                                        @endif

                                        <button class="rounded bg-gray-500 px-3 py-1 text-white hover:bg-gray-600"
                                            @click="riwayatModal('piutang','{{ $p->kode_piutang }}')">Riwayat</button>
                                        <button class="rounded bg-purple-500 px-3 py-1 text-white hover:bg-purple-600"
                                            @click="detailModal('piutang',{
                                    nama:'{{ $p->nama }}',
                                    no_hp:'{{ $p->no_hp }}',
                                    alamat:'{{ $p->alamat }}',
                                    total:'{{ $p->total }}',
                                    sisa:'{{ $p->sisa }}'
                                })">Detail</button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="py-4 text-center text-gray-500" colspan="5">Belum ada data piutang</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- MOBILE LIST (PIUTANG - ELEGANT & SEJAJAR) -->
                <div class="block space-y-3 md:hidden">
                    @forelse($piutangs as $p)
                        <div
                            class="rounded-xl border border-gray-200 bg-white p-4 shadow-md transition-shadow duration-200 hover:shadow-lg">
                            <!-- Info utama -->
                            <div class="flex items-center justify-between">
                                <div class="flex-1 pr-3">
                                    <!-- Nama & Total sejajar -->
                                    <div class="flex items-center justify-between">
                                        <div class="truncate text-base font-semibold text-gray-800">{{ $p->nama }}
                                        </div>
                                        <div class="truncate text-sm font-medium text-green-600">
                                            Rp {{ number_format($p->total, 0, ',', '.') }}
                                        </div>
                                    </div>

                                    <!-- Alamat -->
                                    <div class="mt-1 truncate text-[12px] text-gray-500">{{ $p->alamat }}</div>

                                    <!-- Sisa -->
                                    <div
                                        class="{{ $p->sisa == 0 ? 'text-gray-400' : 'text-green-600' }} mt-1 text-sm font-medium">
                                        Sisa: {{ $p->sisa == 0 ? 'Lunas' : 'Rp ' . number_format($p->sisa, 0, ',', '.') }}
                                    </div>
                                </div>

                                <!-- Tombol utama (Bayar / Lunas) -->
                                @if ($p->sisa > 0)
                                    <button
                                        class="flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-br from-blue-500 to-blue-600 text-white shadow-lg transition-all hover:from-blue-600 hover:to-blue-700"
                                        @click="bayarModal('piutang','{{ $p->kode_piutang }}','{{ $p->sisa }}')">
                                        <i class="fa fa-money-bill-wave text-lg"></i>
                                    </button>
                                @else
                                    <button
                                        class="flex h-10 w-10 cursor-not-allowed items-center justify-center rounded-full bg-green-500 text-white"
                                        disabled>
                                        <i class="fa fa-check text-lg"></i>
                                    </button>
                                @endif
                            </div>

                            <!-- Tombol tambahan -->
                            <div class="mt-3 flex justify-end gap-2 text-[12px]">
                                <button
                                    class="flex items-center gap-1 rounded-lg bg-gray-100 px-3 py-1 text-gray-600 transition-all hover:bg-gray-200"
                                    @click="riwayatModal('piutang','{{ $p->kode_piutang }}')">
                                    <i class="fa fa-clock"></i> Riwayat
                                </button>
                                <button
                                    class="flex items-center gap-1 rounded-lg bg-gray-100 px-3 py-1 text-gray-600 transition-all hover:bg-gray-200"
                                    @click="detailModal('piutang', {
                        nama:'{{ $p->nama }}',
                        no_hp:'{{ $p->no_hp }}',
                        alamat:'{{ $p->alamat }}',
                        total:'{{ $p->total }}',
                        sisa:'{{ $p->sisa }}'
                    })">
                                    <i class="fa fa-info-circle"></i> Detail
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-sm italic text-gray-500">Belum ada data piutang</div>
                    @endforelse
                </div>

            </div>


        </div>
        <!-- MODAL (satu modal untuk semua aksi) -->
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50" x-cloak x-show="isOpen"
            x-transition.opacity @click.self="closeModal()">
            <div class="w-full max-w-lg rounded-xl bg-white p-6 shadow-lg" @keydown.escape.window="closeModal()">
                <div class="mb-4 flex items-center justify-between border-b pb-3">
                    <h3 class="text-lg font-semibold" x-text="modalTitle"></h3>
                    <button class="text-gray-500 hover:text-gray-700" @click="closeModal()">✖</button>
                </div>

                <!-- Tambah Hutang / Piutang -->
                <form x-show="modalType==='hutang' || modalType==='piutang'" method="POST"
                    :action="modalType === 'hutang' ? '{{ route('hutang_piutang.storeHutang') }}' :
                        '{{ route('hutang_piutang.storePiutang') }}'">
                    @csrf
                    <div class="space-y-3">
                        <input class="w-full rounded border px-3 py-2" name="nama" type="text" placeholder="Nama"
                            required>
                        <input class="w-full rounded border px-3 py-2" name="no_hp" type="text"
                            placeholder="No HP">
                        <input class="w-full rounded border px-3 py-2" name="alamat" type="text"
                            placeholder="Alamat">
                        <input class="w-full rounded border px-3 py-2" name="total" type="number" placeholder="Total"
                            required>
                        <select class="w-full rounded border px-3 py-2" name="kode_account">
                            @foreach ($accounts as $a)
                                <option value="{{ $a->kode_account }}">{{ $a->nama_account }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mt-4 flex justify-end gap-2">
                        <button class="rounded bg-gray-300 px-4 py-2" type="button" @click="closeModal()">Batal</button>
                        <button class="rounded bg-green-500 px-4 py-2 text-white" type="submit">Simpan</button>
                    </div>
                </form>

                <!-- Form Bayar -->
                <form x-show="modalType==='bayar'" method="POST" :action="bayarUrl">
                    @csrf
                    <div class="space-y-3">
                        <input class="w-full rounded border px-3 py-2" name="jumlah" type="number"
                            :max="maxBayar" placeholder="Jumlah bayar" required>
                        <select class="w-full rounded border px-3 py-2" name="kode_account">
                            @foreach ($accounts as $a)
                                <option value="{{ $a->kode_account }}">{{ $a->nama_account }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mt-4 flex justify-end gap-2">
                        <button class="rounded bg-gray-300 px-4 py-2" type="button" @click="closeModal()">Batal</button>
                        <button class="rounded bg-blue-500 px-4 py-2 text-white" type="submit">Bayar</button>
                    </div>
                </form>

                <!-- Riwayat -->
                <div class="max-h-64 overflow-y-auto" x-show="modalType==='riwayat'">
                    <template x-for="r in riwayat" :key="r.tanggal">
                        <div class="flex justify-between border-b py-2 text-sm">
                            <span x-text="r.tanggal"></span>
                            <span x-text="`Rp ${Number(r.jumlah).toLocaleString()}`"></span>
                            <span class="text-gray-500" x-text="r.account"></span>
                        </div>
                    </template>
                    <div class="py-4 text-center text-gray-500" x-show="riwayat.length === 0">Belum ada riwayat</div>
                </div>

                <!-- Detail -->
                <div class="space-y-3" x-show="modalType==='detail'">
                    <div class="flex justify-between"><span class="font-semibold">Nama:</span> <span
                            x-text="detailData.nama"></span></div>
                    <div class="flex justify-between"><span class="font-semibold">No HP:</span> <span
                            x-text="detailData.no_hp || '-'"></span></div>
                    <div class="flex justify-between"><span class="font-semibold">Alamat:</span> <span
                            x-text="detailData.alamat || '-'"></span></div>
                    <div class="flex justify-between"><span class="font-semibold">Total:</span> <span
                            x-text="`Rp ${Number(detailData.total).toLocaleString()}`"></span></div>
                    <div class="flex justify-between"><span class="font-semibold">Sisa:</span> <span
                            x-text="`Rp ${Number(detailData.sisa).toLocaleString()}`"></span></div>
                </div>
            </div>
        </div>

    </div>
@endsection
@section('scripts')
    <script>
        function modalHandler() {
            return {
                isOpen: false,
                modalType: '',
                modalTitle: '',
                bayarUrl: '',
                maxBayar: 0,
                riwayat: [],
                detailData: {},

                // ===========================
                // Tambah Hutang / Piutang
                // ===========================
                openModal(type) {
                    this.resetState(); // reset sebelum set data baru
                    this.isOpen = true;
                    this.modalType = type;
                    this.modalTitle = type === 'hutang' ? 'Tambah Hutang' : 'Tambah Piutang';
                },

                // ===========================
                // Bayar Hutang / Piutang
                // ===========================
                bayarModal(type, kode, max) {
                    this.resetState();
                    this.isOpen = true;
                    this.modalType = 'bayar';
                    this.modalTitle = type === 'hutang' ? 'Bayar Hutang' : 'Bayar Piutang';
                    this.bayarUrl = type === 'hutang' ?
                        `{{ url('hutang-piutang/hutang') }}/${kode}/bayar` :
                        `{{ url('hutang-piutang/piutang') }}/${kode}/bayar`;
                    this.maxBayar = Number(max); // pastikan tipe number
                },

                // ===========================
                // Riwayat Pembayaran
                // ===========================
                async riwayatModal(type, kode) {
                    this.resetState();
                    this.isOpen = true;
                    this.modalType = 'riwayat';
                    this.modalTitle = type === 'hutang' ? 'Riwayat Pembayaran Hutang' : 'Riwayat Penerimaan Piutang';
                    this.riwayat = [];

                    let url = type === 'hutang' ?
                        `{{ url('hutang-piutang/hutang') }}/${kode}/riwayat` :
                        `{{ url('hutang-piutang/piutang') }}/${kode}/riwayat`;

                    try {
                        let res = await fetch(url);
                        if (!res.ok) throw new Error('Fetch error');
                        let data = await res.json();

                        // pastikan setiap item jumlahnya number
                        this.riwayat = data.map(r => ({
                            tanggal: r.tanggal,
                            jumlah: Number(r.jumlah),
                            account: r.account
                        }));
                    } catch (e) {
                        console.error(e);
                        this.riwayat = [];
                    }
                },

                // ===========================
                // Detail Hutang / Piutang
                // ===========================
                detailModal(type, data) {
                    this.resetState();
                    this.isOpen = true;
                    this.modalType = 'detail';
                    this.modalTitle = type === 'hutang' ? 'Detail Hutang' : 'Detail Piutang';

                    // pastikan total & sisa number
                    this.detailData = {
                        nama: data.nama,
                        no_hp: data.no_hp || '-',
                        alamat: data.alamat || '-',
                        total: Number(data.total),
                        sisa: Number(data.sisa)
                    };
                },

                // ===========================
                // Tutup Modal
                // ===========================
                closeModal() {
                    this.isOpen = false;
                    this.resetState();
                },

                // ===========================
                // Reset semua state modal
                // ===========================
                resetState() {
                    this.modalType = '';
                    this.modalTitle = '';
                    this.bayarUrl = '';
                    this.maxBayar = 0;
                    this.riwayat = [];
                    this.detailData = {};
                }
            }
        }
    </script>
@endsection
