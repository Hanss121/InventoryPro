@extends('layouts.app')

@section('title', 'Edit Pembayaran')

@section('content')
    <div class="mx-auto mt-8 max-w-3xl rounded-2xl bg-white p-6 shadow dark:bg-gray-800">
        <h1 class="mb-6 text-2xl font-bold text-gray-800 dark:text-gray-100">
            Edit Pembayaran Transaksi #{{ $payment->transaction->kode_transaksi }}
        </h1>

        <form class="space-y-5" method="POST" action="{{ route('transactions.updateSinglePayment', $payment->id) }}">
            @csrf
            @method('PATCH')

            <div>
                <label class="mb-1 block font-semibold text-gray-700 dark:text-gray-200">Tanggal Pembayaran</label>
                <input
                    class="w-full rounded-xl border-gray-300 focus:ring-2 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                    name="tanggal" type="datetime-local"
                    value="{{ old('tanggal', $payment->tanggal ? \Carbon\Carbon::parse($payment->tanggal)->format('Y-m-d\TH:i') : \Carbon\Carbon::parse($payment->created_at)->format('Y-m-d\TH:i')) }}"
                    required>
                @error('tanggal')
                    <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                @enderror
            </div>



            {{-- Jumlah Pembayaran --}}
            <div>
                <label class="mb-1 block font-semibold text-gray-700 dark:text-gray-200">Jumlah Pembayaran (Rp)</label>
                <input
                    class="w-full rounded-xl border-gray-300 focus:ring-2 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                    name="jumlah_bayar" type="number" value="{{ old('jumlah_bayar', $payment->jumlah_bayar) }}"
                    min="0">
                @error('jumlah_bayar')
                    <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                @enderror
            </div>

            {{-- Akun Pembayaran --}}
            <div>
                <label class="mb-1 block font-semibold text-gray-700 dark:text-gray-200">Akun Pembayaran</label>
                <select
                    class="w-full rounded-xl border-gray-300 focus:ring-2 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                    name="kode_account">
                    @foreach ($accounts as $account)
                        <option value="{{ $account->kode_account }}"
                            {{ old('kode_account', $payment->kode_account) == $account->kode_account ? 'selected' : '' }}>
                            {{ $account->nama_account }}
                        </option>
                    @endforeach
                </select>
                @error('kode_account')
                    <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                @enderror
            </div>

            {{-- Tombol Aksi --}}
            <div class="flex items-center justify-between pt-4">
                <a class="rounded-xl bg-gray-300 px-4 py-2 text-gray-800 transition hover:bg-gray-400 dark:bg-gray-600 dark:text-gray-100 dark:hover:bg-gray-500"
                    href="{{ route('transactions.index', $payment->transaction->kode_transaksi) }}">
                    ← Kembali
                </a>
                <button class="rounded-xl bg-blue-600 px-5 py-2 font-semibold text-white transition hover:bg-blue-700"
                    type="submit">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
@endsection
