<!DOCTYPE html>
<html>

    <head>
        <meta charset="utf-8">
        <title>Laporan Dashboard</title>
        <style>
            body {
                font-family: DejaVu Sans, sans-serif;
                font-size: 12px;
                margin: 0;
                padding: 0;
            }

            h2,
            h3 {
                margin: 0;
            }

            h2 {
                font-size: 18px;
                margin-bottom: 4px;
            }

            h3 {
                font-size: 14px;
                margin-top: 12px;
                margin-bottom: 4px;
            }

            table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 6px;
            }

            th,
            td {
                border: 1px solid #ddd;
                padding: 6px;
                text-align: left;
                font-size: 11px;
            }

            th {
                background-color: #4A90E2;
                color: white;
            }

            .kpi {
                width: 48%;
                display: inline-block;
                margin-bottom: 6px;
                padding: 6px;
                border-radius: 4px;
                color: white;
                margin-top: 2px 0;
            }

            .blue {
                background-color: #4A90E2;
            }

            .green {
                background-color: #50E3C2;
            }

            .yellow {
                background-color: #F5A623;
                color: black;
            }

            .purple {
                background-color: #9013FE;
            }

            .red-text {
                color: red;
                font-weight: bold;
            }
        </style>
    </head>

    <body>
        <h2>Laporan Dashboard</h2>
        <p>Periode: {{ $start->format('d M Y') }} - {{ $end->format('d M Y') }}</p>

        <h3>Laporan Penjualan dan Keuntungan</h3>
        <table style="width:100%; margin-top:6px; border-collapse: collapse;">
            <tr>
                <td style="background-color:#4A90E2; color:white; padding:8px; text-align:center; width:25%;">
                    Total Penjualan<br><strong>Rp {{ number_format($totalPenjualan, 0, ',', '.') }}</strong>
                </td>
                <td style="background-color:#1ee417; color:white; padding:8px; text-align:center; width:25%;">
                    Total Keuntungan<br><strong>Rp {{ number_format($totalKeuntungan, 0, ',', '.') }}</strong>
                </td>
                <td style="background-color:#F5A623; color:white; padding:8px; text-align:center; width:25%;">
                    Total Purchase<br><strong>Rp {{ number_format($totalPurchase, 0, ',', '.') }}</strong>
                </td>
                <td style="background-color:#9013FE; color:white; padding:8px; text-align:center; width:25%;">
                    Total Aset<br><strong>Rp {{ number_format($totalAset, 0, ',', '.') }}</strong>
                </td>
            </tr>
        </table>

        <h3>Top Produk Terlaris</h3>
        <table>
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Jumlah</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($topProduk as $nama => $data)
                    <tr>
                        <td>{{ $nama }}</td>
                        <td>{{ $data['jumlah'] }}</td>
                        <td>Rp {{ number_format($data['total'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <h3>Produk Stok Rendah</h3>
        <table>
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Stok</th>
                </tr>
            </thead>
            <tbody>
                @forelse($produkStokRendah as $p)
                    <tr>
                        <td>{{ $p->nama_produk }}</td>
                        <td class="red-text">{{ $p->stok }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2">Tidak ada produk stok rendah</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </body>

</html>
