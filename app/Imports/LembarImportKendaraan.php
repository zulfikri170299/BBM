<?php

namespace App\Imports;

use Illuminate\Support\Str;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;

class LembarImportKendaraan
{
    public const KOLOM = [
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

    private const ALIAS = [
        'nopol' => 'no_polisi', 'nomor_polisi' => 'no_polisi',
        'jenis' => 'jenis_kendaraan', 'tipe' => 'jenis_kendaraan', 'tipe_kendaraan' => 'jenis_kendaraan',
        'bbm' => 'jenis_bbm', 'bahan_bakar' => 'jenis_bbm',
        'roda_kendaraan' => 'roda', 'cc_kendaraan' => 'cc',
        'no_rangka' => 'nomor_rangka', 'no_mesin' => 'nomor_mesin',
        'kode_barang' => 'kode_barang_siman', 'kode_barang_pada_aplikasi_siman' => 'kode_barang_siman',
        'nup' => 'nup_siman', 'nup_pada_aplikasi_siman' => 'nup_siman',
        'satuan_kerja' => 'satker', 'nama_satker' => 'satker',
    ];

    public static function baca(string $path, bool $pakaiSatker = false): iterable
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $book = $reader->load($path);

        try {
            $sheet = $book->getSheetByName('Data Kendaraan') ?? $book->getActiveSheet();
            $lastRow = $sheet->getHighestDataRow();
            $lastColumn = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());
            $allowed = self::KOLOM + ($pakaiSatker ? ['satker' => 'SATKER'] : []);

            $map = [];
            for ($header = 1; $header <= min(5, $lastRow); $header++) {
                $map = [];
                for ($col = 1; $col <= $lastColumn; $col++) {
                    $name = Str::slug((string) $sheet->getCell([$col, $header])->getValue(), '_');
                    $field = self::ALIAS[$name] ?? $name;
                    if (isset($allowed[$field])) {
                        $map[$field] ??= $col;
                    }
                }
                if (isset($map['no_polisi'])) {
                    break;
                }
            }

            if (!isset($map['no_polisi'])) {
                throw new InvalidArgumentException('Header NOMOR POLISI tidak ditemukan. Gunakan template import kendaraan.');
            }

            $formatBaru = isset($map['nomor_rangka'], $map['nomor_mesin'], $map['kode_barang_siman'], $map['nup_siman']);
            $wajib = $formatBaru ? array_keys(self::KOLOM) : ['no_polisi', 'jenis_kendaraan', 'jenis_bbm'];
            if ($pakaiSatker) {
                $wajib[] = 'satker';
            }

            for ($r = $header + 1; $r <= $lastRow; $r++) {
                $data = [];
                $error = null;
                foreach ($map as $field => $col) {
                    $cell = $sheet->getCell([$col, $r]);
                    if ($cell->getDataType() === DataType::TYPE_FORMULA) {
                        $error ??= "Kolom {$allowed[$field]} harus berisi nilai langsung.";
                        continue;
                    }
                    $value = trim((string) $cell->getValue());
                    if ($value !== '') {
                        $data[$field] = $value;
                    }
                }
                if (!$data && !$error) {
                    continue;
                }

                foreach ($wajib as $field) {
                    if (!isset($data[$field]) || in_array($data[$field], ['-', '–', '—'], true)) {
                        $error ??= "Kolom {$allowed[$field]} wajib diisi.";
                    }
                }

                foreach (['no_polisi' => 20, 'jenis_kendaraan' => 255, 'nomor_rangka' => 100, 'nomor_mesin' => 100, 'cc' => 50, 'kode_barang_siman' => 64, 'nup_siman' => 32] as $field => $max) {
                    if (mb_strlen($data[$field] ?? '') > $max) {
                        $error ??= "Kolom {$allowed[$field]} maksimal {$max} karakter.";
                    }
                }

                $bbm = match (strtolower($data['jenis_bbm'] ?? '')) {
                    'pertamax' => 'Pertamax',
                    'pertamina dex', 'pertaminadex', 'dex' => 'Pertamina Dex',
                    default => null,
                };
                if (!$bbm) {
                    $error ??= 'Jenis BBM harus Pertamax atau Pertamina Dex.';
                } else {
                    $data['jenis_bbm'] = $bbm;
                }

                if (isset($data['roda'])) {
                    $roda = match (strtolower($data['roda'])) {
                        'r2' => 'R2', 'r4' => 'R4', 'r6' => 'R6', 'non kendaraan' => 'Non Kendaraan',
                        default => null,
                    };
                    if (!$roda) {
                        $error ??= 'Roda Kendaraan harus R2, R4, R6, atau Non Kendaraan.';
                    } else {
                        $data['roda'] = $roda;
                    }
                }

                yield $r => ['data' => $data, 'error' => $error ? "Baris {$r}: {$error}" : null];
            }
        } finally {
            $book->disconnectWorksheets();
        }
    }

    public static function perubahan(object $kendaraan, array $data): array
    {
        $changes = [];
        foreach ($data as $field => $value) {
            if (isset(self::KOLOM[$field]) && $field !== 'no_polisi' && $kendaraan->{$field} !== $value) {
                $changes[] = ['field' => self::KOLOM[$field], 'old' => $kendaraan->{$field}, 'new' => $value];
            }
        }

        return $changes;
    }
}
