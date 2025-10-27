<?php

namespace App\Exports;

use App\Models\Product;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class ProductExport implements FromCollection, WithHeadings, WithStyles, WithColumnFormatting
{
    public function collection()
    {
        return Product::select(
            'kode_produk',
            'nama_produk',
            'kategori',
            'stok',
            'harga_beli',
            'harga_umum',
            'harga_distributor'
        )->get();
    }

    public function headings(): array
    {
        return [
            'Kode Produk',
            'Nama Produk',
            'Kategori',
            'Stok',
            'Harga Beli',
            'Harga Umum',
            'Harga Distributor',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        // Header bold dan background
        $sheet->getStyle('A1:G1')->getFont()->setBold(true);
        $sheet->getStyle('A1:G1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FF4A90E2');
        $sheet->getStyle('A1:G1')->getFont()->getColor()->setARGB('FFFFFFFF');

        // Auto size kolom
        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Conditional formatting untuk stok < 10
        $highestRow = $sheet->getHighestRow();
        for ($row = 2; $row <= $highestRow; $row++) {
            $stockCell = $sheet->getCell("D{$row}");
            if ($stockCell->getValue() < 10) {
                $sheet->getStyle("D{$row}")->getFont()->getColor()->setARGB('FFFF0000'); // merah
            }
        }
    }

    public function columnFormats(): array
    {
        return [
            'E' => NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1, // harga beli
            'F' => NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1, // harga umum
            'G' => NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1, // harga distributor
        ];
    }
}