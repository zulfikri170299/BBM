<?php

namespace App\Exports;

class SatkerKendaraanExport extends KendaraanExport
{
    private int $row = 0;

    public function __construct(int $satkerId, ?string $search = null)
    {
        parent::__construct($satkerId, $search);
    }

    public function headings(): array
    {
        return ['NO', 'KENDARAAN', 'NOPOL', 'RODA', 'JENIS BBM', 'SALDO', 'PIN'];
    }

    public function map($kendaraan): array
    {
        $values = parent::map($kendaraan);
        $values[0] = ++$this->row;
        return $values;
    }
}
