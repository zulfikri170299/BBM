<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RendisKendaraan extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function indeksPerBulan(): array
    {
        $indeks = [];
        foreach ([
            [$this->liter_per_hari, $this->bulan1_total],
            [$this->liter_per_hari_b2, $this->bulan2_total],
            [$this->liter_per_hari_b3, $this->bulan3_total],
        ] as [$literPerHari, $volume]) {
            $indeks[] = [
                'liter' => $literPerHari,
                'hari' => $volume > 0 && $literPerHari > 0 ? (int) round($volume / $literPerHari) : 0,
            ];
        }

        return $indeks;
    }

    public function rendisBbm()
    {
        return $this->belongsTo(RendisBbm::class);
    }

    public function kendaraan()
    {
        return $this->belongsTo(Kendaraan::class)->withTrashed();
    }
}
