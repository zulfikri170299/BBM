<?php

namespace App\Http\Controllers\Satker;

use App\Http\Controllers\Controller;
use App\Services\RekapBbm;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class LaporanTahunanController extends Controller
{
    public function index(Request $request, RekapBbm $rekap)
    {
        return view('satker.laporan-tahunan.index', $rekap->tahunan($request));
    }

    public function print(Request $request, RekapBbm $rekap)
    {
        $data = $rekap->tahunan($request);

        return Pdf::loadView('satker.laporan-tahunan.print', $data)
            ->setPaper('A4', 'landscape')
            ->stream("Laporan_BBM_Tahunan_Satker_{$data['year']}.pdf");
    }
}
