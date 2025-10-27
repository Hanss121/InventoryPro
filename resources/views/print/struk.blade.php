<!DOCTYPE html>
<html lang="id">

    <head>
        <meta charset="UTF-8">
        <title>Struk Kasir</title>
        <style>
            body {
                width: 58mm;
                font-family: monospace;
                font-size: 12px;
                margin: 0;
                padding: 5px;
            }

            .center {
                text-align: center;
            }

            .right {
                text-align: right;
            }

            .item {
                display: flex;
                justify-content: space-between;
            }

            hr {
                border: 0;
                border-top: 1px dashed #000;
                margin: 5px 0;
            }
        </style>
    </head>

    <body onload="renderStruk()">

        <div id="struk">
            <div class="center">
                <strong id="tokoNama">Toko ABC</strong><br>
                <span id="tokoAlamat">Jalan Contoh No. 123</span><br>
                <span id="tokoTelp">Telp: 0812-XXXX-XXXX</span>
            </div>

            <hr>

            <div>Kode: <span id="kodeTransaksi"></span></div>
            <div>Tanggal: <span id="tanggal"></span></div>
            <div>Kasir: <span id="kasir"></span></div>
            <div>Pembeli: <span id="pembeli"></span></div>

            <hr>

            <div id="produkList"></div>

            <hr>

            <div class="item"><span>Subtotal</span><span id="subtotal"></span></div>
            <div class="item" id="diskonRow" style="display:none;"><span>Diskon</span><span id="diskon"></span>
            </div>
            <div class="item" id="ongkirRow" style="display:none;"><span>Ongkir</span><span id="ongkir"></span>
            </div>
            <div class="item" id="returnRow" style="display:none;"><span>Return</span><span id="return"></span>
            </div>

            <div class="item"><strong>Total</strong><strong id="total"></strong></div>
            <div class="item"><span>Pembayaran</span><span id="pembayaran"></span></div>
            <div class="item" id="kembalianRow" style="display:none;"><span>Kembalian</span><span
                    id="kembalian"></span></div>
            <div class="item" id="sisaRow" style="display:none;"><span>Sisa Bayar</span><span id="sisa"></span>
            </div>

            <hr>

            <div class="center">
                Terima kasih telah berbelanja<br>
                Barang yang sudah dibeli tidak bisa dikembalikan
            </div>
        </div>

        <script>
            function formatRupiah(num) {
                return 'Rp' + Number(num).toLocaleString('id-ID');
            }

            function renderStruk() {
                const trx = JSON.parse(localStorage.getItem('strukData'));
                if (!trx) return alert('Data struk tidak ditemukan');

                document.getElementById('kodeTransaksi').textContent = trx.kode;
                document.getElementById('tanggal').textContent = trx.tanggal;
                document.getElementById('kasir').textContent = trx.kasir;
                document.getElementById('pembeli').textContent = trx.pembeli;

                // Produk
                const produkList = document.getElementById('produkList');
                produkList.innerHTML = trx.produk.map(p => `
        <div class="item"><span>${p.nama} x${p.jumlah}</span><span>${formatRupiah(p.total)}</span></div>
    `).join('');

                // Ringkasan
                document.getElementById('subtotal').textContent = formatRupiah(trx.subtotal);
                if (trx.diskon > 0) {
                    document.getElementById('diskonRow').style.display = 'flex';
                    document.getElementById('diskon').textContent = '- ' + formatRupiah(trx.diskon);
                }
                if (trx.ongkir > 0) {
                    document.getElementById('ongkirRow').style.display = 'flex';
                    document.getElementById('ongkir').textContent = '+ ' + formatRupiah(trx.ongkir);
                }
                if (trx.return > 0) {
                    document.getElementById('returnRow').style.display = 'flex';
                    document.getElementById('return').textContent = '- ' + formatRupiah(trx.return);
                }

                document.getElementById('total').textContent = formatRupiah(trx.total);
                document.getElementById('pembayaran').textContent = formatRupiah(trx.pembayaran);
                if (trx.kembalian > 0) {
                    document.getElementById('kembalianRow').style.display = 'flex';
                    document.getElementById('kembalian').textContent = formatRupiah(trx.kembalian);
                }
                if (trx.sisa > 0) {
                    document.getElementById('sisaRow').style.display = 'flex';
                    document.getElementById('sisa').textContent = formatRupiah(trx.sisa);
                }

                // Cetak otomatis
                setTimeout(() => window.print(), 500);
            }
        </script>

    </body>

</html>
