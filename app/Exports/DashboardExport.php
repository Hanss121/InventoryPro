<?php

namespace App\Exports;

use App\Services\DashboardService;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DashboardExport implements FromView, WithStyles
{
    protected $start;
    protected $end;

    public function __construct($start, $end)
    {
        $this->start = $start;
        $this->end = $end;
    }

    public function view(): View
    {
        $dashboardService = app(DashboardService::class);
        $data = $dashboardService->getDashboardData($this->start, $this->end);
        $data['start'] = $this->start;
        $data['end'] = $this->end;

        return view('dashboard.export_excel', $data);
    }

    public function styles(Worksheet $sheet)
    {
        // Header bold & warna
        $sheet->getStyle('A1:Z1')->getFont()->setBold(true);
        $sheet->getStyle('A1:Z1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FF4A90E2');

        // Auto size kolom
        foreach (range('A', 'Z') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Conditional formatting untuk stok rendah
        $highestRow = $sheet->getHighestRow();
        $sheet->getStyle("B2:B{$highestRow}")->getFont()->getColor()->setARGB('FFFF0000');
    }
}
