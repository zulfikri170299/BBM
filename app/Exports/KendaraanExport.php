<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use App\Models\Kendaraan;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class KendaraanExport extends DefaultValueBinder implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithCustomValueBinder, WithStrictNullComparison
{
    public function __construct(protected ?int $satkerId = null, protected ?string $search = null)
    {
    }

    public function collection()
    {
        return Kendaraan::with('satker')->daftarKendaraan($this->search)
            ->when($this->satkerId !== null, fn ($query) => $query->where('satker_id', $this->satkerId))
            ->get();
    }

    protected const IDENTITAS = [
        'no_polisi' => 'NOMOR POLISI',
        'jenis_kendaraan' => 'JENIS KENDARAAN',
        'nomor_rangka' => 'NOMOR RANGKA',
        'nomor_mesin' => 'NOMOR MESIN',
        'roda' => 'RODA KENDARAAN',
        'cc' => 'CC KENDARAAN',
        'jenis_bbm' => 'JENIS BBM',
        'kode_barang_siman' => 'KODE BARANG PADA APLIKASI SIMAN',
        'nup_siman' => 'NUP PADA APLIKASI SIMAN',
    ];

    protected function columns(): array
    {
        return ['satker.nama_satker' => 'SATUAN KERJA'] + self::IDENTITAS;
    }

    public function headings(): array
    {
        return array_values($this->columns());
    }

    public function map($kendaraan): array
    {
        return array_map(
            fn ($field) => data_get($kendaraan, $field),
            array_keys($this->columns())
        );
    }

    public function bindValue(Cell $cell, $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);
            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function styles(Worksheet $sheet)
    {
        $highestRow = $sheet->getHighestRow();

        $sheet->freezePane('A2');
        $lastColumn = $sheet->getHighestDataColumn();
        $sheet->setAutoFilter("A1:{$lastColumn}{$highestRow}");

        // Header style
        $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4F46E5'], // Indigo-600
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        // Border for whole table
        if ($highestRow > 1) {
            $sheet->getStyle("A1:{$lastColumn}{$highestRow}")->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'E2E8F0'],
                    ],
                ],
            ]);
        }

        // Set row height for header
        $sheet->getRowDimension(1)->setRowHeight(25);

        return [];
    }
}
