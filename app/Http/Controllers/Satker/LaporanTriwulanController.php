<?php

namespace App\Http\Controllers\Satker;

use App\Http\Controllers\Controller;
use App\Services\RekapBbm;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class LaporanTriwulanController extends Controller
{
    public function index(Request $request, RekapBbm $rekap)
    {
        return view('satker.laporan_triwulan.index', $this->data($request, $rekap));
    }

    public function print(Request $request, RekapBbm $rekap)
    {
        $data = $this->data($request, $rekap);
        $pdf = Pdf::loadView('satker.laporan_triwulan.print', $data)
            ->setPaper([0, 0, 609.45, 935.43], 'landscape');

        return $pdf->stream('laporan-triwulan-' . $data['tahun'] . '-T' . $data['triwulan'] . '-' . date('Y-m-d_H-i') . '.pdf');
    }

    private function data(Request $request, RekapBbm $rekap): array
    {
        $data = $rekap->triwulan($request);
        $data['pendapatan'] = $data['total']['pendapatan'];
        $data['pemakaian'] = $data['total']['pemakaian'];
        $data['sisaBbm'] = $data['total']['sisa'];

        return $data;
    }
}
