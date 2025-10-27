document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("transactionForm");
    const submitDesktop = document.getElementById("submitTransactionBtn");
    const submitMobile = document.getElementById("submitTransactionBtnMobile");

    const tableBody = document.getElementById("productsTableBody");
    const grandTotalEl = document.getElementById("grandTotal");
    const nominalPembayaran = document.getElementById("nominalPembayaran");
    const selisihEl = document.getElementById("selisih");
    const selisihLabel = document.getElementById("selisihLabel");
    const diskonTransaksi = document.getElementById("diskonTransaksi");
    const ongkirInput = document.getElementById("ongkir");
    const statusPembayaran = document.getElementById("statusPembayaran");
    const sisaPembayaranEl = document.getElementById("sisaPembayaran");
    const tipeInputEl = document.getElementById("tipeInput");
    const statusInput = document.getElementById("statusInput");

    function formatRp(num) {
        return "Rp " + Number(num || 0).toLocaleString("id-ID");
    }

    function setButtonLoading(btn, loading) {
        if (!btn) return;
        const text = btn.querySelector(".btn-text");
        const spinner = btn.querySelector(".btn-spinner");
        btn.disabled = loading;
        if (text) text.classList.toggle("hidden", loading);
        if (spinner) spinner.classList.toggle("hidden", !loading);
    }

    function getTipeTransaksi() {
        const activeBtn = document.querySelector(".tipe-btn.bg-blue-500");
        return activeBtn?.dataset.value || tipeInputEl?.value || "UMUM";
    }

    function updateTotals() {
        if (!tableBody) return;

        let totalProduk = 0;
        const tipeTransaksi = getTipeTransaksi();
        const statusTransaksi = statusInput?.value?.toUpperCase() || "SELESAI";

        tableBody.querySelectorAll("tr").forEach((row) => {
            const jumlahInput = row.querySelector(".jumlah");
            if (!jumlahInput) return;

            let jumlah = parseInt(jumlahInput.value || 0, 10);
            const hargaModal = parseFloat(
                row.querySelector(".hargaModal")?.value || 0
            );
            const labaInput = row.querySelector(".labaProduk");
            const hargaInput = row.querySelector(".harga");

            // Ambil stok asli dari produk (harus dikirim dari server di attribute data-stok-asli)
            const stokAsli = parseInt(row.dataset.stokAsli || 9999, 10);

            // Batasi jumlah input sesuai stok asli jika bukan PREORDER
            if (statusTransaksi !== "PREORDER") {
                if (jumlah > stokAsli) jumlah = jumlahInput.value = stokAsli;
            }

            let harga = 0;
            if (tipeTransaksi === "UMUM")
                harga = parseFloat(row.querySelector(".hargaUmum")?.value || 0);
            else if (tipeTransaksi === "Distributor")
                harga = parseFloat(
                    row.querySelector(".hargaDistributor")?.value || 0
                );
            else if (tipeTransaksi === "Khusus")
                harga = parseFloat(hargaInput.value || 0);

            if (hargaInput) {
                hargaInput.value = Math.round(harga);
                hargaInput.readOnly = tipeTransaksi !== "Khusus";
                hargaInput.classList.toggle(
                    "bg-gray-100",
                    tipeTransaksi !== "Khusus"
                );
            }

            const subtotal = jumlah * (isNaN(harga) ? 0 : harga);
            if (row.querySelector(".total"))
                row.querySelector(".total").value = Math.round(subtotal);

            const laba =
                ((isNaN(harga) ? 0 : harga) -
                    (isNaN(hargaModal) ? 0 : hargaModal)) *
                jumlah;
            if (labaInput) labaInput.value = Math.round(laba);

            totalProduk += subtotal;
        });

        const diskon = parseFloat(diskonTransaksi?.value || 0);
        const ongkir = parseFloat(ongkirInput?.value || 0);
        const totalAkhir = Math.max(totalProduk - diskon, 0) + ongkir;

        if (grandTotalEl) grandTotalEl.textContent = formatRp(totalAkhir);

        const bayar = parseFloat(nominalPembayaran?.value || 0);
        let selisih = bayar - totalAkhir;

        if (selisih >= 0) {
            selisihLabel.innerHTML = `<i class="fas fa-coins text-green-500"></i> Kembalian:`;
            if (statusPembayaran) statusPembayaran.value = "LUNAS";
        } else {
            selisihLabel.innerHTML = `<i class="fas fa-exclamation-circle text-red-500"></i> Kekurangan:`;
            selisih = Math.abs(selisih);
            if (statusPembayaran) statusPembayaran.value = "PENDING";
        }

        if (selisihEl) selisihEl.textContent = formatRp(selisih);
        if (sisaPembayaranEl)
            sisaPembayaranEl.textContent = formatRp(
                Math.max(totalAkhir - bayar, 0)
            );
    }

    // Event input
    tableBody
        ?.querySelectorAll(".jumlah, .harga")
        .forEach((i) => i.addEventListener("input", updateTotals));
    diskonTransaksi?.addEventListener("input", updateTotals);
    ongkirInput?.addEventListener("input", updateTotals);
    nominalPembayaran?.addEventListener("input", updateTotals);

    // Toggle tipe transaksi
    document.querySelectorAll(".tipe-btn").forEach((btn) => {
        btn.addEventListener("click", () => {
            document
                .querySelectorAll(".tipe-btn")
                .forEach((b) =>
                    b.classList.remove("bg-blue-500", "text-white")
                );
            btn.classList.add("bg-blue-500", "text-white");
            if (tipeInputEl) tipeInputEl.value = btn.dataset.value || "UMUM";
            updateTotals();
        });
    });

    // Toggle status barang
    document.querySelectorAll(".status-btn").forEach((btn) => {
        btn.addEventListener("click", () => {
            if (statusInput) statusInput.value = btn.dataset.value;
            document
                .querySelectorAll(".status-btn")
                .forEach((b) =>
                    b.classList.remove("bg-blue-500", "text-white")
                );
            btn.classList.add("bg-blue-500", "text-white");
            updateTotals(); // refresh logika stok saat status berubah
        });
    });

    // Modal open/close
    document.querySelectorAll("[data-modal]").forEach((btn) => {
        btn.addEventListener("click", () => {
            const modal = document.getElementById(btn.dataset.modal);
            if (modal) modal.classList.remove("hidden");
        });
    });
    document.querySelectorAll(".close-modal").forEach((btn) => {
        btn.addEventListener("click", () => {
            const modal = btn.closest(".fixed");
            if (modal) modal.classList.add("hidden");
        });
    });

    // Submit → ubah action sesuai status transaksi
    form?.addEventListener("submit", function () {
        const statusTransaksi = statusInput?.value?.toUpperCase() || "SELESAI";
        if (statusTransaksi === "PREORDER") {
            form.action = form.dataset.routePreorder;
        } else {
            form.action = form.dataset.routeNormal;
        }

        setButtonLoading(submitDesktop, true);
        setButtonLoading(submitMobile, true);
    });

    // Inisialisasi
    if (tipeInputEl) tipeInputEl.value = getTipeTransaksi();
    updateTotals();
});
