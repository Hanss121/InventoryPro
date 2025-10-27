<table>
    <thead>
        <tr>
            <th colspan="3">Laporan Dashboard</th>
        </tr>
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
                <td>{{ $data['total'] }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
