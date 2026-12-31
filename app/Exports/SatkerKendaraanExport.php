<?php

namespace App\Exports;

class SatkerKendaraanExport extends KendaraanExport
{
    public function __construct(int $satkerId, ?string $search = null)
    {
        parent::__construct($satkerId, $search);
    }

    protected function columns(): array
    {
        return self::IDENTITAS;
    }
}
