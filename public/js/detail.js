document.addEventListener("DOMContentLoaded", function () {
    let productIndexMap = {};

    // Loop semua tombol toggle form tambah produk
    document
        .querySelectorAll('[id^="toggleAddProductBtn-"]')
        .forEach((toggleBtn) => {
            const kode = toggleBtn.id.replace("toggleAddProductBtn-", "");
            const addForm = document.getElementById("addProductForm-" + kode);
            productIndexMap[kode] = 1;

            toggleBtn.addEventListener("click", () => {
                addForm.classList.toggle("hidden");
            });
        });

    window.removeProductRow = function (button) {
        button.closest(".product-row").remove();
    };

    window.fillHarga = function (input) {
        const option = Array.from(input.list.options).find(
            (opt) => opt.value === input.value
        );
        if (option) {
            const row = input.closest(".product-row");
            row.querySelector(".product-harga").value = option.dataset.harga;
            row.querySelector(".product-kode").value = option.dataset.kode;
        }
    };

    window.addProductRow = function (kodeTransaksi) {
        const container = document.getElementById(
            "newProductsContainer-" + kodeTransaksi
        );
        const div = document.createElement("div");
        const index = productIndexMap[kodeTransaksi];
        const datalistId = "productsList-" + kodeTransaksi + "-" + index;

        // ✅ Layout 3 baris vertikal + max width 350px
        div.className =
            "product-row w-full flex flex-col gap-2 rounded border border-gray-200 p-3 bg-gray-50 shadow-sm";

        let datalistOptions = `
            @foreach ($allProducts as $prod)
                <option data-kode="{{ $prod->kode_produk }}" 
                        data-harga="{{ $prod->harga_jual }}" 
                        value="{{ $prod->nama_produk }}"></option>
            @endforeach
        `;

        div.innerHTML = `
            <!-- Baris 1: Produk -->
            <div>
                <input type="text"
                    class="product-search w-full rounded border px-2 py-2 text-sm"
                    placeholder="Cari produk..."
                    list="${datalistId}"
                    oninput="fillHarga(this)"
                    required>
                <datalist id="${datalistId}">${datalistOptions}</datalist>
            </div>

            <!-- Baris 2: Harga -->
            <div>
                <input type="number"
                    name="new_products[${index}][harga]"
                    class="product-harga w-full rounded border px-2 py-2 text-sm"
                    placeholder="Harga"
                    required>
            </div>

            <!-- Baris 3: Jumlah -->
            <div>
                <input type="number"
                    name="new_products[${index}][jumlah]"
                    class="w-full rounded border px-2 py-2 text-sm"
                    placeholder="Jumlah"
                    required>
            </div>

            <!-- Hidden kode produk -->
            <input type="hidden" name="new_products[${index}][kode_produk]" class="product-kode">

            <!-- Tombol hapus -->
            <div>
                <button type="button"
                    class="w-full bg-red-500 text-white px-3 py-2 rounded hover:bg-red-600"
                    onclick="removeProductRow(this)">× Hapus</button>
            </div>
        `;

        container.appendChild(div);
        productIndexMap[kodeTransaksi]++;
    };
});
