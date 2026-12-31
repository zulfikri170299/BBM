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

    public function headings(): array
    {
        return ['SATKER', 'JENIS KENDARAAN', 'NOPOL', 'RODA', 'JENIS BBM', 'SALDO', 'PIN'];
    }

    public function map($kendaraan): array
    {
        return [
            $kendaraan->satker->nama_satker ?? '-',
            $kendaraan->jenis_kendaraan,
            $kendaraan->no_polisi,
            $kendaraan->roda ?: '-',
            $kendaraan->jenis_bbm,
            $kendaraan->saldo,
            (string) $kendaraan->pin,
        ];
    }

    public function bindValue(Cell $cell, $value): bool
    {
        if ($cell->getRow() > 1 && $cell->getColumn() === 'F' && is_numeric($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_NUMERIC);
            return true;
        }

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
        $sheet->setAutoFilter('A1:G' . $highestRow);
        $sheet->getStyle('F2:F' . max(2, $highestRow))->getNumberFormat()->setFormatCode('#,##0" Liter"');

        // Header style
        $sheet->getStyle('A1:G1')->applyFromArray([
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
            $sheet->getStyle('A1:G' . $highestRow)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'E2E8F0'],
                    ],
                ],
            ]);

            // Center alignment for some columns
            $sheet->getStyle('A2:A' . $highestRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('D2:E' . $highestRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        // Set row height for header
        $sheet->getRowDimension(1)->setRowHeight(25);

        return [];
    }
}
