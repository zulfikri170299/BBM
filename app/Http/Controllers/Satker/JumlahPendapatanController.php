<?php

namespace App\Http\Controllers\Satker;

use App\Http\Controllers\Controller;
use App\Services\RekapBbm;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class JumlahPendapatanController extends Controller
{
    public function index(Request $request, RekapBbm $rekap)
    {
        return view('satker.jumlah-pendapatan.index', $rekap->pendapatanTriwulanSatker($request));
    }

    public function tabel(Request $request, RekapBbm $rekap)
    {
        return response()
            ->view('satker.jumlah-pendapatan.tabel', $rekap->pendapatanTriwulanSatker($request))
            ->header('Cache-Control', 'private, no-store');
    }

    public function print(Request $request, RekapBbm $rekap)
    {
        $data = $rekap->pendapatanTriwulanSatker($request);

        return Pdf::loadView('satker.jumlah-pendapatan.print', $data)
            ->setPaper([0, 0, 609.45, 935.43], 'landscape')
            ->stream("jumlah-pendapatan-{$data['tahun']}-TW{$data['triwulan']}.pdf");
    }
}
