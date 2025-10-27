<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Exports\ProductExport;
use Maatwebsite\Excel\Facades\Excel;

class ProductController extends Controller
{
    /**
     * Display a listing of the products with search and filter functionality.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        // 🔹 Ambil daftar kategori unik dari seluruh tabel produk
        $categories = Product::whereNotNull('kategori')
            ->where('kategori', '!=', '')
            ->select('kategori')
            ->distinct()
            ->orderBy('kategori', 'asc')
            ->pluck('kategori');

        // 🔹 Siapkan query produk dasar
        $query = Product::query();

        // 🔹 Filter pencarian (nama/kode produk)
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('nama_produk', 'like', '%' . $search . '%')
                    ->orWhere('kode_produk', 'like', '%' . $search . '%');
            });
        }

        // 🔹 Filter berdasarkan kategori
        if ($request->filled('category')) {
            $query->where('kategori', $request->input('category'));
        }

        // 🔹 Filter harga beli minimal
        if ($request->filled('harga_min')) {
            $query->where('harga_beli', '>=', $request->input('harga_min'));
        }

        // 🔹 Filter harga beli maksimal
        if ($request->filled('harga_max')) {
            $query->where('harga_beli', '<=', $request->input('harga_max'));
        }

        // 🔹 Pagination 10 item per halaman
        $products = $query->orderBy('nama_produk', 'asc')->paginate(50);

        // 🔹 Agar pagination tetap membawa filter yang aktif
        $products->appends($request->all());

        // 🔹 Kirim data ke view
        return view('products.index', compact('products', 'categories'));
    }



    /**
     * Store a newly created product in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nama_produk' => 'required|string|max:255',
            'kategori' => 'nullable|string|max:255',
            'stok' => 'required|integer|min:0',
            'harga_beli' => 'nullable|numeric|min:0',
            'harga_umum' => 'nullable|numeric|min:0',
            'harga_distributor' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        // Cek produk terakhir
        $lastProduct = Product::orderBy('kode_produk', 'desc')->first();

        // Kalau ada produk sebelumnya
        if ($lastProduct && isset($lastProduct->kode_produk)) {
            // Ambil angka dari kode terakhir, misal "PRD009" → 9
            $lastNumber = (int) preg_replace('/[^0-9]/', '', $lastProduct->kode_produk);
            $newNumber = $lastNumber + 1;
        } else {
            // Kalau belum ada produk sama sekali → mulai dari 1
            $newNumber = 1;
        }

        // Format hasil akhir
        $kodeBaru = 'PRD' . str_pad($newNumber, 3, '0', STR_PAD_LEFT);


        // Isi data
        $data = $request->all();
        $data['kode_produk'] = $kodeBaru;
        $data['harga_beli'] = $request->input('harga_beli', 0) ?: 0;
        $data['harga_umum'] = $request->input('harga_umum', 0) ?: 0;
        $data['harga_distributor'] = $request->input('harga_distributor', 0) ?: 0;

        Product::create($data);

        return redirect()->route('products.index')->with('success', "Produk berhasil ditambahkan dengan kode $kodeBaru");
    }




    /**
     * Update the specified product in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Product  $product
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Product $product)
    {
        // Validasi data
        $validator = Validator::make($request->all(), [
            'kode_produk' => 'required|unique:products,kode_produk,' . $product->kode_produk . ',kode_produk',
            'nama_produk' => 'required|string|max:255',
            'kategori' => 'nullable|string|max:255',
            'kategori_baru' => 'nullable|string|max:255',
            'stok' => 'required|integer|min:0',
            'harga_beli' => 'required|numeric|min:0',
            'harga_umum' => 'required|numeric|min:0',
            'harga_distributor' => 'required|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        // Siapkan data untuk update
        $data = $request->all();

        // Jika user pilih "+ Tambah kategori baru"
        if ($request->kategori === '_new') {
            // Ganti nilai kategori dengan input baru
            $data['kategori'] = $request->kategori_baru;
        }

        // Hapus kategori_baru dari array agar tidak menyebabkan error mass assignment
        unset($data['kategori_baru']);

        // Update produk
        $product->update($data);

        return redirect()->route('products.index')->with('success', 'Produk berhasil diperbarui.');
    }



    public function destroy(Product $product)
    {
        $product->delete();

        return redirect()->route('products.index')->with('success', 'Produk berhasil dihapus.');
    }
    public function search(Request $request)
    {
        $search = $request->get('search');
        $query = Product::query();

        if ($search) {
            $query->where('nama_produk', 'like', "%{$search}%")
                ->orWhere('kode_produk', 'like', "%{$search}%");
        }

        return response()->json(
            $query->select('kode_produk', 'nama_produk', 'stok', 'harga_umum', 'harga_distributor')->limit(20)->get()
        );
    }
    public function exportExcel()
    {
        return Excel::download(new ProductExport, 'produk.xlsx');
    }
}
