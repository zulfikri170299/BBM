<?php

namespace App\Exports;

use App\Imports\LembarImportKendaraan;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class KendaraanTemplateExport implements FromArray, WithHeadings, WithTitle, WithEvents
{
    public function __construct(private bool $pakaiSatker = false) {}

    public function headings(): array
    {
        return array_merge(['NO'], $this->pakaiSatker ? ['SATKER'] : [], array_values(LembarImportKendaraan::KOLOM));
    }

    public function title(): string
    {
        return 'Data Kendaraan';
    }

    public function array(): array
    {
        return [];
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event) {
            $sheet = $event->sheet->getDelegate();
            $last = Coordinate::stringFromColumnIndex(count($this->headings()));
            $headerStyle = [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F46E5']],
                'alignment' => ['wrapText' => true, 'vertical' => 'center', 'horizontal' => 'center'],
            ];
            $sheet->getStyle("A1:{$last}1")->applyFromArray($headerStyle);
            $sheet->getRowDimension(1)->setRowHeight(34);
            $sheet->freezePane('C2');
            $widths = array_merge([7], $this->pakaiSatker ? [25] : [], [19, 23, 23, 21, 15, 13, 20, 28, 24]);
            foreach ($widths as $index => $width) {
                $column = Coordinate::stringFromColumnIndex($index + 1);
                $sheet->getColumnDimension($column)->setWidth($width);
                if ($index > 0) {
                    $sheet->getStyle("{$column}:{$column}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
                }
            }

            $book = $sheet->getParent();
            $guide = $book->createSheet();
            $guide->setTitle('Petunjuk');
            foreach ([
                'PETUNJUK PENGISIAN',
                'Isi data kendaraan mulai baris 2 pada tab Data Kendaraan. Kolom NO bersifat opsional.',
                'Semua kolom data pada template baru wajib diisi.',
                'Roda Kendaraan diisi R2, R4, R6, atau Non Kendaraan. Jenis BBM diisi Pertamax atau Pertamina Dex.',
                'Nomor rangka, nomor mesin, kode barang SIMAN, dan NUP disimpan sebagai teks agar nol di depan tetap ada.',
                'Setelah impor, buka Edit Kendaraan untuk mengunggah foto tampak depan.',
                $this->pakaiSatker ? 'Isi SATKER sesuai nama satuan kerja yang terdaftar.' : 'Kendaraan diimpor ke Satker akun Anda.',
                'Contoh isian berikut hanya sebagai panduan.',
            ] as $index => $line) {
                $row = $index + 1;
                $guide->mergeCells("A{$row}:{$last}{$row}");
                $guide->setCellValue("A{$row}", $line);
            }
            $guide->getStyle('A1')->getFont()->setBold(true);
            $guide->fromArray($this->headings(), null, 'A10');
            $sample = array_merge(['1'], $this->pakaiSatker ? ['BIRO LOGISTIK'] : [], [
                'DR 1234 AB', 'Mobil Patroli', 'MHK12345678901234', 'EN12345678', 'R4', '1500', 'Pertamax', '00302010001', '0009',
            ]);
            foreach ($sample as $index => $value) {
                $column = Coordinate::stringFromColumnIndex($index + 1);
                $guide->setCellValueExplicit("{$column}11", $value, DataType::TYPE_STRING);
                $guide->getColumnDimension($column)->setWidth($widths[$index]);
            }
            $guide->getStyle("A10:{$last}10")->applyFromArray($headerStyle);
            $guide->getRowDimension(10)->setRowHeight(34);
            $book->setActiveSheetIndex(0);
        }];
    }
}
