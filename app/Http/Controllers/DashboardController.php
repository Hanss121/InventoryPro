<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Services\DashboardService;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\DashboardExport;
use Barryvdh\DomPDF\Facade\Pdf;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardService $service)
    {
        $start = $request->start_date
            ? Carbon::parse($request->start_date)
            : Carbon::now()->startOfMonth();

        $end = $request->end_date
            ? Carbon::parse($request->end_date)
            : Carbon::now()->endOfMonth();

        if ($end->lt($start)) {
            return redirect()->back()->with('error', 'Tanggal akhir tidak boleh lebih kecil dari tanggal mulai.');
        }

        // ambil stok_filter dari request (bisa null, 'habis', atau 'rendah')
        $stokFilter = $request->stok_filter;

        // lempar ke service
        $data = $service->getDashboardData($start, $end, $stokFilter);

        return view('dashboard.index', array_merge($data, compact('start', 'end', 'stokFilter')));
    }

    public function exportPdf(Request $request, DashboardService $dashboardService)
    {
        $start = $request->start_date ? Carbon::parse($request->start_date) : Carbon::now()->startOfMonth();
        $end   = $request->end_date   ? Carbon::parse($request->end_date)   : Carbon::now()->endOfMonth();

        if ($end->lt($start)) {
            return redirect()->back()->with('error', 'Tanggal akhir tidak boleh lebih kecil dari tanggal mulai.');
        }

        $data = $dashboardService->getDashboardData($start, $end);
        $viewData = array_merge($data, [
            'start' => $start,
            'end'   => $end,
        ]);

        $pdf = Pdf::loadView('dashboard.export_pdf', $viewData)
            ->setPaper('a4', 'portrait');

        $filename = 'laporan-dashboard-' . $start->format('Ymd') . '-' . $end->format('Ymd') . '.pdf';
        return $pdf->download($filename);
    }

    public function exportExcel(Request $request, DashboardService $dashboardService)
    {
        $start = $request->start_date ? Carbon::parse($request->start_date) : Carbon::now()->startOfMonth();
        $end   = $request->end_date ? Carbon::parse($request->end_date) : Carbon::now();

        return Excel::download(new DashboardExport($start, $end), 'laporan-dashboard.xlsx');
    }
}
