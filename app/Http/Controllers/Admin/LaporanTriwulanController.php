<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\RekapBbm;
use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class LaporanTriwulanController extends Controller
{
    public function index(Request $request, RekapBbm $rekap)
    {
        return view('admin.laporan_triwulan.index', $rekap->triwulan($request));
    }

    public function export(Request $request, RekapBbm $rekap)
    {
        extract($rekap->triwulan($request));

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        $sheet->setCellValue('A1', 'REKAPAN PER 3 BULAN');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        
        $sheet->setCellValue('A2', "Periode $periodeLabel");
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);

        $sheet->setCellValue('A4', 'NO');
        $sheet->setCellValue('B4', 'SATKER');
        
        $colIndex = 3;
        
        $pendapatanColStart = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
        $sheet->setCellValue($pendapatanColStart . '4', 'JUMLAH PENDAPATAN');
        foreach($allBbmTypes as $jenis) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
            $sheet->setCellValue($colLetter . '5', strtoupper($jenis));
            $colIndex++;
        }
        $pendapatanColEnd = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex - 1);
        if ($pendapatanColStart !== $pendapatanColEnd) {
            $sheet->mergeCells($pendapatanColStart . '4:' . $pendapatanColEnd . '4');
        }

        $pemakaianColStart = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
        $sheet->setCellValue($pemakaianColStart . '4', 'PEMAKAIAN');
        foreach($allBbmTypes as $jenis) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
            $sheet->setCellValue($colLetter . '5', strtoupper($jenis));
            $colIndex++;
        }
        $pemakaianColEnd = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex - 1);
        if ($pemakaianColStart !== $pemakaianColEnd) {
            $sheet->mergeCells($pemakaianColStart . '4:' . $pemakaianColEnd . '4');
        }

        $sisaColStart = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
        $sheet->setCellValue($sisaColStart . '4', 'SISA BBM');
        foreach($allBbmTypes as $jenis) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
            $sheet->setCellValue($colLetter . '5', strtoupper($jenis));
            $colIndex++;
        }
        $sisaColEnd = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex - 1);
        if ($sisaColStart !== $sisaColEnd) {
            $sheet->mergeCells($sisaColStart . '4:' . $sisaColEnd . '4');
        }

        $sheet->mergeCells('A4:A5');
        $sheet->mergeCells('B4:B5');

        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex - 1);
        $headerStyle = [
            'font' => ['bold' => true],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'color' => ['argb' => 'FFE0E0E0'],
            ]
        ];
        $sheet->getStyle("A4:{$lastCol}5")->applyFromArray($headerStyle);
        $sheet->getColumnDimension('B')->setWidth(40);
        $sheet->getColumnDimension('A')->setWidth(5);
        for ($i = 3; $i < $colIndex; $i++) {
            $sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i))->setWidth(15);
        }

        $row = 6;
        $no = 1;
        
        foreach ($satkers as $satker) {
            $sheet->setCellValue('A' . $row, $no);
            $sheet->setCellValue('B' . $row, strtoupper($satker->nama_satker));
            
            $currColIndex = 3;

            foreach($allBbmTypes as $jenis) {
                $val = $pendapatan[$satker->id][$jenis] ?? 0;
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($currColIndex);
                $sheet->setCellValue($colLetter . $row, $val);

                $currColIndex++;
            }

            foreach($allBbmTypes as $jenis) {
                $val = $pemakaian[$satker->id][$jenis] ?? 0;
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($currColIndex);
                $sheet->setCellValue($colLetter . $row, $val);

                $currColIndex++;
            }
            
            foreach($allBbmTypes as $jenis) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($currColIndex);
                $valSisa = $sisaBbm[$satker->id][$jenis] ?? 0;
                $sheet->setCellValue($colLetter . $row, $valSisa);
                $currColIndex++;
            }
            
            $no++;
            $row++;
        }

        $sheet->setCellValue('B' . $row, 'TOTAL');
        $sheet->getStyle("A{$row}:B{$row}")->getFont()->setBold(true);
        $sheet->getStyle("A{$row}:B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        
        $lastDataRow = $row - 1;
        for ($i = 3; $i < $colIndex; $i++) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
            $value = $lastDataRow >= 6 ? "=SUM({$colLetter}6:{$colLetter}{$lastDataRow})" : 0;
            $sheet->setCellValue($colLetter . $row, $value);
        }
        $sheet->getStyle("A{$row}:{$lastCol}{$row}")->getFont()->setBold(true);

        $dataStyle = [
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
            ],
        ];
        $sheet->getStyle("A6:{$lastCol}{$row}")->applyFromArray($dataStyle);
        if ($row > 6) {
            $sheet->getStyle("B6:B" . ($row - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        }
        $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $writer = new Xlsx($spreadsheet);
        $fileName = 'Laporan_Triwulan_' . $tahun . '_T' . $triwulan . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function print(Request $request, RekapBbm $rekap)
    {
        $data = $rekap->triwulan($request);

        $pdf = Pdf::loadView('admin.laporan_triwulan.print', $data)
            ->setPaper([0, 0, 609.45, 935.43], 'landscape');

        return $pdf->stream('laporan-triwulan-' . $data['tahun'] . '-T' . $data['triwulan'] . '-' . date('Y-m-d_H-i') . '.pdf');
    }
}
