<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\RekapBbm;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class LaporanTahunanController extends Controller
{
    public function index(Request $request, RekapBbm $rekap)
    {
        return view('admin.laporan-tahunan.index', $rekap->tahunan($request));
    }

    public function print(Request $request, RekapBbm $rekap)
    {
        $data = $rekap->tahunan($request);

        return Pdf::loadView('admin.laporan-tahunan.print', $data)
            ->setPaper('A4', 'landscape')
            ->stream("Laporan_BBM_Tahunan_{$data['year']}.pdf");
    }
}
